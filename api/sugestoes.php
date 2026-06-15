<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('alertas.view');

$limit = api_int_param('limit', 30);
$prioridade = trim((string)($_GET['prioridade'] ?? ''));
$suggestions = [];

foreach (load_medicamentos() as $medicamento) {
    $public = api_public_medicamento($medicamento);
    $score = (int)$public['risco']['score'];
    $priority = $public['risco']['prioridade'];
    $inteligencia = $public['inteligencia'];
    $days = $public['dias_para_vencer'];

    $base = [
        'medicamento_id' => $public['id'],
        'medicamento' => $public['nome'],
        'categoria' => $public['categoria'],
        'prioridade' => $priority,
        'score' => $score,
    ];

    if ($public['baixo_estoque'] || (int)$inteligencia['sugestao_reposicao'] > 0) {
        $suggestions[] = $base + [
            'tipo' => 'REPOSICAO',
            'titulo' => 'Repor estoque',
            'acao' => 'Solicitar reposicao de ' . (int)$inteligencia['sugestao_reposicao'] . ' unidades.',
            'motivo' => 'Estoque atual: ' . $public['estoque'] . ' | minimo: ' . $public['estoque_minimo'] . '.',
        ];
    }

    if ($days !== null && $days < 0) {
        $suggestions[] = $base + [
            'tipo' => 'VALIDADE',
            'titulo' => 'Bloquear lote vencido',
            'acao' => 'Separar o medicamento e revisar descarte conforme rotina da unidade.',
            'motivo' => 'Vencido ha ' . abs((int)$days) . ' dias.',
        ];
    } elseif ($days !== null && $days <= 90) {
        $suggestions[] = $base + [
            'tipo' => 'VALIDADE',
            'titulo' => 'Revisar validade',
            'acao' => 'Priorizar uso, troca ou reposicao antes do vencimento.',
            'motivo' => 'Vence em ' . (int)$days . ' dias.',
        ];
    }

    if ($public['controlado']) {
        $suggestions[] = $base + [
            'tipo' => 'CONTROLADO',
            'titulo' => 'Conferir medicamento controlado',
            'acao' => 'Manter acompanhamento especial de lote, saldo e armazenamento.',
            'motivo' => 'Medicamento marcado como controlado.',
        ];
    }

    if ($inteligencia['dias_ate_faltar'] !== null && (int)$inteligencia['dias_ate_faltar'] <= 30) {
        $suggestions[] = $base + [
            'tipo' => 'PREVISAO',
            'titulo' => 'Antecipar falta prevista',
            'acao' => 'Planejar compra ou transferencia antes da ruptura.',
            'motivo' => 'Falta prevista em ' . (int)$inteligencia['dias_ate_faltar'] . ' dias.',
        ];
    }
}

if ($prioridade !== '') {
    $suggestions = array_values(array_filter(
        $suggestions,
        static fn(array $item): bool => strcasecmp($item['prioridade'], $prioridade) === 0
    ));
}

usort($suggestions, static function (array $left, array $right): int {
    return [
        -(int)$left['score'],
        $left['tipo'],
        $left['medicamento'],
    ] <=> [
        -(int)$right['score'],
        $right['tipo'],
        $right['medicamento'],
    ];
});

$summary = [];
foreach ($suggestions as $suggestion) {
    $summary[$suggestion['tipo']] = ($summary[$suggestion['tipo']] ?? 0) + 1;
}

api_response([
    'ok' => true,
    'count' => min(count($suggestions), $limit),
    'total' => count($suggestions),
    'summary' => $summary,
    'filters' => [
        'limit' => $limit,
        'prioridade' => $prioridade,
    ],
    'data' => array_slice($suggestions, 0, $limit),
]);
