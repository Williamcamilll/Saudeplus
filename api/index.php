<?php
require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);
$user = api_require_permission('central.view');
$baseUrl = api_base_url();
$appUrl = api_app_url();
$database = api_database_status();
$endpoints = api_endpoint_catalog();
$groups = api_grouped_endpoints($endpoints);

$payload = [
    'ok' => true,
    'api' => APP_NAME,
    'version' => API_VERSION,
    'database' => $database,
    'user' => [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'role' => $user['role'],
    ],
    'summary' => [
        'endpoint_count' => count($endpoints),
        'groups' => array_keys($groups),
        'auth' => 'Sessao PHP do sistema',
    ],
    'endpoints' => $endpoints,
];

if (!api_wants_html()) {
    api_response($payload);
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API | <?= e(APP_NAME) ?></title>
    <style>
        :root {
            --dark: #0f2a44;
            --blue: #1f5f8b;
            --green: #2fae8f;
            --bg: #f2f4f7;
            --muted: #6b7280;
            --line: #d7e3ee;
            --white: #fff;
            --yellow: #facc15;
            --red: #ef4444;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--dark);
            background:
                linear-gradient(90deg, rgba(15, 42, 68, .04) 1px, transparent 1px),
                linear-gradient(0deg, rgba(15, 42, 68, .04) 1px, transparent 1px),
                linear-gradient(135deg, #eef6fb 0%, var(--bg) 48%, #eefaf7 100%);
            background-size: 36px 36px, 36px 36px, auto;
        }

        a { color: inherit; }
        .shell {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
            padding: 32px 0 48px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .mark {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            border-radius: 12px;
            color: var(--blue);
            background: var(--white);
            box-shadow: 0 12px 28px rgba(15, 42, 68, .12);
            font-weight: 900;
        }

        .brand small,
        .eyebrow {
            display: block;
            color: var(--green);
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .brand strong {
            display: block;
            margin-top: 2px;
            font-size: 20px;
        }

        .hero {
            display: grid;
            grid-template-columns: 1.25fr .75fr;
            gap: 20px;
            align-items: stretch;
            padding: 30px;
            border-radius: 18px;
            color: var(--white);
            background: linear-gradient(135deg, var(--dark), var(--blue) 56%, var(--green));
            box-shadow: 0 24px 70px rgba(15, 42, 68, .22);
        }

        h1 {
            margin: 8px 0 14px;
            font-size: clamp(34px, 5vw, 58px);
            line-height: 1;
            letter-spacing: 0;
        }

        .hero p {
            max-width: 760px;
            margin: 0;
            color: rgba(255, 255, 255, .84);
            font-size: 18px;
            line-height: 1.55;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 16px;
            border: 1px solid transparent;
            border-radius: 10px;
            color: var(--dark);
            background: var(--white);
            font-weight: 900;
            text-decoration: none;
            cursor: pointer;
        }

        .btn.secondary {
            color: var(--white);
            border-color: rgba(255, 255, 255, .34);
            background: rgba(255, 255, 255, .12);
        }

        .status-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
            padding: 22px;
            border: 1px solid rgba(255, 255, 255, .24);
            border-radius: 14px;
            background: rgba(255, 255, 255, .12);
        }

        .status-dot {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 900;
        }

        .status-dot::before {
            content: "";
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: <?= $database['connected'] ? 'var(--green)' : 'var(--red)' ?>;
            box-shadow: 0 0 0 5px rgba(255, 255, 255, .16);
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin: 18px 0 22px;
        }

        .stat {
            padding: 18px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: rgba(255, 255, 255, .86);
            box-shadow: 0 12px 30px rgba(15, 42, 68, .07);
        }

        .stat span {
            display: block;
            color: var(--muted);
            font-size: 13px;
            font-weight: 800;
        }

        .stat strong {
            display: block;
            margin-top: 5px;
            font-size: 28px;
        }

        .layout {
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }

        .sidebar,
        .section {
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--white);
            box-shadow: 0 14px 34px rgba(15, 42, 68, .08);
        }

        .sidebar {
            position: sticky;
            top: 16px;
            padding: 14px;
        }

        .sidebar a {
            display: block;
            padding: 10px 12px;
            border-radius: 9px;
            color: var(--dark);
            font-weight: 800;
            text-decoration: none;
        }

        .sidebar a:hover { background: #eef6fb; }

        .section {
            margin-bottom: 16px;
            overflow: hidden;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 20px;
            border-bottom: 1px solid var(--line);
            background: #fbfdff;
        }

        .section-header h2 {
            margin: 0;
            font-size: 20px;
        }

        .endpoint {
            display: grid;
            grid-template-columns: 92px minmax(0, 1fr) auto;
            gap: 14px;
            align-items: center;
            padding: 18px 20px;
            border-bottom: 1px solid #edf2f7;
        }

        .endpoint:last-child { border-bottom: 0; }

        .method {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 32px;
            border-radius: 999px;
            color: var(--white);
            background: var(--blue);
            font-size: 12px;
            font-weight: 900;
        }

        .method.post { background: var(--green); }

        .endpoint h3 {
            margin: 0 0 6px;
            font-size: 17px;
        }

        .endpoint p {
            margin: 0 0 8px;
            color: var(--muted);
            line-height: 1.45;
        }

        code {
            display: inline-block;
            max-width: 100%;
            padding: 4px 7px;
            border: 1px solid #dbe7f2;
            border-radius: 8px;
            color: #164565;
            background: #f6fafc;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: bottom;
        }

        .params {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .param {
            padding: 4px 8px;
            border-radius: 999px;
            color: #35546d;
            background: #eef6fb;
            font-size: 12px;
            font-weight: 800;
        }

        .endpoint-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }

        .mini-btn {
            min-height: 36px;
            padding: 0 12px;
            border: 1px solid #c8d8e6;
            border-radius: 9px;
            color: var(--dark);
            background: var(--white);
            font-weight: 900;
            text-decoration: none;
            cursor: pointer;
        }

        .mini-btn.primary {
            color: var(--white);
            border-color: var(--blue);
            background: var(--blue);
        }

        .example {
            margin-top: 18px;
            padding: 18px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #0b1f33;
            color: #e5f3ff;
        }

        .example pre {
            margin: 10px 0 0;
            overflow-x: auto;
            white-space: pre-wrap;
        }

        @media (max-width: 900px) {
            .hero,
            .layout,
            .stats,
            .endpoint {
                grid-template-columns: 1fr;
            }

            .endpoint-actions { justify-content: flex-start; }
            .sidebar { position: static; }
        }
    </style>
</head>
<body>
    <main class="shell">
        <nav class="topbar" aria-label="Navegacao principal">
            <div class="brand">
                <div class="mark">S+</div>
                <div>
                    <small>API interna</small>
                    <strong><?= e(APP_NAME) ?></strong>
                </div>
            </div>
            <a class="btn secondary" style="color: var(--dark); border-color: var(--line); background: var(--white);" href="<?= e($appUrl) ?>/dashboard.php">Abrir sistema</a>
        </nav>

        <section class="hero">
            <div>
                <span class="eyebrow">Documentacao viva</span>
                <h1>API conectada ao banco da farmacia.</h1>
                <p>Endpoints protegidos por login, respostas padronizadas com metadados, consulta inteligente de risco, alertas, movimentacoes e catalogo tecnico para integracoes futuras.</p>
                <div class="actions">
                    <a class="btn" href="<?= e($baseUrl) ?>/health.php">Ver saude da API</a>
                    <a class="btn secondary" href="<?= e($baseUrl) ?>/catalog.php">Catalogo JSON</a>
                    <a class="btn secondary" href="<?= e($baseUrl) ?>/index.php?format=json">Indice JSON</a>
                </div>
            </div>
            <aside class="status-card">
                <div>
                    <span class="eyebrow">Status</span>
                    <p class="status-dot"><?= $database['connected'] ? 'Operacional' : 'Indisponivel' ?></p>
                </div>
                <div>
                    <strong><?= e($database['name']) ?></strong>
                    <p><?= !empty($database['version']) ? 'MariaDB ' . e($database['version']) : 'Banco nao conectado' ?></p>
                </div>
            </aside>
        </section>

        <section class="stats" aria-label="Resumo da API">
            <article class="stat">
                <span>Endpoints</span>
                <strong><?= count($endpoints) ?></strong>
            </article>
            <article class="stat">
                <span>Grupos</span>
                <strong><?= count($groups) ?></strong>
            </article>
            <article class="stat">
                <span>Versao</span>
                <strong><?= e(API_VERSION) ?></strong>
            </article>
        </section>

        <section class="layout">
            <aside class="sidebar">
                <span class="eyebrow">Grupos</span>
                <?php foreach (array_keys($groups) as $groupName): ?>
                    <a href="#grupo-<?= e(md5($groupName)) ?>"><?= e($groupName) ?></a>
                <?php endforeach; ?>
            </aside>

            <div>
                <?php foreach ($groups as $groupName => $items): ?>
                    <section class="section" id="grupo-<?= e(md5($groupName)) ?>">
                        <div class="section-header">
                            <div>
                                <span class="eyebrow"><?= e($groupName) ?></span>
                                <h2><?= count($items) ?> endpoint<?= count($items) === 1 ? '' : 's' ?></h2>
                            </div>
                        </div>

                        <?php foreach ($items as $endpoint): ?>
                            <?php
                                $jsonUrl = $endpoint['url'] . (str_contains($endpoint['url'], '?') ? '&' : '?') . 'format=json';
                                $methodClass = strtolower($endpoint['method']) === 'post' ? 'post' : '';
                            ?>
                            <article class="endpoint">
                                <span class="method <?= e($methodClass) ?>"><?= e($endpoint['method']) ?></span>
                                <div>
                                    <h3><?= e($endpoint['title']) ?></h3>
                                    <p><?= e($endpoint['description']) ?></p>
                                    <code><?= e($endpoint['path']) ?></code>
                                    <?php if (!empty($endpoint['params'])): ?>
                                        <div class="params" style="margin-top: 8px;">
                                            <?php foreach ($endpoint['params'] as $param): ?>
                                                <span class="param"><?= e($param) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="endpoint-actions">
                                    <a class="mini-btn primary" href="<?= e($jsonUrl) ?>">Abrir JSON</a>
                                    <button class="mini-btn" type="button" data-copy="<?= e($jsonUrl) ?>">Copiar</button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>

                <section class="example">
                    <span class="eyebrow">Exemplo rapido</span>
                    <strong>Buscar medicamentos em baixo estoque</strong>
                    <pre>fetch('<?= e($baseUrl) ?>/medicamentos.php?risco=baixo_estoque&limit=10')
  .then(response =&gt; response.json())
  .then(data =&gt; console.log(data));</pre>
                </section>
            </div>
        </section>
    </main>
    <script>
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                await navigator.clipboard.writeText(button.dataset.copy);
                const original = button.textContent;
                button.textContent = 'Copiado';
                setTimeout(() => {
                    button.textContent = original;
                }, 1300);
            });
        });
    </script>
</body>
</html>
