<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('integracoes.view');

header('Content-Type: application/json; charset=utf-8');

$registro = preg_replace('/\D+/', '', (string)($_GET['registro'] ?? ''));

if ($registro === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Informe o registro ANVISA.']);
    exit;
}

$stmt = db()->prepare(
    "SELECT
        m.nome,
        COALESCE(c.nome, 'Medicamento Geral') AS categoria,
        m.principio_ativo,
        m.dosagem,
        m.apresentacao,
        m.fabricante,
        m.descricao
    FROM medicamentos m
    LEFT JOIN categorias c ON c.id = m.categoria_id
    WHERE REPLACE(REPLACE(REPLACE(m.registro_anvisa, '.', ''), '-', ''), '/', '') = ?
    LIMIT 1"
);
$stmt->execute([$registro]);
$row = $stmt->fetch();

if (is_array($row)) {
    echo json_encode(['ok' => true, 'source' => 'Banco local', 'data' => $row]);
    exit;
}

echo json_encode([
    'ok' => false,
    'message' => 'Registro nao encontrado na base local. Confirme o numero no portal oficial da ANVISA.',
    'official_lookup_url' => 'https://consultas.anvisa.gov.br/#/medicamentos/',
]);
