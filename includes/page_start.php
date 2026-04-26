<?php
// ============================================================
//  includes/page_start.php
//  Anza ukurasa — HTML head + sidebar + header
//  Matumizi: define variables kisha require hii file
// ============================================================

// $pageTitle    = 'Page Title'          (required)
// $extraCSS     = ['file.css']          (optional)
// $extraScripts = ['file.js']           (optional - loaded footer)
// $chartJS      = true                  (optional - load Chart.js)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? clean($pageTitle) . ' — ' : '' ?><?= APP_NAME ?></title>

    <!-- Weka hapa juu kabla ya links nyingine -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <?php if (isset($chartJS) && $chartJS): ?>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <?php endif; ?>
    <!-- CSS za mfumo -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/forms.css">
    <?php if (isset($extraCSS)): foreach ($extraCSS as $css): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= $css ?>">
    <?php endforeach; endif; ?>
</head>
<body>
<div class="app-wrapper">
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="main-content" id="mainContent">
        <?php require_once __DIR__ . '/header.php'; ?>
        <div class="page-content">