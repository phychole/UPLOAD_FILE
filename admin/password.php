<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();
$u = current_user();

$msgOk = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $current = (string)($_POST['current_password'] ?? '');
  $new = (string)($_POST['new_password'] ?? '');
  $confirm = (string)($_POST['confirm_password'] ?? '');

  if ($new === '' || $confirm === '') {
    $err = 'Password baru dan konfirmasi wajib diisi.';
  } elseif ($new !== $confirm) {
    $err = 'Konfirmasi password tidak sama.';
  } else {
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? AND role = "admin" LIMIT 1');
    $stmt->execute([(int)$u['id']]);
    $hash = (string)($stmt->fetchColumn() ?: '');

    if (!$hash || !password_verify($current, $hash)) {
      $err = 'Password admin saat ini salah.';
    } else {
      $newHash = password_hash($new, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
      $stmt->execute([$newHash, (int)$u['id']]);
      $msgOk = 'Password admin berhasil diganti.';
    }
  }
}

$title = 'Ganti Password Admin';
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Ganti Password Admin</h1>
    <div class="text-muted small">Masukkan password lama untuk mengganti password.</div>
  </div>
  <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/dashboard.php">Kembali</a>
</div>

<?php if ($msgOk): ?>
  <div class="alert alert-success"><?= htmlspecialchars($msgOk) ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body p-4">
    <form method="post" class="row g-3" autocomplete="off">
      <div class="col-md-4">
        <label class="form-label">Password Saat Ini</label>
        <input type="password" name="current_password" class="form-control" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Password Baru</label>
        <input type="password" name="new_password" class="form-control" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Konfirmasi Password Baru</label>
        <input type="password" name="confirm_password" class="form-control" required>
      </div>
      <div class="col-12">
        <button class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
