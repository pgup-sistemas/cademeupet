<?php
require_once __DIR__ . '/../config.php';

$pageTitle = 'Parceiros | Cadê Meu Pet?';
$metaOgTitle = 'Parceiros Cadê Meu Pet?';
$metaOgDescription = 'Encontre serviços pet confiáveis e ajude a manter o Cadê Meu Pet? sustentável.';
$metaOgUrl = BASE_URL . '/parceiros';

$perfilModel = new ParceiroPerfil();

$cidadeFiltro = isset($_GET['cidade']) ? trim((string)$_GET['cidade']) : null;
$categoriaFiltro = isset($_GET['categoria']) ? trim((string)$_GET['categoria']) : null;

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$porPagina = 12;

$perfis = [];
$totalPerfis = 0;
try {
    $totalPerfis = $perfilModel->countPublic($cidadeFiltro, $categoriaFiltro);
    $perfis = $perfilModel->listPublic($cidadeFiltro, $categoriaFiltro, $porPagina, ($pagina - 1) * $porPagina);
} catch (Throwable $e) {
    error_log('[Parceiros] listPublic: ' . $e->getMessage());
    $perfis = [];
}
$totalPaginas = (int)ceil($totalPerfis / $porPagina);

$categorias = [
    [
        'key' => 'petshop',
        'title' => 'Pet Shops',
        'icon' => 'bi-bag-heart',
        'desc' => 'Rações, acessórios, banho e tosa com qualidade.',
    ],
    [
        'key' => 'clinica',
        'title' => 'Clínicas Veterinárias',
        'icon' => 'bi-heart-pulse',
        'desc' => 'Consultas, vacinas e emergências com profissionais.',
    ],
    [
        'key' => 'hotel',
        'title' => 'Hotéis e Creches',
        'icon' => 'bi-house-heart',
        'desc' => 'Hospedagem e rotina segura quando você precisar.',
    ],
    [
        'key' => 'adestrador',
        'title' => 'Adestradores',
        'icon' => 'bi-stars',
        'desc' => 'Educação e comportamento para uma vida melhor.',
    ],
];

// Seção de primeiro nível do menu principal (irmã do Início) — sem breadcrumb, igual à Home.
include __DIR__ . '/../includes/header.php';
?>

<section class="partners-hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h1 class="display-5 fw-bold mb-3">Serviços pet na sua região</h1>
                <p class="lead mb-4">
                    Encontre pet shops, clínicas veterinárias, hotéis e adestradores perto de você.
                </p>

                <div class="partners-quick-actions d-flex flex-wrap gap-2">
                    <a href="#lista" class="btn btn-light btn-lg">
                        <i class="bi bi-search me-2" aria-hidden="true"></i>
                        Buscar serviços
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" id="categorias">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="h3 fw-bold mb-2">Categorias</h2>
            <p class="text-muted mb-0">Escolha o tipo de serviço que você precisa.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($categorias as $cat): ?>
                <div class="col-md-6 col-lg-3">
                    <a class="partner-category-card" href="<?php echo BASE_URL; ?>/parceiros?<?php
                        echo sanitize(http_build_query(['categoria' => $cat['key'], 'cidade' => $cidadeFiltro])); ?>#lista">
                        <div class="partner-category-photo partner-category-photo--<?php echo sanitize($cat['key']); ?>" aria-hidden="true"></div>
                        <div class="partner-category-copy">
                            <h3 class="h5 fw-bold mb-2"><?php echo sanitize($cat['title']); ?></h3>
                            <p class="text-muted mb-0"><?php echo sanitize($cat['desc']); ?></p>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
$filtroAtivo = ($cidadeFiltro !== null && $cidadeFiltro !== '') || ($categoriaFiltro !== null && $categoriaFiltro !== '');

// Labels legíveis para a categoria selecionada
$categoriaLabels = [
    'petshop'    => 'Pet Shop',
    'clinica'    => 'Clínica Veterinária',
    'hotel'      => 'Hotel / Creche',
    'adestrador' => 'Adestrador',
    'outro'      => 'Outro',
];
$categoriaIcones = [
    'petshop'    => 'bi-bag-heart',
    'clinica'    => 'bi-heart-pulse',
    'hotel'      => 'bi-house-heart',
    'adestrador' => 'bi-stars',
    'outro'      => 'bi-shop',
];
?>
<section class="partners-directory py-5" id="lista">
    <div class="container">
        <div class="mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Diretório</h2>
                <?php if ($filtroAtivo): ?>
                    <p class="text-muted mb-0">
                        Mostrando resultados para
                        <?php if ($categoriaFiltro !== null && $categoriaFiltro !== ''): ?>
                            <strong><?php echo sanitize($categoriaLabels[$categoriaFiltro] ?? $categoriaFiltro); ?></strong>
                        <?php endif; ?>
                        <?php if ($cidadeFiltro !== null && $cidadeFiltro !== ''): ?>
                            em <strong><?php echo sanitize($cidadeFiltro); ?></strong>
                        <?php endif; ?>
                        &mdash; <a href="<?php echo BASE_URL; ?>/parceiros#lista" class="small">Limpar filtros</a>
                    </p>
                <?php else: ?>
                    <p class="text-muted mb-0"><?php echo $totalPerfis > 0 ? $totalPerfis . ($totalPerfis === 1 ? ' parceiro cadastrado.' : ' parceiros cadastrados.') : 'Seja o primeiro parceiro na sua região!'; ?></p>
                <?php endif; ?>
            </div>
            <form method="GET" action="<?php echo BASE_URL; ?>/parceiros#lista" class="partners-filters mt-3" aria-label="Filtrar parceiros">
                <div>
                    <label class="form-label" for="parceiros-cidade">Cidade</label>
                    <input type="text" id="parceiros-cidade" class="form-control" name="cidade" placeholder="Ex.: Porto Velho"
                               value="<?php echo sanitize((string)($cidadeFiltro ?? '')); ?>">
                </div>
                <div>
                    <label class="form-label" for="parceiros-categoria">Categoria</label>
                    <select id="parceiros-categoria" class="form-select" name="categoria">
                            <option value="">Todas as categorias</option>
                            <option value="petshop"    <?php echo $categoriaFiltro === 'petshop'    ? 'selected' : ''; ?>>Pet Shop</option>
                            <option value="clinica"    <?php echo $categoriaFiltro === 'clinica'    ? 'selected' : ''; ?>>Clínica</option>
                            <option value="hotel"      <?php echo $categoriaFiltro === 'hotel'      ? 'selected' : ''; ?>>Hotel/Creche</option>
                            <option value="adestrador" <?php echo $categoriaFiltro === 'adestrador' ? 'selected' : ''; ?>>Adestrador</option>
                            <option value="outro"      <?php echo $categoriaFiltro === 'outro'      ? 'selected' : ''; ?>>Outro</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>Filtrar
                </button>
            </form>
        </div>

        <div class="row g-4">
            <?php if (!empty($perfis)): ?>

                <?php foreach ($perfis as $p): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="partner-card <?php echo !empty($p['destaque']) ? 'partner-card-highlight' : ''; ?>">
                            <div class="partner-card-header">
                                <div class="partner-card-title-group">
                                    <div class="partner-card-avatar">
                                        <i class="bi <?php echo sanitize($categoriaIcones[$p['categoria']] ?? 'bi-shop'); ?>"></i>
                                    </div>
                                    <div>
                                        <div class="partner-card-title">
                                            <?php echo sanitize($p['nome_fantasia']); ?>
                                        </div>
                                        <div class="partner-card-subtitle">
                                            <?php echo sanitize($categoriaLabels[$p['categoria']] ?? $p['categoria']); ?>
                                            &bull; <?php echo sanitize($p['cidade']); ?> - <?php echo sanitize($p['estado']); ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="badge partner-badge <?php echo !empty($p['destaque']) ? 'partner-badge-highlight' : ''; ?>">
                                    <?php
                                        if (!empty($p['destaque'])):
                                    ?><i class="bi bi-star-fill"></i> Destaque<?php
                                        elseif (!empty($p['verificado'])):
                                    ?><i class="bi bi-patch-check-fill"></i> Verificado<?php
                                        else:
                                    ?><i class="bi bi-check-circle-fill"></i> Parceiro<?php
                                        endif;
                                    ?>
                                </span>
                            </div>
                            <?php if (trim((string)($p['descricao'] ?? '')) !== '' || !empty($p['telefone']) || !empty($p['whatsapp'])): ?>
                                <div class="partner-card-body">
                                    <?php if (trim((string)($p['descricao'] ?? '')) !== ''): ?>
                                        <p class="text-muted mb-2"><?php echo sanitize(truncate((string)$p['descricao'], 120)); ?></p>
                                    <?php endif; ?>
                                    <div class="partner-contact">
                                        <?php if (!empty($p['telefone'])): ?>
                                            <div class="partner-contact-item">
                                                <i class="bi bi-telephone"></i>
                                                <span><?php echo sanitize(formatPhone($p['telefone'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($p['whatsapp'])): ?>
                                            <div class="partner-contact-item">
                                                <i class="bi bi-whatsapp"></i>
                                                <span><?php echo sanitize(formatPhone($p['whatsapp'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="partner-card-footer">
                                <a class="btn partner-profile-link"
                                   href="<?php echo BASE_URL; ?>/parceiro/<?php echo sanitize($p['slug']); ?>">
                                    Ver perfil <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($totalPaginas > 1): ?>
                    <div class="col-12">
                        <?php
                        $qBase = http_build_query(array_filter([
                            'cidade'    => $cidadeFiltro ?: null,
                            'categoria' => $categoriaFiltro ?: null,
                        ]));
                        $qBase = $qBase ? '&' . $qBase : '';
                        ?>
                        <nav class="mt-2">
                            <ul class="pagination justify-content-center mb-0">
                                <li class="page-item <?php echo $pagina <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina - 1; ?><?php echo sanitize($qBase); ?>#lista">Anterior</a>
                                </li>
                                <?php for ($p = max(1, $pagina - 2); $p <= min($totalPaginas, $pagina + 2); $p++): ?>
                                    <li class="page-item <?php echo $p === $pagina ? 'active' : ''; ?>">
                                        <a class="page-link" href="?pagina=<?php echo $p; ?><?php echo sanitize($qBase); ?>#lista"><?php echo $p; ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?php echo $pagina >= $totalPaginas ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $pagina + 1; ?><?php echo sanitize($qBase); ?>#lista">Próxima</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php elseif ($filtroAtivo): ?>

                <!-- Nenhum resultado para o filtro ativo -->
                <div class="col-12">
                    <div class="partners-empty text-center">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <h3 class="h5 fw-bold mb-2">Nenhum parceiro encontrado</h3>
                        <p class="text-muted mb-4">
                            Não há parceiros cadastrados para
                            <?php if ($categoriaFiltro): ?>
                                a categoria <strong><?php echo sanitize($categoriaLabels[$categoriaFiltro] ?? $categoriaFiltro); ?></strong>
                            <?php endif; ?>
                            <?php if ($cidadeFiltro): ?>
                                em <strong><?php echo sanitize($cidadeFiltro); ?></strong>
                            <?php endif; ?>
                            ainda.
                        </p>
                        <div class="d-flex justify-content-center gap-2 flex-wrap">
                            <a href="<?php echo BASE_URL; ?>/parceiros#lista" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Ver todos os parceiros
                            </a>
                            <a href="<?php echo BASE_URL; ?>/parceiros/inscricao" class="btn btn-primary">
                                <i class="bi bi-briefcase me-1"></i>Seja o primeiro aqui
                            </a>
                        </div>
                    </div>
                </div>

            <?php else: ?>

                <div class="col-12">
                    <div class="partners-empty text-center">
                        <i class="bi bi-shop" aria-hidden="true"></i>
                        <h3 class="h5 fw-bold mb-2">Ainda não há parceiros no diretório</h3>
                        <p class="text-muted mb-0">Tem um negócio pet? <a href="<?php echo BASE_URL; ?>/parceiros/inscricao">Solicite seu cadastro</a>.</p>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</section>

<section class="partners-cta py-5" id="quero-ser-parceiro">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h2 class="h3 fw-bold mb-2">Sua empresa quer aparecer aqui?</h2>
                <p class="mb-0">
                    Cadastre um perfil empresarial e divulgue seus serviços.
                    Você apoia a plataforma e ajuda tutores a encontrarem serviços confiáveis.
                </p>
            </div>
            <div class="col-lg-5">
                <div class="partners-hero-card">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="partners-hero-icon">
                            <i class="bi bi-rocket-takeoff"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Plano Parceiro</div>
                            <div class="text-muted">Divulgue seus serviços para tutores da região.</div>
                        </div>
                    </div>
                    <ul class="partners-hero-list">
                        <li><i class="bi bi-check2-circle"></i> Perfil com contatos e localização</li>
                        <li><i class="bi bi-check2-circle"></i> Destaque por cidade e categoria</li>
                        <li><i class="bi bi-check2-circle"></i> Selo de verificação (curadoria)</li>
                    </ul>
                    <a href="<?php echo BASE_URL; ?>/parceiros/inscricao" class="btn btn-partners-primary w-100 btn-lg mt-3">
                        <i class="bi bi-chat-dots me-2"></i>
                        Solicitar parceria
                    </a>
                    <p class="small text-muted mt-2 mb-0">Após a aprovação, você recebe as instruções por e-mail.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
