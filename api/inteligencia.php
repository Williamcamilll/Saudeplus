<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('alertas.view');

$limit = api_int_param('limit', 20);
$minScore = api_int_param('min_score', 0, 0, 100);
$medicamentos = load_medicamentos();
$rows = [];
$summary = [
    'criticos' => 0,
    'alta_prioridade' => 0,
    'reposicao_necessaria' => 0,
    'risco_de_falta_30_dias' => 0,
    'validade_30_dias' => 0,
];

foreach ($medicamentos as $medicamento) {
    $public = api_public_medicamento($medicamento);
    $score = (int)$public['risco']['score'];
    $inteligencia = $public['inteligencia'];
    $days = $public['dias_para_vencer'];

    if ($score < $minScore) {
        continue;
    }

    if ($score >= 80) {
        $summary['criticos']++;
    }

    if ($score >= 55) {
        $summary['alta_prioridade']++;
    }

    if ((int)$inteligencia['sugestao_reposicao'] > 0) {
        $summary['reposicao_necessaria']++;
    }

    if ($inteligencia['dias_ate_faltar'] !== null && (int)$inteligencia['dias_ate_faltar'] <= 30) {
        $summary['risco_de_falta_30_dias']++;
    }

    if ($days !== null && $days <= 30) {
        $summary['validade_30_dias']++;
    }

    $rows[] = [
        'id' => $public['id'],
        'nome' => $public['nome'],
        'categoria' => $public['categoria'],
        'estoque' => $public['estoque'],
        'estoque_minimo' => $public['estoque_minimo'],
        'validade' => $public['validade'],
        'dias_para_vencer' => $public['dias_para_vencer'],
        'controlado' => $public['controlado'],
        'inteligencia' => $public['inteligencia'],
        'risco' => $public['risco'],
    ];
}

usort($rows, static function (array $left, array $right): int {
    return [
        -(int)$left['risco']['score'],
        $left['inteligencia']['dias_ate_faltar'] ?? 9999,
        $left['dias_para_vencer'] ?? 9999,
        $left['nome'],
    ] <=> [
        -(int)$right['risco']['score'],
        $right['inteligencia']['dias_ate_faltar'] ?? 9999,
        $right['dias_para_vencer'] ?? 9999,
        $right['nome'],
    ];
});

api_response([
    'ok' => true,
    'summary' => $summary,
    'count' => min(count($rows), $limit),
    'filters' => [
        'limit' => $limit,
        'min_score' => $minScore,
    ],
    'data' => array_slice($rows, 0, $limit),
]);
