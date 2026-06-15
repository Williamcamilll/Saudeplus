<?php
require_once __DIR__ . '/../inc/functions.php';

define('API_STARTED_AT', microtime(true));

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Vary: Accept');

const API_VERSION = '2.3.0';

function api_request_id(): string
{
    static $requestId = null;

    if ($requestId === null) {
        $requestId = bin2hex(random_bytes(8));
    }

    return $requestId;
}

function api_meta(): array
{
    return [
        'api' => APP_NAME,
        'version' => API_VERSION,
        'app_version' => defined('APP_VERSION') ? APP_VERSION : null,
        'request_id' => api_request_id(),
        'generated_at' => date(DATE_ATOM),
        'response_time_ms' => round((microtime(true) - API_STARTED_AT) * 1000, 2),
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        'endpoint' => $_SERVER['SCRIPT_NAME'] ?? null,
    ];
}

function api_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Request-ID: ' . api_request_id());
    header('X-API-Version: ' . API_VERSION);
    header('Server-Timing: app;dur=' . round((microtime(true) - API_STARTED_AT) * 1000, 2));

    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    if (($_GET['pretty'] ?? '1') !== '0') {
        $flags |= JSON_PRETTY_PRINT;
    }

    if (!isset($payload['meta'])) {
        $payload['meta'] = api_meta();
    }

    record_api_audit(api_request_id(), $status);

    echo json_encode($payload, $flags);
    exit;
}

function api_error(string $message, int $status = 400, array $extra = []): void
{
    api_response(['ok' => false, 'error' => ['message' => $message, 'status' => $status]] + $extra, $status);
}

set_exception_handler(static function (Throwable $exception): void {
    if ($exception instanceof PDOException) {
        api_error('Falha ao acessar o banco de dados. Verifique o servico MariaDB do Windows.', 503);
    }

    api_error('Erro interno da API.', 500);
});

function api_database_status(): array
{
    try {
        $stmt = db()->query('SELECT DATABASE() AS database_name, VERSION() AS version');
        $row = $stmt->fetch();

        return [
            'name' => (string)($row['database_name'] ?? DB_NAME),
            'connected' => true,
            'version' => (string)($row['version'] ?? ''),
        ];
    } catch (Throwable $exception) {
        return [
            'name' => DB_NAME,
            'connected' => false,
            'message' => 'MySQL indisponivel no momento.',
        ];
    }
}

function api_base_url(): string
{
    $forwardedProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $forwardedProto === 'https';
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api'));
    $script = implode('/', array_map(
        static fn(string $part): string => $part === '' ? '' : rawurlencode(urldecode($part)),
        explode('/', $script)
    ));

    return rtrim($scheme . '://' . $host . $script, '/');
}

function api_app_url(string $path = ''): string
{
    $apiUrl = api_base_url();
    $appUrl = preg_replace('#/api$#', '', $apiUrl) ?: $apiUrl;

    return rtrim($appUrl, '/') . '/' . ltrim($path, '/');
}

function api_wants_html(): bool
{
    if (($_GET['format'] ?? '') === 'json') {
        return false;
    }

    return stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false;
}

function api_endpoint_catalog(): array
{
    $baseUrl = api_base_url();

    return [
        [
            'method' => 'GET',
            'path' => '/api/index.php',
            'url' => $baseUrl . '/index.php',
            'group' => 'Documentacao',
            'title' => 'Central da API',
            'description' => 'Pagina visual e indice JSON da API.',
            'params' => ['format=json', 'pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/catalog.php',
            'url' => $baseUrl . '/catalog.php',
            'group' => 'Documentacao',
            'title' => 'Catalogo tecnico',
            'description' => 'Lista estruturada de endpoints, filtros e exemplos.',
            'params' => ['pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/health.php',
            'url' => $baseUrl . '/health.php',
            'group' => 'Operacao',
            'title' => 'Saude da API',
            'description' => 'Verifica sessao, banco conectado e contagem das tabelas.',
            'params' => [],
        ],
        [
            'method' => 'GET',
            'path' => '/api/central.php',
            'url' => $baseUrl . '/central.php',
            'group' => 'Operacao',
            'title' => 'Banco central',
            'description' => 'Resumo da base central, unidade, configuracoes, tabelas e integracoes.',
            'params' => ['pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/auditoria.php',
            'url' => $baseUrl . '/auditoria.php',
            'group' => 'Operacao',
            'title' => 'Auditoria da API',
            'description' => 'Ultimos acessos aos endpoints. Somente Administrador.',
            'params' => ['limit=50'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/backup.php',
            'url' => $baseUrl . '/backup.php',
            'group' => 'Operacao',
            'title' => 'Exportacao JSON',
            'description' => 'Snapshot JSON das tabelas centrais para conferencia e integracao. Somente Administrador.',
            'params' => ['pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/dashboard.php',
            'url' => $baseUrl . '/dashboard.php',
            'group' => 'Painel',
            'title' => 'Dashboard',
            'description' => 'Indicadores consolidados, alertas, consumo e ultimas movimentacoes.',
            'params' => ['pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/mobile.php',
            'url' => $baseUrl . '/mobile.php',
            'group' => 'Painel',
            'title' => 'Resumo mobile',
            'description' => 'Payload compacto para inicio mobile, prioridades, alertas e atalhos.',
            'params' => ['pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/search.php?q=dipirona',
            'url' => $baseUrl . '/search.php?q=dipirona',
            'group' => 'Pesquisa',
            'title' => 'Busca unificada',
            'description' => 'Pesquisa medicamentos e pacientes em uma unica requisicao.',
            'params' => ['q=dipirona', 'limit=8'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/relatorios.php',
            'url' => $baseUrl . '/relatorios.php',
            'group' => 'Painel',
            'title' => 'Relatorios operacionais',
            'description' => 'Resumo por periodo com estoque, validade, consumo, reposicao e movimentacoes.',
            'params' => ['periodo=30', 'pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/inteligencia.php',
            'url' => $baseUrl . '/inteligencia.php',
            'group' => 'Inteligencia',
            'title' => 'Ranking inteligente',
            'description' => 'Score de risco, prioridade, previsao de falta e recomendacoes.',
            'params' => ['limit=10', 'min_score=30'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/alertas.php',
            'url' => $baseUrl . '/alertas.php',
            'group' => 'Inteligencia',
            'title' => 'Alertas',
            'description' => 'Alertas ativos de estoque, validade, vencidos e controlados.',
            'params' => ['tipo=ESTOQUE', 'limit=20'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/sugestoes.php',
            'url' => $baseUrl . '/sugestoes.php',
            'group' => 'Inteligencia',
            'title' => 'Sugestoes de acao',
            'description' => 'Lista pronta de acoes: repor, revisar validade, controlar lote e acompanhar consumo.',
            'params' => ['limit=20', 'prioridade=Alta'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/medicamentos.php',
            'url' => $baseUrl . '/medicamentos.php',
            'group' => 'Medicamentos',
            'title' => 'Medicamentos',
            'description' => 'Lista filtravel e paginada de medicamentos.',
            'params' => ['q=amoxicilina', 'risco=baixo_estoque', 'sort=risco', 'order=desc', 'limit=10', 'offset=0'],
        ],
        [
            'method' => 'POST',
            'path' => '/api/medicamentos.php',
            'url' => $baseUrl . '/medicamentos.php',
            'group' => 'Medicamentos',
            'title' => 'Cadastrar medicamento',
            'description' => 'Cria um medicamento no banco usando JSON.',
            'params' => ['nome', 'principio_ativo', 'estoque', 'estoque_minimo'],
            'body_example' => [
                'nome' => 'Ibuprofeno',
                'categoria' => 'Anti-inflamatorio',
                'principio_ativo' => 'Ibuprofeno',
                'dosagem' => '600 mg',
                'apresentacao' => 'Comprimido',
                'estoque' => 40,
                'estoque_minimo' => 15,
            ],
        ],
        [
            'method' => 'GET',
            'path' => '/api/medicamento.php?id=1',
            'url' => $baseUrl . '/medicamento.php?id=1',
            'group' => 'Medicamentos',
            'title' => 'Detalhe do medicamento',
            'description' => 'Ficha completa, inteligencia e movimentacoes recentes.',
            'params' => ['id=1'],
        ],
        [
            'method' => 'PUT',
            'path' => '/api/medicamento.php?id=1',
            'url' => $baseUrl . '/medicamento.php?id=1',
            'group' => 'Medicamentos',
            'title' => 'Editar medicamento',
            'description' => 'Atualiza dados do medicamento via JSON.',
            'params' => ['id=1'],
            'body_example' => [
                'estoque_minimo' => 25,
                'localizacao' => 'Prateleira A2',
            ],
        ],
        [
            'method' => 'DELETE',
            'path' => '/api/medicamento.php?id=1',
            'url' => $baseUrl . '/medicamento.php?id=1',
            'group' => 'Medicamentos',
            'title' => 'Inativar medicamento',
            'description' => 'Inativa o medicamento por padrao; use hard=1 para excluir definitivamente.',
            'params' => ['id=1', 'hard=1'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/anvisa.php?registro=0000000000000',
            'url' => $baseUrl . '/anvisa.php?registro=0000000000000',
            'group' => 'Medicamentos',
            'title' => 'Consulta ANVISA local',
            'description' => 'Confere um registro ANVISA previamente validado e armazenado no banco local.',
            'params' => ['registro=numero_confirmado'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/dcb.php?q=amoxicilina',
            'url' => $baseUrl . '/dcb.php?q=amoxicilina',
            'group' => 'Medicamentos',
            'title' => 'Denominacoes Comuns Brasileiras',
            'description' => 'Pesquisa no catalogo DCB vigente importado da ANVISA.',
            'params' => ['q=amoxicilina', 'limit=15'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/categorias.php',
            'url' => $baseUrl . '/categorias.php',
            'group' => 'Medicamentos',
            'title' => 'Categorias',
            'description' => 'Categorias farmaceuticas cadastradas no banco central.',
            'params' => ['pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/fornecedores.php',
            'url' => $baseUrl . '/fornecedores.php',
            'group' => 'Medicamentos',
            'title' => 'Fornecedores',
            'description' => 'Fornecedores cadastrados no banco central.',
            'params' => ['pretty=0'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/usuarios.php',
            'url' => $baseUrl . '/usuarios.php',
            'group' => 'Administracao',
            'title' => 'Usuarios',
            'description' => 'Lista usuarios do sistema sem expor senhas. Somente Administrador.',
            'params' => ['ativo=1', 'perfil=Farmaceutico'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/pacientes.php',
            'url' => $baseUrl . '/pacientes.php',
            'group' => 'Assistencia',
            'title' => 'Pacientes',
            'description' => 'Lista pacientes com busca, status e paginacao.',
            'params' => ['q=maria', 'status=ATIVO', 'sort=nome', 'order=asc', 'limit=20', 'offset=0'],
        ],
        [
            'method' => 'POST',
            'path' => '/api/pacientes.php',
            'url' => $baseUrl . '/pacientes.php',
            'group' => 'Assistencia',
            'title' => 'Cadastrar paciente',
            'description' => 'Cria um paciente na base assistencial.',
            'params' => ['nome', 'cpf', 'cns', 'data_nascimento'],
            'body_example' => [
                'nome' => 'Maria da Silva',
                'cpf' => '000.000.000-00',
                'telefone' => '(11) 99999-9999',
            ],
        ],
        [
            'method' => 'GET',
            'path' => '/api/paciente.php?id=1',
            'url' => $baseUrl . '/paciente.php?id=1',
            'group' => 'Assistencia',
            'title' => 'Ficha do paciente',
            'description' => 'Dados assistenciais e medicamentos vinculados.',
            'params' => ['id=1'],
        ],
        [
            'method' => 'PUT',
            'path' => '/api/paciente.php?id=1',
            'url' => $baseUrl . '/paciente.php?id=1',
            'group' => 'Assistencia',
            'title' => 'Editar paciente',
            'description' => 'Atualiza os dados cadastrais do paciente.',
            'params' => ['id=1'],
        ],
        [
            'method' => 'DELETE',
            'path' => '/api/paciente.php?id=1',
            'url' => $baseUrl . '/paciente.php?id=1',
            'group' => 'Assistencia',
            'title' => 'Desativar paciente',
            'description' => 'Desativa o cadastro sem apagar o historico.',
            'params' => ['id=1'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/paciente_medicamentos.php?paciente_id=1',
            'url' => $baseUrl . '/paciente_medicamentos.php?paciente_id=1',
            'group' => 'Assistencia',
            'title' => 'Medicamentos do paciente',
            'description' => 'Historico de medicamentos, posologia e acompanhamento.',
            'params' => ['paciente_id=1'],
        ],
        [
            'method' => 'POST',
            'path' => '/api/paciente_medicamentos.php',
            'url' => $baseUrl . '/paciente_medicamentos.php',
            'group' => 'Assistencia',
            'title' => 'Vincular medicamento ao paciente',
            'description' => 'Registra prescricao, posologia, frequencia e periodo.',
            'params' => ['paciente_id', 'medicamento_id', 'posologia', 'frequencia'],
        ],
        [
            'method' => 'GET',
            'path' => '/api/integracoes.php?fonte=rxnorm&q=amoxicillin',
            'url' => $baseUrl . '/integracoes.php?fonte=rxnorm&q=amoxicillin',
            'group' => 'Integracoes',
            'title' => 'OpenFDA e RxNorm',
            'description' => 'Consulta online de referencia em fontes oficiais de medicamentos.',
            'params' => ['fonte=rxnorm', 'fonte=openfda', 'q=amoxicillin', 'limit=5'],
        ],
        [
            'method' => 'POST',
            'path' => '/api/login.php',
            'url' => $baseUrl . '/login.php',
            'group' => 'Autenticacao',
            'title' => 'Login por API',
            'description' => 'Autentica usuario e cria sessao para consumo dos endpoints.',
            'params' => ['username', 'password'],
            'body_example' => [
                'username' => 'seu_usuario',
                'password' => 'sua_senha',
            ],
        ],
        [
            'method' => 'GET',
            'path' => '/api/movimentacoes.php',
            'url' => $baseUrl . '/movimentacoes.php',
            'group' => 'Estoque',
            'title' => 'Historico de movimentacoes',
            'description' => 'Entradas e saidas do estoque com filtros.',
            'params' => ['medicamento_id=1', 'tipo=SAIDA', 'limit=20'],
        ],
        [
            'method' => 'POST',
            'path' => '/api/movimentacoes.php',
            'url' => $baseUrl . '/movimentacoes.php',
            'group' => 'Estoque',
            'title' => 'Registrar movimentacao',
            'description' => 'Registra entrada ou saida e atualiza o estoque automaticamente.',
            'params' => ['medicamento_id', 'tipo', 'quantidade', 'motivo', 'observacao'],
            'body_example' => [
                'medicamento_id' => 1,
                'tipo' => 'SAIDA',
                'quantidade' => 2,
                'motivo' => 'Dispensacao',
                'observacao' => 'Baixa registrada pela API',
            ],
        ],
    ];
}

function api_grouped_endpoints(array $endpoints): array
{
    $grouped = [];

    foreach ($endpoints as $endpoint) {
        $grouped[$endpoint['group']][] = $endpoint;
    }

    return $grouped;
}

function api_require_login(): array
{
    $user = validated_current_user();

    if (!$user) {
        api_error('Acesso nao autenticado.', 401);
    }

    return $user;
}

function api_require_medicamento_manager(?array $user = null): array
{
    $user ??= api_require_login();

    if (!user_can_manage_medicamentos($user)) {
        api_error('Seu perfil nao tem permissao para alterar medicamentos.', 403);
    }

    return $user;
}

function api_require_user_manager(?array $user = null): array
{
    $user ??= api_require_login();

    if (!user_can_manage_users($user)) {
        api_error('Seu perfil nao tem permissao para administrar usuarios.', 403);
    }

    return $user;
}

function api_require_permission(string $permission, ?array $user = null): array
{
    $user ??= api_require_login();

    if (!user_can($permission, $user)) {
        api_error('Seu perfil nao tem permissao para acessar este recurso.', 403);
    }

    return $user;
}

function api_require_method(array $methods): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        header('Allow: ' . implode(', ', $methods));
        api_response(['ok' => true, 'allowed_methods' => $methods]);
    }

    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $methods, true)) {
        return;
    }

    header('Allow: ' . implode(', ', $methods));
    api_error('Metodo nao permitido.', 405);
}

function api_input(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '{}', true);

        if (!is_array($payload)) {
            api_error('JSON invalido.', 400);
        }

        return $payload;
    }

    if ($method !== 'POST') {
        $raw = file_get_contents('php://input');
        $payload = [];
        parse_str($raw ?: '', $payload);

        return is_array($payload) ? $payload : [];
    }

    return $_POST;
}

function api_public_user(array $user): array
{
    return [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'name' => $user['name'],
        'role' => $user['role'],
        'active' => (bool)($user['ativo'] ?? 1),
        'created_at' => $user['created_at'] ?? null,
        'updated_at' => $user['updated_at'] ?? null,
    ];
}

function api_public_paciente(array $paciente, bool $includeMedicamentos = false): array
{
    $data = [
        'id' => (int)$paciente['id'],
        'nome' => $paciente['nome'],
        'cpf' => $paciente['cpf'],
        'cns' => $paciente['cns'],
        'data_nascimento' => $paciente['data_nascimento'],
        'sexo' => $paciente['sexo'],
        'telefone' => $paciente['telefone'],
        'email' => $paciente['email'],
        'cep' => $paciente['cep'] ?? null,
        'logradouro' => $paciente['logradouro'] ?? null,
        'bairro' => $paciente['bairro'] ?? null,
        'numero' => $paciente['numero'] ?? null,
        'complemento' => $paciente['complemento'] ?? null,
        'endereco' => $paciente['endereco'],
        'cidade' => $paciente['cidade'],
        'uf' => $paciente['uf'],
        'latitude' => isset($paciente['latitude']) ? (float)$paciente['latitude'] : null,
        'longitude' => isset($paciente['longitude']) ? (float)$paciente['longitude'] : null,
        'observacoes' => $paciente['observacoes'],
        'ativo' => (bool)$paciente['ativo'],
        'created_at' => $paciente['created_at'],
        'updated_at' => $paciente['updated_at'],
        '_links' => [
            'self' => api_base_url() . '/paciente.php?id=' . (int)$paciente['id'],
            'web' => api_app_url('paciente.php?id=' . (int)$paciente['id']),
            'medicamentos' => api_base_url() . '/paciente_medicamentos.php?paciente_id=' . (int)$paciente['id'],
        ],
    ];

    if ($includeMedicamentos) {
        $data['medicamentos'] = load_paciente_medicamentos((int)$paciente['id']);
    }

    return $data;
}

function api_validate_medicamento(array $medicamento): void
{
    if (trim((string)$medicamento['nome']) === '') {
        api_error('O campo nome e obrigatorio.', 422);
    }

    if (trim((string)$medicamento['principio_ativo']) === '') {
        api_error('O campo principio_ativo e obrigatorio.', 422);
    }

    if (trim((string)$medicamento['dosagem']) === '') {
        api_error('O campo dosagem e obrigatorio.', 422);
    }

    if (trim((string)$medicamento['validade']) === '') {
        api_error('O campo validade e obrigatorio.', 422);
    }
}

function api_int_param(string $key, int $default, int $min = 1, int $max = 300): int
{
    $value = (int)($_GET[$key] ?? $default);

    return max($min, min($max, $value));
}

function api_bool_param(string $key, bool $default = false): bool
{
    if (!isset($_GET[$key])) {
        return $default;
    }

    return filter_var($_GET[$key], FILTER_VALIDATE_BOOLEAN);
}

function api_pagination_meta(int $total, int $limit, int $offset): array
{
    $total = max(0, $total);
    $limit = max(1, $limit);
    $offset = max(0, $offset);
    $page = (int)floor($offset / $limit) + 1;
    $totalPages = max(1, (int)ceil($total / $limit));
    $nextOffset = ($offset + $limit) < $total ? $offset + $limit : null;
    $previousOffset = $offset > 0 ? max(0, $offset - $limit) : null;

    $buildUrl = static function (?int $targetOffset) use ($limit): ?string {
        if ($targetOffset === null) {
            return null;
        }

        $query = $_GET;
        $query['limit'] = $limit;
        $query['offset'] = $targetOffset;
        $path = $_SERVER['SCRIPT_NAME'] ?? '';

        return $path . '?' . http_build_query($query);
    };

    return [
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset,
        'page' => $page,
        'total_pages' => $totalPages,
        'has_more' => $nextOffset !== null,
        'next_offset' => $nextOffset,
        'previous_offset' => $previousOffset,
        'links' => [
            'self' => $buildUrl($offset),
            'first' => $buildUrl(0),
            'previous' => $buildUrl($previousOffset),
            'next' => $buildUrl($nextOffset),
            'last' => $buildUrl(max(0, ($totalPages - 1) * $limit)),
        ],
    ];
}

function api_risk_score(array $medicamento): int
{
    $score = 0;
    $inteligencia = estoque_inteligencia($medicamento);
    $days = days_until($medicamento['validade']);

    if (is_expired($medicamento['validade'])) {
        $score += 60;
    } elseif ($days !== null && $days <= 30) {
        $score += 35;
    } elseif (is_expiring_soon($medicamento['validade'])) {
        $score += 20;
    }

    if (is_low_stock($medicamento)) {
        $score += 35;
    }

    if (($inteligencia['dias_ate_faltar'] ?? null) !== null && (int)$inteligencia['dias_ate_faltar'] <= 30) {
        $score += 25;
    }

    if ((int)$inteligencia['sugestao_reposicao'] > 0) {
        $score += 20;
    }

    if ($medicamento['controlado']) {
        $score += 10;
    }

    return min(100, $score);
}

function api_priority_label(int $score): string
{
    if ($score >= 80) {
        return 'Critica';
    }

    if ($score >= 55) {
        return 'Alta';
    }

    if ($score >= 30) {
        return 'Media';
    }

    return 'Baixa';
}

function api_recommendations(array $medicamento): array
{
    $recommendations = [];
    $inteligencia = estoque_inteligencia($medicamento);
    $days = days_until($medicamento['validade']);

    if (is_expired($medicamento['validade'])) {
        $recommendations[] = 'Separar o lote vencido e bloquear dispensacao.';
    } elseif ($days !== null && $days <= 30) {
        $recommendations[] = 'Priorizar uso ou substituicao antes do vencimento.';
    } elseif (is_expiring_soon($medicamento['validade'])) {
        $recommendations[] = 'Acompanhar validade nas proximas conferencias.';
    }

    if (is_low_stock($medicamento)) {
        $recommendations[] = 'Abrir reposicao por estoque abaixo do minimo.';
    }

    if ((int)$inteligencia['sugestao_reposicao'] > 0) {
        $recommendations[] = 'Sugestao de compra: ' . (int)$inteligencia['sugestao_reposicao'] . ' unidades.';
    }

    if ($medicamento['controlado']) {
        $recommendations[] = 'Manter conferencia especial por ser medicamento controlado.';
    }

    if (empty($recommendations)) {
        $recommendations[] = 'Manter acompanhamento de rotina.';
    }

    return $recommendations;
}

function api_public_medicamento(array $medicamento): array
{
    $medicamento = normalize_medicamento($medicamento);
    $inteligencia = estoque_inteligencia($medicamento);
    $riskScore = api_risk_score($medicamento);

    return [
        'id' => (int)$medicamento['id'],
        'nome' => $medicamento['nome'],
        'categoria' => $medicamento['categoria'],
        'principio_ativo' => $medicamento['principio_ativo'],
        'dosagem' => $medicamento['dosagem'],
        'apresentacao' => $medicamento['apresentacao'],
        'fabricante' => $medicamento['fabricante'],
        'fornecedor' => $medicamento['fornecedor'],
        'lote' => $medicamento['lote'],
        'registro_anvisa' => $medicamento['registro_anvisa'],
        'validade' => $medicamento['validade'],
        'estoque' => (int)$medicamento['estoque'],
        'estoque_minimo' => (int)$medicamento['estoque_minimo'],
        'preco' => (float)$medicamento['preco'],
        'status' => $medicamento['status'],
        'controlado' => (bool)$medicamento['controlado'],
        'uso_regular' => (bool)$medicamento['uso_regular'],
        'localizacao' => $medicamento['localizacao'],
        'descricao' => $medicamento['descricao'],
        'dias_para_vencer' => days_until($medicamento['validade']),
        'baixo_estoque' => is_low_stock($medicamento),
        'validade_proxima' => is_expiring_soon($medicamento['validade']),
        'risco' => [
            'score' => $riskScore,
            'prioridade' => api_priority_label($riskScore),
            'recomendacoes' => api_recommendations($medicamento),
        ],
        'inteligencia' => [
            'media_diaria' => (float)$inteligencia['media_diaria'],
            'dias_ate_faltar' => $inteligencia['dias_ate_faltar'],
            'sugestao_reposicao' => (int)$inteligencia['sugestao_reposicao'],
            'status' => $inteligencia['status'],
        ],
        'created_at' => $medicamento['created_at'],
        'updated_at' => $medicamento['updated_at'],
        '_links' => [
            'self' => api_base_url() . '/medicamento.php?id=' . (int)$medicamento['id'],
            'web' => api_app_url('medicamento.php?id=' . (int)$medicamento['id']),
            'movimentacoes' => api_base_url() . '/movimentacoes.php?medicamento_id=' . (int)$medicamento['id'],
        ],
    ];
}
