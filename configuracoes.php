<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('configuracoes.view');

$user = current_user();
$canManage = user_can('configuracoes.manage', $user);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    if (!$canManage) {
        flash_set('error', 'Somente Administradores podem alterar as configuracoes.');
        redirect('configuracoes.php');
    }

    try {
        save_unidade_principal($_POST);
        save_system_settings($_POST);
        create_system_notification(
            'configuracoes-' . date('Y-m-d-H-i'),
            'SISTEMA',
            'SUCESSO',
            'Configuracoes atualizadas',
            'Os parametros da unidade foram atualizados por ' . ($user['name'] ?? 'Administrador') . '.'
        );
        flash_set('success', 'Configuracoes salvas com sucesso.');
        redirect('configuracoes.php');
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$unit = load_unidade_principal() ?? [];
$settings = [];

foreach (load_system_settings() as $setting) {
    $settings[$setting['chave']] = $setting['valor'];
}

$flash = flash_get();
$page_title = 'Configuracoes | ' . APP_NAME;
$page_assets = ['leaflet' => true];
require __DIR__ . '/inc/head.php';
$brand_eyebrow = 'Administracao da plataforma';
require __DIR__ . '/inc/topbar.php';
?>

<main id="main-content" role="main" class="page-wrap settings-page">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="settings-header">
            <div>
                <span class="section-eyebrow">Parametros centrais</span>
                <h1>Configuracoes do sistema</h1>
                <p>Unidade, alertas, seguranca, permissao, mapa e rotinas de backup em um unico lugar.</p>
            </div>
            <span class="badge <?= $canManage ? 'badge-success' : 'badge-info' ?>">
                <?= $canManage ? 'Edicao administrativa' : 'Consulta do gestor' ?>
            </span>
        </section>

        <form method="post" class="settings-layout" data-address-form>
            <?= csrf_field() ?>

            <section class="card settings-section">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Unidade principal</span>
                        <h2>Identificacao e responsavel</h2>
                    </div>
                </div>
                <div class="form-grid">
                    <label class="field field-full">
                        <span>Nome da unidade</span>
                        <input name="nome" required value="<?= e($unit['nome'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Responsavel</span>
                        <input name="responsavel" value="<?= e($unit['responsavel'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>CNES</span>
                        <input name="cnes" value="<?= e($unit['cnes'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Telefone</span>
                        <input name="telefone" value="<?= e($unit['telefone'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Email</span>
                        <input type="email" name="email" value="<?= e($unit['email'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                </div>
            </section>

            <section class="card settings-section">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Endereco estruturado</span>
                        <h2>Localizacao da unidade</h2>
                    </div>
                </div>
                <div class="form-grid">
                    <label class="field">
                        <span>CEP</span>
                        <div class="field-action">
                            <input name="cep" maxlength="9" value="<?= e($unit['cep'] ?? '') ?>" data-cep <?= !$canManage ? 'readonly' : '' ?>>
                            <?php if ($canManage): ?>
                                <button class="icon-button" type="button" data-cep-search aria-label="Consultar CEP" title="Consultar CEP">
                                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <small data-cep-status>Consulta de endereco pelo ViaCEP.</small>
                    </label>
                    <label class="field">
                        <span>Logradouro</span>
                        <input name="logradouro" value="<?= e($unit['logradouro'] ?? $unit['endereco'] ?? '') ?>" data-address-street <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Bairro</span>
                        <input name="bairro" value="<?= e($unit['bairro'] ?? '') ?>" data-address-neighborhood <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Numero</span>
                        <input name="numero" value="<?= e($unit['numero'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field field-full">
                        <span>Complemento</span>
                        <input name="complemento" value="<?= e($unit['complemento'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Cidade</span>
                        <input name="cidade" value="<?= e($unit['cidade'] ?? '') ?>" data-address-city <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>UF</span>
                        <input name="uf" maxlength="2" value="<?= e($unit['uf'] ?? '') ?>" data-address-state <?= !$canManage ? 'readonly' : '' ?>>
                    </label>

                    <div class="field field-full coordinate-picker">
                        <div class="coordinate-picker__header">
                            <div>
                                <span>Ponto da unidade no mapa</span>
                                <small>Clique no mapa ou use a localizacao atual do aparelho.</small>
                            </div>
                            <?php if ($canManage): ?>
                                <button class="btn btn-secondary btn-small" type="button" data-use-current-location>
                                    <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Localizacao atual
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="coordinate-map" data-coordinate-picker data-map-readonly="<?= $canManage ? 'false' : 'true' ?>" data-default-lat="-14.2350" data-default-lng="-51.9253" data-default-zoom="4"></div>
                        <div class="coordinate-fields">
                            <label class="field">
                                <span>Latitude</span>
                                <input name="latitude" value="<?= e((string)($unit['latitude'] ?? '')) ?>" data-latitude readonly>
                            </label>
                            <label class="field">
                                <span>Longitude</span>
                                <input name="longitude" value="<?= e((string)($unit['longitude'] ?? '')) ?>" data-longitude readonly>
                            </label>
                            <?php if ($canManage): ?>
                                <button class="btn btn-ghost btn-small" type="button" data-clear-coordinates>
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i> Limpar
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card settings-section">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Regras operacionais</span>
                        <h2>Estoque, validade e sessao</h2>
                    </div>
                </div>
                <div class="form-grid">
                    <label class="field">
                        <span>Estoque minimo padrao</span>
                        <input type="number" min="0" name="estoque_minimo_padrao" value="<?= e($settings['estoque_minimo_padrao'] ?? '10') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Dias para alerta de vencimento</span>
                        <input type="number" min="1" max="730" name="validade_alerta_dias" value="<?= e($settings['validade_alerta_dias'] ?? '90') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Email de alerta</span>
                        <input type="email" name="email_alerta" value="<?= e($settings['email_alerta'] ?? '') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Expiracao da sessao (minutos)</span>
                        <input type="number" min="5" max="480" name="sessao_timeout_minutos" value="<?= e($settings['sessao_timeout_minutos'] ?? '30') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                    <label class="field">
                        <span>Zoom inicial do mapa</span>
                        <input type="number" min="3" max="18" name="mapa_zoom" value="<?= e($settings['mapa_zoom'] ?? '12') ?>" <?= !$canManage ? 'readonly' : '' ?>>
                    </label>
                </div>
            </section>

            <section class="card settings-section">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Continuidade</span>
                        <h2>Backup e versao</h2>
                    </div>
                </div>
                <div class="settings-facts">
                    <div><span>Versao</span><strong><?= e(APP_VERSION) ?></strong></div>
                    <div><span>Ultimo backup</span><strong><?= e(($settings['backup_ultimo_em'] ?? '') ? format_datetime_br($settings['backup_ultimo_em']) : 'Ainda nao realizado') ?></strong></div>
                    <div><span>Banco</span><strong><?= e(DB_NAME) ?></strong></div>
                </div>
                <?php if ($canManage): ?>
                    <div class="form-actions">
                        <a class="btn btn-secondary" href="backup_sql.php"><i class="fa-solid fa-database" aria-hidden="true"></i> Gerar SQL</a>
                        <a class="btn btn-secondary" href="api/backup.php"><i class="fa-solid fa-file-code" aria-hidden="true"></i> Gerar JSON</a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="card settings-section">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Controle de acesso</span>
                        <h2>Perfis e permissoes</h2>
                    </div>
                </div>
                <div class="permission-grid">
                    <div><strong>Administrador</strong><span>Todos os modulos, usuarios, configuracoes e backup.</span></div>
                    <div><strong>Gestor</strong><span>Dashboard, relatorios, alertas e central em modo consultivo.</span></div>
                    <div><strong>Farmaceutico</strong><span>Estoque, pacientes, movimentacoes tecnicas, mapas e integracoes.</span></div>
                    <div><strong>Atendente</strong><span>Consulta de estoque e registro exclusivo de saidas.</span></div>
                    <div><strong>Visualizador</strong><span>Painel e medicamentos somente para consulta.</span></div>
                </div>
                <?php if ($canManage): ?>
                    <div class="form-actions">
                        <a class="btn btn-secondary" href="usuarios.php"><i class="fa-solid fa-users-gear" aria-hidden="true"></i> Configurar usuarios</a>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($canManage): ?>
                <div class="settings-savebar">
                    <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Alteracoes registradas na central de notificacoes.</span>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Salvar configuracoes</button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</main>

<?php require __DIR__ . '/inc/footer.php'; ?>
