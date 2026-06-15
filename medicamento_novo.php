<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_medicamento_manager();

$medicamentos = load_medicamentos();
$error = '';
$form = medicamento_defaults();
$form['estoque_minimo'] = max(0, (int)system_setting('estoque_minimo_padrao', '10'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $form = sanitize_medicamento_input($_POST, next_medicamento_id($medicamentos));

    if ($form['nome'] === '' || $form['principio_ativo'] === '' || $form['dosagem'] === '' || $form['validade'] === '') {
        $error = 'Nome, principio ativo, dosagem e validade sao obrigatorios.';
    } else {
        save_medicamento($form);
        flash_set('success', 'Medicamento cadastrado com sucesso.');
        redirect('medicamentos.php');
    }
}
?>
<?php $page_title = 'Novo medicamento | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Catalogo farmaceutico'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container narrow-container">
        <section class="card medicine-form-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Inclusao no catalogo</span>
                    <h1>Cadastrar medicamento</h1>
                    <p class="card-text">
                        Registre lote, validade, fornecedor, local e saldo inicial do medicamento.
                    </p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="form-grid medicine-form" data-medicamento-form>
                <?= csrf_field() ?>

                <div class="form-section-title field-full">
                    <i class="fa-solid fa-capsules" aria-hidden="true"></i>
                    <div>
                        <strong>Identificacao</strong>
                        <span>Dados principais usados para consulta e prescricao interna.</span>
                    </div>
                </div>

                <label class="field">
                    <span>Nome *</span>
                    <input name="nome" required value="<?= e($form['nome']) ?>" placeholder="Ex.: Ibuprofeno">
                </label>

                <label class="field">
                    <span>Categoria</span>
                    <input name="categoria" value="<?= e($form['categoria']) ?>" placeholder="Ex.: Analgesico">
                </label>

                <label class="field">
                    <span>Principio ativo *</span>
                    <input name="principio_ativo" required value="<?= e($form['principio_ativo']) ?>" placeholder="Ex.: Ibuprofeno" list="dcb-suggestions" data-dcb-input>
                    <small class="field-hint" data-dcb-status>Digite para consultar a lista DCB vigente da ANVISA.</small>
                </label>
                <datalist id="dcb-suggestions"></datalist>

                <label class="field">
                    <span>Dosagem *</span>
                    <input name="dosagem" required value="<?= e($form['dosagem']) ?>" placeholder="Ex.: 600 mg">
                </label>

                <label class="field">
                    <span>Apresentacao</span>
                    <input name="apresentacao" value="<?= e($form['apresentacao']) ?>" placeholder="Ex.: Comprimido">
                </label>

                <div class="form-section-title field-full">
                    <i class="fa-solid fa-truck-medical" aria-hidden="true"></i>
                    <div>
                        <strong>Origem e rastreabilidade</strong>
                        <span>Fornecedor, lote, fabricante e registro para conferencia do item.</span>
                    </div>
                </div>

                <label class="field">
                    <span>Fabricante</span>
                    <input name="fabricante" value="<?= e($form['fabricante']) ?>" placeholder="Laboratorio responsavel">
                </label>

                <label class="field">
                    <span>Fornecedor</span>
                    <input name="fornecedor" value="<?= e($form['fornecedor']) ?>" placeholder="Distribuidor da unidade">
                </label>

                <label class="field">
                    <span>Lote</span>
                    <input name="lote" value="<?= e($form['lote']) ?>" placeholder="Codigo do lote">
                </label>

                <label class="field">
                    <span>Registro ANVISA</span>
                    <div class="lookup-field">
                        <input name="registro_anvisa" value="<?= e($form['registro_anvisa']) ?>" placeholder="Numero do registro" data-anvisa-registro>
                        <button class="btn btn-secondary" type="button" data-anvisa-lookup>Buscar ANVISA</button>
                    </div>
                    <small class="field-hint" data-anvisa-status>Use o registro para preencher dados ja conhecidos.</small>
                </label>

                <label class="field">
                    <span>Local de armazenamento</span>
                    <input name="localizacao" value="<?= e($form['localizacao']) ?>" placeholder="Prateleira, armario ou geladeira">
                </label>

                <div class="form-section-title field-full">
                    <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    <div>
                        <strong>Estoque e validade</strong>
                        <span>Quantidade, minimo operacional, preco e situacao do cadastro.</span>
                    </div>
                </div>

                <label class="field">
                    <span>Validade *</span>
                    <input type="date" name="validade" required value="<?= e($form['validade']) ?>">
                </label>

                <label class="field">
                    <span>Status</span>
                    <select name="status">
                        <?php foreach (medicamento_status_options() as $status): ?>
                            <option value="<?= e($status) ?>" <?= $form['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field">
                    <span>Estoque atual</span>
                    <input type="number" min="0" name="estoque" value="<?= e($form['estoque']) ?>" data-stock-input>
                </label>

                <label class="field">
                    <span>Estoque minimo</span>
                    <input type="number" min="0" name="estoque_minimo" value="<?= e($form['estoque_minimo']) ?>" data-min-stock-input>
                </label>

                <label class="field">
                    <span>Preco unitario</span>
                    <input name="preco" value="<?= e(number_format((float)$form['preco'], 2, ',', '')) ?>" placeholder="Ex.: 19,90">
                </label>

                <div class="form-section-title field-full">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <div>
                        <strong>Regras de acompanhamento</strong>
                        <span>Marque controles especiais usados nos alertas e filtros.</span>
                    </div>
                </div>

                <label class="field checkbox-field">
                    <input type="checkbox" name="controlado" value="1" <?= $form['controlado'] ? 'checked' : '' ?>>
                    <span>Medicamento controlado</span>
                </label>

                <label class="field checkbox-field">
                    <input type="checkbox" name="uso_regular" value="1" <?= $form['uso_regular'] ? 'checked' : '' ?>>
                    <span>Uso regular</span>
                </label>

                <div class="stock-preview" data-stock-preview>
                    Informe o estoque atual e o estoque minimo para acompanhar a situacao do item.
                </div>

                <div class="form-section-title field-full">
                    <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                    <div>
                        <strong>Observacoes internas</strong>
                        <span>Oriente a equipe sobre cuidados, armazenamento ou detalhes do cadastro.</span>
                    </div>
                </div>

                <label class="field field-full">
                    <span>Observacoes</span>
                    <textarea name="descricao" rows="4" placeholder="Registre orientacoes internas, observacoes ou detalhes do cadastro"><?= e($form['descricao']) ?></textarea>
                </label>

                <div class="form-actions field-full">
                    <button class="btn btn-primary" type="submit">Salvar cadastro</button>
                    <a class="btn btn-secondary" href="medicamentos.php">Cancelar</a>
                </div>
            </form>
        </section>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
