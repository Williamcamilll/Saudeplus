<?php
require_once __DIR__ . '/inc/functions.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
$medicamentos = load_medicamentos();
$medicamento = find_medicamento_by_id($medicamentos, $id);

if (!$medicamento) {
    flash_set('error', 'Medicamento nao encontrado.');
    redirect('medicamentos.php');
}

$flash = flash_get();
$days = days_until($medicamento['validade']);
$canManage = user_can_manage_medicamentos();
$inteligencia = estoque_inteligencia($medicamento);
$movimentacoes = load_movimentacoes((int)$medicamento['id'], 8);
?>
<?php $page_title = e($medicamento['nome']) . ' | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Ficha do medicamento'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap medicine-detail-page">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <section class="card medicine-profile-card">
            <div class="medicine-identity">
                <div>
                    <span class="section-eyebrow"><?= e($medicamento['categoria']) ?></span>
                    <h1><?= e($medicamento['nome']) ?></h1>
                    <p class="card-text">
                        <?= e($medicamento['principio_ativo']) ?> | <?= e($medicamento['dosagem']) ?> | <?= e($medicamento['apresentacao']) ?>
                    </p>
                    <div class="badge-row">
                        <span class="badge <?= e(medicamento_status_badge($medicamento['status'])) ?>"><?= e($medicamento['status']) ?></span>
                        <?php foreach (medicamento_risk_labels($medicamento) as $badge): ?>
                            <span class="badge <?= e($badge['class']) ?>"><?= e($badge['text']) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="medicine-profile-status">
                    <span><?= e($inteligencia['status']) ?></span>
                    <strong><?= e($medicamento['estoque']) ?></strong>
                    <small>unidades em estoque</small>
                </div>

                <div class="quick-actions">
                    <?php if ($canManage): ?>
                        <a class="btn btn-primary" href="medicamento_editar.php?id=<?= e($medicamento['id']) ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Editar cadastro</a>
                        <a class="btn btn-secondary" href="movimentacoes.php?medicamento_id=<?= e($medicamento['id']) ?>"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Registrar entrada/saida</a>
                    <?php endif; ?>
                    <a class="btn btn-secondary" href="api/medicamento.php?id=<?= e($medicamento['id']) ?>"><i class="fa-solid fa-code" aria-hidden="true"></i> Ver JSON</a>
                    <a class="btn btn-secondary" href="medicamentos.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Voltar ao estoque</a>
                </div>
            </div>
        </section>

        <section class="info-grid medicine-info-grid">
            <article class="info-card medicine-info-card">
                <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                <span>Estoque atual</span>
                <strong><?= e($medicamento['estoque']) ?> unidades</strong>
                <small>estoque minimo: <?= e($medicamento['estoque_minimo']) ?></small>
            </article>
            <article class="info-card medicine-info-card">
                <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
                <span>Validade</span>
                <strong class="value-date"><?= e(format_date_br($medicamento['validade'])) ?></strong>
                <small>
                    <?php if ($days === null): ?>
                        validade nao informada
                    <?php elseif ($days < 0): ?>
                        vencido ha <?= e(abs($days)) ?> dias
                    <?php else: ?>
                        vence em <?= e($days) ?> dias
                    <?php endif; ?>
                </small>
            </article>
            <article class="info-card medicine-info-card">
                <i class="fa-solid fa-dollar-sign" aria-hidden="true"></i>
                <span>Preco unitario</span>
                <strong><?= e(format_currency_br((float)$medicamento['preco'])) ?></strong>
                <small>valor estimado por unidade</small>
            </article>
            <article class="info-card medicine-info-card medicine-info-card-wide">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <span>Local de armazenamento</span>
                <strong class="value-place"><?= e($medicamento['localizacao'] ?: '--') ?></strong>
                <small>referencia interna da unidade</small>
            </article>
            <article class="info-card medicine-info-card">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                <span>Previsao de falta</span>
                <strong><?= $inteligencia['dias_ate_faltar'] === null ? 'Sem consumo' : e($inteligencia['dias_ate_faltar'] . ' dias') ?></strong>
                <small>media diaria: <?= e(number_format((float)$inteligencia['media_diaria'], 2, ',', '.')) ?> un.</small>
            </article>
            <article class="info-card medicine-info-card">
                <i class="fa-solid fa-truck-medical" aria-hidden="true"></i>
                <span>Sugestao de reposicao</span>
                <strong><?= e($inteligencia['sugestao_reposicao']) ?> unidades</strong>
                <small><span class="badge <?= e($inteligencia['class']) ?>"><?= e($inteligencia['status']) ?></span></small>
            </article>
        </section>

        <section class="detail-grid">
            <article class="card">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Cadastro</span>
                        <h2>Informacoes do medicamento</h2>
                    </div>
                </div>

                <div class="detail-list">
                    <div><span>Fabricante</span><strong><?= e($medicamento['fabricante'] ?: '--') ?></strong></div>
                    <div><span>Fornecedor</span><strong><?= e($medicamento['fornecedor'] ?: '--') ?></strong></div>
                    <div><span>Lote</span><strong><?= e($medicamento['lote'] ?: '--') ?></strong></div>
                    <div><span>Registro ANVISA</span><strong><?= e($medicamento['registro_anvisa'] ?: '--') ?></strong></div>
                    <div><span>Controlado</span><strong><?= $medicamento['controlado'] ? 'Sim' : 'Nao' ?></strong></div>
                    <div><span>Uso regular</span><strong><?= $medicamento['uso_regular'] ? 'Sim' : 'Nao' ?></strong></div>
                    <div><span>Cadastrado em</span><strong><?= e(format_datetime_br($medicamento['created_at'])) ?></strong></div>
                    <div><span>Atualizado em</span><strong><?= e(format_datetime_br($medicamento['updated_at'])) ?></strong></div>
                </div>
            </article>

            <article class="card">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Observacoes</span>
                        <h2>Registro interno</h2>
                    </div>
                </div>

                <p class="description-box">
                    <?= nl2br(e($medicamento['descricao'] ?: 'Nenhuma observacao foi registrada para este medicamento.')) ?>
                </p>
            </article>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <span class="section-eyebrow">Consumo</span>
                    <h2>Historico recente de entrada e saida</h2>
                </div>
                <a class="btn btn-secondary" href="movimentacoes.php?medicamento_id=<?= e($medicamento['id']) ?>">Abrir historico</a>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Tipo</th>
                            <th>Quantidade</th>
                            <th>Usuario</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($movimentacoes)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <strong>Nenhuma movimentacao registrada.</strong>
                                    <p>Registre saidas para ativar a previsao baseada em consumo.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movimentacoes as $movimentacao): ?>
                            <tr>
                                <td><?= e(format_datetime_br($movimentacao['created_at'])) ?></td>
                                <td><span class="badge <?= $movimentacao['tipo'] === 'SAIDA' ? 'badge-warning' : 'badge-success' ?>"><?= e($movimentacao['tipo']) ?></span></td>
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
