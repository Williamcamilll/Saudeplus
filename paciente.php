<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('pacientes.view');

$id = (int)($_GET['id'] ?? 0);
$paciente = find_paciente_by_id($id);

if (!$paciente) {
    http_response_code(404);
    exit('Paciente nao encontrado.');
}

$canManage = user_can_manage_pacientes();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_paciente_manager();
    require_valid_csrf();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'add_medicine') {
            $_POST['paciente_id'] = $id;
            create_paciente_medicamento($_POST, (int)current_user()['id']);
            flash_set('success', 'Medicamento dispensado, vinculado ao paciente e baixado do estoque.');
            redirect('paciente.php?id=' . $id);
        }

        if ($action === 'update_medicine_status') {
            if (!update_paciente_medicamento_status((int)($_POST['vinculo_id'] ?? 0), (string)($_POST['status'] ?? ''), $id)) {
                throw new InvalidArgumentException('Nao foi possivel atualizar o acompanhamento.');
            }

            flash_set('success', 'Status do medicamento atualizado.');
            redirect('paciente.php?id=' . $id);
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$vinculos = load_paciente_medicamentos($id);
$medicamentos = array_values(array_filter(
    load_medicamentos(),
    static fn(array $medicamento): bool => $medicamento['status'] !== 'INATIVO'
));
$flash = flash_get();
$ativos = count(array_filter($vinculos, static fn(array $item): bool => $item['status'] === 'ATIVO'));
?>
<?php $page_title = 'Paciente | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Gestao assistencial'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap patient-page">
    <div class="container patient-detail-shell">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="patient-profile">
            <div class="patient-avatar" aria-hidden="true"><i class="fa-solid fa-user"></i></div>
            <div>
                <span class="section-eyebrow">Ficha assistencial</span>
                <h1><?= e($paciente['nome']) ?></h1>
                <p>CPF <?= e($paciente['cpf'] ?: '--') ?> | CNS <?= e($paciente['cns'] ?: '--') ?></p>
                <div class="badge-row">
                    <span class="badge <?= $paciente['ativo'] ? 'badge-success' : 'badge-neutral' ?>"><?= $paciente['ativo'] ? 'ATIVO' : 'INATIVO' ?></span>
                    <span class="badge badge-info"><?= e($ativos) ?> medicamento(s) ativo(s)</span>
                </div>
            </div>
            <div class="patient-profile-actions">
                <?php if ($canManage): ?>
                    <a class="btn btn-primary" href="paciente_editar.php?id=<?= e($id) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i> Editar</a>
                <?php endif; ?>
                <a class="btn btn-secondary" href="api/paciente.php?id=<?= e($id) ?>"><i class="fa-solid fa-code" aria-hidden="true"></i> Ver JSON</a>
                <a class="btn btn-secondary" href="pacientes.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Pacientes</a>
            </div>
        </section>

        <section class="patient-info-grid">
            <article class="card">
                <span class="section-eyebrow">Identificacao</span>
                <h2>Dados pessoais</h2>
                <dl class="patient-data-list">
                    <div><dt>Nascimento</dt><dd><?= e(format_date_br($paciente['data_nascimento'])) ?></dd></div>
                    <div><dt>Sexo</dt><dd><?= e($paciente['sexo'] ?: '--') ?></dd></div>
                    <div><dt>Telefone</dt><dd><?= e($paciente['telefone'] ?: '--') ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($paciente['email'] ?: '--') ?></dd></div>
                </dl>
            </article>
            <article class="card">
                <span class="section-eyebrow">Localizacao</span>
                <h2>Endereco e observacoes</h2>
                <dl class="patient-data-list">
                    <div><dt>CEP</dt><dd><?= e($paciente['cep'] ?: '--') ?></dd></div>
                    <div><dt>Endereco</dt><dd><?= e($paciente['endereco'] ?: '--') ?></dd></div>
                    <div><dt>Bairro</dt><dd><?= e($paciente['bairro'] ?: '--') ?></dd></div>
                    <div><dt>Cidade/UF</dt><dd><?= e(trim(($paciente['cidade'] ?? '') . '/' . ($paciente['uf'] ?? ''), '/') ?: '--') ?></dd></div>
                    <?php if ($paciente['latitude'] !== null && $paciente['longitude'] !== null && user_can('mapas.view')): ?>
                        <div><dt>Mapa</dt><dd><a href="mapa.php"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Ver localizacao autorizada</a></dd></div>
                    <?php endif; ?>
                    <div><dt>Observacoes</dt><dd><?= e($paciente['observacoes'] ?: '--') ?></dd></div>
                </dl>
            </article>
        </section>

        <?php if ($canManage): ?>
            <section class="card patient-medication-form-card">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Tratamento</span>
                        <h2>Dispensar e vincular medicamento</h2>
                        <p class="card-text">A quantidade entregue sera baixada do estoque e registrada nas movimentacoes.</p>
                    </div>
                </div>

                <form method="post" class="form-grid">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_medicine">

                    <label class="field">
                        <span>Medicamento *</span>
                        <select name="medicamento_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($medicamentos as $medicamento): ?>
                                <option value="<?= e($medicamento['id']) ?>" <?= (int)$medicamento['estoque'] <= 0 ? 'disabled' : '' ?>>
                                    <?= e($medicamento['nome']) ?> | <?= e($medicamento['dosagem']) ?> | estoque <?= e($medicamento['estoque']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="field">
                        <span>Quantidade dispensada *</span>
                        <input type="number" min="1" name="quantidade_dispensada" required value="1">
                    </label>

                    <label class="field">
                        <span>Prescricao</span>
                        <input name="prescricao" placeholder="Ex.: receita medica 2026-001">
                    </label>

                    <label class="field">
                        <span>Posologia</span>
                        <input name="posologia" placeholder="Ex.: 1 comprimido">
                    </label>

                    <label class="field">
                        <span>Frequencia</span>
                        <input name="frequencia" placeholder="Ex.: a cada 8 horas">
                    </label>

                    <label class="field">
                        <span>Data de inicio</span>
                        <input type="date" name="data_inicio" value="<?= e(date('Y-m-d')) ?>">
                    </label>

                    <label class="field">
                        <span>Data de fim</span>
                        <input type="date" name="data_fim">
                    </label>

                    <label class="field field-full">
                        <span>Observacoes</span>
                        <textarea name="observacoes" placeholder="Orientacoes ou observacoes do acompanhamento"></textarea>
                    </label>

                    <div class="form-actions field-full">
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-hand-holding-medical" aria-hidden="true"></i> Dispensar medicamento</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <section class="card patient-medication-history">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Historico</span>
                    <h2>Medicamentos do paciente</h2>
                </div>
            </div>

            <div class="table-wrap">
                <table class="table table-patient-medicines">
                    <thead>
                        <tr>
                            <th>Medicamento</th>
                            <th>Quantidade</th>
                            <th>Posologia</th>
                            <th>Periodo</th>
                            <th>Status</th>
                            <th>Registrado por</th>
                            <?php if ($canManage): ?><th>Acoes</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vinculos)): ?>
                            <tr>
                                <td colspan="<?= $canManage ? 7 : 6 ?>">
                                    <div class="empty-state">
                                        <strong>Nenhum medicamento vinculado.</strong>
                                        <p>O historico do tratamento aparecera nesta tabela.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($vinculos as $vinculo): ?>
                            <tr>
                                <td data-label="Medicamento">
                                    <div class="table-title"><?= e($vinculo['medicamento']) ?></div>
                                    <div class="table-subtitle"><?= e($vinculo['dosagem']) ?> | <?= e($vinculo['apresentacao']) ?></div>
                                </td>
                                <td data-label="Quantidade">
                                    <strong><?= (int)$vinculo['quantidade_dispensada'] > 0 ? e($vinculo['quantidade_dispensada'] . ' un.') : 'Nao registrada' ?></strong>
                                    <?php if (!empty($vinculo['movimentacao_id'])): ?>
                                        <div class="table-subtitle"><a href="movimentacoes.php?medicamento_id=<?= e($vinculo['medicamento_id']) ?>">Ver saida #<?= e($vinculo['movimentacao_id']) ?></a></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Posologia">
                                    <div><?= e($vinculo['posologia'] ?: '--') ?></div>
                                    <div class="table-subtitle"><?= e($vinculo['frequencia'] ?: '--') ?></div>
                                </td>
                                <td data-label="Periodo"><?= e(format_date_br($vinculo['data_inicio'])) ?> ate <?= e(format_date_br($vinculo['data_fim'])) ?></td>
                                <td data-label="Status"><span class="badge <?= $vinculo['status'] === 'ATIVO' ? 'badge-success' : ($vinculo['status'] === 'SUSPENSO' ? 'badge-warning' : 'badge-neutral') ?>"><?= e($vinculo['status']) ?></span></td>
                                <td data-label="Registrado por"><?= e($vinculo['usuario']) ?></td>
                                <?php if ($canManage): ?>
                                    <td data-label="Acoes">
                                        <form method="post" class="patient-status-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_medicine_status">
                                            <input type="hidden" name="vinculo_id" value="<?= e($vinculo['id']) ?>">
                                            <select name="status" aria-label="Status do medicamento">
                                                <?php foreach (paciente_medicamento_status_options() as $status): ?>
                                                    <option value="<?= e($status) ?>" <?= $vinculo['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-small btn-secondary" type="submit">Atualizar</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>

<?php require __DIR__ . '/inc/footer.php'; ?>
