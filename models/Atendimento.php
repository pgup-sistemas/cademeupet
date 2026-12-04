<?php
/**
 * Cadê Meu Pet? - Atendimento veterinário presencial.
 * Ver docs/modulo-atendimento-veterinario-laudo.md (Fase 2)
 */
class Atendimento
{
    private $db;

    private const CAMPOS_CLINICOS = [
        'motivo_consulta', 'anamnese', 'peso_kg', 'temperatura_c',
        'frequencia_cardiaca_bpm', 'frequencia_respiratoria_mpm',
        'mucosas', 'grau_hidratacao', 'exame_fisico', 'diagnostico',
        'conduta', 'vacinas_aplicadas', 'medicamentos_prescritos',
        'exames_solicitados', 'proxima_consulta_recomendada',
    ];

    public function __construct($db = null)
    {
        $this->db = $db ?: getDB();
    }

    public const TIPOS_ATENDIMENTO = ['consulta', 'vacinacao', 'exame', 'retorno'];

    public function abrir(array $dados): int
    {
        $tipo = $dados['tipo_atendimento'] ?? 'consulta';
        if (!in_array($tipo, self::TIPOS_ATENDIMENTO, true)) {
            $tipo = 'consulta';
        }

        return (int)$this->db->insert('atendimentos', [
            'pet_id'                 => $dados['pet_id'],
            'parceiro_perfil_id'     => $dados['parceiro_perfil_id'],
            'veterinario_id'         => $dados['veterinario_id'],
            'triagem_solicitacao_id' => $dados['triagem_solicitacao_id'] ?? null,
            'motivo_consulta'        => $dados['motivo_consulta'],
            'tipo_atendimento'       => $tipo,
            'status'                 => 'em_andamento',
        ]);
    }

    public static function labelTipoAtendimento(string $tipo): string
    {
        return [
            'consulta'  => 'Consulta',
            'vacinacao' => 'Vacinação',
            'exame'     => 'Exame',
            'retorno'   => 'Retorno',
        ][$tipo] ?? ucfirst($tipo);
    }

    public function buscarPorId(int $id): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT a.*, p.nome AS pet_nome, p.especie AS pet_especie, p.raca AS pet_raca, p.tutor_usuario_id,
                    u.nome AS tutor_nome, u.telefone AS tutor_telefone,
                    v.nome_completo AS veterinario_nome, v.crmv_numero, v.crmv_uf,
                    pp.nome_fantasia AS clinica_nome, pp.endereco AS clinica_endereco, pp.cidade AS clinica_cidade
             FROM atendimentos a
             JOIN pets p ON p.id = a.pet_id
             JOIN usuarios u ON u.id = p.tutor_usuario_id
             JOIN parceiro_veterinarios v ON v.id = a.veterinario_id
             JOIN parceiro_perfis pp ON pp.id = a.parceiro_perfil_id
             WHERE a.id = ?',
            [$id]
        );
        return $row ?: null;
    }

    /** Atualiza os campos clínicos preenchidos durante o atendimento (rascunho, ainda em_andamento). */
    public function atualizarCampos(int $id, array $dados): bool
    {
        $campos = [];
        foreach (self::CAMPOS_CLINICOS as $campo) {
            if (array_key_exists($campo, $dados)) {
                $campos[$campo] = $dados[$campo] !== '' ? $dados[$campo] : null;
            }
        }
        if (empty($campos)) {
            return false;
        }
        return $this->db->update('atendimentos', $campos, "id = ? AND status = 'em_andamento'", [$id]) !== false;
    }

    public function finalizar(int $id): bool
    {
        return $this->db->update(
            'atendimentos',
            ['status' => 'finalizado', 'finalizado_em' => date('Y-m-d H:i:s')],
            "id = ? AND status = 'em_andamento'",
            [$id]
        ) !== false;
    }

    public function cancelar(int $id): bool
    {
        return $this->db->update(
            'atendimentos',
            ['status' => 'cancelado'],
            "id = ? AND status = 'em_andamento'",
            [$id]
        ) !== false;
    }

    public function pertenceAoVeterinario(int $id, int $veterinarioId): bool
    {
        $row = $this->db->fetchOne('SELECT id FROM atendimentos WHERE id = ? AND veterinario_id = ?', [$id, $veterinarioId]);
        return (bool)$row;
    }

    public function historicoDoPet(int $petId, ?int $clinicaId = null): array
    {
        $filtroClinica = $clinicaId === null ? '' : ' AND a.parceiro_perfil_id = ?';
        $params = $clinicaId === null ? [$petId] : [$petId, $clinicaId];

        return $this->db->fetchAll(
            "SELECT a.*, v.nome_completo AS veterinario_nome, pp.nome_fantasia AS clinica_nome
             FROM atendimentos a
             JOIN parceiro_veterinarios v ON v.id = a.veterinario_id
             JOIN parceiro_perfis pp ON pp.id = a.parceiro_perfil_id
             WHERE a.pet_id = ? AND a.status != 'cancelado'$filtroClinica
             ORDER BY a.criado_em DESC",
            $params
        ) ?: [];
    }

    public function listarPorClinica(int $parceiroPerfilId, int $limit = 50): array
    {
        return $this->db->fetchAll(
            "SELECT a.*, p.nome AS pet_nome, v.nome_completo AS veterinario_nome
             FROM atendimentos a
             JOIN pets p ON p.id = a.pet_id
             JOIN parceiro_veterinarios v ON v.id = a.veterinario_id
             WHERE a.parceiro_perfil_id = ?
             ORDER BY a.criado_em DESC
             LIMIT ?",
            [$parceiroPerfilId, $limit]
        ) ?: [];
    }

    /** Decodifica com segurança um campo JSON estruturado (vacinas, exames, medicamentos). */
    public static function decodificarListaJson(?string $json): array
    {
        if (empty($json)) {
            return [];
        }
        $arr = json_decode($json, true);
        return is_array($arr) ? $arr : [];
    }

    /** Decodifica o JSON de vacinas_aplicadas ([{nome, data, lote}]) com segurança. */
    public static function decodificarVacinas(?string $json): array
    {
        return self::decodificarListaJson($json);
    }

    /** Decodifica o JSON de exames_solicitados ([{nome, observacao}]) com segurança. */
    public static function decodificarExames(?string $json): array
    {
        return self::decodificarListaJson($json);
    }

    /** Decodifica o JSON de medicamentos_prescritos ([{nome, dosagem, via, frequencia, duracao}]) com segurança. */
    public static function decodificarMedicamentos(?string $json): array
    {
        return self::decodificarListaJson($json);
    }

    /** Carteira de vacinação consolidada do pet — agrega vacinas de todos os atendimentos finalizados. */
    public function carteiraDeVacinacao(int $petId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT a.vacinas_aplicadas, a.criado_em, v.nome_completo AS veterinario_nome, pp.nome_fantasia AS clinica_nome
             FROM atendimentos a
             JOIN parceiro_veterinarios v ON v.id = a.veterinario_id
             JOIN parceiro_perfis pp ON pp.id = a.parceiro_perfil_id
             WHERE a.pet_id = ? AND a.status = 'finalizado' AND a.vacinas_aplicadas IS NOT NULL
             ORDER BY a.criado_em DESC",
            [$petId]
        ) ?: [];

        $vacinas = [];
        foreach ($rows as $row) {
            foreach (self::decodificarVacinas($row['vacinas_aplicadas']) as $v) {
                if (empty($v['nome'])) {
                    continue;
                }
                $vacinas[] = [
                    'nome'    => $v['nome'],
                    'data'    => $v['data'] ?? null,
                    'lote'    => $v['lote'] ?? null,
                    'clinica' => $row['clinica_nome'],
                    'veterinario' => $row['veterinario_nome'],
                ];
            }
        }

        usort($vacinas, function ($a, $b) {
            return strcmp((string)($b['data'] ?? ''), (string)($a['data'] ?? ''));
        });

        return $vacinas;
    }

    public function listarEmAndamentoPorVeterinario(int $veterinarioId): array
    {
        return $this->db->fetchAll(
            "SELECT a.*, p.nome AS pet_nome
             FROM atendimentos a
             JOIN pets p ON p.id = a.pet_id
             WHERE a.veterinario_id = ? AND a.status = 'em_andamento'
             ORDER BY a.criado_em DESC",
            [$veterinarioId]
        ) ?: [];
    }
}
