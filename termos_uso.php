<?php
require_once __DIR__ . '/inc/functions.php';

ensure_data_setup();
$page_title = 'Termos de Uso | ' . APP_NAME;
require __DIR__ . '/inc/head.php';
$logged = current_user() !== null;

if ($logged) {
    $brand_eyebrow = 'Governanca e conformidade';
    require __DIR__ . '/inc/topbar.php';
} else {
    echo '<body class="legal-page">';
}
?>
<main id="main-content" class="page-wrap">
    <div class="container legal-shell">
        <article class="card legal-document">
            <span class="section-eyebrow">Versao <?= e(system_setting('termo_uso_versao', '1.0')) ?></span>
            <h1>Termos de Uso</h1>
            <p>O <?= e(APP_NAME) ?> e uma plataforma interna para gestao farmaceutica, estoque, dispensacao e acompanhamento assistencial autorizado.</p>
            <h2>Uso autorizado</h2>
            <p>Cada usuario deve utilizar somente sua propria conta e respeitar as permissoes do perfil atribuido. E proibido compartilhar credenciais, exportar dados sem autorizacao ou tentar contornar controles de acesso.</p>
            <h2>Responsabilidade operacional</h2>
            <p>Registros de entrada, saida, perda, paciente e medicamento devem refletir a operacao real. O sistema apoia a gestao, mas nao substitui decisao clinica, conferencia profissional ou exigencias regulatorias.</p>
            <h2>Auditoria e seguranca</h2>
            <p>Acessos, alteracoes e chamadas da API podem ser registrados para rastreabilidade, seguranca e investigacao de incidentes.</p>
            <h2>Disponibilidade e backup</h2>
            <p>A administracao deve manter backups periodicos e validar a restauracao. Integracoes externas podem ter indisponibilidade propria.</p>
            <div class="form-actions"><a class="btn btn-primary" href="<?= $logged ? 'dashboard.php' : 'login.php' ?>">Voltar</a></div>
        </article>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
