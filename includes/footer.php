</main> <!-- Fecha main-content do header -->
    
    <footer class="footer site-footer mt-5">
        <div class="container site-footer-grid">
            <div class="site-footer-brand">
                <a class="site-footer-logo" href="<?php echo BASE_URL; ?>/">
                    <i class="fa-solid fa-paw logo-icon" aria-hidden="true"></i> Cadê Meu Pet?
                </a>
                <p>Ajudamos pets perdidos a reencontrar suas famílias desde 2025.</p>
            </div>

            <nav aria-labelledby="footer-platform-title">
                <h2 class="site-footer-title" id="footer-platform-title">Plataforma</h2>
                <ul class="site-footer-links">
                    <li><a href="<?php echo BASE_URL; ?>/busca">Buscar pets</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/busca?tipo=perdido">Pets perdidos</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/busca?tipo=encontrado">Pets encontrados</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/petlove">Pet Love</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/novo-anuncio">Publicar anúncio</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/transparencia">Transparência</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/verificar">Verificar documento</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/doar">Fazer doação</a></li>
                </ul>
            </nav>

            <nav aria-labelledby="footer-business-title">
                <h2 class="site-footer-title" id="footer-business-title">Para empresas</h2>
                <ul class="site-footer-links">
                    <li><a href="<?php echo BASE_URL; ?>/parceiros">Diretório de parceiros</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/parceiros/inscricao">Quero ser parceiro</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/parceiros#quero-ser-parceiro">Planos e benefícios</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/parceiros#categorias">Categorias de serviço</a></li>
                </ul>
            </nav>

            <nav class="site-footer-legal" aria-labelledby="footer-legal-title">
                <h2 class="site-footer-title" id="footer-legal-title">Informações legais</h2>
                <ul class="site-footer-links">
                    <li><a href="<?php echo BASE_URL; ?>/politica-privacidade">Privacidade</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/termos-uso">Termos de uso</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/politica-cookies">Cookies</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/lgpd">LGPD</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/contato-dpo">Contato DPO</a></li>
                </ul>
            </nav>

            <section class="site-footer-contact" aria-labelledby="footer-contact-title">
                <h2 class="site-footer-title" id="footer-contact-title">Contato</h2>
                <address class="mb-0">
                    <ul class="site-footer-links">
                        <li>
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                            <a href="mailto:suporte@cademeupet.com.br">suporte@cademeupet.com.br</a>
                        </li>
                        <li>
                            <i class="bi bi-whatsapp" aria-hidden="true"></i>
                            <a href="https://wa.me/5569993882222" target="_blank" rel="noopener noreferrer"
                               aria-label="WhatsApp do suporte, (69) 99388-2222">(69) 99388-2222</a>
                        </li>
                        <li>
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            <span>Seg a sex, das 9h às 18h</span>
                        </li>
                    </ul>
                </address>
            </section>
        </div>

        <div class="site-footer-bottom">
            <div class="container">
                <small>&copy; <?php echo date('Y'); ?> Cadê Meu Pet? · Todos os direitos reservados.</small>
                <small>Desenvolvido por PageUp Sistemas</small>
            </div>
        </div>
    </footer>

    <!-- Modal Inteligente de Doação -->
    <div class="modal fade" id="donationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 bg-gradient" style="background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);">
                    <h5 class="modal-title text-white fw-bold">
                        <?php echo sanitize(DONATION_MODAL_TITLE); ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 p-lg-5">
                    <div class="row g-4 align-items-center">
                        <div class="col-lg-5 text-center text-lg-start">
                            <img src="<?php echo ASSETS_URL; ?>/img/donation-heart.svg" alt="Doação Cadê Meu Pet?" class="img-fluid mb-3" style="max-height: 160px;">
                            <p class="text-muted mb-0">
                                <?php echo sanitize(DONATION_MODAL_TEXT); ?>
                            </p>
                        </div>
                        <div class="col-lg-7">
                            <div class="card border-0 bg-light p-3 p-lg-4 shadow-sm">
                                <h6 class="text-uppercase text-muted fw-bold mb-3">Escolha um valor rápido</h6>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <?php $sugestoes = [10, 20, 50]; ?>
                                    <?php foreach ($sugestoes as $valor): ?>
                                        <a href="<?php echo BASE_URL . '/doar.php?valor=' . $valor; ?>" class="btn btn-outline-success flex-fill">
                                            R$ <?php echo number_format($valor, 2, ',', '.'); ?>
                                        </a>
                                    <?php endforeach; ?>
                                    <a href="<?php echo BASE_URL; ?>/doar.php" class="btn btn-outline-success flex-fill">
                                        Outro valor
                                    </a>
                                </div>
                                <div class="alert alert-success d-flex align-items-center gap-2 mb-0" role="alert">
                                    <i class="bi bi-shield-check fs-4 text-success"></i>
                                    <div>
                                        Pagamento 100% seguro via nossos parceiros e ajuda a manter a plataforma gratuita.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 justify-content-between flex-column flex-lg-row gap-2">
                    <div class="d-flex gap-2 order-2 order-lg-1">
                        <button type="button" class="btn btn-outline-secondary" data-action="maybe-later">
                            Talvez depois
                        </button>
                        <button type="button" class="btn btn-outline-danger" data-action="never-show">
                            Não mostrar novamente
                        </button>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/doar.php" class="btn btn-success btn-lg order-1 order-lg-2" data-action="donate-now">
                        <i class="bi bi-heart-fill me-2"></i> Doar agora
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Banner de Consentimento de Cookies (LGPD) -->
    <div id="cookie-banner"
         class="cookie-banner position-fixed bottom-0 start-0 end-0 bg-dark text-white shadow-lg"
         role="region" aria-label="Preferências de cookies" hidden>
        <div class="container py-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <p class="mb-0 small">
                        <i class="fa-solid fa-cookie-bite text-warning me-2"></i>
                        Utilizamos cookies essenciais para o funcionamento do site e, com seu consentimento,
                        cookies de preferência para melhorar sua experiência.
                        Leia nossa <a href="<?php echo BASE_URL; ?>/politica-cookies" class="text-warning">Política de Cookies</a>
                        e nossa <a href="<?php echo BASE_URL; ?>/politica-privacidade" class="text-warning">Política de Privacidade</a>.
                    </p>
                </div>
                <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                    <button type="button" id="btn-cookie-recusar" class="btn btn-outline-light btn-sm">
                        Somente essenciais
                    </button>
                    <button type="button" id="btn-cookie-aceitar" class="btn btn-warning btn-sm fw-semibold text-dark">
                        <i class="fa-solid fa-check me-1"></i>Aceitar todos
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo ASSETS_URL; ?>/js/vendors/bootstrap.bundle.min.js"></script>
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
    <?php if (!empty($includeMapAssets)): ?>
        <script src="<?php echo ASSETS_URL; ?>/vendors/leaflet/leaflet.js"></script>
        <script src="<?php echo ASSETS_URL; ?>/js/map.js"></script>
        <?php if (!empty($includeMapCluster)): ?>
            <script src="<?php echo ASSETS_URL; ?>/vendors/leaflet.markercluster/leaflet.markercluster.js"></script>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (isLoggedIn()): ?>
    <script>
    (function () {
        var badge = document.getElementById('navMensagensBadge');
        if (!badge) return;
        var apiUrl = <?php echo json_encode(rtrim((string)BASE_URL, '/') . '/api/conversa-nao-lidas.php'); ?>;
        function atualizar() {
            fetch(apiUrl).then(function (r) { return r.json(); }).then(function (data) {
                if (!data.ok) return;
                if (data.total > 0) {
                    badge.textContent = data.total;
                    badge.classList.remove('d-none');
                } else {
                    badge.classList.add('d-none');
                }
            }).catch(function () {});
        }
        setInterval(atualizar, 30000);
    })();
    </script>
    <?php endif; ?>
    <script>
    (function () {
        var banner = document.getElementById('cookie-banner');
        if (!banner) return;
        try {
            banner.hidden = Boolean(localStorage.getItem('cookie_consent'));
        } catch {
            banner.hidden = false;
        }

        function salvarConsentimento(preferencia) {
            try {
                localStorage.setItem('cookie_consent', preferencia);
            } catch {
                // O visitante pode fechar o aviso mesmo quando o armazenamento está bloqueado.
            }
            banner.hidden = true;
        }

        document.getElementById('btn-cookie-aceitar').addEventListener('click', function () {
            salvarConsentimento('all');
        });
        document.getElementById('btn-cookie-recusar').addEventListener('click', function () {
            salvarConsentimento('essential');
        });
    })();
    </script>
</body>
</html>