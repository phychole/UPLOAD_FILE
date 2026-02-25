<?php
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];
$title = $title ?? ($config['app_name'] ?? 'Sistem Informasi Dokumen PSAJ 2026');

$user = function_exists('current_user') ? current_user() : null;

$role = $user['role'] ?? null;
$isAdmin = ($role === 'admin');
$isAdminDL = ($role === 'admin_dl');
$isGuru = ($role === 'guru');

// Tentukan link brand berdasarkan role
if ($isAdmin || $isAdminDL) {
    $brandLink = $base_url . '/admin/dashboard.php';
} elseif ($isGuru) {
    $brandLink = $base_url . '/guru/dashboard.php';
} else {
    $brandLink = $base_url . '/public/';
}

// Template hanya tampil untuk publik & guru
$showTemplate = (!$user) || $isGuru;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $base_url ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container">

    <!-- BRAND -->
    <a class="navbar-brand fw-semibold" href="<?= $brandLink ?>">
      Sistem Informasi Dokumen PSAJ 2026
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-1">

        <!-- TEMPLATE MENU (Publik & Guru saja) -->
        <?php if ($showTemplate): ?>
          <li class="nav-item">
            <a class="nav-link"
               href="https://drive.google.com/drive/u/2/folders/14xf_5cZwZcCjt8UcUqfbv2DnYGJk6RO6"
               target="_blank">
              Template Soal dan Kunci Jawaban
            </a>
            
          </li>
          <li>
          <a class="nav-link"
               href="https://drive.google.com/drive/folders/1aptzZjF8loETPaIJlEJNokgpPL1J-fpd"
               target="_blank">
              Form Kisi-Kisi Soal
            </a>
        </li>
        <?php endif; ?>

        <!-- USER MENU -->
        <?php if ($user): ?>

          <?php if ($isAdmin || $isAdminDL): ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= $base_url ?>/admin/dashboard.php">
                Dashboard Admin
              </a>
            </li>
          <?php elseif ($isGuru): ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= $base_url ?>/guru/dashboard.php">
                Ruang Mapel
              </a>
            </li>
          <?php endif; ?>

          <li class="nav-item">
            <a class="nav-link text-warning" href="<?= $base_url ?>/auth/logout.php">
              Logout
            </a>
          </li>

        <?php else: ?>

          <li class="nav-item">
            <a class="nav-link" href="<?= $base_url ?>/auth/login.php">
              Login
            </a>
          </li>

        <?php endif; ?>

      </ul>
    </div>
  </div>
</nav>

<main class="container my-4">