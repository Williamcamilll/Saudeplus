<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
$user = api_require_login();
$canViewPatients = user_can('pacientes.view', $user);
$canViewMovements = user_can('movimentacoes.view', $user);
$canViewAlerts = user_can('alertas.view', $user);

$medicamentos = load_medicamentos();
sync_alertas($medicamentos);
$platform = dashboard_platform_stats();
$reposicaoTotal = 0;

foreach ($medicamentos as $medicamento) {
    $reposicaoTotal += (int)estoque_inteligencia($medicamento)['sugestao_reposicao'];
}

$intelligence = dashboard_operational_intelligence_for_user(
    $medicamentos,
    $platform,
    $reposicaoTotal,
    $user
);
$alerts = $canViewAlerts ? load_alertas('', false, 5) : [];
$shortcuts = [
    ['label' => 'Painel', 'icon' => 'chart-line', 'url' => api_app_url('dashboard.php')],
    ['label' => 'Estoque', 'icon' => 'boxes-stacked', 'url' => api_app_url('medicamentos.php')],
];

if ($canViewPatients) {
    $shortcuts[] = ['label' => 'Pacientes', 'icon' => 'hospital-user', 'url' => api_app_url('pacientes.php')];
}

if ($canViewMovements) {
    $shortcuts[] = ['label' => 'Movimentar', 'icon' => 'right-left', 'url' => api_app_url('movimentacoes.php')];
}

if ($canViewAlerts) {
    $shortcuts[] = ['label' => 'Alertas', 'icon' => 'bell', 'url' => api_app_url('alertas.php')];
}

api_response([
    'ok' => true,
    'data' => [
        'user' => [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'role' => $user['role'],
        ],
        'operation' => $intelligence,
        'summary' => [
            'stock_units' => array_sum(array_map(
                static fn(array $item): int => (int)$item['estoque'],
                $medicamentos
            )),
            'medicines' => count($medicamentos),
            'active_patients' => $canViewPatients ? $platform['pacientes_ativos'] : null,
            'active_alerts' => $canViewAlerts ? count(load_alertas('', false, 300)) : null,
            'api_requests_24h' => $platform['api_requisicoes_24h'],
        ],
        'alerts' => $alerts,
        'recent_movements' => $canViewMovements ? load_movimentacoes(null, 5) : [],
        'shortcuts' => $shortcuts,
    ],
]);
