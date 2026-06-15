<?php
require_once __DIR__ . '/inc/functions.php';

require_login();

$user = current_user();
$canManage = user_can_manage_medicamentos($user);
$medicamentos = load_medicamentos();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_valid_csrf();

    if (!$canManage) {
        flash_set('error', 'Seu perfil nao tem permissao para excluir medicamentos.');
        redirect('medicamentos.php');
    }

    $id = (int)($_POST['id'] ?? 0);
    $medicamento = find_medicamento_by_id($medicamentos, $id);

    if ($medicamento && delete_medicamento_by_id($id)) {
        flash_set('success', 'Medicamento excluido com sucesso.');
    } else {
        flash_set('error', 'Nao foi possivel localizar o medicamento selecionado.');
    }

    redirect('medicamentos.php');
}

$filters = [
    'q' => trim((string)($_GET['q'] ?? '')),
    'status' => trim((string)($_GET['status'] ?? '')),
    'categoria' => trim((string)($_GET['categoria'] ?? '')),
    'risco' => trim((string)($_GET['risco'] ?? '')),
];

$filtered = filter_medicamentos($medicamentos, $filters);
$flash = flash_get();
$categories = medicamento_categories($medicamentos);

$priorityLabels = [
    1 => ['class' => 'priority-critical', 'text' => 'Critico'],
    2 => ['class' => 'priority-warning', 'text' => 'Reposicao'],
    3 => ['class' => 'priority-warning', 'text' => 'Validade'],
    4 => ['class' => 'priority-critical', 'text' => 'Em falta'],
    5 => ['class' => 'priority-regular', 'text' => 'Regular'],
];
?>
<?php $page_title = 'Estoque de medicamentos | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Gestao da unidade'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Estoque</span>
                    <h1>Estoque de medicamentos</h1>
                    <p class="card-text">
                        Consulte saldos, lotes, validade, status e prioridades de reposicao dos
                        medicamentos cadastrados.
                    </p>
                </div>
                <div class="quick-actions">
                    <?php if ($canManage): ?>
                        <a class="btn btn-primary" href="medicamento_novo.php"><i class="fa-solid fa-plus" aria-hidden="true"></i> Cadastrar medicamento</a>
                    <?php endif; ?>
                    <button class="btn btn-secondary" type="button" data-export-table="medicamentos.csv"><i class="fa-solid fa-file-export" aria-hidden="true"></i> Exportar</button>
                    <a class="btn btn-secondary" href="api/medicamentos.php?limit=50"><i class="fa-solid fa-code" aria-hidden="true"></i> API</a>
                </div>
            </div>

            <div class="metric-strip">
                <span class="metric-pill">Itens encontrados: <strong data-result-count><?= e(count($filtered)) ?></strong></span>
                <span class="metric-pill">Abaixo do minimo: <strong><?= e(count(array_filter($filtered, 'is_low_stock'))) ?></strong></span>
                <span class="metric-pill">Validade proxima: <strong><?= e(count(array_filter($filtered, static fn(array $item): bool => is_expiring_soon($item['validade'])))) ?></strong></span>
                <span class="metric-pill">Controlados: <strong><?= e(count(array_filter($filtered, static fn(array $item): bool => $item['controlado']))) ?></strong></span>
                <span class="metric-pill">Uso regular: <strong><?= e(count(array_filter($filtered, static fn(array $item): bool => $item['uso_regular']))) ?></strong></span>
            </div>

            <form class="filter-grid" method="get" data-filter-form data-live-filter>
                <label class="field">
                    <span>Buscar</span>
                    <input name="q" value="<?= e($filters['q']) ?>" placeholder="Nome, lote, fabricante ou local de armazenamento">
                </label>

                <label class="field">
                    <span>Status</span>
                    <select name="status">
                        <option value="">Todos</option>
                        <?php foreach (medicamento_status_options() as $status): ?>
                            <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field">
                    <span>Categoria</span>
                    <select name="categoria">
                        <option value="">Todas</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category) ?>" <?= $filters['categoria'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field">
                    <span>Situacao</span>
                    <select name="risco">
                        <option value="">Todas</option>
                        <option value="baixo_estoque" <?= $filters['risco'] === 'baixo_estoque' ? 'selected' : '' ?>>Baixo estoque</option>
                        <option value="vencendo" <?= $filters['risco'] === 'vencendo' ? 'selected' : '' ?>>Validade proxima</option>
                        <option value="vencido" <?= $filters['risco'] === 'vencido' ? 'selected' : '' ?>>Vencido</option>
                        <option value="controlado" <?= $filters['risco'] === 'controlado' ? 'selected' : '' ?>>Controlado</option>
                        <option value="uso_regular" <?= $filters['risco'] === 'uso_regular' ? 'selected' : '' ?>>Uso regular</option>
                    </select>
                </label>

                <div class="filter-actions">
                    <button class="btn btn-primary" type="submit">Aplicar filtros</button>
                    <a class="btn btn-secondary" href="medicamentos.php">Limpar</a>
                </div>
            </form>

            <div class="table-wrap">
                <table class="table table-meds" data-export-source>
                    <thead>
                        <tr>
                            <th class="col-id">ID</th>
                            <th class="col-priority">Prioridade</th>
                            <th class="col-name">Medicamento</th>
                            <th class="col-lote">Lote / validade</th>
                            <th class="col-stock">Estoque</th>
                            <th class="col-price">Preco</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($filtered)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <strong>Nenhum medicamento foi localizado.</strong>
                                    <p>Revise os filtros aplicados ou cadastre o medicamento no estoque.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($filtered as $medicamento): ?>
                            <?php $inteligencia = estoque_inteligencia($medicamento); ?>
                            <?php $priority = medicamento_priority($medicamento); ?>
                            <?php $priorityLabel = $priorityLabels[$priority] ?? $priorityLabels[5]; ?>
                            <tr
                                data-priority="<?= e($priority) ?>"
                                data-med-row
                                data-search-text="<?= e(strtolower(implode(' ', [$medicamento['nome'], $medicamento['categoria'], $medicamento['principio_ativo'], $medicamento['dosagem'], $medicamento['fabricante'], $medicamento['fornecedor'], $medicamento['lote'], $medicamento['localizacao'], $medicamento['status']]))) ?>"
                            >
                                <td class="col-id">#<?= e($medicamento['id']) ?></td>
                                <td class="col-priority">
                                    <span class="priority-chip <?= e($priorityLabel['class']) ?>">
                                        <?= e($priorityLabel['text']) ?>
                                    </span>
                                </td>
                                <td class="col-name">
                                    <div class="table-title"><?= e($medicamento['nome']) ?></div>
                                    <div class="table-subtitle">
                                        <?= e($medicamento['categoria']) ?> | <?= e($medicamento['principio_ativo']) ?> | <?= e($medicamento['dosagem']) ?>
                                    </div>
                                    <div class="badge-row">
                                        <?php foreach (medicamento_risk_labels($medicamento) as $badge): ?>
                                            <span class="badge <?= e($badge['class']) ?>"><?= e($badge['text']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="col-lote">
                                    <div class="table-title"><?= e($medicamento['lote']) ?: '--' ?></div>
                                    <div class="table-subtitle">Validade: <?= e(format_date_br($medicamento['validade'])) ?></div>
                                </td>
                                <td class="col-stock">
                                    <div class="table-title numeric"><?= e($medicamento['estoque']) ?> unidades</div>
                                    <div class="table-subtitle">Minimo: <?= e($medicamento['estoque_minimo']) ?></div>
                                    <div class="table-subtitle">Repor: <?= e($inteligencia['sugestao_reposicao']) ?> un.</div>
                                    <span class="badge <?= e($inteligencia['class']) ?>"><?= e($inteligencia['dias_ate_faltar'] === null ? $inteligencia['status'] : 'Falta em ' . $inteligencia['dias_ate_faltar'] . ' dias') ?></span>
                                </td>
                                <td class="col-price"><?= e(format_currency_br((float)$medicamento['preco'])) ?></td>
                                <td class="col-status"><span class="badge <?= e(medicamento_status_badge($medicamento['status'])) ?>"><?= e($medicamento['status']) ?></span></td>
                                <td class="col-actions">
                                    <div class="action-group">
                                        <a class="btn btn-small btn-secondary" href="medicamento.php?id=<?= e($medicamento['id']) ?>"><i class="fa-solid fa-eye" aria-hidden="true"></i> Ver</a>
                                        <a class="btn btn-small btn-secondary" href="movimentacoes.php?medicamento_id=<?= e($medicamento['id']) ?>"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Historico</a>
                                        <?php if ($canManage): ?>
                                            <a class="btn btn-small btn-primary" href="medicamento_editar.php?id=<?= e($medicamento['id']) ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Editar</a>
                                            <form class="inline-form" method="post" onsubmit='return confirmDelete(<?= json_encode($medicamento['nome'], JSON_UNESCAPED_UNICODE) ?>);'>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= e($medicamento['id']) ?>">
                                                <button class="btn btn-small btn-danger" type="submit"><i class="fa-solid fa-trash" aria-hidden="true"></i> Excluir</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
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
