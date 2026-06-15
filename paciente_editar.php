<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('pacientes.manage');
require_paciente_manager();

$id = (int)($_GET['id'] ?? 0);
$paciente = find_paciente_by_id($id);

if (!$paciente) {
    http_response_code(404);
    exit('Paciente nao encontrado.');
}

$error = '';
$form = sanitize_paciente_input([], $paciente);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $form = sanitize_paciente_input($_POST, $paciente);

    try {
        update_paciente($form);
        flash_set('success', 'Paciente atualizado com sucesso.');
        redirect('paciente.php?id=' . $id);
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        $error = 'CPF ou CNS ja cadastrado para outro paciente.';
    }
}
?>
<?php $page_title = 'Editar paciente | ' . APP_NAME; ?>
<?php $page_assets = ['leaflet' => true]; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Gestao assistencial'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container narrow-container">
        <section class="card patient-form-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Atualizacao assistencial</span>
                    <h1>Editar paciente</h1>
                    <p class="card-text">Atualize os dados de <?= e($paciente['nome']) ?>.</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php require __DIR__ . '/inc/paciente_form.php'; ?>
        </section>
    </div>
</main>

<?php require __DIR__ . '/inc/footer.php'; ?>
