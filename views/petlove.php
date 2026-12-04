<?php
require_once __DIR__ . '/../config.php';

$pageTitle = 'Pet Love — Encontre um par para seu pet | Cadê Meu Pet?';
$metaDescription = 'Encontre um par para o seu pet. Filtre por espécie, raça, porte e localização.';

$resultado = (new PetLoveController())->vitrine();
$pets = $resultado['pets'];
$filtros = $resultado['filtros'];
$total = $resultado['total'];
$logado = isLoggedIn();
$urlCadastro = BASE_URL . ($logado ? '/petlove/novo' : '/login?redirect=/petlove/novo');
$rotuloCadastro = $logado ? 'Cadastrar meu pet' : 'Entrar para cadastrar';

$camposSelecao = [
    'especie' => ['Espécie', ['' => 'Todas', 'cachorro' => 'Cachorro', 'gato' => 'Gato', 'outro' => 'Outro']],
    'sexo' => ['Sexo', ['' => 'Todos', 'macho' => 'Macho', 'femea' => 'Fêmea']],
    'porte' => ['Porte', ['' => 'Todos', 'mini' => 'Miniatura', 'pequeno' => 'Pequeno', 'medio' => 'Médio', 'grande' => 'Grande', 'gigante' => 'Gigante']],
    'tem_pedigree' => ['Pedigree', ['' => 'Qualquer', '1' => 'Com pedigree', '0' => 'Sem pedigree']],
];

include __DIR__ . '/../includes/header.php';
?>

<div class="container petlove-page">
    <section class="petlove-intro" aria-labelledby="petlove-title">
        <div class="petlove-intro-copy">
            <span class="petlove-icon" aria-hidden="true"><i class="bi bi-heart"></i></span>
            <h1 id="petlove-title">Pet Love</h1>
            <p>Encontre um par compatível para o seu pet.</p>
            <?php if ($pets || $filtros): ?>
                <a href="<?php echo $urlCadastro; ?>" class="btn petlove-action">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> <?php echo $rotuloCadastro; ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="petlove-intro-photo" aria-hidden="true"></div>
    </section>

    <aside class="petlove-note" aria-label="Criação responsável">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <p>Consulte um veterinário antes do cruzamento. <a href="#etica">Veja as orientações</a>.</p>
    </aside>

    <div class="petlove-layout">
        <div class="petlove-results-heading">
            <h2 id="petlove-results-title"><?php echo number_format($total, 0, ',', '.'); ?> <?php echo $total === 1 ? 'pet disponível' : 'pets disponíveis'; ?></h2>
            <?php if ($resultado['paginas'] > 1): ?>
                <span class="small text-muted">Página <?php echo $resultado['pagina']; ?> de <?php echo $resultado['paginas']; ?></span>
            <?php endif; ?>
        </div>

        <aside class="petlove-filter-panel" aria-label="Filtros da vitrine">
            <details id="petlove-filter-details">
                <summary>
                    <i class="bi bi-sliders" aria-hidden="true"></i> Filtros
                    <?php if ($filtros): ?>
                        <span class="petlove-filter-count" aria-label="<?php echo count($filtros); ?> filtros ativos"><?php echo count($filtros); ?></span>
                    <?php endif; ?>
                    <i class="bi bi-chevron-down petlove-filter-chevron" aria-hidden="true"></i>
                </summary>
                <form method="GET" action="<?php echo BASE_URL; ?>/petlove" id="formFiltros">
                    <?php foreach ($camposSelecao as $campo => [$rotulo, $opcoes]): ?>
                        <div>
                            <label for="petlove-<?php echo $campo; ?>"><?php echo $rotulo; ?></label>
                            <select name="<?php echo $campo; ?>" id="petlove-<?php echo $campo; ?>" class="form-select">
                                <?php foreach ($opcoes as $valor => $texto): ?>
                                    <option value="<?php echo $valor; ?>" <?php echo ($filtros[$campo] ?? '') === (string)$valor ? 'selected' : ''; ?>><?php echo $texto; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                    <div>
                        <label for="petlove-raca">Raça</label>
                        <input type="text" name="raca" id="petlove-raca" class="form-control"
                               placeholder="Ex.: Labrador" value="<?php echo sanitize($filtros['raca'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="petlove-cidade">Cidade</label>
                        <input type="text" name="cidade" id="petlove-cidade" class="form-control"
                               placeholder="Ex.: Porto Velho" value="<?php echo sanitize($filtros['cidade'] ?? ''); ?>">
                    </div>
                    <?php foreach (['estado', 'objetivo'] as $campo): ?>
                        <?php if (isset($filtros[$campo])): ?>
                            <input type="hidden" name="<?php echo $campo; ?>" value="<?php echo sanitize($filtros[$campo]); ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <button type="submit" class="btn petlove-action">Aplicar filtros</button>
                    <?php if ($filtros): ?>
                        <a href="<?php echo BASE_URL; ?>/petlove" class="btn petlove-secondary">Limpar filtros</a>
                    <?php endif; ?>
                </form>
            </details>
        </aside>

        <section class="petlove-results" aria-labelledby="petlove-results-title">
            <?php if (!$pets): ?>
                <div class="petlove-empty">
                    <span class="petlove-icon" aria-hidden="true"><i class="bi <?php echo $filtros ? 'bi-search' : 'bi-heart'; ?>"></i></span>
                    <?php if ($filtros): ?>
                        <h3>Nenhum pet corresponde aos filtros</h3>
                        <p>Ajuste a busca ou consulte todos os pets disponíveis.</p>
                        <a href="<?php echo BASE_URL; ?>/petlove" class="btn petlove-secondary">Limpar filtros</a>
                    <?php else: ?>
                        <h3>Ainda não há pets disponíveis</h3>
                        <p>Cadastre seu pet para que outros tutores possam conhecê-lo.</p>
                        <a href="<?php echo $urlCadastro; ?>" class="btn petlove-action"><?php echo $rotuloCadastro; ?></a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="petlove-vitrine">
                    <?php foreach ($pets as $pet): ?>
                        <?php
                        $nome = sanitize($pet['nome']);
                        $local = implode(', ', array_filter([$pet['cidade'], $pet['estado']]));
                        ?>
                        <article class="petlove-vitrine-card">
                            <div class="petlove-vitrine-image">
                                <?php if ($pet['foto_principal']): ?>
                                    <img src="<?php echo BASE_URL; ?>/uploads/petlove/<?php echo rawurlencode($pet['foto_principal']); ?>"
                                         alt="<?php echo $nome; ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="petlove-no-photo"><i class="bi bi-camera" aria-hidden="true"></i> Sem foto</span>
                                <?php endif; ?>
                                <span class="petlove-sex"><?php echo $pet['sexo'] === 'macho' ? 'Macho' : 'Fêmea'; ?></span>
                            </div>
                            <div class="petlove-card-info">
                                <h3><?php echo $nome; ?></h3>
                                <p><?php echo sanitize($pet['raca']); ?> · <?php echo sanitize(PetLove::labelPorte($pet['porte'])); ?></p>
                                <p><?php echo sanitize(PetLove::labelIdade((int)$pet['idade_meses'])); ?></p>
                                <?php if ($local): ?>
                                    <p><i class="bi bi-geo-alt" aria-hidden="true"></i> <?php echo sanitize($local); ?></p>
                                <?php endif; ?>
                                <?php if ($pet['tem_pedigree'] || $pet['vacinado']): ?>
                                    <div class="petlove-card-tags">
                                        <?php if ($pet['tem_pedigree']): ?><span>Pedigree</span><?php endif; ?>
                                        <?php if ($pet['vacinado']): ?><span class="petlove-card-health">Vacinado</span><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <a href="<?php echo BASE_URL; ?>/petlove/<?php echo (int)$pet['id']; ?>"
                                   class="btn petlove-secondary" aria-label="Ver perfil de <?php echo $nome; ?>">
                                    Ver perfil <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($resultado['paginas'] > 1): ?>
                    <nav class="mt-4" aria-label="Paginação dos pets">
                        <ul class="pagination justify-content-center flex-wrap">
                            <?php for ($p = 1; $p <= $resultado['paginas']; $p++): ?>
                                <li class="page-item <?php echo $p === $resultado['pagina'] ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo htmlspecialchars(http_build_query($filtros + ['pagina' => $p]), ENT_QUOTES, 'UTF-8'); ?>"
                                       <?php if ($p === $resultado['pagina']): ?>aria-current="page"<?php endif; ?>><?php echo $p; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>

    <section class="petlove-guidance" id="etica" aria-labelledby="petlove-guidance-title">
        <h2 id="petlove-guidance-title">Criação responsável</h2>
        <div class="petlove-guidance-grid">
            <article>
                <span class="petlove-icon" aria-hidden="true"><i class="bi bi-clipboard2-pulse"></i></span>
                <h3>Cuide da saúde do pet</h3>
                <p>Verifique se as vacinas e a vermifugação estão em dia antes do cruzamento.</p>
            </article>
            <article>
                <span class="petlove-icon" aria-hidden="true"><i class="bi bi-heart-pulse"></i></span>
                <h3>Consulte um veterinário</h3>
                <p>Procure orientação veterinária antes e após o cruzamento.</p>
            </article>
            <article>
                <span class="petlove-icon" aria-hidden="true"><i class="bi bi-flag"></i></span>
                <h3>Denuncie irregularidades</h3>
                <p>Se suspeitar de maus-tratos ou de um criadouro irregular, use a opção de denúncia.</p>
            </article>
        </div>
    </section>
</div>

<script>
(function () {
    const filtros = document.getElementById('petlove-filter-details');
    const desktop = window.matchMedia('(min-width: 992px)');
    filtros.open = desktop.matches;
    desktop.addEventListener('change', function (event) {
        filtros.open = event.matches;
    });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
