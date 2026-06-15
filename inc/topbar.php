<?php
$user = current_user();
$eyebrow = $brand_eyebrow ?? 'Gestao farmaceutica';
$canManageUsers = user_can_manage_users($user);
$currentPage = basename((string)parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH));
$alertCount = user_can('alertas.view', $user)
    ? count(load_alertas('', false, 99)) + count(load_system_notifications(false, 99))
    : 0;
$navItems = [
    [
        'href' => 'dashboard.php',
        'label' => 'Painel',
        'icon' => 'fa-chart-line',
        'pages' => ['dashboard.php', 'index.php'],
        'permission' => 'dashboard.view',
    ],
    [
        'href' => 'medicamentos.php',
        'label' => 'Estoque',
        'icon' => 'fa-boxes-stacked',
        'pages' => ['medicamentos.php', 'medicamento.php', 'medicamento_novo.php', 'medicamento_editar.php'],
        'permission' => 'medicamentos.view',
    ],
    [
        'href' => 'pacientes.php',
        'label' => 'Pacientes',
        'icon' => 'fa-hospital-user',
        'pages' => ['pacientes.php', 'paciente.php', 'paciente_novo.php', 'paciente_editar.php'],
        'permission' => 'pacientes.view',
    ],
    [
        'href' => 'movimentacoes.php',
        'label' => 'Entrada/Saida',
        'icon' => 'fa-right-left',
        'pages' => ['movimentacoes.php'],
        'permission' => 'movimentacoes.view',
    ],
    [
        'href' => 'relatorios.php',
        'label' => 'Relatorios',
        'icon' => 'fa-chart-pie',
        'pages' => ['relatorios.php'],
        'permission' => 'relatorios.view',
    ],
    [
        'href' => 'central.php',
        'label' => 'Central',
        'icon' => 'fa-database',
        'pages' => ['central.php'],
        'permission' => 'central.view',
    ],
    [
        'href' => 'mapa.php',
        'label' => 'Mapa',
        'icon' => 'fa-map-location-dot',
        'pages' => ['mapa.php'],
        'permission' => 'mapas.view',
    ],
    [
        'href' => 'integracoes.php',
        'label' => 'Integracoes',
        'icon' => 'fa-plug-circle-bolt',
        'pages' => ['integracoes.php'],
        'permission' => 'integracoes.view',
    ],
    [
        'href' => 'alertas.php',
        'label' => 'Alertas',
        'icon' => 'fa-bell',
        'pages' => ['alertas.php'],
        'count' => $alertCount,
        'permission' => 'alertas.view',
    ],
];

if (user_can('configuracoes.view', $user)) {
    $navItems[] = [
        'href' => 'configuracoes.php',
        'label' => 'Configuracoes',
        'icon' => 'fa-sliders',
        'pages' => ['configuracoes.php'],
        'permission' => 'configuracoes.view',
    ];
}

if ($canManageUsers) {
    $navItems[] = [
        'href' => 'usuarios.php',
        'label' => 'Usuarios',
        'icon' => 'fa-users',
        'pages' => ['usuarios.php', 'usuario_novo.php', 'usuario_editar.php'],
        'permission' => 'usuarios.manage',
    ];
}

$navItems = array_values(array_filter(
    $navItems,
    static fn(array $item): bool => user_can((string)$item['permission'], $user)
));
$isActiveTopbarItem = static fn(array $item): bool => in_array($currentPage, $item['pages'], true);
?>
<body class="app-page" data-page="<?= e(pathinfo($currentPage, PATHINFO_FILENAME)) ?>" data-app-version="<?= e(APP_VERSION) ?>" data-session-timeout="<?= e((int)system_setting('sessao_timeout_minutos', '30')) ?>">
<a class="skip-link" href="#main-content">Pular para o conteudo</a>
<header class="topbar" role="banner">
    <div class="container">
        <a class="brand" href="dashboard.php" aria-label="<?= e(APP_NAME) ?> - Painel">
            <div class="brand-mark"><img src="<?= asset_path('favicon.svg') ?>" alt="" aria-hidden="true"></div>
            <div>
                <span class="brand-eyebrow"><?= e($eyebrow) ?></span>
                <strong><?= APP_NAME ?></strong>
            </div>
        </a>

        <button class="sidebar-collapse" type="button" data-sidebar-collapse aria-label="Recolher menu" title="Recolher menu">
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        <div class="topbar-mobile-actions">
            <button class="topbar-search" type="button" data-global-search-trigger aria-label="Buscar no sistema" title="Buscar no sistema">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </button>
            <button class="topbar-toggle" type="button" aria-controls="sidebar-panel" aria-expanded="false" aria-label="Abrir menu">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
        </div>

        <div id="sidebar-panel" class="sidebar-panel">
            <div class="sidebar-status" aria-label="Status do sistema" data-system-status>
                <span class="sidebar-status__dot" aria-hidden="true"></span>
                <span>Sistema conectado</span>
                <small>Banco central ativo</small>
            </div>

            <div class="sidebar-tools">
                <button class="sidebar-tool" type="button" data-global-search-trigger>
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <span>Buscar no sistema</span>
                    <kbd>Ctrl K</kbd>
                </button>
            </div>

            <nav id="topbar-nav" class="topbar-nav" role="navigation" aria-label="Menu principal">
                <span class="sidebar-section-label">Navegacao</span>
                <ul>
                    <?php foreach ($navItems as $item): ?>
                        <?php $isActive = $isActiveTopbarItem($item); ?>
                        <li>
                            <a class="btn btn-ghost topbar-link<?= $isActive ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>" title="<?= e($item['label']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                                <span class="topbar-link__icon">
                                    <i class="fa-solid <?= e($item['icon']) ?>" aria-hidden="true"></i>
                                </span>
                                <span><?= e($item['label']) ?></span>
                                <?php if (!empty($item['count'])): ?><b class="topbar-count"><?= e($item['count']) ?></b><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="sidebar-footer">
                <?php if ($user): ?>
                    <div class="user-chip" title="<?= e($user['name']) ?> - <?= e($user['role'] ?? 'Usuario') ?>">
                        <span class="user-chip__avatar" aria-hidden="true">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                        <span class="user-chip__identity">
                            <span class="user-chip__name"><?= e($user['name']) ?></span>
                            <span class="user-chip__role"><?= e($user['role'] ?? 'Usuario') ?></span>
                        </span>
                    </div>
                <?php endif; ?>

                <div class="sidebar-actions">
                    <button class="btn btn-ghost topbar-link install-app" type="button" data-install-app hidden>
                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                        <span>Instalar</span>
                    </button>
                    <button class="btn btn-ghost topbar-link theme-toggle" type="button" data-theme-toggle title="Alternar tema">
                        <i class="fa-solid fa-moon" aria-hidden="true"></i>
                        <span>Tema escuro</span>
                    </button>
                    <?php if ($user): ?>
                        <a class="btn btn-ghost topbar-link topbar-link-exit" href="logout.php">
                            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                            <span>Sair</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</header>
<button class="sidebar-backdrop" type="button" data-sidebar-backdrop aria-label="Fechar menu" tabindex="-1"></button>
