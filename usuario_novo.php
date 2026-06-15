<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_user_manager();

$error = '';
$form = [
    'name' => '',
    'username' => '',
    'role' => 'Atendente',
    'active' => 1,
    'password' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $form = sanitize_user_input($_POST);

    if ($form['name'] === '' || $form['username'] === '' || $form['password'] === '') {
        $error = 'Nome, usuario e senha sao obrigatorios.';
    } elseif (strlen($form['password']) < 10) {
        $error = 'A senha deve ter pelo menos 10 caracteres.';
    } else {
        try {
            create_user($form);
            flash_set('success', 'Usuario cadastrado com sucesso.');
            redirect('usuarios.php');
        } catch (PDOException $exception) {
            $error = 'Ja existe um usuario com esse login.';
        }
    }
}
?>
<?php $page_title = 'Novo usuario | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Seguranca e acesso'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container narrow-container">
        <section class="card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Administracao</span>
                    <h1>Novo usuario</h1>
                    <p class="card-text">Crie um acesso para a equipe e defina o perfil de permissao.</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="form-grid">
                <?= csrf_field() ?>

                <label class="field">
                    <span>Nome *</span>
                    <input name="name" required value="<?= e($form['name']) ?>" placeholder="Ex.: Maria Souza">
                </label>

                <label class="field">
                    <span>Usuario *</span>
                    <input name="username" required value="<?= e($form['username']) ?>" placeholder="Ex.: maria">
                </label>

                <label class="field">
                    <span>Senha *</span>
                    <input type="password" name="password" required placeholder="Minimo 6 caracteres">
                </label>

                <label class="field">
                    <span>Perfil</span>
                    <select name="role">
                        <?php foreach (user_role_options() as $role): ?>
                            <option value="<?= e($role) ?>" <?= $form['role'] === $role ? 'selected' : '' ?>><?= e($role) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field checkbox-field field-full">
                    <input type="checkbox" name="active" value="1" <?= $form['active'] ? 'checked' : '' ?>>
                    <span>Usuario ativo</span>
                </label>

                <div class="form-actions field-full">
                    <button class="btn btn-primary" type="submit">Salvar usuario</button>
                    <a class="btn btn-secondary" href="usuarios.php">Cancelar</a>
                </div>
            </form>
        </section>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
