<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('central.view');

$user = current_user();
$isGestor = user_can_manage_users($user);
$central = central_database_summary();
$auditoria = $isGestor ? load_api_auditoria(8) : [];
$settings = $central['configuracoes'];
$integracoes = $central['integracoes'];
$counts = $central['contagens'];
$unidade = $central['unidade'];
$activeIntegrations = count(array_filter($integracoes, static fn(array $item): bool => $item['status'] === 'ATIVA'));
$plannedIntegrations = count(array_filter($integracoes, static fn(array $item): bool => $item['status'] === 'PLANEJADA'));
?>
<?php $page_title = 'Central de Dados | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Banco central'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap central-page">
    <div class="container central-shell">
        <section class="central-hero">
            <div>
                <span class="section-eyebrow">MariaDB central no Windows</span>
                <h1>Infraestrutura, dados e integracoes</h1>
                <p>
                    Monitoramento da base <code><?= e(DB_NAME) ?></code>, schema <?= e(APP_VERSION) ?>,
                    endpoints, auditoria e canais web e mobile.
                </p>
            </div>
            <div class="central-hero-side">
                <div class="central-status-card">
                    <span class="central-status-dot" aria-hidden="true"></span>
                    <strong>Banco conectado</strong>
                    <small><?= e(DB_HOST) ?> | schema <?= e($central['database']['schema_version']) ?></small>
                </div>
                <?php if ($isGestor): ?>
                    <div class="central-hero-actions">
                        <a class="btn btn-primary" href="backup_sql.php"><i class="fa-solid fa-download" aria-hidden="true"></i> Backup SQL</a>
                        <a class="btn btn-secondary" href="api/backup.php"><i class="fa-solid fa-file-code" aria-hidden="true"></i> Backup JSON</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="central-metrics" aria-label="Resumo da central">
            <article>
                <span>Tabelas monitoradas</span>
                <strong><?= e(count($central['tabelas'])) ?></strong>
            </article>
            <article>
                <span>Medicamentos</span>
                <strong><?= e($counts['medicamentos'] ?? 0) ?></strong>
            </article>
            <article>
                <span>Movimentacoes</span>
                <strong><?= e($counts['movimentacoes_estoque'] ?? 0) ?></strong>
            </article>
            <article>
                <span>Pacientes</span>
                <strong><?= e($counts['pacientes'] ?? 0) ?></strong>
            </article>
            <article>
                <span>Integracoes ativas</span>
                <strong><?= e($activeIntegrations) ?></strong>
            </article>
            <article>
                <span>Integracoes planejadas</span>
                <strong><?= e($plannedIntegrations) ?></strong>
            </article>
        </section>

        <section class="central-grid">
            <article class="central-card central-card-wide">
                <div class="central-card-header">
                    <div>
                        <span class="section-eyebrow">Schema</span>
                        <h2>Tabelas do banco central</h2>
                    </div>
                    <a class="btn btn-secondary" href="api/central.php"><i class="fa-solid fa-code" aria-hidden="true"></i> JSON</a>
                </div>

                <div class="central-table-list">
                    <?php foreach ($central['tabelas'] as $table => $description): ?>
                        <div>
                            <span>
                                <strong><?= e($table) ?></strong>
                                <small><?= e($description) ?></small>
                            </span>
                            <b><?= $counts[$table] === null ? '--' : e($counts[$table]) ?></b>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="central-card">
                <div class="central-card-header">
                    <div>
                        <span class="section-eyebrow">Unidade</span>
                        <h2>Origem dos dados</h2>
                    </div>
                </div>

                <?php if ($unidade): ?>
                    <div class="central-unit">
                        <strong><?= e($unidade['nome']) ?></strong>
                        <span><?= e($unidade['responsavel'] ?: 'Responsavel nao informado') ?></span>
                        <span><?= e(trim(($unidade['cidade'] ?? '') . '/' . ($unidade['uf'] ?? ''), '/')) ?></span>
                        <span><?= e($unidade['email'] ?: 'email nao informado') ?></span>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <strong>Unidade nao configurada.</strong>
                        <p>O seed central sera recriado no proximo acesso ao banco.</p>
                    </div>
                <?php endif; ?>
            </article>

            <article class="central-card">
                <div class="central-card-header">
                    <div>
                        <span class="section-eyebrow">Configuracoes</span>
                        <h2>Parametros ativos</h2>
                    </div>
                </div>

                <div class="central-setting-list">
                    <?php foreach ($settings as $setting): ?>
                        <div>
                            <strong><?= e($setting['chave']) ?></strong>
                            <span><?= e($setting['valor']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>

        <section class="central-card">
            <div class="central-card-header">
                <div>
                    <span class="section-eyebrow">Integracoes</span>
                    <h2>Canais preparados para APIs externas</h2>
                </div>
                <a class="btn btn-secondary" href="integracoes.php"><i class="fa-solid fa-plug" aria-hidden="true"></i> Consultar APIs</a>
            </div>

            <div class="central-integration-grid">
                <?php foreach ($integracoes as $integracao): ?>
                    <article>
                        <span class="central-badge central-badge-<?= strtolower(e($integracao['status'])) ?>"><?= e($integracao['status']) ?></span>
                        <h3><?= e($integracao['nome']) ?></h3>
                        <p><?= e($integracao['observacao'] ?: 'Sem observacao cadastrada.') ?></p>
                        <small><?= e($integracao['tipo']) ?><?= $integracao['base_url'] ? ' | ' . e($integracao['base_url']) : '' ?></small>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="central-grid">
            <article class="central-card">
                <div class="central-card-header">
                    <div>
                        <span class="section-eyebrow">API</span>
                        <h2>Endpoints de centralizacao</h2>
                    </div>
                </div>
                <div class="central-endpoint-list">
                    <a href="api/central.php"><code>GET /api/central.php</code></a>
                    <a href="api/health.php"><code>GET /api/health.php</code></a>
                    <a href="api/categorias.php"><code>GET /api/categorias.php</code></a>
                    <a href="api/fornecedores.php"><code>GET /api/fornecedores.php</code></a>
                    <a href="api/relatorios.php?periodo=30"><code>GET /api/relatorios.php</code></a>
                    <?php if ($isGestor): ?>
                        <a href="api/auditoria.php"><code>GET /api/auditoria.php</code></a>
                        <a href="api/backup.php"><code>GET /api/backup.php</code></a>
                    <?php endif; ?>
                </div>
            </article>

            <article class="central-card central-card-wide">
                <div class="central-card-header">
                    <div>
                        <span class="section-eyebrow">Auditoria</span>
                        <h2>Ultimas chamadas da API</h2>
                    </div>
                    <?php if ($isGestor): ?>
                        <a class="btn btn-secondary" href="api/auditoria.php"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Ver JSON</a>
                    <?php endif; ?>
                </div>

                <?php if (!$isGestor): ?>
                    <div class="empty-state">
                        <strong>Auditoria restrita ao gestor.</strong>
                        <p>Seu perfil pode consultar a central, mas nao a trilha detalhada da API.</p>
                    </div>
                <?php elseif (empty($auditoria)): ?>
                    <div class="empty-state">
                        <strong>Nenhum acesso auditado ainda.</strong>
                        <p>As chamadas aparecem depois do uso dos endpoints.</p>
                    </div>
                <?php else: ?>
                    <div class="central-audit-list">
                        <?php foreach ($auditoria as $item): ?>
                            <div>
                                <span>
                                    <strong><?= e($item['metodo']) ?> <?= e($item['endpoint']) ?></strong>
                                    <small><?= e(format_datetime_br($item['created_at'])) ?> | <?= e($item['usuario'] ?: 'sem usuario') ?></small>
                                </span>
                                <b><?= e($item['status_code']) ?></b>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </section>
    </div>
</main>

<?php require __DIR__ . '/inc/footer.php'; ?>
