<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('alertas.view');

$medicamentos = load_medicamentos();
sync_alertas($medicamentos);
sync_system_notifications($medicamentos);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    resolve_system_notification((int)($_POST['notification_id'] ?? 0));
    flash_set('success', 'Notificacao marcada como resolvida.');
    redirect('alertas.php');
}

$tipo = strtoupper(trim((string)($_GET['tipo'] ?? '')));
$alertas = load_alertas($tipo, false, 200);
$allAlertas = load_alertas('', false, 300);
$systemNotifications = load_system_notifications(false, 100);
$flash = flash_get();
$counts = [
    'VENCIDO' => 0,
    'ESTOQUE' => 0,
    'VALIDADE' => 0,
    'CONTROLADO' => 0,
];

foreach ($allAlertas as $alerta) {
    if (isset($counts[$alerta['tipo']])) {
        $counts[$alerta['tipo']]++;
    }
}
?>
<?php $page_title = 'Alertas | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Notificacoes operacionais'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap alerts-page">
    <div class="container alerts-shell">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <section class="alerts-header">
            <div>
                <span class="section-eyebrow">Monitoramento preventivo</span>
                <h1>Central de alertas operacionais</h1>
                <p>Prioridades de validade, ruptura de estoque e controle especial calculadas pelo banco central.</p>
            </div>
            <div class="alerts-header-actions">
                <span class="alerts-total"><strong><?= e(count($allAlertas) + count($systemNotifications)) ?></strong> alertas ativos</span>
                <a class="btn btn-secondary" href="api/alertas.php?limit=100"><i class="fa-solid fa-code" aria-hidden="true"></i> API</a>
            </div>
        </section>

        <section class="alerts-summary">
            <?php foreach ($counts as $label => $count): ?>
                <a href="alertas.php?tipo=<?= e($label) ?>" class="<?= $tipo === $label ? 'is-active' : '' ?>">
                    <span><?= e($label) ?></span>
                    <strong><?= e($count) ?></strong>
                </a>
            <?php endforeach; ?>
        </section>

        <section class="card alerts-list-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Prioridades abertas</span>
                    <h2><?= $tipo ? 'Alertas de ' . e($tipo) : 'Todos os alertas ativos' ?></h2>
                </div>
                <?php if ($tipo): ?><a class="btn btn-secondary" href="alertas.php">Limpar filtro</a><?php endif; ?>
            </div>

            <?php if (empty($alertas)): ?>
                <div class="empty-state">
                    <strong>Nenhum alerta neste filtro.</strong>
                    <p>O estoque esta regular para o tipo selecionado.</p>
                </div>
            <?php else: ?>
                <div class="alerts-list">
                    <?php foreach ($alertas as $alerta): ?>
                        <?php
                        $icon = match ($alerta['tipo']) {
                            'VENCIDO' => 'fa-calendar-xmark',
                            'ESTOQUE' => 'fa-box-open',
                            'VALIDADE' => 'fa-calendar-day',
                            default => 'fa-shield-halved',
                        };
                        ?>
                        <a href="medicamento.php?id=<?= e($alerta['medicamento_id']) ?>" class="alert-notification alert-notification-<?= strtolower(e($alerta['tipo'])) ?>">
                            <i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i>
                            <span>
                                <strong><?= e($alerta['medicamento']) ?></strong>
                                <small><?= e($alerta['mensagem']) ?></small>
                            </span>
                            <b><?= e($alerta['tipo']) ?></b>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card alerts-list-card system-notifications-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Sistema, seguranca e backup</span>
                    <h2>Notificacoes da plataforma</h2>
                </div>
                <span class="badge badge-info"><?= e(count($systemNotifications)) ?> abertas</span>
            </div>

            <?php if (!$systemNotifications): ?>
                <div class="empty-state">
                    <strong>Nenhuma notificacao de sistema aberta.</strong>
                    <p>Backups, seguranca e disponibilidade estao sem ocorrencias pendentes.</p>
                </div>
            <?php else: ?>
                <div class="alerts-list">
                    <?php foreach ($systemNotifications as $notification): ?>
                        <?php
                        $icon = match ($notification['tipo']) {
                            'BACKUP' => 'fa-cloud-arrow-down',
                            'BANCO' => 'fa-database',
                            'SEGURANCA' => 'fa-user-shield',
                            'ESTOQUE' => 'fa-box-open',
                            'VALIDADE' => 'fa-calendar-day',
                            'VENCIDO' => 'fa-calendar-xmark',
                            default => 'fa-circle-info',
                        };
                        ?>
                        <div class="alert-notification system-notification is-<?= strtolower(e($notification['nivel'])) ?>">
                            <i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i>
                            <span>
                                <strong><?= e($notification['titulo']) ?></strong>
                                <small><?= e($notification['mensagem']) ?> · <?= e(format_datetime_br($notification['updated_at'])) ?></small>
                            </span>
                            <b><?= e($notification['tipo']) ?></b>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="notification_id" value="<?= e($notification['id']) ?>">
                                <button class="icon-button" type="submit" aria-label="Marcar como resolvida" title="Marcar como resolvida">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require __DIR__ . '/inc/footer.php'; ?>
