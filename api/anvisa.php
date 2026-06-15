<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_permission('integracoes.view');

$registro = preg_replace('/\D+/', '', (string)($_GET['registro'] ?? ''));

if ($registro === '') {
    api_error('Informe o registro ANVISA.', 422);
}

$stmt = db()->prepare(
    "SELECT
        m.id,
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
    api_response([
        'ok' => true,
        'source' => 'Banco local',
        'data' => $row,
    ]);
}

api_error('Registro nao encontrado na base local. Confirme o numero no portal oficial da ANVISA antes de cadastrar.', 404, [
    'registro' => $registro,
    'official_lookup_url' => 'https://consultas.anvisa.gov.br/#/medicamentos/',
]);
