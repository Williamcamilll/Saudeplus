<?php
/** @var string|null $page_title */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($page_title ?? APP_NAME) ?></title>
    <meta name="application-name" content="<?= e(APP_NAME) ?>">
    <meta name="description" content="Gestao farmaceutica e assistencial com estoque, pacientes, dispensacoes, alertas e integracoes.">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Saúde+ Farmácia">
    <meta name="format-detection" content="telephone=no">
    <meta name="color-scheme" content="light dark">
    <link rel="stylesheet" href="<?= asset_path('style.css') ?>">
    <?php if (!empty($page_assets['leaflet'])): ?>
        <link rel="stylesheet" href="<?= asset_path('vendor/leaflet.css') ?>">
    <?php endif; ?>
    <link rel="icon" href="<?= asset_path('favicon.svg') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= asset_path('apple-touch-icon.png') ?>">
    <link rel="manifest" href="manifest.webmanifest">
    <meta name="theme-color" content="#0f2a44">
    <script>
        try {
            const savedTheme = localStorage.getItem('saude-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.theme = savedTheme || (prefersDark ? 'dark' : 'light');
            document.documentElement.dataset.sidebar = localStorage.getItem('saude-sidebar') || 'expanded';
        } catch (error) {
            document.documentElement.dataset.theme = 'light';
            document.documentElement.dataset.sidebar = 'expanded';
        }
    </script>
    <?php if (!empty($page_assets['chartjs'])): ?>
        <script src="<?= asset_path('vendor/chart.umd.min.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (!empty($page_assets['leaflet'])): ?>
        <script src="<?= asset_path('vendor/leaflet.js') ?>" defer></script>
    <?php endif; ?>
    <script src="<?= asset_path('app.js') ?>" defer></script>
</head>
