<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
api_require_login();

$fornecedores = load_fornecedores();

api_response([
    'ok' => true,
    'count' => count($fornecedores),
    'data' => array_map(static fn(array $fornecedor): array => [
        'id' => (int)$fornecedor['id'],
        'nome' => $fornecedor['nome'],
        'cnpj' => $fornecedor['cnpj'],
        'contato' => $fornecedor['contato'],
        'telefone' => $fornecedor['telefone'],
        'email' => $fornecedor['email'],
        'cidade' => $fornecedor['cidade'],
        'uf' => $fornecedor['uf'],
        'ativo' => (bool)$fornecedor['ativo'],
        'created_at' => $fornecedor['created_at'],
    ], $fornecedores),
]);
