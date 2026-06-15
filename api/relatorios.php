<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('relatorios.view');

$periodo = api_int_param('periodo', 30, 7, 365);
$medicamentos = load_medicamentos();
sync_alertas($medicamentos);

$stats = dashboard_stats($medicamentos);
$baixoEstoque = array_values(array_filter($medicamentos, static fn(array $item): bool => is_low_stock($item)));
$vencendo = array_values(array_filter($medicamentos, static fn(array $item): bool => is_expiring_soon($item['validade'])));
$controlados = array_values(array_filter($medicamentos, static fn(array $item): bool => (bool)$item['controlado']));
$emFalta = array_values(array_filter($medicamentos, static fn(array $item): bool => $item['status'] === 'EM FALTA'));

sort_medicamentos($baixoEstoque);
sort_medicamentos($vencendo);
sort_medicamentos($controlados);
sort_medicamentos($emFalta);

$consumoResumo = load_consumption_summary($periodo, 10);
$totalSaidas = array_sum(array_map(static fn(array $row): int => (int)$row['total_saida'], $consumoResumo));
$reposicaoTotalSugerida = 0;
$previsaoReposicao = [];

foreach ($medicamentos as $medicamento) {
    $inteligencia = estoque_inteligencia($medicamento);
    $sugestao = (int)$inteligencia['sugestao_reposicao'];
    $reposicaoTotalSugerida += $sugestao;

    if ($sugestao <= 0 && $inteligencia['dias_ate_faltar'] === null) {
        continue;
    }

    $previsaoReposicao[] = [
        'id' => (int)$medicamento['id'],
        'nome' => $medicamento['nome'],
        'estoque' => (int)$medicamento['estoque'],
        'estoque_minimo' => (int)$medicamento['estoque_minimo'],
        'media_diaria' => (float)$inteligencia['media_diaria'],
        'dias_ate_faltar' => $inteligencia['dias_ate_faltar'],
        'sugestao_reposicao' => $sugestao,
        'status' => $inteligencia['status'],
    ];
}

usort($previsaoReposicao, static function (array $left, array $right): int {
    return [
        $left['dias_ate_faltar'] ?? 9999,
        -$left['sugestao_reposicao'],
        $left['nome'],
    ] <=> [
        $right['dias_ate_faltar'] ?? 9999,
        -$right['sugestao_reposicao'],
        $right['nome'],
    ];
});

api_response([
    'ok' => true,
    'periodo_dias' => $periodo,
    'data' => [
        'resumo' => [
            'medicamentos_cadastrados' => (int)$stats['total'],
            'medicamentos_ativos' => (int)$stats['ativos'],
            'estoque_total' => (int)$stats['estoque_total'],
            'valor_estoque' => (float)$stats['valor_estoque'],
            'baixo_estoque' => count($baixoEstoque),
            'validade_proxima' => count($vencendo),
            'controlados' => count($controlados),
            'em_falta' => count($emFalta),
            'saidas_periodo' => $totalSaidas,
            'reposicao_sugerida_total' => $reposicaoTotalSugerida,
        ],
        'baixo_estoque' => array_map('api_public_medicamento', array_slice($baixoEstoque, 0, 20)),
        'validade_proxima' => array_map('api_public_medicamento', array_slice($vencendo, 0, 20)),
        'controlados' => array_map('api_public_medicamento', array_slice($controlados, 0, 20)),
        'consumo_periodo' => $consumoResumo,
        'previsao_reposicao' => array_slice($previsaoReposicao, 0, 20),
        'ultimas_movimentacoes' => load_movimentacoes(null, 20),
        'graficos' => report_chart_data($periodo),
    ],
]);
