<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('relatorios.view');

$periodo = max(7, min(365, (int)($_GET['periodo'] ?? 30)));
$medicamentos = load_medicamentos();
$stats = dashboard_stats($medicamentos);
$baixoEstoque = array_values(array_filter($medicamentos, static fn(array $item): bool => is_low_stock($item)));
$vencendo = array_values(array_filter($medicamentos, static fn(array $item): bool => is_expiring_soon($item['validade'])));
$consumo = load_consumption_summary($periodo, 20);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatorio PDF | <?= e(APP_NAME) ?></title>
    <style>
        body { margin: 0; padding: 28px; color: #172536; font: 13px Arial, sans-serif; }
        header { display: flex; justify-content: space-between; gap: 20px; padding-bottom: 16px; border-bottom: 3px solid #1f5f8b; }
        h1, h2 { margin: 0; }
        h1 { font-size: 22px; }
        h2 { margin-top: 24px; font-size: 16px; }
        p { margin: 5px 0; color: #526173; }
        .metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 18px; }
        .metric { padding: 10px; border: 1px solid #ccd8e2; }
        .metric span, .metric strong { display: block; }
        .metric span { color: #64748b; font-size: 10px; text-transform: uppercase; }
        .metric strong { margin-top: 4px; font-size: 18px; }
        table { width: 100%; margin-top: 10px; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid #d4dee6; text-align: left; }
        th { background: #edf4f8; font-size: 10px; text-transform: uppercase; }
        .actions { margin-bottom: 18px; }
        button { padding: 9px 13px; border: 0; background: #1f5f8b; color: white; cursor: pointer; }
        @media print { .actions { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Imprimir ou salvar como PDF</button></div>
    <header>
        <div>
            <h1><?= e(APP_NAME) ?></h1>
            <p>Relatorio operacional de estoque e consumo</p>
        </div>
        <div>
            <p>Gerado em <?= e(date('d/m/Y H:i')) ?></p>
            <p>Periodo: <?= e($periodo) ?> dias</p>
        </div>
    </header>

    <section class="metrics">
        <div class="metric"><span>Medicamentos</span><strong><?= e($stats['total']) ?></strong></div>
        <div class="metric"><span>Unidades</span><strong><?= e($stats['estoque_total']) ?></strong></div>
        <div class="metric"><span>Valor estimado</span><strong><?= e(format_currency_br((float)$stats['valor_estoque'])) ?></strong></div>
        <div class="metric"><span>Alertas</span><strong><?= e(count($baixoEstoque) + count($vencendo)) ?></strong></div>
    </section>

    <h2>Itens sensiveis</h2>
    <table>
        <thead><tr><th>Tipo</th><th>Medicamento</th><th>Categoria</th><th>Estoque</th><th>Minimo</th><th>Validade</th></tr></thead>
        <tbody>
            <?php foreach ($baixoEstoque as $medicamento): ?>
                <tr><td>Baixo estoque</td><td><?= e($medicamento['nome']) ?></td><td><?= e($medicamento['categoria']) ?></td><td><?= e($medicamento['estoque']) ?></td><td><?= e($medicamento['estoque_minimo']) ?></td><td><?= e(format_date_br($medicamento['validade'])) ?></td></tr>
            <?php endforeach; ?>
            <?php foreach ($vencendo as $medicamento): ?>
                <tr><td>Validade proxima</td><td><?= e($medicamento['nome']) ?></td><td><?= e($medicamento['categoria']) ?></td><td><?= e($medicamento['estoque']) ?></td><td><?= e($medicamento['estoque_minimo']) ?></td><td><?= e(format_date_br($medicamento['validade'])) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Consumo no periodo</h2>
    <table>
        <thead><tr><th>Medicamento</th><th>Saidas</th><th>Estoque atual</th><th>Estoque minimo</th></tr></thead>
        <tbody>
            <?php foreach ($consumo as $row): ?>
                <tr><td><?= e($row['nome']) ?></td><td><?= e($row['total_saida']) ?></td><td><?= e($row['estoque']) ?></td><td><?= e($row['estoque_minimo']) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
