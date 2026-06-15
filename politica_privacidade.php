<?php
require_once __DIR__ . '/inc/functions.php';

ensure_data_setup();
$page_title = 'Politica de Privacidade | ' . APP_NAME;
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
            <span class="section-eyebrow">Versao <?= e(system_setting('politica_privacidade_versao', '1.0')) ?></span>
            <h1>Politica de Privacidade</h1>
            <p>Esta politica descreve como dados pessoais e dados de saude sao tratados no <?= e(APP_NAME) ?>, seguindo principios da LGPD.</p>
            <h2>Dados tratados</h2>
            <p>O sistema pode armazenar identificacao, contato, endereco, dados assistenciais, prescricoes, dispensacoes, usuarios, logs tecnicos e historico de estoque, sempre conforme a necessidade operacional.</p>
            <h2>Finalidade e minimizacao</h2>
            <p>Os dados devem ser usados somente para assistencia farmaceutica, controle de estoque, seguranca, auditoria e cumprimento de obrigacoes aplicaveis. Cadastre apenas informacoes necessarias.</p>
            <h2>Acesso e compartilhamento</h2>
            <p>O acesso e limitado por perfil. Enderecos de pacientes nao sao enviados automaticamente ao geocodificador publico; o ViaCEP recebe apenas o CEP informado para completar o endereco.</p>
            <h2>Protecao e retencao</h2>
            <p>Senhas sao armazenadas por hash, sessoes expiram por inatividade, tentativas repetidas sao bloqueadas e backups devem ser protegidos. A retencao deve seguir a politica da unidade e as obrigacoes legais.</p>
            <h2>Direitos do titular</h2>
            <p>Solicitacoes de acesso, correcao, informacao ou eliminacao devem ser encaminhadas ao responsavel pela unidade, observadas as hipoteses legais de conservacao.</p>
            <div class="form-actions"><a class="btn btn-primary" href="<?= $logged ? 'dashboard.php' : 'login.php' ?>">Voltar</a></div>
        </article>
    </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
