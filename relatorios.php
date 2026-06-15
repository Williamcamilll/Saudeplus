<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('relatorios.view');

$periodOptions = [
    7 => '7 dias',
    30 => '30 dias',
    60 => '60 dias',
    90 => '90 dias',
];
$periodo = (int)($_GET['periodo'] ?? 30);

if (!array_key_exists($periodo, $periodOptions)) {
    $periodo = 30;
}

$medicamentos = load_medicamentos();
sync_alertas($medicamentos);

$stats = dashboard_stats($medicamentos);
$baixoEstoque = array_values(array_filter(
    $medicamentos,
    static fn(array $medicamento): bool => is_low_stock($medicamento)
));
$vencendo = array_values(array_filter(
    $medicamentos,
    static fn(array $medicamento): bool => is_expiring_soon($medicamento['validade'])
));
$controlados = array_values(array_filter(
    $medicamentos,
    static fn(array $medicamento): bool => (bool)$medicamento['controlado']
));
$emFalta = array_values(array_filter(
    $medicamentos,
    static fn(array $medicamento): bool => $medicamento['status'] === 'EM FALTA'
));

sort_medicamentos($baixoEstoque);
sort_medicamentos($vencendo);
sort_medicamentos($controlados);
sort_medicamentos($emFalta);

$consumoResumo = load_consumption_summary($periodo, 10);
$totalSaidas = array_sum(array_map(static fn(array $row): int => (int)$row['total_saida'], $consumoResumo));
$movimentacoesRecentes = load_movimentacoes(null, 10);
$valorEstoque = (float)$stats['valor_estoque'];
$reposicaoTotalSugerida = 0;
$previsaoReposicao = [];

foreach ($medicamentos as $medicamento) {
    $inteligencia = estoque_inteligencia($medicamento);
    $sugestao = (int)$inteligencia['sugestao_reposicao'];
    $reposicaoTotalSugerida += $sugestao;

    if ($sugestao > 0 || $inteligencia['dias_ate_faltar'] !== null) {
        $previsaoReposicao[] = [
            'medicamento' => $medicamento,
            'inteligencia' => $inteligencia,
        ];
    }
}

usort($previsaoReposicao, static function (array $left, array $right): int {
    $leftIntel = $left['inteligencia'];
    $rightIntel = $right['inteligencia'];

    return [
        $leftIntel['dias_ate_faltar'] ?? 9999,
        -(int)$leftIntel['sugestao_reposicao'],
        $left['medicamento']['nome'],
    ] <=> [
        $rightIntel['dias_ate_faltar'] ?? 9999,
        -(int)$rightIntel['sugestao_reposicao'],
        $right['medicamento']['nome'],
    ];
});

$previsaoReposicao = array_slice($previsaoReposicao, 0, 8);
$maxConsumo = max(1, ...array_map(static fn(array $row): int => (int)$row['total_saida'], $consumoResumo ?: [['total_saida' => 1]]));
$generatedAt = date('d/m/Y H:i');
$totalCriticos = count($baixoEstoque) + count($vencendo) + count($emFalta);
$chartData = report_chart_data($periodo);
?>
<?php $page_title = 'Relatorios | ' . APP_NAME; ?>
<?php $page_assets = ['chartjs' => true]; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Relatorios operacionais'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap report-page">
    <div class="container report-shell">
        <section class="report-header">
            <div class="report-title-block">
                <span class="section-eyebrow">Analise gerencial</span>
                <h1>Desempenho farmaceutico e assistencial</h1>
                <p>Conferencia gerada em <?= e($generatedAt) ?> com estoque, consumo, alertas e reposicao.</p>
            </div>

            <div class="report-actions">
                <form class="report-period-form" method="get" aria-label="Periodo do relatorio">
                    <?php foreach ($periodOptions as $value => $label): ?>
                        <button class="report-period-button<?= $periodo === $value ? ' is-active' : '' ?>" type="submit" name="periodo" value="<?= e($value) ?>">
                            <?= e($label) ?>
                        </button>
                    <?php endforeach; ?>
                </form>
                <div class="report-action-buttons">
                    <a class="btn btn-secondary" href="relatorio_pdf.php?periodo=<?= e($periodo) ?>" target="_blank"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> PDF</a>
                    <a class="btn btn-secondary" href="relatorio_excel.php?periodo=<?= e($periodo) ?>"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Excel</a>
                    <button class="btn btn-secondary" type="button" data-export-table="relatorio_operacional.csv"><i class="fa-solid fa-file-export" aria-hidden="true"></i> CSV</button>
                    <a class="btn btn-primary" href="api/relatorios.php?periodo=<?= e($periodo) ?>"><i class="fa-solid fa-code" aria-hidden="true"></i> JSON</a>
                </div>
            </div>
        </section>

        <section class="report-metric-grid" aria-label="Indicadores principais">
            <article class="report-metric">
                <span>Valor em estoque</span>
                <strong><?= e(format_currency_br($valorEstoque)) ?></strong>
                <small><?= e($stats['estoque_total']) ?> unidades cadastradas</small>
            </article>
            <article class="report-metric">
                <span>Saidas no periodo</span>
                <strong><?= e($totalSaidas) ?></strong>
                <small><?= e($periodOptions[$periodo]) ?> analisados</small>
            </article>
            <article class="report-metric report-metric-warning">
                <span>Alertas criticos</span>
                <strong><?= e($totalCriticos) ?></strong>
                <small>estoque, falta e validade</small>
            </article>
            <article class="report-metric">
                <span>Reposicao sugerida</span>
                <strong><?= e($reposicaoTotalSugerida) ?></strong>
                <small>unidades estimadas</small>
            </article>
        </section>

        <section class="report-chart-section" aria-label="Graficos gerenciais">
            <article class="report-card report-chart-card report-chart-wide">
                <div class="report-card-header">
                    <div>
                        <span class="section-eyebrow">Fluxo mensal</span>
                        <h2>Entradas x saidas</h2>
                    </div>
                    <span class="report-tag">12 meses</span>
                </div>
                <div class="chart-canvas"><canvas data-report-chart="movements"></canvas></div>
            </article>

            <article class="report-card report-chart-card">
                <div class="report-card-header">
                    <div>
                        <span class="section-eyebrow">Consumo</span>
                        <h2>Medicamentos mais utilizados</h2>
                    </div>
                </div>
                <div class="chart-canvas"><canvas data-report-chart="most_used"></canvas></div>
            </article>

            <article class="report-card report-chart-card">
                <div class="report-card-header">
                    <div>
                        <span class="section-eyebrow">Patrimonio</span>
                        <h2>Valor do estoque por categoria</h2>
                    </div>
                </div>
                <div class="chart-canvas"><canvas data-report-chart="stock_value"></canvas></div>
            </article>

            <article class="report-card report-chart-card">
                <div class="report-card-header">
                    <div>
                        <span class="section-eyebrow">Descarte</span>
                        <h2>Perdas por vencimento</h2>
                    </div>
                    <span class="report-tag">Movimentos PERDA</span>
                </div>
                <div class="chart-canvas"><canvas data-report-chart="expiry_losses"></canvas></div>
            </article>

            <article class="report-card report-chart-card">
                <div class="report-card-header">
                    <div>
                        <span class="section-eyebrow">Reposicao</span>
                        <h2>Estoque critico por setor</h2>
                    </div>
                </div>
                <div class="chart-canvas"><canvas data-report-chart="critical_by_sector"></canvas></div>
            </article>
        </section>

        <section class="report-layout">
            <div class="report-main-column">
                <article class="report-card">
                    <div class="report-card-header">
                        <div>
                            <span class="section-eyebrow">Resumo executivo</span>
                            <h2>Leitura geral do estoque</h2>
                        </div>
                        <span class="report-tag">Periodo: <?= e($periodOptions[$periodo]) ?></span>
                    </div>

                    <div class="report-summary-grid">
                        <div><span>Medicamentos cadastrados</span><strong><?= e($stats['total']) ?></strong></div>
                        <div><span>Disponiveis</span><strong><?= e($stats['ativos']) ?></strong></div>
                        <div><span>Em falta</span><strong><?= e(count($emFalta)) ?></strong></div>
                        <div><span>Abaixo do minimo</span><strong><?= e(count($baixoEstoque)) ?></strong></div>
                        <div><span>Validade proxima</span><strong><?= e(count($vencendo)) ?></strong></div>
                        <div><span>Controlados</span><strong><?= e(count($controlados)) ?></strong></div>
                    </div>
                </article>

                <article class="report-card">
                    <div class="report-card-header">
                        <div>
                            <span class="section-eyebrow">Consumo</span>
                            <h2>Medicamentos mais movimentados</h2>
                        </div>
                    </div>

                    <?php if (empty($consumoResumo)): ?>
                        <div class="empty-state">
                            <strong>Nenhuma saida registrada no periodo.</strong>
                            <p>O ranking sera preenchido conforme houver movimentacoes de saida.</p>
                        </div>
                    <?php else: ?>
                        <div class="report-consumption-list">
                            <?php foreach ($consumoResumo as $row): ?>
                                <?php $percent = max(4, round(((int)$row['total_saida'] / $maxConsumo) * 100)); ?>
                                <div class="report-consumption-row">
                                    <div>
                                        <strong><?= e($row['nome']) ?></strong>
                                        <span>Estoque atual <?= e((int)$row['estoque']) ?> un. | minimo <?= e((int)$row['estoque_minimo']) ?></span>
                                    </div>
                                    <div class="report-bar" aria-hidden="true"><span style="width: <?= e($percent) ?>%"></span></div>
                                    <b><?= e((int)$row['total_saida']) ?> saidas</b>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>

                <article class="report-card">
                    <div class="report-card-header">
                        <div>
                            <span class="section-eyebrow">Base exportavel</span>
                            <h2>Conferencia de itens sensiveis</h2>
                        </div>
                        <span class="report-tag">CSV pronto</span>
                    </div>

                    <div class="table-wrap report-table-wrap">
                        <table class="table report-data-table" data-export-source>
                            <thead>
                                <tr>
                                    <th>Tipo</th>
                                    <th>Medicamento</th>
                                    <th>Categoria</th>
                                    <th>Estoque</th>
                                    <th>Minimo</th>
                                    <th>Validade</th>
                                    <th>Observacao</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($baixoEstoque as $medicamento): ?>
                                    <tr>
                                        <td data-label="Tipo">Baixo estoque</td>
                                        <td data-label="Medicamento"><?= e($medicamento['nome']) ?></td>
                                        <td data-label="Categoria"><?= e($medicamento['categoria']) ?></td>
                                        <td data-label="Estoque"><?= e($medicamento['estoque']) ?></td>
                                        <td data-label="Minimo"><?= e($medicamento['estoque_minimo']) ?></td>
                                        <td data-label="Validade"><?= e(format_date_br($medicamento['validade'])) ?></td>
                                        <td data-label="Observacao">Reposicao prioritaria</td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($vencendo as $medicamento): ?>
                                    <tr>
                                        <td data-label="Tipo">Validade proxima</td>
                                        <td data-label="Medicamento"><?= e($medicamento['nome']) ?></td>
                                        <td data-label="Categoria"><?= e($medicamento['categoria']) ?></td>
                                        <td data-label="Estoque"><?= e($medicamento['estoque']) ?></td>
                                        <td data-label="Minimo"><?= e($medicamento['estoque_minimo']) ?></td>
                                        <td data-label="Validade"><?= e(format_date_br($medicamento['validade'])) ?></td>
                                        <td data-label="Observacao">Conferir lote e dispensacao</td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($controlados as $medicamento): ?>
                                    <tr>
                                        <td data-label="Tipo">Controlado</td>
                                        <td data-label="Medicamento"><?= e($medicamento['nome']) ?></td>
                                        <td data-label="Categoria"><?= e($medicamento['categoria']) ?></td>
                                        <td data-label="Estoque"><?= e($medicamento['estoque']) ?></td>
                                        <td data-label="Minimo"><?= e($medicamento['estoque_minimo']) ?></td>
                                        <td data-label="Validade"><?= e(format_date_br($medicamento['validade'])) ?></td>
                                        <td data-label="Observacao">Manter conferencia especial</td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($baixoEstoque) && empty($vencendo) && empty($controlados)): ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <strong>Nenhum item critico para exportar.</strong>
                                                <p>Os alertas principais estao controlados.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>

            <aside class="report-side-column">
                <article class="report-card report-alert-card">
                    <div class="report-card-header">
                        <div>
                            <span class="section-eyebrow">Alertas</span>
                            <h2>Pontos de atencao</h2>
                        </div>
                    </div>
                    <div class="report-alert-list">
                        <a href="medicamentos.php?risco=baixo_estoque"><span>Abaixo do minimo</span><strong><?= e(count($baixoEstoque)) ?></strong></a>
                        <a href="medicamentos.php?risco=vencendo"><span>Validade proxima</span><strong><?= e(count($vencendo)) ?></strong></a>
                        <a href="medicamentos.php?status=EM%20FALTA"><span>Em falta</span><strong><?= e(count($emFalta)) ?></strong></a>
                        <a href="medicamentos.php?risco=controlado"><span>Controlados</span><strong><?= e(count($controlados)) ?></strong></a>
                    </div>
                </article>

                <article class="report-card">
                    <div class="report-card-header">
                        <div>
                            <span class="section-eyebrow">Compra</span>
                            <h2>Reposicao prioritaria</h2>
                        </div>
                    </div>

                    <?php if (empty($previsaoReposicao)): ?>
                        <div class="empty-state">
                            <strong>Sem previsao de falta.</strong>
                            <p>O calculo depende do historico de saidas.</p>
                        </div>
                    <?php else: ?>
                        <div class="report-compact-list">
                            <?php foreach ($previsaoReposicao as $item): ?>
                                <?php
                                $medicamento = $item['medicamento'];
                                $inteligencia = $item['inteligencia'];
                                ?>
                                <a href="medicamento.php?id=<?= e($medicamento['id']) ?>">
                                    <span>
                                        <strong><?= e($medicamento['nome']) ?></strong>
                                        <small><?= e($inteligencia['status']) ?></small>
                                    </span>
                                    <b><?= e((int)$inteligencia['sugestao_reposicao']) ?> un.</b>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>

                <article class="report-card">
                    <div class="report-card-header">
                        <div>
                            <span class="section-eyebrow">Validade</span>
                            <h2>Proximos vencimentos</h2>
                        </div>
                    </div>

                    <?php if (empty($vencendo)): ?>
                        <div class="empty-state">
                            <strong>Sem vencimento proximo.</strong>
                            <p>Nenhum item vence em ate 90 dias.</p>
                        </div>
                    <?php else: ?>
                        <div class="report-compact-list">
                            <?php foreach (array_slice($vencendo, 0, 8) as $medicamento): ?>
                                <?php $dias = days_until($medicamento['validade']); ?>
                                <a href="medicamento.php?id=<?= e($medicamento['id']) ?>">
                                    <span>
                                        <strong><?= e($medicamento['nome']) ?></strong>
                                        <small><?= e(format_date_br($medicamento['validade'])) ?></small>
                                    </span>
                                    <b><?= $dias === null ? '--' : e($dias . 'd') ?></b>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            </aside>
        </section>

        <section class="report-card">
            <div class="report-card-header">
                <div>
                    <span class="section-eyebrow">Auditoria</span>
                    <h2>Ultimas movimentacoes</h2>
                </div>
                <a class="btn btn-secondary" href="movimentacoes.php">Ver historico</a>
            </div>

            <?php if (empty($movimentacoesRecentes)): ?>
                <div class="empty-state">
                    <strong>Nenhuma movimentacao registrada.</strong>
                    <p>Entradas e saidas aparecem aqui depois do primeiro lancamento.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap report-table-wrap">
                    <table class="table report-data-table report-movement-table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Tipo</th>
                                <th>Medicamento</th>
                                <th>Quantidade</th>
                                <th>Usuario</th>
                                <th>Motivo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimentacoesRecentes as $movimentacao): ?>
                                <tr>
                                    <td data-label="Data"><?= e(format_datetime_br($movimentacao['created_at'])) ?></td>
                                    <td data-label="Tipo"><span class="badge <?= $movimentacao['tipo'] === 'ENTRADA' ? 'badge-success' : 'badge-warning' ?>"><?= e($movimentacao['tipo']) ?></span></td>
                                    <td data-label="Medicamento"><?= e($movimentacao['medicamento']) ?></td>
                                    <td data-label="Quantidade"><?= e(abs((int)$movimentacao['quantidade'])) ?> un.</td>
                                    <td data-label="Usuario"><?= e($movimentacao['usuario']) ?></td>
                                    <td data-label="Motivo"><?= e($movimentacao['motivo'] ?: 'Sem motivo informado') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<script type="application/json" id="report-chart-data"><?= json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php require __DIR__ . '/inc/footer.php'; ?>
