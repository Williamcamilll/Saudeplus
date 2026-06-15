<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_user_manager();

$currentUser = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_valid_csrf();

    $id = (int)($_POST['id'] ?? 0);

    if ($id === (int)$currentUser['id']) {
        flash_set('error', 'Voce nao pode desativar o proprio usuario.');
    } elseif (delete_user_by_id($id)) {
        flash_set('success', 'Usuario desativado com sucesso.');
    } else {
        flash_set('error', 'Nao foi possivel localizar o usuario selecionado.');
    }

    redirect('usuarios.php');
}

$users = load_all_users();
$flash = flash_get();
$activeUsers = count(array_filter($users, static fn(array $user): bool => (int)($user['ativo'] ?? 0) === 1));
$administradores = count(array_filter($users, static fn(array $user): bool => (int)($user['ativo'] ?? 0) === 1 && $user['role'] === 'Administrador'));
$accessMatrix = [
    ['role' => 'Administrador', 'scope' => 'Administracao total', 'description' => 'Usuarios, configuracoes, banco, backup, auditoria e toda a operacao.'],
    ['role' => 'Gestor', 'scope' => 'Gestao e indicadores', 'description' => 'Dashboard, relatorios, alertas, estoque consultivo e central de dados.'],
    ['role' => 'Farmaceutico', 'scope' => 'Operacao tecnica', 'description' => 'Estoque, pacientes, entradas, saidas, perdas, alertas, mapas e integracoes.'],
    ['role' => 'Atendente', 'scope' => 'Dispensacao', 'description' => 'Consulta de estoque e registro de saidas, sem acesso a pacientes e administracao.'],
    ['role' => 'Visualizador', 'scope' => 'Somente leitura', 'description' => 'Painel e consulta de medicamentos, sem alteracoes operacionais.'],
];
?>
<?php $page_title = 'Usuarios | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Seguranca e acesso'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card user-admin-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Controle de acesso</span>
                    <h1>Equipe e permissoes</h1>
                    <p class="card-text">
                        Gerencie contas, perfis e permissoes para estoque, assistencia e administracao.
                    </p>
                </div>
                <div class="quick-actions">
                    <a class="btn btn-primary" href="usuario_novo.php"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Novo usuario</a>
                    <a class="btn btn-secondary" href="api/usuarios.php"><i class="fa-solid fa-code" aria-hidden="true"></i> API</a>
                </div>
            </div>

            <div class="metric-strip">
                <span class="metric-pill">Usuarios ativos: <strong><?= e($activeUsers) ?></strong></span>
                <span class="metric-pill">Administradores: <strong><?= e($administradores) ?></strong></span>
                <span class="metric-pill">Total cadastrado: <strong><?= e(count($users)) ?></strong></span>
            </div>

            <div class="access-matrix" aria-label="Matriz de acesso por perfil">
                <?php foreach ($accessMatrix as $access): ?>
                    <div>
                        <span class="badge badge-info"><?= e($access['role']) ?></span>
                        <strong><?= e($access['scope']) ?></strong>
                        <small><?= e($access['description']) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="table-wrap">
                <table class="table table-users">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Perfil</th>
                            <th>Status</th>
                            <th>Criado em</th>
                            <th>Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>#<?= e($user['id']) ?></td>
                            <td>
                                <div class="table-title"><?= e($user['name']) ?></div>
                                <div class="table-subtitle"><?= e($user['username']) ?></div>
                            </td>
                            <td><span class="badge badge-info"><?= e($user['role']) ?></span></td>
                            <td>
                                <?php if ((int)($user['ativo'] ?? 0) === 1): ?>
                                    <span class="badge badge-success">Ativo</span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(format_datetime_br($user['created_at'])) ?></td>
                            <td>
                                <div class="action-group">
                                    <a class="btn btn-small btn-primary" href="usuario_editar.php?id=<?= e($user['id']) ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Editar</a>
                                    <?php if ((int)($user['ativo'] ?? 0) === 1 && (int)$user['id'] !== (int)$currentUser['id']): ?>
                                        <form class="inline-form" method="post" onsubmit='return confirm("Deseja desativar este usuario?");'>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                                            <button class="btn btn-small btn-danger" type="submit"><i class="fa-solid fa-user-slash" aria-hidden="true"></i> Desativar</button>
                                        </form>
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
