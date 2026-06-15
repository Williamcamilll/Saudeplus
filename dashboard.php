<?php
require_once __DIR__ . '/inc/functions.php';

require_login();

$user = current_user();
$canManage = user_can_manage_medicamentos($user);
$canManageUsers = user_can_manage_users($user);
$canViewMovements = user_can('movimentacoes.view', $user);
$canViewPatients = user_can('pacientes.view', $user);
$canViewReports = user_can('relatorios.view', $user);
$canViewAlerts = user_can('alertas.view', $user);
$canViewIntegrations = user_can('integracoes.view', $user);
$canViewCentral = user_can('central.view', $user);
$flash = flash_get();
$medicamentos = load_medicamentos();
sync_alertas($medicamentos);
$stats = dashboard_stats($medicamentos);

$vencendo = array_values(array_filter(
    $medicamentos,
    static fn(array $medicamento): bool => is_expiring_soon($medicamento['validade'])
));
$baixoEstoque = array_values(array_filter(
    $medicamentos,
    static fn(array $medicamento): bool => is_low_stock($medicamento)
));

sort_medicamentos($vencendo);
sort_medicamentos($baixoEstoque);

$vencendo = array_slice($vencendo, 0, 5);
$baixoEstoque = array_slice($baixoEstoque, 0, 5);
$movimentacoesRecentes = $canViewMovements ? load_movimentacoes(null, 6) : [];
$consumoResumo = $canViewMovements ? load_consumption_summary(30, 5) : [];
$platformStats = dashboard_platform_stats();
$totalSaidas30 = array_sum(array_map(static fn(array $row): int => (int)$row['total_saida'], $consumoResumo));
$previsaoReposicao = [];
$reposicaoTotalSugerida = 0;

foreach ($medicamentos as $medicamento) {
    $inteligencia = estoque_inteligencia($medicamento);
    $reposicaoTotalSugerida += (int)$inteligencia['sugestao_reposicao'];

    if ((int)$inteligencia['sugestao_reposicao'] > 0 || $inteligencia['dias_ate_faltar'] !== null) {
        $previsaoReposicao[] = [
            'medicamento' => $medicamento,
            'inteligencia' => $inteligencia,
        ];
    }
}

usort($previsaoReposicao, static function (array $left, array $right): int {
    $leftMed = $left['medicamento'];
    $rightMed = $right['medicamento'];
    $leftIntel = $left['inteligencia'];
    $rightIntel = $right['inteligencia'];
    $leftDays = $leftIntel['dias_ate_faltar'] ?? 9999;
    $rightDays = $rightIntel['dias_ate_faltar'] ?? 9999;
    $leftLow = is_low_stock($leftMed) ? 0 : 1;
    $rightLow = is_low_stock($rightMed) ? 0 : 1;

    return [$leftLow, $leftDays, -(int)$leftIntel['sugestao_reposicao']]
        <=> [$rightLow, $rightDays, -(int)$rightIntel['sugestao_reposicao']];
});

$previsaoReposicao = array_slice($previsaoReposicao, 0, 5);
$operationalIntelligence = dashboard_operational_intelligence_for_user(
    $medicamentos,
    $platformStats,
    $reposicaoTotalSugerida,
    $user
);
$dashboardUpdatedAt = date('d/m/Y \a\s H:i');

$categoriaResumo = [];
$validadeResumo = [
    'Vencidos' => 0,
    '0-30 dias' => 0,
    '31-60 dias' => 0,
    '61-90 dias' => 0,
    'Regular' => 0,
];

foreach ($medicamentos as $medicamento) {
    $categoria = $medicamento['categoria'] ?: 'Sem categoria';
    $categoriaResumo[$categoria] = ($categoriaResumo[$categoria] ?? 0) + (int)$medicamento['estoque'];

    $dias = days_until($medicamento['validade']);
    if ($dias === null || $dias > 90) {
        $validadeResumo['Regular']++;
    } elseif ($dias < 0) {
        $validadeResumo['Vencidos']++;
    } elseif ($dias <= 30) {
        $validadeResumo['0-30 dias']++;
    } elseif ($dias <= 60) {
        $validadeResumo['31-60 dias']++;
    } else {
        $validadeResumo['61-90 dias']++;
    }
}

arsort($categoriaResumo);
$categoriaResumo = array_slice($categoriaResumo, 0, 5, true);
$maxCategoria = max(1, ...array_values($categoriaResumo ?: [1]));
$maxValidade = max(1, ...array_values($validadeResumo));
?>
<?php $page_title = 'Painel | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Central operacional'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap dashboard-page">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="hero-card dashboard-hero">
            <div>
                <span class="hero-pill">Visao operacional</span>
                <h1>Controle seguro da farmacia em tempo real</h1>
                <p class="hero-lead">
                    Estoque, validade e prioridades apresentados conforme as permissoes do seu perfil,
                    com dados atualizados diretamente no banco central.
                </p>
                <div class="quick-actions">
                    <?php if ($canManage): ?>
                        <a class="btn btn-light" href="medicamento_novo.php"><i class="fa-solid fa-plus" aria-hidden="true"></i> Cadastrar medicamento</a>
                    <?php endif; ?>
                    <a class="btn btn-outline-light" href="medicamentos.php"><i class="fa-solid fa-list" aria-hidden="true"></i> Ver estoque</a>
                    <?php if ($canViewMovements): ?>
                        <a class="btn btn-outline-light" href="movimentacoes.php"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Entrada/Saida</a>
                    <?php endif; ?>
                    <?php if ($canViewPatients): ?>
                        <a class="btn btn-outline-light" href="pacientes.php"><i class="fa-solid fa-hospital-user" aria-hidden="true"></i> Pacientes</a>
                    <?php endif; ?>
                    <?php if ($canViewIntegrations): ?>
                        <a class="btn btn-outline-light" href="integracoes.php"><i class="fa-solid fa-plug-circle-bolt" aria-hidden="true"></i> Integracoes</a>
                    <?php endif; ?>
                    <?php if ($canManageUsers): ?>
                        <a class="btn btn-outline-light" href="usuarios.php"><i class="fa-solid fa-user-gear" aria-hidden="true"></i> Administrar usuarios</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dashboard-hero-side">
                <div class="dashboard-command-panel">
                    <span class="section-eyebrow">Status da operacao</span>
                    <strong><?= e($operationalIntelligence['status']) ?></strong>
                    <p><?= e($operationalIntelligence['summary']) ?> Atualizado em <?= e($dashboardUpdatedAt) ?>.</p>
                    <div class="dashboard-status-row">
                        <span><i class="fa-solid fa-database" aria-hidden="true"></i> Banco conectado</span>
                        <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Acesso protegido</span>
                        <span><i class="fa-solid fa-code-branch" aria-hidden="true"></i> Schema <?= e($platformStats['schema_version']) ?></span>
                    </div>
                </div>

                <div class="hero-summary">
                    <div class="summary-item">
                        <span><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Saldo disponivel</span>
                        <strong><?= e($stats['estoque_total']) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i> Patrimonio em estoque</span>
                        <strong><?= e(format_currency_br((float)$stats['valor_estoque'])) ?></strong>
                    </div>
                    <div class="summary-item">
                        <span><i class="fa-solid fa-list-check" aria-hidden="true"></i> Prioridades abertas</span>
                        <strong><?= e($operationalIntelligence['open_priorities']) ?></strong>
                    </div>
                </div>
            </div>
        </section>

        <section class="dashboard-insight-strip" aria-label="Resumo operacional">
            <article class="insight-card">
                <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i>
                <div>
                    <span>Dispensacoes e saidas em 30 dias</span>
                    <strong><?= e($totalSaidas30) ?> unidades</strong>
                </div>
            </article>
            <article class="insight-card">
                <i class="fa-solid fa-truck-medical" aria-hidden="true"></i>
                <div>
                    <span>Necessidade projetada de reposicao</span>
                    <strong><?= e($reposicaoTotalSugerida) ?> unidades</strong>
                </div>
            </article>
            <?php if ($canViewMovements): ?>
                <article class="insight-card">
                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                    <div>
                        <span>Ultima atualizacao operacional</span>
                        <strong><?= empty($movimentacoesRecentes) ? 'Sem historico' : e(format_datetime_br($movimentacoesRecentes[0]['created_at'])) ?></strong>
                    </div>
                </article>
            <?php else: ?>
                <article class="insight-card">
                    <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                    <div>
                        <span>Perfil de acesso</span>
                        <strong><?= e($user['role'] ?? 'Usuario') ?></strong>
                    </div>
                </article>
            <?php endif; ?>
        </section>

        <section class="decision-center" aria-labelledby="decision-center-title">
            <article class="decision-score-card is-<?= e($operationalIntelligence['status_class']) ?>">
                <div
                    class="decision-score"
                    style="--operational-score: <?= e($operationalIntelligence['score']) ?>"
                    aria-label="Indice operacional de <?= e($operationalIntelligence['score']) ?> por cento"
                >
                    <div>
                        <strong><?= e($operationalIntelligence['score']) ?></strong>
                        <span>/100</span>
                    </div>
                </div>
                <div class="decision-score-copy">
                    <span class="section-eyebrow">Indice operacional</span>
                    <h2 id="decision-center-title"><?= e($operationalIntelligence['status']) ?></h2>
                    <p>
                        <?= $canViewCentral
                            ? 'Calculado com estoque minimo, validade, disponibilidade, erros da API e integracoes.'
                            : 'Calculado com estoque minimo, validade e disponibilidade dos medicamentos.' ?>
                    </p>
                </div>
                <div class="decision-score-facts">
                    <span><strong><?= e($operationalIntelligence['out_of_stock']) ?></strong> sem saldo</span>
                    <span><strong><?= e($operationalIntelligence['expiring_30_days']) ?></strong> vencem em 30 dias</span>
                    <?php if ($canViewCentral): ?>
                        <span><strong><?= e(number_format((float)$operationalIntelligence['api_error_rate'], 1, ',', '.')) ?>%</strong> erros API</span>
                    <?php else: ?>
                        <span><strong><?= e($operationalIntelligence['low_stock']) ?></strong> abaixo do minimo</span>
                    <?php endif; ?>
                </div>
            </article>

            <article class="decision-priorities">
                <div class="decision-priorities__header">
                    <div>
                        <span class="section-eyebrow">Proximas acoes</span>
                        <h2>Prioridades inteligentes</h2>
                    </div>
                    <?php if ($canViewAlerts): ?>
                        <a class="btn btn-secondary btn-small" href="alertas.php">
                            <i class="fa-solid fa-bell" aria-hidden="true"></i> Monitoramento
                        </a>
                    <?php endif; ?>
                </div>

                <div class="priority-list">
                    <?php foreach ($operationalIntelligence['priorities'] as $priority): ?>
                        <a class="priority-item is-<?= e($priority['level']) ?>" href="<?= e($priority['href']) ?>">
                            <span class="priority-item__icon">
                                <i class="fa-solid <?= e($priority['icon']) ?>" aria-hidden="true"></i>
                            </span>
                            <span class="priority-item__copy">
                                <strong><?= e($priority['title']) ?></strong>
                                <small><?= e($priority['description']) ?></small>
                            </span>
                            <span class="priority-item__action">
                                <?= e($priority['action']) ?>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>

        <?php if ($canViewPatients || $canViewIntegrations || $canViewCentral): ?>
        <section class="dashboard-platform">
            <div class="dashboard-section-heading">
                <div>
                    <span class="section-eyebrow">Rede de dados</span>
                    <h2>Assistencia, integracoes e API</h2>
                    <p>Indicadores consolidados dos modulos conectados ao banco central da unidade.</p>
                </div>
                <div class="dashboard-section-actions">
                    <?php if ($canViewCentral): ?>
                        <a class="btn btn-secondary btn-small" href="central.php"><i class="fa-solid fa-database" aria-hidden="true"></i> Ver central</a>
                    <?php endif; ?>
                    <?php if ($canViewReports): ?>
                        <a class="btn btn-secondary btn-small" href="relatorios.php"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Relatorios</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dashboard-platform-grid">
                <?php if ($canViewPatients): ?>
                <a class="platform-card platform-card-patient" href="pacientes.php">
                    <span class="platform-card__icon"><i class="fa-solid fa-hospital-user" aria-hidden="true"></i></span>
                    <span class="platform-card__content">
                        <small>Pacientes ativos</small>
                        <strong><?= e($platformStats['pacientes_ativos']) ?></strong>
                        <span><?= e($platformStats['pacientes_total']) ?> cadastrados no banco</span>
                    </span>
                    <i class="fa-solid fa-arrow-right platform-card__arrow" aria-hidden="true"></i>
                </a>

                <a class="platform-card platform-card-care" href="pacientes.php">
                    <span class="platform-card__icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
                    <span class="platform-card__content">
                        <small>Acompanhamentos ativos</small>
                        <strong><?= e($platformStats['acompanhamentos_ativos']) ?></strong>
                        <span><?= e($platformStats['acompanhamentos_total']) ?> vinculos registrados</span>
                    </span>
                    <i class="fa-solid fa-arrow-right platform-card__arrow" aria-hidden="true"></i>
                </a>
                <?php endif; ?>

                <?php if ($canViewIntegrations): ?>
                <a class="platform-card platform-card-integration" href="integracoes.php">
                    <span class="platform-card__icon"><i class="fa-solid fa-plug-circle-check" aria-hidden="true"></i></span>
                    <span class="platform-card__content">
                        <small>Integracoes ativas</small>
                        <strong><?= e($platformStats['integracoes_ativas']) ?>/<?= e($platformStats['integracoes_total']) ?></strong>
                        <span><?= e($platformStats['integracoes_planejadas']) ?> canais preparados</span>
                    </span>
                    <i class="fa-solid fa-arrow-right platform-card__arrow" aria-hidden="true"></i>
                </a>
                <?php endif; ?>

                <?php if ($canViewCentral): ?>
                <a class="platform-card platform-card-api" href="central.php">
                    <span class="platform-card__icon"><i class="fa-solid fa-code" aria-hidden="true"></i></span>
                    <span class="platform-card__content">
                        <small>API nas ultimas 24h</small>
                        <strong><?= e($platformStats['api_requisicoes_24h']) ?></strong>
                        <span><?= e($platformStats['api_erros_24h']) ?> respostas com erro</span>
                    </span>
                    <i class="fa-solid fa-arrow-right platform-card__arrow" aria-hidden="true"></i>
                </a>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="kpi-grid dashboard-kpis">
            <article class="stat-card kpi-card kpi-card-primary">
                <div class="kpi-icon"><i class="fa-solid fa-capsules" aria-hidden="true"></i></div>
                <span>Catalogo ativo</span>
                <strong><?= e($stats['total']) ?></strong>
                <small>medicamentos cadastrados</small>
            </article>
            <article class="stat-card kpi-card kpi-card-success">
                <div class="kpi-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></div>
                <span>Itens disponiveis</span>
                <strong><?= e($stats['ativos']) ?></strong>
                <small>liberados para operacao</small>
            </article>
            <article class="stat-card kpi-card kpi-card-warning">
                <div class="kpi-icon"><i class="fa-solid fa-arrow-trend-down" aria-hidden="true"></i></div>
                <span>Reposicao imediata</span>
                <strong><?= e($stats['baixo_estoque']) ?></strong>
                <small>abaixo do nivel configurado</small>
            </article>
            <article class="stat-card kpi-card kpi-card-warning">
                <div class="kpi-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></div>
                <span>Validade monitorada</span>
                <strong><?= e($stats['vencendo']) ?></strong>
                <small>vencem em ate 90 dias</small>
            </article>
            <article class="stat-card kpi-card kpi-card-info">
                <div class="kpi-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></div>
                <span>Controle especial</span>
                <strong><?= e($stats['controlados']) ?></strong>
                <small>exigem rastreabilidade adicional</small>
            </article>
        </section>

        <section class="section-grid dashboard-panels">
            <article class="card dashboard-panel panel-warning">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Reposicao</span>
                        <h2>Itens abaixo do estoque minimo</h2>
                    </div>
                    <a class="btn btn-secondary" href="medicamentos.php?risco=baixo_estoque">Ver no estoque</a>
                </div>

                <?php if (empty($baixoEstoque)): ?>
                    <div class="empty-state">
                        <strong>Nenhum item abaixo do estoque minimo.</strong>
                        <p>Os medicamentos filtrados estao acima do limite configurado.</p>
                    </div>
                <?php else: ?>
                    <div class="list-stack">
                        <?php foreach ($baixoEstoque as $medicamento): ?>
                            <a class="list-row" href="medicamento.php?id=<?= e($medicamento['id']) ?>">
                                <div>
                                    <strong><?= e($medicamento['nome']) ?></strong>
                                    <span><?= e($medicamento['categoria']) ?> | <?= e($medicamento['dosagem']) ?></span>
                                </div>
                                <div class="list-row-meta">
                                    <span><?= e($medicamento['estoque']) ?> unidades | minimo <?= e($medicamento['estoque_minimo']) ?></span>
                                    <span class="badge badge-warning">Reposicao</span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>

            <article class="card dashboard-panel panel-info">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Validade</span>
                        <h2>Medicamentos com validade proxima</h2>
                    </div>
                    <a class="btn btn-secondary" href="medicamentos.php?risco=vencendo">Abrir lista</a>
                </div>

                <?php if (empty($vencendo)): ?>
                    <div class="empty-state">
                        <strong>Nenhum medicamento vence nos proximos 90 dias.</strong>
                        <p>Nenhum item filtrado vence dentro do periodo de alerta.</p>
                    </div>
                <?php else: ?>
                    <div class="list-stack">
                        <?php foreach ($vencendo as $medicamento): ?>
                            <?php $days = days_until($medicamento['validade']); ?>
                            <a class="list-row" href="medicamento.php?id=<?= e($medicamento['id']) ?>">
                                <div>
                                    <strong><?= e($medicamento['nome']) ?></strong>
                                    <span>Validade: <?= e(format_date_br($medicamento['validade'])) ?></span>
                                </div>
                                <div class="list-row-meta">
                                    <span><?= $days !== null ? e($days . ' dias') : '--' ?></span>
                                    <span class="badge badge-warning">Validade</span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </section>

        <section class="dashboard-ops-grid">
            <article class="card dashboard-panel panel-forecast">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Previsao operacional</span>
                        <h2>Risco de ruptura e compra sugerida</h2>
                    </div>
                    <a class="btn btn-secondary" href="medicamentos.php">Abrir estoque</a>
                </div>

                <?php if (empty($previsaoReposicao)): ?>
                    <div class="empty-state">
                        <strong>Nenhuma sugestao de reposicao no momento.</strong>
                        <p>As previsoes serao atualizadas conforme novas saidas forem registradas.</p>
                    </div>
                <?php else: ?>
                    <div class="forecast-list">
                        <?php foreach ($previsaoReposicao as $row): ?>
                            <?php
                                $medicamento = $row['medicamento'];
                                $inteligencia = $row['inteligencia'];
                                $dias = $inteligencia['dias_ate_faltar'];
                            ?>
                            <a class="forecast-row" href="medicamento.php?id=<?= e($medicamento['id']) ?>">
                                <div>
                                    <strong><?= e($medicamento['nome']) ?></strong>
                                    <span>
                                        <?= $dias === null ? 'Sem consumo suficiente' : e('Falta prevista em ' . $dias . ' dias') ?>
                                    </span>
                                </div>
                                <div class="forecast-row__meta">
                                    <span><?= e($inteligencia['sugestao_reposicao']) ?> un.</span>
                                    <small>repor</small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>

            <?php if ($canViewMovements): ?>
            <article class="card dashboard-panel panel-movement">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Movimentacao</span>
                        <h2>Ultimas entradas e saidas</h2>
                    </div>
                    <a class="btn btn-secondary" href="movimentacoes.php">Ver historico</a>
                </div>

                <?php if (empty($movimentacoesRecentes)): ?>
                    <div class="empty-state">
                        <strong>Nenhuma movimentacao registrada.</strong>
                        <p>Registre entradas e saidas para alimentar o historico do painel.</p>
                    </div>
                <?php else: ?>
                    <div class="movement-list">
                        <?php foreach ($movimentacoesRecentes as $movimentacao): ?>
                            <a class="movement-row" href="medicamento.php?id=<?= e($movimentacao['medicamento_id']) ?>">
                                <span class="movement-row__type <?= $movimentacao['tipo'] === 'SAIDA' ? 'is-out' : 'is-in' ?>">
                                    <i class="fa-solid <?= $movimentacao['tipo'] === 'SAIDA' ? 'fa-arrow-up-right-from-square' : 'fa-arrow-down' ?>" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <strong><?= e($movimentacao['medicamento']) ?></strong>
                                    <span><?= e(format_datetime_br($movimentacao['created_at'])) ?> | <?= e($movimentacao['usuario']) ?></span>
                                </div>
                                <small><?= e($movimentacao['tipo']) ?> <?= e(abs((int)$movimentacao['quantidade'])) ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
            <?php endif; ?>
        </section>

        <section class="dashboard-chart-grid">
            <article class="card dashboard-chart-card">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Distribuicao</span>
                        <h2>Estoque por categoria</h2>
                    </div>
                    <a class="btn btn-secondary btn-small" href="medicamentos.php">Ver itens</a>
                </div>

                <div class="bar-list">
                    <?php foreach ($categoriaResumo as $categoria => $total): ?>
                        <?php $percent = max(6, min(100, ((int)$total / $maxCategoria) * 100)); ?>
                        <div class="bar-row">
                            <div class="bar-row__label">
                                <strong><?= e($categoria) ?></strong>
                                <span><?= e($total) ?> un.</span>
                            </div>
                            <div class="bar-track"><span style="width: <?= e(number_format($percent, 2, '.', '')) ?>%"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <?php if ($canViewMovements): ?>
            <article class="card dashboard-chart-card">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Consumo</span>
                        <h2>Saidas por medicamento</h2>
                    </div>
                    <a class="btn btn-secondary btn-small" href="movimentacoes.php">Detalhar</a>
                </div>

                <?php if (empty($consumoResumo)): ?>
                    <div class="empty-state">
                        <strong>Sem saidas nos ultimos 30 dias.</strong>
                        <p>As barras aparecerao quando houver consumo registrado.</p>
                    </div>
                <?php else: ?>
                    <?php $maxConsumo = max(1, ...array_map(static fn(array $row): int => (int)$row['total_saida'], $consumoResumo)); ?>
                    <div class="bar-list">
                        <?php foreach ($consumoResumo as $row): ?>
                            <?php $percent = max(6, min(100, ((int)$row['total_saida'] / $maxConsumo) * 100)); ?>
                            <div class="bar-row bar-row-consumption">
                                <div class="bar-row__label">
                                    <strong><?= e($row['nome']) ?></strong>
                                    <span><?= e($row['total_saida']) ?> un.</span>
                                </div>
                                <div class="bar-track"><span style="width: <?= e(number_format($percent, 2, '.', '')) ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
            <?php endif; ?>

            <article class="card dashboard-chart-card dashboard-chart-wide">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Validade</span>
                        <h2>Mapa de vencimentos</h2>
                    </div>
                    <a class="btn btn-secondary btn-small" href="medicamentos.php?risco=vencendo">Acompanhar</a>
                </div>

                <div class="expiry-bars">
                    <?php foreach ($validadeResumo as $label => $total): ?>
                        <?php $height = max(10, min(100, ((int)$total / $maxValidade) * 100)); ?>
                        <div class="expiry-bar">
                            <div class="expiry-bar__column"><span style="height: <?= e(number_format($height, 2, '.', '')) ?>%"></span></div>
                            <strong><?= e($total) ?></strong>
                            <small><?= e($label) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
