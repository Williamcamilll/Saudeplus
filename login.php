<?php
require_once __DIR__ . '/inc/functions.php';

ensure_data_setup();

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';

if (isset($_GET['expired'])) {
    $error = 'Sua sessao expirou por inatividade. Entre novamente.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $acceptedLegal = !empty($_POST['aceite_legal']);
    $rateLimit = login_rate_limit_status($username);

    if (!$acceptedLegal) {
        $error = 'Confirme a leitura dos Termos de Uso e da Politica de Privacidade.';
    } elseif ($rateLimit['blocked']) {
        $error = 'Muitas tentativas de acesso. Aguarde 15 minutos e tente novamente.';
    } else {
    $users = load_users();
    $found = null;

    foreach ($users as $user) {
        if (($user['username'] ?? '') === $username && password_verify($password, $user['password'] ?? '')) {
            $found = $user;
            break;
        }
    }

    if ($found) {
        record_login_attempt($username, true);
        session_regenerate_id(true);
        unset($_SESSION['_csrf_token']);

        $_SESSION['user'] = [
            'id' => $found['id'],
            'username' => $found['username'],
            'name' => $found['name'],
            'role' => $found['role'] ?? 'Usuario',
        ];
        $_SESSION['_last_activity'] = time();
        record_legal_acceptance((int)$found['id']);

        flash_set('success', 'Acesso realizado com sucesso.');
        redirect('dashboard.php');
    }

    record_login_attempt($username, false);
    $error = 'Usuario ou senha invalidos.';
    }
}
?>
<?php $page_title = 'Acesso | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<body class="login-page">
<main id="main-content" role="main" class="login-shell">
    <section class="login-showcase">
        <div class="login-showcase-top">
            <div class="login-brandbar">
                <div class="login-brandmark"><img src="<?= asset_path('favicon.svg') ?>" alt="" aria-hidden="true"></div>
                <div>
                    <span class="hero-pill"><?= APP_NAME ?></span>
                    <h1>Gestao farmaceutica conectada</h1>
                </div>
            </div>

            <p class="hero-lead">
                Estoque, pacientes, dispensacoes, alertas e integracoes em uma plataforma
                segura, responsiva e conectada ao banco central.
            </p>
        </div>

        <div class="login-highlight-grid">
            <article class="login-highlight-card">
                <strong>Saldos atualizados</strong>
                <span>Veja quantidade disponivel, estoque minimo e itens abaixo do limite.</span>
            </article>
            <article class="login-highlight-card">
                <strong>Validade e lote</strong>
                <span>Consulte vencimentos, lote, local de armazenamento e itens controlados.</span>
            </article>
            <article class="login-highlight-card">
                <strong>Movimentacao registrada</strong>
                <span>Registre entradas e saidas para manter o historico de consumo.</span>
            </article>
        </div>

        <div class="login-showcase-footer">
            <div class="login-status-card">
                <span class="status-label">Painel</span>
                <strong>Estoque e validade</strong>
                <p>Indicadores de saldo, vencimento, reposicao e movimentacoes recentes.</p>
            </div>
            <div class="login-status-card">
                <span class="status-label">Operacao</span>
                <strong>Farmacia da unidade</strong>
                <p>Consulta rapida para conferencia de medicamentos, lotes e disponibilidade.</p>
            </div>
        </div>
    </section>

    <section class="login-card">
        <div class="login-card-header">
            <span class="section-eyebrow">Acesso interno</span>
            <h2>Entrar no sistema</h2>
            <p>Informe suas credenciais para acessar a operacao farmaceutica e assistencial.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error" data-autohide><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack" autocomplete="off">
            <?= csrf_field() ?>

            <label class="field">
                <span>Usuario</span>
                <input name="username" required autofocus placeholder="Digite seu usuario">
            </label>

            <label class="field">
                <span>Senha</span>
                <div class="password-field">
                    <input type="password" name="password" required placeholder="Digite sua senha">
                    <button type="button" class="password-toggle" data-toggle-password>Mostrar</button>
                </div>
            </label>

            <label class="legal-consent">
                <input type="checkbox" name="aceite_legal" value="1" required>
                <span>Li e concordo com os <a href="termos_uso.php" target="_blank">Termos de Uso</a> e a <a href="politica_privacidade.php" target="_blank">Politica de Privacidade</a>.</span>
            </label>

            <button type="submit" class="btn btn-primary btn-block">Acessar painel</button>
        </form>

        <div class="login-footer">
            <div class="mini-stat">
                <strong>Estoque</strong>
                <span>saldos e minimo</span>
            </div>
            <div class="mini-stat">
                <strong>Validade</strong>
                <span>vencimentos</span>
            </div>
            <div class="mini-stat">
                <strong>Cadastro</strong>
                <span>lotes e registro</span>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
