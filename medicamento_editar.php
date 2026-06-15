<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_medicamento_manager();

$id = (int)($_GET['id'] ?? 0);
$medicamentos = load_medicamentos();
$index = find_medicamento_index_by_id($medicamentos, $id);

if ($index === null) {
    flash_set('error', 'Medicamento nao encontrado.');
    redirect('medicamentos.php');
}

$error = '';
$form = normalize_medicamento($medicamentos[$index]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    if (($_POST['action'] ?? '') === 'delete') {
        if (delete_medicamento_by_id($id)) {
            flash_set('success', 'Medicamento excluido com sucesso.');
        } else {
            flash_set('error', 'Nao foi possivel excluir o medicamento selecionado.');
        }
        redirect('medicamentos.php');
    }

    $form = sanitize_medicamento_input($_POST, $id, $form);

    if ($form['nome'] === '' || $form['principio_ativo'] === '' || $form['dosagem'] === '' || $form['validade'] === '') {
        $error = 'Nome, principio ativo, dosagem e validade sao obrigatorios.';
    } else {
        save_medicamento($form);
        flash_set('success', 'Cadastro atualizado com sucesso.');
        redirect('medicamento.php?id=' . $id);
    }
}
?>
<?php $page_title = 'Editar medicamento | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Catalogo farmaceutico'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container narrow-container">
        <section class="card medicine-form-card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Revisao do cadastro</span>
                    <h1>Editar medicamento</h1>
                    <p class="card-text">
                        Atualize lote, validade, fornecedor, local, estoque minimo e dados de rastreabilidade.
                    </p>
                </div>
                <span class="badge badge-soft">Ultima atualizacao em <?= e(format_datetime_br($form['updated_at'])) ?></span>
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
                    <input name="nome" required value="<?= e($form['nome']) ?>">
                </label>

                <label class="field">
                    <span>Categoria</span>
                    <input name="categoria" value="<?= e($form['categoria']) ?>">
                </label>

                <label class="field">
                    <span>Principio ativo *</span>
                    <input name="principio_ativo" required value="<?= e($form['principio_ativo']) ?>" list="dcb-suggestions" data-dcb-input>
                    <small class="field-hint" data-dcb-status>Digite para consultar a lista DCB vigente da ANVISA.</small>
                </label>
                <datalist id="dcb-suggestions"></datalist>

                <label class="field">
                    <span>Dosagem *</span>
                    <input name="dosagem" required value="<?= e($form['dosagem']) ?>">
                </label>

                <label class="field">
                    <span>Apresentacao</span>
                    <input name="apresentacao" value="<?= e($form['apresentacao']) ?>">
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
                    <input name="fabricante" value="<?= e($form['fabricante']) ?>">
                </label>

                <label class="field">
                    <span>Fornecedor</span>
                    <input name="fornecedor" value="<?= e($form['fornecedor']) ?>">
                </label>

                <label class="field">
                    <span>Lote</span>
                    <input name="lote" value="<?= e($form['lote']) ?>">
                </label>

                <label class="field">
                    <span>Registro ANVISA</span>
                    <div class="lookup-field">
                        <input name="registro_anvisa" value="<?= e($form['registro_anvisa']) ?>" data-anvisa-registro>
                        <button class="btn btn-secondary" type="button" data-anvisa-lookup>Buscar ANVISA</button>
                    </div>
                    <small class="field-hint" data-anvisa-status>Use o registro para preencher dados ja conhecidos.</small>
                </label>

                <label class="field">
                    <span>Local de armazenamento</span>
                    <input name="localizacao" value="<?= e($form['localizacao']) ?>">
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
                    <input name="preco" value="<?= e(number_format((float)$form['preco'], 2, ',', '')) ?>">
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
                    <textarea name="descricao" rows="4"><?= e($form['descricao']) ?></textarea>
                </label>

                <div class="form-actions field-full">
                    <button class="btn btn-primary" type="submit">Salvar alteracoes</button>
                    <a class="btn btn-secondary" href="medicamento.php?id=<?= e($id) ?>">Cancelar</a>
                    <button class="btn btn-danger" type="submit" name="action" value="delete" onclick='return confirmDelete(<?= json_encode($form['nome'], JSON_UNESCAPED_UNICODE) ?>);'>Excluir</button>
                </div>
            </form>
        </section>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
