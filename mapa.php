<?php
require_once __DIR__ . '/inc/functions.php';

require_login();
require_permission('mapas.view');

$locations = load_map_locations();
$patientCount = count(array_filter($locations, static fn(array $item): bool => $item['type'] === 'paciente'));
$unitCount = count(array_filter($locations, static fn(array $item): bool => $item['type'] === 'unidade'));
$page_title = 'Mapa assistencial | ' . APP_NAME;
$page_assets = ['leaflet' => true];
require __DIR__ . '/inc/head.php';
$brand_eyebrow = 'Cobertura assistencial';
require __DIR__ . '/inc/topbar.php';
?>

<main id="main-content" role="main" class="page-wrap map-page">
    <div class="container">
        <section class="map-header">
            <div>
                <span class="section-eyebrow">OpenStreetMap</span>
                <h1>Mapa de unidades e pacientes</h1>
                <p>Visualize os pontos autorizados e a area atendida com coordenadas armazenadas no banco central.</p>
            </div>
            <div class="metric-strip">
                <span class="metric-pill">Unidades: <strong><?= e($unitCount) ?></strong></span>
                <span class="metric-pill">Pacientes localizados: <strong><?= e($patientCount) ?></strong></span>
            </div>
        </section>

        <section class="map-workspace">
            <aside class="card map-sidebar">
                <div class="card-header">
                    <div>
                        <span class="section-eyebrow">Camadas</span>
                        <h2>Exibicao</h2>
                    </div>
                </div>
                <label class="map-toggle">
                    <input type="checkbox" checked data-map-filter="unidade">
                    <span class="map-toggle__swatch is-unit"></span>
                    <span>Unidades</span>
                    <strong><?= e($unitCount) ?></strong>
                </label>
                <label class="map-toggle">
                    <input type="checkbox" checked data-map-filter="paciente">
                    <span class="map-toggle__swatch is-patient"></span>
                    <span>Pacientes</span>
                    <strong><?= e($patientCount) ?></strong>
                </label>
                <div class="map-privacy-note">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <p>Somente perfis autorizados visualizam pacientes. O endereco nao e enviado a geocodificadores externos.</p>
                </div>
                <a class="btn btn-secondary btn-block" href="pacientes.php"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Atualizar pacientes</a>
            </aside>

            <div class="map-canvas-wrap">
                <div
                    class="operational-map"
                    data-operational-map
                    data-map-zoom="<?= e((int)system_setting('mapa_zoom', '12')) ?>"
                    aria-label="Mapa de cobertura assistencial"
                ></div>
                <?php if (!$locations): ?>
                    <div class="map-empty">
                        <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                        <strong>Nenhuma coordenada cadastrada</strong>
                        <p>Defina o ponto da unidade em Configuracoes ou marque a localizacao no cadastro do paciente.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<script type="application/json" id="map-locations"><?= json_encode($locations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php require __DIR__ . '/inc/footer.php'; ?>
