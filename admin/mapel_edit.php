<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(400); echo 'ID tidak valid.'; exit; }

$stmt = $pdo->prepare("SELECT m.id, m.name, u.id AS user_id, u.username, u.password_hash
  FROM mapels m
  LEFT JOIN users u ON u.mapel_id=m.id AND u.role='guru'
  WHERE m.id = ? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { http_response_code(404); echo 'Mapel tidak ditemukan.'; exit; }

$msgOk = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $username = trim($_POST['username'] ?? '');
  $currentPw = (string)($_POST['current_password'] ?? '');
  $newPw = (string)($_POST['new_password'] ?? '');
  $confirmPw = (string)($_POST['confirm_password'] ?? '');

  if ($name === '' || $username === '') {
    $err = 'Nama mapel dan username wajib diisi.';
  } elseif ($newPw !== '' && $newPw !== $confirmPw) {
    $err = 'Konfirmasi password baru tidak sama.';
  } else {
    $pdo->beginTransaction();
    try {
      // cek nama mapel unik (kecuali dirinya)
      $stmt = $pdo->prepare('SELECT id FROM mapels WHERE name = ? AND id <> ? LIMIT 1');
      $stmt->execute([$name, $id]);
      if ($stmt->fetchColumn()) {
        throw new Exception('Nama mapel sudah dipakai mapel lain.');
      }

      // cek username unik (kecuali user ini)
      $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
      $stmt->execute([$username, (int)($row['user_id'] ?? 0)]);
      if ($stmt->fetchColumn()) {
        throw new Exception('Username sudah digunakan user lain.');
      }

      // update mapel
      $stmt = $pdo->prepare('UPDATE mapels SET name = ? WHERE id = ?');
      $stmt->execute([$name, $id]);

      $userId = (int)($row['user_id'] ?? 0);
      if ($userId) {
        // update username
        $stmt = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
        $stmt->execute([$username, $userId]);

        // ganti password (opsional)
        if ($newPw !== '') {
          $hash = (string)($row['password_hash'] ?? '');
          if ($hash === '' || !password_verify($currentPw, $hash)) {
            throw new Exception('Password saat ini salah (untuk mengganti password).');
          }
          $newHash = password_hash($newPw, PASSWORD_DEFAULT);
          $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
          $stmt->execute([$newHash, $userId]);
        }
      } else {
        // jika belum ada akun guru, buat akun baru
        if ($newPw === '') {
          throw new Exception('Akun guru belum ada. Isi Password Baru untuk membuat akun.');
        }
        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users(username, password_hash, role, mapel_id) VALUES(?, ?, 'guru', ?)");
        $stmt->execute([$username, $newHash, $id]);
      }

      $pdo->commit();
      $msgOk = 'Perubahan berhasil disimpan.';

      // reload data
      $stmt = $pdo->prepare("SELECT m.id, m.name, u.id AS user_id, u.username, u.password_hash
        FROM mapels m
        LEFT JOIN users u ON u.mapel_id=m.id AND u.role='guru'
        WHERE m.id = ? LIMIT 1");
      $stmt->execute([$id]);
      $row = $stmt->fetch();

    } catch (Exception $e) {
      $pdo->rollBack();
      $err = $e->getMessage();
    }
  }
}

$title = 'Edit Mapel';
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Edit Mapel</h1>
    <div class="text-muted small">Ubah nama mapel, username, dan password akun guru.</div>
  </div>
  <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/mapel.php">Kembali</a>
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
      <div class="col-md-6">
        <label class="form-label">Nama Mapel</label>
        <input class="form-control" name="name" value="<?= htmlspecialchars($row['name']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Username</label>
        <input class="form-control" name="username" value="<?= htmlspecialchars($row['username'] ?? '') ?>" required>
      </div>

      <div class="col-12"><hr></div>

      <div class="col-md-4">
        <label class="form-label">Password Saat Ini (Guru)</label>
        <input type="password" class="form-control" name="current_password" placeholder="Isi jika ingin ganti password">
        <div class="form-text">Jika ingin mengganti password, masukkan password saat ini.</div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Password Baru</label>
        <input type="password" class="form-control" name="new_password" placeholder="Kosongkan jika tidak ganti">
      </div>
      <div class="col-md-4">
        <label class="form-label">Konfirmasi Password Baru</label>
        <input type="password" class="form-control" name="confirm_password" placeholder="Ulangi password baru">
      </div>

      <div class="col-12">
        <button class="btn btn-primary">Simpan</button>
      </div>
    </form>

    <?php if (empty($row['user_id'])): ?>
      <div class="mt-3 small text-muted">Catatan: mapel ini belum memiliki akun guru. Isi Password Baru untuk membuat akun.</div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
