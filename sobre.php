<?php
require_once __DIR__ . '/inc/functions.php';

require_login();

$summary = [
    ['label' => 'Versao', 'value' => APP_VERSION],
    ['label' => 'Area', 'value' => 'Gestao farmaceutica e assistencial'],
    ['label' => 'Banco', 'value' => 'MariaDB central saude_plus'],
    ['label' => 'Aplicacao', 'value' => 'Web responsiva e PWA instalavel'],
];

$features = [
    ['icon' => 'fa-gauge-high', 'title' => 'Central operacional', 'text' => 'Indice operacional, prioridades inteligentes, estoque, pacientes, integracoes, API e ultimas movimentacoes.'],
    ['icon' => 'fa-capsules', 'title' => 'Estoque de medicamentos', 'text' => 'Busca, filtros por status, categoria e risco, exportacao CSV, cadastro, edicao, ficha detalhada e acompanhamento por lote.'],
    ['icon' => 'fa-boxes-stacked', 'title' => 'Controle de estoque', 'text' => 'Estoque atual, estoque minimo, entrada, saida, reposicao sugerida e status automatico para itens em falta.'],
    ['icon' => 'fa-calendar-check', 'title' => 'Validade e alertas', 'text' => 'Identificacao de vencidos, validade proxima, baixo estoque, medicamentos controlados e alertas operacionais.'],
    ['icon' => 'fa-right-left', 'title' => 'Movimentacoes', 'text' => 'Historico de entradas e saidas com usuario, motivo, observacao, quantidade e atualizacao automatica do estoque.'],
    ['icon' => 'fa-hospital-user', 'title' => 'Pacientes', 'text' => 'Cadastro assistencial, dados pessoais, contato e historico de medicamentos com posologia, periodo e status.'],
    ['icon' => 'fa-chart-pie', 'title' => 'Relatorios operacionais', 'text' => 'Resumo por periodo com valor em estoque, saidas, validade, reposicao e exportacao em PDF, Excel, CSV e JSON.'],
    ['icon' => 'fa-brain', 'title' => 'Inteligencia de reposicao', 'text' => 'Previsao de falta baseada no consumo, sugestao de reposicao, ranking de risco e recomendacoes para a equipe.'],
    ['icon' => 'fa-user-shield', 'title' => 'Acesso por perfil', 'text' => 'Cinco perfis com menor privilegio, operacoes separadas e administracao restrita ao Administrador.'],
    ['icon' => 'fa-code', 'title' => 'API 2.2', 'text' => 'Endpoints JSON com permissoes por perfil, busca unificada, resumo mobile, DCB, paginacao, metadados e auditoria.'],
    ['icon' => 'fa-mobile-screen-button', 'title' => 'Experiencia mobile', 'text' => 'Dock inferior, busca global, tabelas em cartoes, instalacao PWA, tema persistente e atalhos para operacao em campo.'],
];

$workflow = [
    ['step' => '1', 'title' => 'Entrar no sistema', 'text' => 'O usuario acessa pelo login, recebe uma sessao PHP protegida e navega conforme o perfil permitido.'],
    ['step' => '2', 'title' => 'Cadastrar medicamentos', 'text' => 'A equipe registra categoria, principio ativo, lote, validade, estoque, preco, localizacao e observacoes internas.'],
    ['step' => '3', 'title' => 'Registrar entradas e saidas', 'text' => 'Cada movimentacao atualiza o estoque e alimenta o historico usado pelos indicadores e previsoes.'],
    ['step' => '4', 'title' => 'Acompanhar pacientes', 'text' => 'A equipe pode registrar pacientes e vincular medicamentos, posologia, frequencia e periodo.'],
    ['step' => '5', 'title' => 'Conferir alertas', 'text' => 'O painel e a API mostram validade, baixo estoque, consumo e sugestoes de reposicao.'],
];

$modules = [
    ['title' => 'Login e sessao', 'items' => ['Autenticacao web', 'Logout', 'Sessao PHP', 'Protecao de rotas']],
    ['title' => 'Painel', 'items' => ['KPIs do estoque', 'Baixo estoque', 'Validade proxima', 'Consumo dos ultimos 30 dias', 'Mapa de vencimentos']],
    ['title' => 'Relatorios', 'items' => ['Resumo por periodo', 'Consumo por medicamento', 'Prioridade de compra', 'Validade proxima', 'PDF, Excel, CSV e JSON']],
    ['title' => 'Pacientes', 'items' => ['Cadastro assistencial', 'Busca e filtros', 'Ficha individual', 'Medicamentos vinculados', 'Posologia e historico']],
    ['title' => 'Medicamentos', 'items' => ['Listagem filtravel', 'Cadastro', 'Edicao', 'Ficha individual', 'Exclusao ou inativacao', 'Exportacao CSV']],
    ['title' => 'Movimentacoes', 'items' => ['Entrada de estoque', 'Saida de estoque', 'Historico', 'Motivo e observacao', 'Atualizacao automatica']],
    ['title' => 'Administracao', 'items' => ['Lista de usuarios', 'Criacao de usuarios', 'Edicao de perfil', 'Desativacao', 'Perfis de acesso']],
    ['title' => 'ANVISA e DCB', 'items' => ['12.715 denominacoes DCB', 'Lista vigente de 16/04/2026', 'Consulta local por registro validado', 'Links oficiais de confirmacao']],
    ['title' => 'Integracoes e backup', 'items' => ['OpenFDA', 'RxNorm', 'Backup SQL', 'Backup JSON', 'Auditoria da API', 'Modo escuro']],
];

$apiGroups = [
    [
        'title' => 'Base e saude',
        'endpoints' => [
            'GET /api/index.php',
            'GET /api/catalog.php',
            'GET /api/health.php',
            'GET /api/central.php',
            'GET /api/auditoria.php',
            'GET /api/backup.php',
            'POST /api/login.php',
        ],
    ],
    [
        'title' => 'Painel e inteligencia',
        'endpoints' => [
            'GET /api/dashboard.php',
            'GET /api/mobile.php',
            'GET /api/search.php?q=dipirona',
            'GET /api/relatorios.php?periodo=30',
            'GET /api/inteligencia.php',
            'GET /api/alertas.php',
            'GET /api/sugestoes.php',
        ],
    ],
    [
        'title' => 'Medicamentos',
        'endpoints' => [
            'GET /api/medicamentos.php',
            'POST /api/medicamentos.php',
            'GET /api/medicamento.php?id=1',
            'PUT /api/medicamento.php?id=1',
            'DELETE /api/medicamento.php?id=1',
            'GET /api/anvisa.php?registro=numero_confirmado',
            'GET /api/dcb.php?q=amoxicilina',
        ],
    ],
    [
        'title' => 'Assistencia',
        'endpoints' => [
            'GET /api/pacientes.php',
            'POST /api/pacientes.php',
            'GET /api/paciente.php?id=1',
            'PUT /api/paciente.php?id=1',
            'DELETE /api/paciente.php?id=1',
            'GET /api/paciente_medicamentos.php?paciente_id=1',
            'POST /api/paciente_medicamentos.php',
        ],
    ],
    [
        'title' => 'Operacao',
        'endpoints' => [
            'GET /api/movimentacoes.php',
            'POST /api/movimentacoes.php',
            'GET /api/usuarios.php',
            'GET /api/integracoes.php?fonte=rxnorm&q=amoxicillin',
        ],
    ],
];

$databaseTables = [
    'usuarios' => 'contas, perfis, senhas criptografadas e status de acesso',
    'categorias' => 'agrupamento dos medicamentos',
    'fornecedores' => 'origem e fornecedores vinculados aos itens',
    'medicamentos' => 'cadastro principal, lote, validade, estoque, preco e situacao',
    'movimentacoes_estoque' => 'registro de entradas, saidas, perdas e ajustes',
    'alertas' => 'alertas operacionais de estoque, validade e controle',
    'pacientes' => 'cadastro assistencial e dados de contato',
    'paciente_medicamentos' => 'medicamentos, posologia e historico dos pacientes',
    'unidades_farmacia' => 'dados da unidade central',
    'configuracoes_sistema' => 'parametros tecnicos e versao do schema',
    'integracoes_externas' => 'canais ANVISA, OpenFDA, RxNorm, mobile e hospitalar',
    'dcb_referencias' => 'catalogo oficial de Denominacoes Comuns Brasileiras da ANVISA',
    'api_auditoria' => 'trilha de acessos e respostas da API',
    'login_tentativas' => 'controle de tentativas e bloqueios de autenticacao',
    'notificacoes_sistema' => 'eventos de seguranca, backup e disponibilidade',
    'termos_aceites' => 'aceites dos termos e da politica de privacidade',
];

$profiles = [
    ['name' => 'Administrador', 'text' => 'Acesso total: usuarios, configuracoes, banco central, auditoria, backup e operacao.'],
    ['name' => 'Gestor', 'text' => 'Indicadores, relatorios, alertas e consulta do estoque e da central de dados.'],
    ['name' => 'Farmaceutico', 'text' => 'Operacao tecnica: estoque, pacientes, entradas, saidas, perdas, mapas e integracoes.'],
    ['name' => 'Atendente', 'text' => 'Consulta de estoque e registro de saidas, sem acesso a pacientes ou administracao.'],
    ['name' => 'Visualizador', 'text' => 'Consulta do painel e dos medicamentos sem permissoes de alteracao.'],
];

$techStack = [
    ['label' => 'Backend', 'value' => 'PHP procedural com PDO'],
    ['label' => 'Banco de dados', 'value' => 'MariaDB como servico do Windows'],
    ['label' => 'Interface', 'value' => 'HTML semantico, CSS responsivo, Chart.js e JavaScript'],
    ['label' => 'Icones', 'value' => 'Font Awesome'],
    ['label' => 'API', 'value' => 'JSON com sessao PHP'],
    ['label' => 'Integracoes', 'value' => 'ViaCEP, OpenStreetMap, DCB/ANVISA, OpenFDA e RxNorm'],
    ['label' => 'Aplicacao', 'value' => 'PWA 2.3 instalavel, mobile e tema claro/escuro'],
    ['label' => 'Documentacao', 'value' => 'README, docs/API.md, docs/ESTRUTURA.md e mapa de arquivos'],
];

$fileMap = [
    'assets/' => 'CSS, JavaScript e favicon',
    'api/' => 'endpoints JSON e portal visual da API',
    'database/' => 'dump SQL final do banco saude_plus',
    'docs/' => 'documentacao tecnica e mapa de arquivos',
    'inc/' => 'configuracoes, conexao, helpers, layout e regras de negocio',
    '*.php' => 'telas principais da aplicacao',
];

$securityItems = [
    'Rotas internas exigem login ativo.',
    'Senhas sao armazenadas com hash.',
    'Formularios usam protecao CSRF.',
    'A API reutiliza a sessao PHP do sistema web.',
    'Usuarios retornados pela API nunca expoem senhas.',
    'Erros de banco retornam mensagem controlada na API.',
    'O login limita tentativas repetidas por usuario e endereco IP.',
    'Cookies usam Secure automaticamente quando o acesso ocorre por HTTPS.',
];

$currentLimits = [
    'A DCB usa a lista oficial importada; consulta de registro, OpenFDA e RxNorm exigem validacao e conectividade conforme a fonte.',
    'Uso previsto em ambiente interno com Apache local e MariaDB como servico do Windows.',
    'Integracoes hospitalares e aplicativos externos exigem configuracao dos sistemas de destino.',
];

$timeline = [
    ['label' => 'Base funcional', 'text' => 'Login, sessoes, banco MySQL, usuarios, medicamentos e layout comum.'],
    ['label' => 'Estoque operacional', 'text' => 'Cadastro completo, filtros, ficha de medicamento, movimentacoes, baixo estoque e validade.'],
    ['label' => 'Inteligencia e API', 'text' => 'Indicadores, alertas, ranking de risco, previsao de falta, sugestoes e endpoints JSON.'],
    ['label' => 'Interface', 'text' => 'Dashboard, topo, tabelas responsivas, pagina Sobre e experiencia mobile.'],
    ['label' => 'Relatorios', 'text' => 'Tela operacional com filtros por periodo, consumo, reposicao, validade, ultimas movimentacoes e endpoint JSON.'],
    ['label' => 'Fase completa', 'text' => 'Pacientes, alertas, PDF, Excel, backup SQL/JSON, auditoria, tema escuro, PWA, OpenFDA e RxNorm.'],
];
?>
<?php $page_title = 'Sobre o sistema | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Resumo tecnico'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap about-page">
    <div class="container">
        <section class="about-hero">
            <div class="about-hero__content">
                <span class="hero-pill">Resumo tecnico</span>
                <h1><?= e(APP_NAME) ?></h1>
                <p>
                    Plataforma responsiva para estoque, pacientes, dispensacoes, alertas,
                    integracoes e API 2.2 conectada ao banco central.
                </p>
                <div class="about-hero__actions">
                    <a class="btn btn-light" href="dashboard.php"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Abrir painel</a>
                    <a class="btn btn-outline-light" href="medicamentos.php"><i class="fa-solid fa-capsules" aria-hidden="true"></i> Ver estoque</a>
                    <a class="btn btn-outline-light" href="api/index.php"><i class="fa-solid fa-code" aria-hidden="true"></i> Portal da API</a>
                </div>
            </div>

            <div class="about-hero__panel" aria-label="Resumo do sistema">
                <?php foreach ($summary as $item): ?>
                    <div>
                        <span><?= e($item['label']) ?></span>
                        <strong><?= e($item['value']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="about-section about-section-intro">
            <div class="about-section__header">
                <span class="section-eyebrow">Visao geral</span>
                <h2>Operacao farmaceutica e assistencial em uma unica plataforma.</h2>
                <p>
                    O sistema centraliza medicamentos, estoque, pacientes, dispensacoes, alertas,
                    previsao de reposicao, usuarios, integracoes e API usando o banco MariaDB
                    <code>saude_plus</code>.
                </p>
            </div>

            <div class="about-feature-grid">
                <?php foreach ($features as $card): ?>
                    <article class="about-feature-card">
                        <i class="fa-solid <?= e($card['icon']) ?>" aria-hidden="true"></i>
                        <h3><?= e($card['title']) ?></h3>
                        <p><?= e($card['text']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="about-section">
            <div class="about-section__header">
                <span class="section-eyebrow">Fluxo de uso</span>
                <h2>Do login ao registro das movimentacoes.</h2>
            </div>

            <div class="about-workflow">
                <?php foreach ($workflow as $item): ?>
                    <article class="about-workflow__item">
                        <span><?= e($item['step']) ?></span>
                        <div>
                            <h3><?= e($item['title']) ?></h3>
                            <p><?= e($item['text']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="about-section">
            <div class="about-section__header">
                <span class="section-eyebrow">Modulos</span>
                <h2>Telas e rotinas disponiveis.</h2>
            </div>

            <div class="about-module-grid">
                <?php foreach ($modules as $module): ?>
                    <article class="about-module-card">
                        <h3><?= e($module['title']) ?></h3>
                        <ul>
                            <?php foreach ($module['items'] as $item): ?>
                                <li><?= e($item) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="about-split">
            <article class="card about-card about-card-accent">
                <span class="section-eyebrow">Banco de dados</span>
                <h2>Base MySQL estruturada para a rotina.</h2>
                <p>
                    O banco principal se chama <code>saude_plus</code>. Ele guarda usuarios,
                    categorias, fornecedores, medicamentos, movimentacoes de estoque e alertas.
                </p>
                <div class="about-data-list">
                    <?php foreach ($databaseTables as $table => $description): ?>
                        <div>
                            <strong><?= e($table) ?></strong>
                            <span><?= e($description) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="card about-card">
                <span class="section-eyebrow">Acesso</span>
                <h2>Perfis e seguranca operacional.</h2>
                <p>
                    O sistema protege as telas por login, separa permissoes por perfil e evita
                    expor dados sensiveis nas respostas da API.
                </p>
                <div class="about-profile-list">
                    <?php foreach ($profiles as $profile): ?>
                        <div>
                            <strong><?= e($profile['name']) ?></strong>
                            <span><?= e($profile['text']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>

        <section class="about-section about-api-section">
            <div class="about-section__header">
                <span class="section-eyebrow">API interna</span>
                <h2>Endpoints JSON usando o mesmo banco e a mesma sessao.</h2>
                <p>
                    A API fica na pasta <code>api/</code>, retorna JSON com metadados de versao,
                    horario e request_id, e exige login para os endpoints protegidos.
                </p>
            </div>

            <div class="about-api-grid">
                <?php foreach ($apiGroups as $group): ?>
                    <article class="about-api-card">
                        <h3><?= e($group['title']) ?></h3>
                        <ul>
                            <?php foreach ($group['endpoints'] as $endpoint): ?>
                                <li><code><?= e($endpoint) ?></code></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="about-split">
            <article class="card about-card">
                <span class="section-eyebrow">Tecnologias</span>
                <h2>Stack usada no sistema.</h2>
                <div class="about-tech-grid">
                    <?php foreach ($techStack as $tech): ?>
                        <div>
                            <span><?= e($tech['label']) ?></span>
                            <strong><?= e($tech['value']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="card about-card">
                <span class="section-eyebrow">Arquivos</span>
                <h2>Organizacao dos arquivos.</h2>
                <div class="about-data-list">
                    <?php foreach ($fileMap as $path => $description): ?>
                        <div>
                            <strong><?= e($path) ?></strong>
                            <span><?= e($description) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>

        <section class="about-split about-balanced-split">
            <article class="card about-card">
                <span class="section-eyebrow">Seguranca</span>
                <h2>Controles implementados.</h2>
                <ul class="about-check-list">
                    <?php foreach ($securityItems as $item): ?>
                        <li><?= e($item) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>

            <article class="card about-card">
                <span class="section-eyebrow">Estado atual</span>
                <h2>Limites conhecidos.</h2>
                <ul class="about-check-list about-check-list-warning">
                    <?php foreach ($currentLimits as $item): ?>
                        <li><?= e($item) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
        </section>

        <section class="about-split">
            <article class="card about-card">
                <span class="section-eyebrow">Identidade visual</span>
                <h2>Padrao visual do sistema.</h2>
                <p>
                    A paleta usa azul escuro, azul medio, verde turquesa, branco e cinza claro
                    para separar navegacao, status, alertas e areas de leitura.
                </p>
                <div class="palette-row" aria-label="Paleta de cores">
                    <span style="--swatch:#0F2A44"></span>
                    <span style="--swatch:#1F5F8B"></span>
                    <span style="--swatch:#2FAE8F"></span>
                    <span style="--swatch:#F2F4F7"></span>
                    <span style="--swatch:#6B7280"></span>
                </div>
            </article>

            <article class="card about-card about-card-links">
                <span class="section-eyebrow">Documentacao</span>
                <h2>Documentos tecnicos.</h2>
                <p>
                    A documentacao local descreve estrutura, endpoints, arquivos, banco e
                    rotas disponiveis.
                </p>
                <div class="about-doc-actions">
                    <a class="btn btn-secondary" href="docs/ESTRUTURA.md"><i class="fa-solid fa-diagram-project" aria-hidden="true"></i> Estrutura</a>
                    <a class="btn btn-secondary" href="docs/API.md"><i class="fa-solid fa-code" aria-hidden="true"></i> API</a>
                    <a class="btn btn-secondary" href="docs/MAPA_ARQUIVOS.md"><i class="fa-solid fa-folder-tree" aria-hidden="true"></i> Mapa</a>
                </div>
            </article>
        </section>

        <section class="card about-timeline-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Entrega</span>
                    <h2>Historico de implementacao</h2>
                </div>
            </div>

            <div class="about-timeline">
                <?php foreach ($timeline as $item): ?>
                    <div class="about-timeline__item">
                        <span></span>
                        <div>
                            <strong><?= e($item['label']) ?></strong>
                            <p><?= e($item['text']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
