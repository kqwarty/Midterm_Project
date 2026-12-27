<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';
$pageTitle = isset($pageTitle) ? (string)$pageTitle : APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(APP_ASSETS_URL . '/css/style.css') ?>">
    <link rel="stylesheet" href="<?= e(APP_ASSETS_URL . '/css/responsive.css') ?>">
    <link rel="stylesheet" href="<?= e(APP_BASE_URL . '/asset/image/css/interactions.css') ?>">
</head>
<body>
<header class="site-header">
    <a href="<?= e(app_url('customer/index.php')) ?>" class="brand">
        <img src="<?= e(APP_ASSETS_URL . '/images/logo-transparent.png') ?>" alt="<?= e(APP_NAME) ?>">
    </a>
    <?php require __DIR__ . '/navbar.php'; ?>
</header>
<main class="page-content">
