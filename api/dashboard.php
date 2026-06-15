<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
$user = api_require_login();
$canViewPatients = user_can('pacientes.view', $user);
$canViewMovements = user_can('movimentacoes.view', $user);
$canViewCentral = user_can('central.view', $user);

$medicamentos = load_medicamentos();
sync_alertas($medicamentos);

$stats = dashboard_stats($medicamentos);
$platformStats = dashboard_platform_stats();
$baixoEstoque = array_values(array_filter($medicamentos, static fn(array $item): bool => is_low_stock($item)));
$vencendo = array_values(array_filter($medicamentos, static fn(array $item): bool => is_expiring_soon($item['validade'])));

sort_medicamentos($baixoEstoque);
sort_medicamentos($vencendo);

$previsao = [];
$reposicaoTotalSugerida = 0;
foreach ($medicamentos as $medicamento) {
    $inteligencia = estoque_inteligencia($medicamento);
    $reposicaoTotalSugerida += (int)$inteligencia['sugestao_reposicao'];

    if ((int)$inteligencia['sugestao_reposicao'] <= 0 && $inteligencia['dias_ate_faltar'] === null) {
        continue;
    }

    $previsao[] = [
        'id' => (int)$medicamento['id'],
        'nome' => $medicamento['nome'],
        'estoque' => (int)$medicamento['estoque'],
        'estoque_minimo' => (int)$medicamento['estoque_minimo'],
        'dias_ate_faltar' => $inteligencia['dias_ate_faltar'],
        'sugestao_reposicao' => (int)$inteligencia['sugestao_reposicao'],
        'status' => $inteligencia['status'],
    ];
}

usort($previsao, static function (array $left, array $right): int {
    return [($left['dias_ate_faltar'] ?? 9999), -$left['sugestao_reposicao']]
        <=> [($right['dias_ate_faltar'] ?? 9999), -$right['sugestao_reposicao']];
});

api_response([
    'ok' => true,
    'data' => [
        'stats' => $stats,
        'plataforma' => $canViewCentral ? $platformStats : [
            'schema_version' => $platformStats['schema_version'],
        ],
        'inteligencia_operacional' => dashboard_operational_intelligence_for_user(
            $medicamentos,
            $platformStats,
            $reposicaoTotalSugerida,
            $user
        ),
        'baixo_estoque' => array_map('api_public_medicamento', array_slice($baixoEstoque, 0, 5)),
        'validade_proxima' => array_map('api_public_medicamento', array_slice($vencendo, 0, 5)),
        'previsao_reposicao' => array_slice($previsao, 0, 5),
        'assistencia' => $canViewPatients ? [
            'pacientes_ativos' => $platformStats['pacientes_ativos'],
            'acompanhamentos_ativos' => $platformStats['acompanhamentos_ativos'],
        ] : null,
        'consumo_30_dias' => $canViewMovements ? load_consumption_summary(30, 5) : [],
        'ultimas_movimentacoes' => $canViewMovements ? load_movimentacoes(null, 6) : [],
    ],
]);
