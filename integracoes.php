<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('integracoes.view');

$fonte = strtolower(trim((string)($_GET['fonte'] ?? 'rxnorm')));
$query = trim((string)($_GET['q'] ?? ''));
$results = [];
$error = '';

if ($query !== '') {
    try {
        $results = match ($fonte) {
            'openfda' => search_openfda($query, 6),
            'dcb' => search_dcb_references($query, 12),
            default => search_rxnorm($query, 6),
        };
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}
?>
<?php $page_title = 'Integracoes | ' . APP_NAME; ?>
<?php require __DIR__ . '/inc/head.php'; ?>
<?php $brand_eyebrow = 'Interoperabilidade'; ?>
<?php require __DIR__ . '/inc/topbar.php'; ?>

<main id="main-content" role="main" class="page-wrap integrations-page">
    <div class="container integrations-shell">
        <section class="integrations-header">
            <div>
                <span class="section-eyebrow">Dados farmaceuticos externos</span>
                <h1>Pesquisa DCB, OpenFDA e RxNorm</h1>
                <p>Consulte a nomenclatura brasileira vigente e fontes internacionais de apoio antes de cadastrar.</p>
            </div>
            <div class="quick-actions">
                <?php if (user_can('central.view')): ?>
                    <a class="btn btn-secondary" href="central.php"><i class="fa-solid fa-database" aria-hidden="true"></i> Central de dados</a>
                    <a class="btn btn-secondary" href="api/catalog.php"><i class="fa-solid fa-code" aria-hidden="true"></i> Catalogo API</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="card integration-search-card">
            <form method="get" class="integration-search-form">
                <label class="field">
                    <span>Fonte</span>
                    <select name="fonte">
                        <option value="rxnorm" <?= $fonte === 'rxnorm' ? 'selected' : '' ?>>RxNorm / NIH</option>
                        <option value="openfda" <?= $fonte === 'openfda' ? 'selected' : '' ?>>OpenFDA</option>
                        <option value="dcb" <?= $fonte === 'dcb' ? 'selected' : '' ?>>DCB / ANVISA 2026</option>
                    </select>
                </label>
                <label class="field">
                    <span>Medicamento ou principio ativo</span>
                    <input name="q" required value="<?= e($query) ?>" placeholder="Ex.: amoxicillin">
                </label>
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Consultar</button>
            </form>
            <p class="integration-hint">
                RxNorm e OpenFDA apoiam a padronizacao. O registro brasileiro deve ser confirmado na consulta oficial da ANVISA.
            </p>
        </section>

        <section class="integration-official-grid" aria-label="Fontes oficiais brasileiras">
            <a href="https://consultas.anvisa.gov.br/#/medicamentos/" target="_blank" rel="noopener noreferrer">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <span><strong>Registro ANVISA</strong><small>Confirmar situacao e dados oficiais do produto</small></span>
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
            </a>
            <a href="https://www.gov.br/anvisa/pt-br/assuntos/farmacopeia/dcb" target="_blank" rel="noopener noreferrer">
                <i class="fa-solid fa-flask" aria-hidden="true"></i>
                <span><strong>Lista DCB</strong><small>Nomenclatura generica oficial brasileira</small></span>
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
            </a>
            <a href="https://www.gov.br/anvisa/pt-br/assuntos/medicamentos/cmed/precos" target="_blank" rel="noopener noreferrer">
                <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                <span><strong>Precos CMED</strong><small>Lista oficial atualizada mensalmente</small></span>
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
            </a>
        </section>

        <?php if ($error): ?>
            <div class="alert alert-warning"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($query !== '' && !$error): ?>
            <section class="card integration-results-card">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow"><?= e(strtoupper($fonte)) ?></span>
                        <h2>Resultados para "<?= e($query) ?>"</h2>
                    </div>
                    <a class="btn btn-secondary" href="api/integracoes.php?fonte=<?= e($fonte) ?>&q=<?= e(rawurlencode($query)) ?>"><i class="fa-solid fa-code" aria-hidden="true"></i> JSON</a>
                </div>

                <?php if (empty($results)): ?>
                    <div class="empty-state">
                        <strong>Nenhum resultado encontrado.</strong>
                        <p>Tente o principio ativo em ingles ou outra grafia.</p>
                    </div>
                <?php else: ?>
                    <div class="integration-results">
                        <?php foreach ($results as $result): ?>
                            <article>
                                <?php if ($fonte === 'dcb'): ?>
                                    <span class="integration-source">DCB <?= e($result['codigo_dcb']) ?></span>
                                    <h3><?= e($result['denominacao']) ?></h3>
                                    <p>CAS <?= e($result['cas'] ?: '--') ?> | classificacao <?= e($result['classificacao'] ?: '--') ?></p>
                                    <small><?= e($result['fonte_versao']) ?></small>
                                <?php elseif ($fonte === 'rxnorm'): ?>
                                    <span class="integration-source">RxCUI <?= e($result['rxcui'] ?: '--') ?></span>
                                    <h3><?= e($result['nome'] ?: 'Nome nao informado') ?></h3>
                                    <p>Similaridade: <?= e($result['score'] ?? '--') ?> | origem <?= e($result['origem']) ?></p>
                                <?php else: ?>
                                    <span class="integration-source">OpenFDA</span>
                                    <h3><?= e($result['marca'] ?: $result['nome_generico'] ?: 'Nome nao informado') ?></h3>
                                    <p><?= e($result['nome_generico'] ?: '--') ?> | <?= e($result['fabricante'] ?: '--') ?></p>
                                    <small><?= e($result['forma'] ?: '--') ?> | via <?= e($result['via'] ?: '--') ?></small>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/inc/footer.php'; ?>
