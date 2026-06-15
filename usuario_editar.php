<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_user_manager();

$currentUser = current_user();
$id = (int)($_GET['id'] ?? 0);
$user = find_user_by_id($id);

if (!$user) {
    flash_set('error', 'Usuario nao encontrado.');
    redirect('usuarios.php');
}

$error = '';
$form = [
    'id' => (int)$user['id'],
    'name' => $user['name'],
    'username' => $user['username'],
    'role' => $user['role'],
    'active' => (int)($user['ativo'] ?? 0),
    'password' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    if (($_POST['action'] ?? '') === 'delete') {
        if ($id === (int)$currentUser['id']) {
            flash_set('error', 'Voce nao pode desativar o proprio usuario.');
        } elseif (delete_user_by_id($id)) {
            flash_set('success', 'Usuario desativado com sucesso.');
        } else {
            flash_set('error', 'Nao foi possivel desativar o usuario selecionado.');
        }

        redirect('usuarios.php');
    }

    $form = sanitize_user_input($_POST, $user);

    if ($id === (int)$currentUser['id']) {
        $form['active'] = 1;
        $form['role'] = $user['role'];
    }

    if ($form['name'] === '' || $form['username'] === '') {
        $error = 'Nome e usuario sao obrigatorios.';
    } elseif ($form['password'] !== '' && strlen($form['password']) < 10) {
        $error = 'A nova senha deve ter pelo menos 10 caracteres.';
    } else {
        try {
            update_user($form);

            if ($id === (int)$currentUser['id']) {
                $_SESSION['user']['name'] = $form['name'];
                $_SESSION['user']['username'] = $form['username'];
                $_SESSION['user']['role'] = $form['role'];
            }

            flash_set('success', 'Usuario atualizado com sucesso.');
            redirect('usuarios.php');
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            $error = 'Ja existe um usuario com esse login.';
        }
    }
}
?>
<?php $page_title = 'Editar usuario | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Seguranca e acesso'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container narrow-container">
        <section class="card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Administracao</span>
                    <h1>Editar usuario</h1>
                    <p class="card-text">Atualize o acesso, perfil e status do usuario selecionado.</p>
                </div>
                <span class="badge <?= (int)($user['ativo'] ?? 0) === 1 ? 'badge-success' : 'badge-neutral' ?>">
                    <?= (int)($user['ativo'] ?? 0) === 1 ? 'Ativo' : 'Inativo' ?>
                </span>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="form-grid">
                <?= csrf_field() ?>

                <label class="field">
                    <span>Nome *</span>
                    <input name="name" required value="<?= e($form['name']) ?>">
                </label>

                <label class="field">
                    <span>Usuario *</span>
                    <input name="username" required value="<?= e($form['username']) ?>">
                </label>

                <label class="field">
                    <span>Nova senha</span>
                    <input type="password" name="password" placeholder="Deixe em branco para manter">
                </label>

                <label class="field">
                    <span>Perfil</span>
                    <select name="role" <?= $id === (int)$currentUser['id'] ? 'disabled' : '' ?>>
                        <?php foreach (user_role_options() as $role): ?>
                            <option value="<?= e($role) ?>" <?= $form['role'] === $role ? 'selected' : '' ?>><?= e($role) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($id === (int)$currentUser['id']): ?>
                        <input type="hidden" name="role" value="<?= e($user['role']) ?>">
                    <?php endif; ?>
                </label>

                <label class="field checkbox-field field-full">
                    <input type="checkbox" name="active" value="1" <?= $form['active'] ? 'checked' : '' ?> <?= $id === (int)$currentUser['id'] ? 'disabled' : '' ?>>
                    <span>Usuario ativo</span>
                    <?php if ($id === (int)$currentUser['id']): ?>
                        <input type="hidden" name="active" value="1">
                    <?php endif; ?>
                </label>

                <div class="form-actions field-full">
                    <button class="btn btn-primary" type="submit">Salvar alteracoes</button>
                    <a class="btn btn-secondary" href="usuarios.php">Cancelar</a>
                    <?php if ($id !== (int)$currentUser['id'] && (int)($user['ativo'] ?? 0) === 1): ?>
                        <button class="btn btn-danger" type="submit" name="action" value="delete" onclick='return confirm("Deseja desativar este usuario?");'>Desativar</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
