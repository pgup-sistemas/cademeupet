<?php

/** Mantém pagamento, assinatura e publicação do parceiro no mesmo estado. */
class ParceiroCobrancaService
{
    private Database $db;
    private ParceiroPagamento $pagamentos;
    private ParceiroAssinatura $assinaturas;
    private ParceiroPerfil $perfis;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? getDB();
        $this->pagamentos = new ParceiroPagamento($this->db);
        $this->assinaturas = new ParceiroAssinatura($this->db);
        $this->perfis = new ParceiroPerfil($this->db);
    }

    public function confirmar(int $pagamentoId, ?int $adminId = null, ?string $chargeId = null, ?string $subscriptionId = null): bool
    {
        $origem = $this->pagamentos->findById($pagamentoId);
        if (!$origem) {
            throw new DomainException('Pagamento não encontrado.');
        }
        $usuarioId = (int)$origem['usuario_id'];

        return $this->transacao(function () use ($pagamentoId, $usuarioId, $adminId, $chargeId, $subscriptionId): bool {
            $assinatura = $this->buscarAssinaturaBloqueada($usuarioId);
            $pagamento = $this->db->fetchOne('SELECT * FROM parceiro_pagamentos WHERE id = ? FOR UPDATE', [$pagamentoId]);
            if (!$pagamento || (int)$pagamento['usuario_id'] !== $usuarioId) {
                throw new DomainException('Pagamento não encontrado.');
            }

            $renovacao = false;
            if ($chargeId !== null) {
                $mesmaCobranca = $this->pagamentos->findByEfiChargeId($chargeId);
                if ($mesmaCobranca && (int)$mesmaCobranca['usuario_id'] !== $usuarioId) {
                    throw new DomainException('A cobrança pertence a outro parceiro.');
                }
                if ($mesmaCobranca) {
                    $pagamento = $mesmaCobranca;
                } elseif (!empty($pagamento['efi_charge_id']) && (string)$pagamento['efi_charge_id'] !== $chargeId) {
                    if ($subscriptionId === null || (string)$pagamento['efi_subscription_id'] !== $subscriptionId
                        || $pagamento['gateway_tipo'] !== 'cartao_recorrente') {
                        throw new DomainException('A cobrança não corresponde ao pagamento.');
                    }

                    $novo = array_intersect_key($pagamento, array_flip([
                        'usuario_id', 'plano', 'periodicidade', 'gateway_tipo', 'valor', 'metodo',
                        'efi_subscription_id', 'contrato_aceite_id',
                    ]));
                    $novo['efi_charge_id'] = $chargeId;
                    $renovacao = true;
                    $pagamento = $this->pagamentos->findById($this->pagamentos->create($novo));
                }
            }

            if ($subscriptionId !== null && !empty($pagamento['efi_subscription_id'])
                && (string)$pagamento['efi_subscription_id'] !== $subscriptionId) {
                throw new DomainException('A recorrência não corresponde ao pagamento.');
            }
            if ($pagamento['status'] === 'aprovado') {
                return false;
            }
            if ($adminId !== null && ($pagamento['status'] !== 'pendente' || $pagamento['metodo'] !== 'pix_manual')) {
                throw new DomainException('Apenas pagamentos manuais pendentes podem ser aprovados no painel.');
            }

            $inscricao = (new ParceiroInscricao($this->db))->findByUserId($usuarioId);
            if (!$inscricao || $inscricao['status'] !== 'aprovada' || !$this->perfis->findByUserId($usuarioId)) {
                throw new DomainException('O parceiro precisa de inscrição aprovada e perfil para confirmar o pagamento.');
            }

            $agora = date('Y-m-d H:i:s');
            $subscriptionId = $subscriptionId ?? ($pagamento['efi_subscription_id'] ? (string)$pagamento['efi_subscription_id'] : null);
            $this->pagamentos->update((int)$pagamento['id'], [
                'status' => 'aprovado',
                'aprovado_em' => $agora,
                'recusado_em' => null,
                'aprovado_por' => $adminId,
                'efi_charge_id' => $chargeId ?? $pagamento['efi_charge_id'],
                'efi_subscription_id' => $subscriptionId,
            ]);

            $canceladaEm = $assinatura['cancelada_em'] ?? null;
            $recorrenciaAtual = (string)$assinatura['efi_subscription_id'];
            $outraRecorrenciaAtiva = $assinatura['status'] === 'ativa' && $recorrenciaAtual !== ''
                && $recorrenciaAtual !== '0' && $recorrenciaAtual !== $subscriptionId;
            if ($outraRecorrenciaAtiva || ($renovacao && $recorrenciaAtual !== $subscriptionId)
                || ($assinatura['status'] === 'cancelada' && $canceladaEm
                    && ($pagamento['data_criacao'] <= $canceladaEm
                        || ($subscriptionId !== null && (string)$assinatura['efi_subscription_id'] === $subscriptionId)))) {
                // Registra o recebimento sem substituir a recorrência vigente ou reativar um cancelamento.
                $this->pagamentos->update((int)$pagamento['id'], ['conciliacao_pendente' => 1]);
                error_log('[ParceiroCobranca] Pagamento aprovado requer conciliação: ' . $pagamento['id']);
                return false;
            }

            $anual = $pagamento['periodicidade'] === 'anual';
            $dataBase = max(date('Y-m-d'), (string)$assinatura['pago_ate']);
            $pagoAte = (new DateTimeImmutable($dataBase))->modify($anual ? '+1 year' : '+30 days')->format('Y-m-d');
            $this->assinaturas->updateForUser($usuarioId, [
                'status' => 'ativa',
                'plano' => $pagamento['plano'],
                'periodicidade' => $pagamento['periodicidade'],
                'valor_mensal' => round((float)$pagamento['valor'] / ($anual ? 12 : 1), 2),
                'ultimo_pagamento_em' => $agora,
                'pago_ate' => $pagoAte,
                'proxima_cobranca' => $pagoAte,
                'metodo_pagamento' => $pagamento['metodo'],
                'efi_subscription_id' => $subscriptionId,
            ]);
            $this->perfis->updateForUser($usuarioId, [
                'publicado' => 1,
                'destaque' => $pagamento['plano'] === 'destaque' ? 1 : 0,
            ]);
            return true;
        });
    }

    public function cancelar(int $usuarioId, string $motivo, string $responsavel, callable $cancelarGateway): array
    {
        return $this->transacao(function () use ($usuarioId, $motivo, $responsavel, $cancelarGateway): array {
            $assinatura = $this->buscarAssinaturaBloqueada($usuarioId);
            $jaCancelada = $assinatura['status'] === 'cancelada';
            $subscriptionId = (string)$assinatura['efi_subscription_id'];
            $idsGateway = [];
            if ($subscriptionId !== '' && $subscriptionId !== '0' && (!$jaCancelada || $assinatura['cancelamento_gateway'] !== 'sucesso')) {
                $idsGateway[] = $subscriptionId;
            }
            $pendentes = $this->db->fetchAll(
                "SELECT id, efi_subscription_id FROM parceiro_pagamentos
                 WHERE usuario_id = ? AND gateway_tipo = 'cartao_recorrente' AND status = 'pendente' FOR UPDATE",
                [$usuarioId]
            );
            foreach ($pendentes as $pagamento) {
                if (empty($pagamento['efi_subscription_id'])) {
                    throw new DomainException('Existe uma tentativa recorrente sem identificação da Efí. Concilie esse pagamento antes de cancelar.');
                }
                $idsGateway[] = (string)$pagamento['efi_subscription_id'];
            }

            if ($jaCancelada && !$idsGateway) {
                return ['gateway_cancelado' => $assinatura['cancelamento_gateway'] === 'sucesso', 'alterada' => false];
            }
            foreach (array_unique($idsGateway) as $idGateway) {
                if (!$cancelarGateway($idGateway)) {
                    throw new DomainException('A Efí não confirmou todo o cancelamento. Verifique e tente novamente.');
                }
            }
            foreach ($pendentes as $pagamento) {
                $this->pagamentos->update((int)$pagamento['id'], ['status' => 'recusado', 'recusado_em' => date('Y-m-d H:i:s')]);
            }
            $temRecorrencia = !empty($idsGateway);

            $this->assinaturas->updateForUser($usuarioId, [
                'status' => 'cancelada',
                'cancelada_em' => $assinatura['cancelada_em'] ?: date('Y-m-d H:i:s'),
                'motivo_cancelamento' => $motivo,
                'cancelamento_gateway' => $temRecorrencia ? 'sucesso' : 'manual',
            ]);
            $this->perfis->updateForUser($usuarioId, ['publicado' => 0, 'destaque' => 0]);
            $this->db->insert('cancelamentos_log', [
                'usuario_id' => $usuarioId,
                'tipo' => 'assinatura_parceiro',
                'motivo' => $motivo,
                'gateway_response' => $temRecorrencia ? 'success' : 'manual',
                'responsavel' => $responsavel,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'data_cancelamento' => date('Y-m-d H:i:s'),
            ]);

            return ['gateway_cancelado' => $temRecorrencia, 'alterada' => true];
        });
    }

    private function buscarAssinaturaBloqueada(int $usuarioId): array
    {
        $row = $this->db->fetchOne('SELECT * FROM parceiro_assinaturas WHERE usuario_id = ? FOR UPDATE', [$usuarioId]);
        if (!$row) {
            throw new DomainException('Assinatura não encontrada.');
        }
        return $row;
    }

    private function transacao(callable $operacao): mixed
    {
        $this->db->beginTransaction();
        try {
            $resultado = $operacao();
            $this->db->commit();
            return $resultado;
        } finally {
            if ($this->db->getConnection()->inTransaction()) {
                $this->db->rollback();
            }
        }
    }
}
