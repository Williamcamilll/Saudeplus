<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('pacientes.manage');
require_paciente_manager();

$error = '';
$form = sanitize_paciente_input([]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $form = sanitize_paciente_input($_POST);

    try {
        $id = create_paciente($form);
        flash_set('success', 'Paciente cadastrado com sucesso.');
        redirect('paciente.php?id=' . $id);
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        $error = 'CPF ou CNS ja cadastrado para outro paciente.';
    }
}
?>
<?php $page_title = 'Novo paciente | ' . APP_NAME; ?>
<?php $page_assets = ['leaflet' => true]; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Gestao assistencial'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container narrow-container">
        <section class="card patient-form-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Admissao assistencial</span>
                    <h1>Novo paciente</h1>
                    <p class="card-text">Cadastre identificacao, contato e informacoes para acompanhamento farmaceutico.</p>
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
