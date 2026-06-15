<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('movimentacoes.view');

$user = current_user();
$allowedTypes = allowed_movement_types($user);
$canManage = $allowedTypes !== [];
$medicamentos = load_medicamentos();
$selectedId = (int)($_GET['medicamento_id'] ?? $_POST['medicamento_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    if (!$canManage) {
        flash_set('error', 'Seu perfil nao tem permissao para registrar movimentacoes.');
        redirect('movimentacoes.php');
    }

    try {
        if (!user_can_register_movement_type((string)($_POST['tipo'] ?? ''), $user)) {
            throw new InvalidArgumentException('Seu perfil nao pode registrar esse tipo de movimentacao.');
        }
        register_movimentacao($_POST, (int)$user['id']);
        flash_set('success', 'Movimentacao registrada e estoque atualizado.');
        redirect('movimentacoes.php?medicamento_id=' . (int)($_POST['medicamento_id'] ?? 0));
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$movimentacoes = load_movimentacoes($selectedId > 0 ? $selectedId : null, 120);
$totalEntradas = array_sum(array_map(
    static fn(array $item): int => $item['tipo'] === 'ENTRADA' ? abs((int)$item['quantidade']) : 0,
    $movimentacoes
));
$totalSaidas = array_sum(array_map(
    static fn(array $item): int => in_array($item['tipo'], ['SAIDA', 'PERDA'], true) ? abs((int)$item['quantidade']) : 0,
    $movimentacoes
));
$flash = flash_get();
?>
<?php $page_title = 'Entrada e saida | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Fluxo operacional'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Rastreabilidade de estoque</span>
                    <h1>Fluxo de entradas e dispensacoes</h1>
                    <p class="card-text">
                        Registre recebimentos, dispensacoes, perdas e ajustes com atualizacao
                        imediata do saldo e historico de auditoria.
                    </p>
                </div>
                <div class="quick-actions">
                    <a class="btn btn-secondary" href="api/movimentacoes.php?limit=50"><i class="fa-solid fa-code" aria-hidden="true"></i> Consultar API</a>
                </div>
            </div>

            <div class="metric-strip">
                <span class="metric-pill">Registros exibidos: <strong><?= e(count($movimentacoes)) ?></strong></span>
                <span class="metric-pill">Entradas: <strong><?= e($totalEntradas) ?></strong></span>
                <span class="metric-pill">Saidas: <strong><?= e($totalSaidas) ?></strong></span>
            </div>

            <?php if ($canManage): ?>
                <form method="post" class="form-grid movement-form">
                    <?= csrf_field() ?>

                    <label class="field">
                        <span>Medicamento</span>
                        <select name="medicamento_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($medicamentos as $medicamento): ?>
                                <option value="<?= e($medicamento['id']) ?>" <?= $selectedId === (int)$medicamento['id'] ? 'selected' : '' ?>>
                                    <?= e($medicamento['nome']) ?> - estoque <?= e($medicamento['estoque']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="field">
                        <span>Tipo</span>
                        <select name="tipo" required>
                            <?php foreach ($allowedTypes as $tipo): ?>
                                <option value="<?= e($tipo) ?>"><?= e($tipo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="field">
                        <span>Quantidade</span>
                        <input type="number" min="1" name="quantidade" required placeholder="Ex.: 10">
                    </label>

                    <label class="field">
                        <span>Motivo</span>
                        <input name="motivo" placeholder="Ex.: Reposicao, dispensacao, consumo">
                    </label>

                    <label class="field field-full">
                        <span>Observacao</span>
                        <textarea name="observacao" rows="3" placeholder="Detalhes internos da movimentacao"></textarea>
                    </label>

                    <div class="form-actions field-full">
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Registrar movimentacao</button>
                        <a class="btn btn-secondary" href="movimentacoes.php">Limpar filtro</a>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Auditoria operacional</span>
                    <h2>Historico de movimentacoes</h2>
                </div>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Medicamento</th>
                            <th>Tipo</th>
                            <th>Quantidade</th>
                            <th>Usuario</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($movimentacoes)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <strong>Nenhuma movimentacao registrada.</strong>
                                    <p>Use o formulario acima para registrar a primeira entrada ou saida do estoque.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movimentacoes as $movimentacao): ?>
                            <tr>
                                <td><?= e(format_datetime_br($movimentacao['created_at'])) ?></td>
                                <td>
                                    <div class="table-title"><?= e($movimentacao['medicamento']) ?></div>
                                    <?php if ($movimentacao['observacao']): ?>
                                        <div class="table-subtitle"><?= e($movimentacao['observacao']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= in_array($movimentacao['tipo'], ['SAIDA', 'PERDA'], true) ? 'badge-warning' : 'badge-success' ?>">
                                        <?= e($movimentacao['tipo']) ?>
                                    </span>
                                </td>
                                <td><?= e(abs((int)$movimentacao['quantidade'])) ?></td>
                                <td><?= e($movimentacao['usuario']) ?></td>
                                <td><?= e($movimentacao['motivo'] ?: '--') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
