<?php
require_once __DIR__ . '/../config.php';

$pageTitle = 'Triagem Veterinária Emergencial | Cadê Meu Pet?';
$controller = new TriagemController();
$usuarioId = isLoggedIn() ? (int)getUserId() : null;
$errors = [];
$resultado = null;
$solicitacaoId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Falha na validação do formulário. Atualize a página e tente novamente.';
    } else {
        $resposta = $controller->iniciarTriagem($_POST, $usuarioId);
        if (!empty($resposta['success'])) {
            if ($usuarioId === null) {
                $_SESSION['triagens_anonimas'][(int)$resposta['id']] = true;
            }
            setFlashMessage('Triagem concluída. Veja abaixo a orientação.', MSG_SUCCESS);
            redirect('/triagem?resultado=' . (int)$resposta['id']);
        } else {
            $errors = $resposta['errors'] ?? ['Não foi possível concluir a triagem.'];
        }
    }
}

if (!empty($_GET['resultado'])) {
    $solicitacaoId = (int)$_GET['resultado'];
    $resultado = $controller->buscarResultado($solicitacaoId);
    if ($resultado) {
        $podeVisualizar = $resultado['usuario_id'] === null
            ? !empty($_SESSION['triagens_anonimas'][$solicitacaoId])
            : $usuarioId === (int)$resultado['usuario_id'];
        if (!$podeVisualizar) {
            $resultado = null;
        }
    }
}

$sintomas = $controller->listaSintomas();
$campo = static fn (string $nome): string => is_string($_POST[$nome] ?? null) ? $_POST[$nome] : '';
$sintomasMarcados = is_array($_POST['sintomas'] ?? null) ? $_POST['sintomas'] : [];

$breadcrumbs = [
    ['label' => 'Início', 'url' => BASE_URL],
    ['label' => 'Triagem Veterinária'],
];
include __DIR__ . '/../includes/header.php';
?>

<div class="container triagem-page">

    <aside class="triagem-emergencia" aria-labelledby="triagem-emergencia-titulo">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <div>
            <h2 id="triagem-emergencia-titulo">Em uma emergência, procure atendimento agora</h2>
            <p>Dificuldade para respirar, sangramento intenso, desmaio, convulsão, trauma grave ou suspeita de envenenamento exigem atendimento veterinário imediato. Vá à clínica ou ao hospital veterinário mais próximo sem esperar pela triagem.</p>
            <a href="https://www.avma.org/resources/pet-owners/emergencycare/13-animal-emergencies-require-immediate-veterinary-consultation-andor-care">Orientações de emergência da AVMA (em inglês)</a>
        </div>
    </aside>

    <?php if ($resultado): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-2">Resultado da triagem</h1>
                <p class="text-muted">A orientação se baseia nos sinais informados. A avaliação presencial é necessária para obter um diagnóstico.</p>

                <?php
                $urgencia = $resultado['nivel_urgencia'];
                $badgeClasse = [
                    'critica'  => 'bg-danger',
                    'alta'     => 'bg-warning text-dark',
                    'moderada' => 'bg-info text-dark',
                    'baixa'    => 'bg-secondary',
                ][$urgencia] ?? 'bg-secondary';
                $urgenciaLabel = [
                    'critica'  => 'Crítica',
                    'alta'     => 'Alta',
                    'moderada' => 'Moderada',
                    'baixa'    => 'Baixa',
                ][$urgencia] ?? ucfirst($urgencia);
                ?>
                <span class="badge <?php echo $badgeClasse; ?> mb-3">Urgência: <?php echo $urgenciaLabel; ?></span>

                <?php if ($resultado['direcionamento_sugerido'] === 'emergencia_imediata'): ?>
                    <div class="alert alert-danger">
                        <strong>Procure atendimento veterinário imediato.</strong> Os sintomas informados indicam
                        risco de vida. Vá à clínica ou hospital veterinário mais próximo agora — pública ou
                        particular, o que for mais rápido de acessar.
                    </div>
                <?php endif; ?>

                <?php $exibiuLocal = false; ?>
                <?php if (in_array($resultado['direcionamento_sugerido'], ['publico', 'ambos', 'emergencia_imediata'], true)): ?>
                    <?php
                    $local = $resultado['triagem_locais_publicos_id']
                        ? (new TriagemLocalPublico())->buscarPorId((int)$resultado['triagem_locais_publicos_id'])
                        : null;
                    ?>
                    <?php if ($local): $exibiuLocal = true; ?>
                        <div class="border rounded p-3 mb-3">
                            <h2 class="h6 fw-bold mb-2"><i class="bi bi-bank me-1"></i> Atendimento público</h2>
                            <p class="mb-1 fw-semibold"><?php echo sanitize($local['nome']); ?></p>
                            <p class="mb-1 small text-muted"><?php echo sanitize($local['endereco'] ?? ''); ?></p>
                            <p class="mb-1 small"><strong>Horário:</strong> <?php echo sanitize($local['horario_funcionamento'] ?? ''); ?></p>
                            <p class="mb-1 small"><strong>Como funciona a fila:</strong> <?php echo sanitize($local['como_funciona_fila'] ?? ''); ?></p>
                            <?php if (!empty($local['requisitos'])): ?>
                                <p class="mb-0 small"><strong>Requisitos:</strong> <?php echo sanitize($local['requisitos']); ?></p>
                            <?php endif; ?>
                            <p class="mb-0 small text-muted mt-2">
                                Não há reserva de vaga por este site — o atendimento é presencial, por ordem de chegada.
                            </p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (in_array($resultado['direcionamento_sugerido'], ['parceiro_privado', 'ambos'], true) && !empty($resultado['parceiro_perfil_id'])): ?>
                    <?php $parceiro = getDB()->fetchOne('SELECT * FROM parceiro_perfis WHERE id = ?', [$resultado['parceiro_perfil_id']]); ?>
                    <?php if ($parceiro): $exibiuLocal = true; ?>
                        <div class="border rounded p-3 mb-3">
                            <h2 class="h6 fw-bold mb-2"><i class="bi bi-hospital me-1"></i> Clínica parceira</h2>
                            <p class="mb-1 fw-semibold"><?php echo sanitize($parceiro['nome_fantasia']); ?></p>
                            <p class="mb-1 small text-muted"><?php echo sanitize($parceiro['endereco'] ?? ''); ?></p>
                            <?php if (!empty($parceiro['whatsapp'])): ?>
                                <p class="mb-1 small"><strong>WhatsApp:</strong> <?php echo sanitize($parceiro['whatsapp']); ?></p>
                            <?php elseif (!empty($parceiro['telefone'])): ?>
                                <p class="mb-1 small"><strong>Telefone:</strong> <?php echo sanitize($parceiro['telefone']); ?></p>
                            <?php endif; ?>

                            <?php if ($usuarioId): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>/triagem/conversa" class="mt-2">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="solicitacao_id" value="<?php echo (int)$resultado['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="bi bi-chat-dots me-1"></i> Falar com a clínica pelo chat interno
                                    </button>
                                </form>
                            <?php else: ?>
                                <p class="mb-0 small text-muted">
                                    <a href="<?php echo BASE_URL; ?>/login">Entre na sua conta</a> para abrir uma conversa
                                    pelo chat interno, ou entre em contato diretamente pelo telefone/WhatsApp acima.
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!$exibiuLocal && $resultado['direcionamento_sugerido'] !== 'emergencia_imediata'): ?>
                    <div class="triagem-sem-local mb-3">
                        <h2 class="h6 fw-bold">Sem opção de atendimento cadastrada para esta triagem</h2>
                        <p class="mb-0">Entre em contato com um veterinário da sua região para orientação presencial.</p>
                    </div>
                <?php endif; ?>

                <a href="<?php echo BASE_URL; ?>/triagem" class="btn btn-outline-secondary btn-sm mt-2">Fazer nova triagem</a>
            </div>
        </div>
    <?php else: ?>

        <header class="triagem-destaque">
            <div class="triagem-destaque-texto">
                <h1>Triagem veterinária</h1>
                <p>Informe os sinais do seu pet para receber uma orientação sobre a urgência e onde buscar atendimento.</p>
                <a href="#triagem-formulario" class="btn btn-light">Iniciar triagem <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
            </div>
            <div class="triagem-destaque-foto" aria-hidden="true"></div>
        </header>

        <section class="card shadow-sm border-0" id="triagem-formulario" aria-labelledby="triagem-formulario-titulo">
            <div class="card-body triagem-formulario-corpo">
                <h2 class="h4 fw-bold mb-1" id="triagem-formulario-titulo">O que está acontecendo com seu pet?</h2>
                <p class="text-muted mb-4">A orientação é automática e não substitui a avaliação de um veterinário. O formulário não agenda atendimento.</p>
                <?php if ($solicitacaoId !== null): ?>
                    <p class="alert alert-warning">Não foi possível abrir este resultado. Você pode iniciar uma nova triagem abaixo.</p>
                <?php endif; ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $erro): ?>
                                <li><?php echo sanitize($erro); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo BASE_URL; ?>/triagem#triagem-formulario">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="triagem-especie">Espécie do pet</label>
                        <select class="form-select" id="triagem-especie" name="especie" required>
                            <option value="">Selecione</option>
                            <option value="cachorro" <?php echo $campo('especie') === 'cachorro' ? 'selected' : ''; ?>>Cachorro</option>
                            <option value="gato" <?php echo $campo('especie') === 'gato' ? 'selected' : ''; ?>>Gato</option>
                            <option value="ave" <?php echo $campo('especie') === 'ave' ? 'selected' : ''; ?>>Ave</option>
                            <option value="outro" <?php echo $campo('especie') === 'outro' ? 'selected' : ''; ?>>Outro</option>
                        </select>
                    </div>

                    <fieldset class="mb-4" aria-describedby="triagem-sintomas-ajuda">
                        <legend class="form-label fw-semibold">Sinais observados</legend>
                        <p class="text-muted mb-2" id="triagem-sintomas-ajuda">Selecione pelo menos um sinal. Você pode marcar mais de um.</p>
                        <div class="triagem-sintomas">
                            <?php foreach ($sintomas as $chave => $rotulo): ?>
                                <label class="triagem-sintoma">
                                    <input class="form-check-input" type="checkbox" name="sintomas[]" value="<?php echo sanitize($chave); ?>" <?php echo in_array($chave, $sintomasMarcados, true) ? 'checked' : ''; ?>>
                                    <span><?php echo sanitize($rotulo); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <h3 class="h5 fw-bold">Localização e contato</h3>
                    <p class="text-muted">Informe cidade e UF para consultar opções cadastradas na sua região.<?php if (!$usuarioId): ?> Informe pelo menos um dado de contato, nome ou telefone.<?php endif; ?></p>
                    <?php if (!$usuarioId): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold" for="triagem-nome_contato">Seu nome</label>
                                <input type="text" class="form-control" id="triagem-nome_contato" name="nome_contato" autocomplete="name" value="<?php echo sanitize($campo('nome_contato')); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold" for="triagem-telefone_contato">Telefone de contato</label>
                                <input type="tel" class="form-control" id="triagem-telefone_contato" name="telefone_contato" autocomplete="tel" value="<?php echo sanitize($campo('telefone_contato')); ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-semibold" for="triagem-cidade">Cidade</label>
                            <input type="text" class="form-control" id="triagem-cidade" name="cidade" autocomplete="address-level2" value="<?php echo sanitize($campo('cidade')); ?>" placeholder="Ex: Porto Velho">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold" for="triagem-estado">Estado (UF)</label>
                            <input type="text" class="form-control" id="triagem-estado" name="estado" autocomplete="address-level1" value="<?php echo sanitize($campo('estado')); ?>" maxlength="2">
                        </div>
                    </div>

                    <div class="mb-3 form-check">
                        <input class="form-check-input" type="checkbox" name="renda_baixa_declarada" value="1" id="renda_baixa" aria-describedby="triagem-renda-ajuda" <?php echo $campo('renda_baixa_declarada') === '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="renda_baixa">
                            Sou de baixa renda / possuo CadÚnico / sou protetor(a) de animais
                        </label>
                        <small id="triagem-renda-ajuda" class="d-block text-muted">Usado apenas para sugerir o atendimento público gratuito, quando disponível.</small>
                    </div>

                    <div class="mb-3 form-check">
                        <input class="form-check-input" type="checkbox" name="disclaimer_aceito" value="1" id="disclaimer" <?php echo $campo('disclaimer_aceito') === '1' ? 'checked' : ''; ?> required>
                        <label class="form-check-label fw-semibold" for="disclaimer">
                            Entendo que esta triagem não substitui uma avaliação veterinária e que, em caso de
                            emergência, devo procurar atendimento imediato.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Ver orientação</button>
                </form>
            </div>
        </section>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
