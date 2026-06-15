<?php $year = date('Y'); ?>
<footer class="page-footer">
    <div class="container page-footer__inner">
        <div class="footer-left">
            <small>&copy; <?= $year ?> <?= e(APP_NAME) ?> - Gestao farmaceutica e assistencial</small>
        </div>

        <div class="footer-right">
            <?php if (defined('APP_VERSION')): ?>
                <small>Versao <?= e(APP_VERSION) ?></small>
            <?php endif; ?>
            <small><a href="sobre.php">Sobre</a></small>
            <small><a href="termos_uso.php">Termos</a></small>
            <small><a href="politica_privacidade.php">Privacidade</a></small>
        </div>
    </div>
</footer>

<?php if (current_user()): ?>
    <?php
    $footerPage = $currentPage ?? basename((string)parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH));
    $mobileActive = static fn(array $pages): string => in_array($footerPage, $pages, true) ? ' is-active' : '';
    ?>
    <nav class="mobile-dock" aria-label="Navegacao mobile">
        <a class="mobile-dock__item<?= $mobileActive(['dashboard.php', 'index.php']) ?>" href="dashboard.php">
            <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
            <span>Painel</span>
        </a>
        <a class="mobile-dock__item<?= $mobileActive(['medicamentos.php', 'medicamento.php', 'medicamento_novo.php', 'medicamento_editar.php']) ?>" href="medicamentos.php">
            <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
            <span>Estoque</span>
        </a>
        <button class="mobile-dock__item mobile-dock__search" type="button" data-global-search-trigger aria-label="Buscar no sistema">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <span>Buscar</span>
        </button>
        <?php if (user_can('pacientes.view')): ?>
            <a class="mobile-dock__item<?= $mobileActive(['pacientes.php', 'paciente.php', 'paciente_novo.php', 'paciente_editar.php']) ?>" href="pacientes.php">
                <i class="fa-solid fa-hospital-user" aria-hidden="true"></i>
                <span>Pacientes</span>
            </a>
        <?php else: ?>
            <a class="mobile-dock__item<?= $mobileActive(['sobre.php']) ?>" href="sobre.php">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>Sobre</span>
            </a>
        <?php endif; ?>
        <button class="mobile-dock__item" type="button" data-mobile-menu aria-label="Abrir mais opcoes">
            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
            <span>Mais</span>
            <?php if (!empty($alertCount)): ?><b><?= e($alertCount) ?></b><?php endif; ?>
        </button>
    </nav>

    <dialog class="global-search" data-global-search aria-labelledby="global-search-title">
        <div class="global-search__header">
            <div>
                <span class="section-eyebrow">Busca unificada</span>
                <h2 id="global-search-title">Encontrar no sistema</h2>
            </div>
            <button class="icon-button" type="button" data-global-search-close aria-label="Fechar busca" title="Fechar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <label class="global-search__field">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" data-global-search-input placeholder="Medicamento, lote, paciente, CPF ou CNS" autocomplete="off">
            <span data-global-search-spinner hidden><i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i></span>
        </label>
        <div class="global-search__body" data-global-search-results>
            <div class="global-search__empty">
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                <strong>Digite para pesquisar em toda a base</strong>
                <span>Medicamentos e pacientes aparecem juntos, com acesso direto ao cadastro.</span>
            </div>
        </div>
    </dialog>

    <div class="connection-status" data-connection-status role="status" aria-live="polite" hidden></div>
    <button class="scroll-top" type="button" data-scroll-top aria-label="Voltar ao topo" title="Voltar ao topo">
        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </button>
<?php endif; ?>
</body>
</html>
