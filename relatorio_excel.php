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

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="relatorio_saude_mais_' . date('Y-m-d') . '.xls"');
header('Cache-Control: no-store');

echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatorio <?= e(APP_NAME) ?></title>
</head>
<body>
    <h1><?= e(APP_NAME) ?> - Relatorio Operacional</h1>
    <p>Gerado em <?= e(date('d/m/Y H:i')) ?> | Periodo de consumo: <?= e($periodo) ?> dias</p>

    <table border="1">
        <tr><th>Indicador</th><th>Valor</th></tr>
        <tr><td>Medicamentos cadastrados</td><td><?= e($stats['total']) ?></td></tr>
        <tr><td>Unidades em estoque</td><td><?= e($stats['estoque_total']) ?></td></tr>
        <tr><td>Valor estimado</td><td><?= e(format_currency_br((float)$stats['valor_estoque'])) ?></td></tr>
        <tr><td>Abaixo do minimo</td><td><?= e(count($baixoEstoque)) ?></td></tr>
        <tr><td>Validade proxima</td><td><?= e(count($vencendo)) ?></td></tr>
    </table>

    <h2>Itens sensiveis</h2>
    <table border="1">
        <tr>
            <th>Tipo</th><th>Medicamento</th><th>Categoria</th><th>Estoque</th><th>Minimo</th><th>Validade</th>
        </tr>
        <?php foreach ($baixoEstoque as $medicamento): ?>
            <tr>
                <td>Baixo estoque</td>
                <td><?= e($medicamento['nome']) ?></td>
                <td><?= e($medicamento['categoria']) ?></td>
                <td><?= e($medicamento['estoque']) ?></td>
                <td><?= e($medicamento['estoque_minimo']) ?></td>
                <td><?= e(format_date_br($medicamento['validade'])) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php foreach ($vencendo as $medicamento): ?>
            <tr>
                <td>Validade proxima</td>
                <td><?= e($medicamento['nome']) ?></td>
                <td><?= e($medicamento['categoria']) ?></td>
                <td><?= e($medicamento['estoque']) ?></td>
                <td><?= e($medicamento['estoque_minimo']) ?></td>
                <td><?= e(format_date_br($medicamento['validade'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Consumo no periodo</h2>
    <table border="1">
        <tr><th>Medicamento</th><th>Saidas</th><th>Estoque atual</th><th>Estoque minimo</th></tr>
        <?php foreach ($consumo as $row): ?>
            <tr>
                <td><?= e($row['nome']) ?></td>
                <td><?= e($row['total_saida']) ?></td>
                <td><?= e($row['estoque']) ?></td>
                <td><?= e($row['estoque_minimo']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
