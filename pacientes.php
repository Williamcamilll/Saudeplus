<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('pacientes.view');

$canManage = user_can_manage_pacientes();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'deactivate') {
    require_paciente_manager();
    require_valid_csrf();

    if (deactivate_paciente((int)($_POST['id'] ?? 0))) {
        flash_set('success', 'Paciente desativado com sucesso.');
    } else {
        flash_set('error', 'Paciente nao encontrado ou ja estava inativo.');
    }

    redirect('pacientes.php');
}

$filters = [
    'q' => trim((string)($_GET['q'] ?? '')),
    'status' => strtoupper(trim((string)($_GET['status'] ?? 'ATIVO'))),
];
$pacientes = load_pacientes($filters);
$allPacientes = load_pacientes();
$flash = flash_get();
$ativos = count(array_filter($allPacientes, static fn(array $item): bool => (bool)$item['ativo']));
?>
<?php $page_title = 'Pacientes | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Gestao assistencial'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap patient-page">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card patient-list-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Assistencia</span>
                    <h1>Pacientes acompanhados</h1>
                    <p class="card-text">Cadastro assistencial e medicamentos vinculados a cada paciente.</p>
                </div>
                <div class="quick-actions">
                    <?php if ($canManage): ?>
                        <a class="btn btn-primary" href="paciente_novo.php"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Novo paciente</a>
                    <?php endif; ?>
                    <a class="btn btn-secondary" href="api/pacientes.php?limit=50"><i class="fa-solid fa-code" aria-hidden="true"></i> API</a>
                </div>
            </div>

            <div class="metric-strip">
                <span class="metric-pill">Ativos: <strong><?= e($ativos) ?></strong></span>
                <span class="metric-pill">Total: <strong><?= e(count($allPacientes)) ?></strong></span>
                <span class="metric-pill">Resultado: <strong><?= e(count($pacientes)) ?></strong></span>
            </div>

            <form class="filter-grid patient-filter-grid" method="get">
                <label class="field">
                    <span>Buscar paciente</span>
                    <input name="q" value="<?= e($filters['q']) ?>" placeholder="Nome, CPF, CNS ou telefone">
                </label>
                <label class="field">
                    <span>Status</span>
                    <select name="status">
                        <option value="">Todos</option>
                        <?php foreach (paciente_status_options() as $status): ?>
                            <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="filter-actions">
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Filtrar</button>
                    <a class="btn btn-secondary" href="pacientes.php?status=ATIVO">Limpar</a>
                </div>
            </form>

            <div class="table-wrap">
                <table class="table table-patients">
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Documentos</th>
                            <th>Contato</th>
                            <th>Nascimento</th>
                            <th>Status</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pacientes)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <strong>Nenhum paciente encontrado.</strong>
                                        <p>Ajuste os filtros ou cadastre o primeiro paciente.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($pacientes as $paciente): ?>
                            <tr>
                                <td data-label="Paciente">
                                    <div class="table-title"><?= e($paciente['nome']) ?></div>
                                    <div class="table-subtitle"><?= e($paciente['cidade'] ?: 'Cidade nao informada') ?><?= $paciente['uf'] ? '/' . e($paciente['uf']) : '' ?></div>
                                </td>
                                <td data-label="Documentos">
                                    <div>CPF: <?= e($paciente['cpf'] ?: '--') ?></div>
                                    <div class="table-subtitle">CNS: <?= e($paciente['cns'] ?: '--') ?></div>
                                </td>
                                <td data-label="Contato">
                                    <div><?= e($paciente['telefone'] ?: '--') ?></div>
                                    <div class="table-subtitle"><?= e($paciente['email'] ?: '--') ?></div>
                                </td>
                                <td data-label="Nascimento"><?= e(format_date_br($paciente['data_nascimento'])) ?></td>
                                <td data-label="Status"><span class="badge <?= $paciente['ativo'] ? 'badge-success' : 'badge-neutral' ?>"><?= $paciente['ativo'] ? 'ATIVO' : 'INATIVO' ?></span></td>
                                <td data-label="Acoes">
                                    <div class="action-group">
                                        <a class="btn btn-small btn-primary" href="paciente.php?id=<?= e($paciente['id']) ?>"><i class="fa-solid fa-address-card" aria-hidden="true"></i> Abrir</a>
                                        <?php if ($canManage): ?>
                                            <a class="btn btn-small btn-secondary" href="paciente_editar.php?id=<?= e($paciente['id']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i> Editar</a>
                                            <?php if ($paciente['ativo']): ?>
                                                <form class="inline-form" method="post" onsubmit="return confirm('Deseja desativar este paciente?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="deactivate">
                                                    <input type="hidden" name="id" value="<?= e($paciente['id']) ?>">
                                                    <button class="btn btn-small btn-danger" type="submit"><i class="fa-solid fa-user-slash" aria-hidden="true"></i> Desativar</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>

<?php require __DIR__ . '/inc/footer.php'; ?>
