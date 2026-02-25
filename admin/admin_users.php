<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';

require_role('admin');

date_default_timezone_set('Asia/Jakarta');

$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();

$msgOk = flash_get('ok');
$err = flash_get('err');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  // ===== ADD admin_dl =====
  if ($action === 'add') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
      flash_set('err', 'Username dan password wajib diisi.');
      header("Location: {$base_url}/admin/admin_users.php"); exit;
    }

    try {
      // username unique
      $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
      $stmt->execute([$username]);
      if ($stmt->fetchColumn()) {
        throw new Exception('Username sudah digunakan.');
      }

      $hash = password_hash($password, PASSWORD_DEFAULT);

      // admin bawahan hanya role admin_dl, mapel_id NULL
      $stmt = $pdo->prepare("INSERT INTO users(username, password_hash, role, mapel_id) VALUES(?, ?, 'admin_dl', NULL)");
      $stmt->execute([$username, $hash]);

      flash_set('ok', 'Admin kurikulum (admin_dl) berhasil ditambahkan.');
    } catch (Exception $e) {
      flash_set('err', 'Gagal menambah: ' . $e->getMessage());
    }

    header("Location: {$base_url}/admin/admin_users.php"); exit;
  }

  // ===== RESET PASSWORD admin_dl =====
  if ($action === 'reset_password') {
    $id = (int)($_POST['id'] ?? 0);
    $newpass = (string)($_POST['new_password'] ?? '');

    if (!$id || $newpass === '') {
      flash_set('err', 'Data tidak valid.');
      header("Location: {$base_url}/admin/admin_users.php"); exit;
    }

    // pastikan target adalah admin_dl
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target) {
      flash_set('err', 'User tidak ditemukan.');
      header("Location: {$base_url}/admin/admin_users.php"); exit;
    }

    if (($target['role'] ?? '') !== 'admin_dl') {
      flash_set('err', 'Reset password hanya untuk admin kurikulum (admin_dl).');
      header("Location: {$base_url}/admin/admin_users.php"); exit;
    }

    $hash = password_hash($newpass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$hash, $id]);

    flash_set('ok', 'Password admin kurikulum berhasil direset.');
    header("Location: {$base_url}/admin/admin_users.php"); exit;
  }

  // ===== DELETE admin_dl =====
  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) {
      flash_set('err', 'ID tidak valid.');
      header("Location: {$base_url}/admin/admin_users.php"); exit;
    }

    // pastikan target adalah admin_dl
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target) {
      flash_set('err', 'User tidak ditemukan.');
      header("Location: {$base_url}/admin/admin_users.php"); exit;
    }

    if (($target['role'] ?? '') !== 'admin_dl') {
      flash_set('err', 'Yang bisa dihapus di sini hanya admin kurikulum (admin_dl).');
      header("Location: {$base_url}/admin/admin_users.php"); exit;
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    flash_set('ok', 'Admin kurikulum berhasil dihapus.');
    header("Location: {$base_url}/admin/admin_users.php"); exit;
  }
}

// ===== LIST admin_dl =====
$rows = $pdo->query("
  SELECT id, username, role
  FROM users
  WHERE role = 'admin_dl'
  ORDER BY id DESC
")->fetchAll();

$title = "Kelola Admin Kurikulum (admin_dl)";
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Kelola Admin Kurikulum</h1>
    <div class="text-muted small">Admin kurikulum (role <span class="fw-semibold">admin_dl</span>) hanya bisa akses Rekap & Download ZIP.</div>
  </div>
  <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/dashboard.php">Kembali</a>
</div>

<?php if ($msgOk): ?>
  <div class="alert alert-success"><?= htmlspecialchars($msgOk) ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-md-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h2 class="h6 mb-3">Tambah Admin Kurikulum</h2>
        <form method="post" class="row g-2">
          <input type="hidden" name="action" value="add">
          <div class="col-12">
            <label class="form-label">Username</label>
            <input class="form-control" name="username" required placeholder="contoh: kurikulum">
          </div>
          <div class="col-12">
            <label class="form-label">Password</label>
            <input type="password" class="form-control" name="password" required placeholder="password awal">
          </div>
          <div class="col-12">
            <button class="btn btn-primary">Tambah</button>
          </div>
        </form>
        <div class="small text-muted mt-2">User yang dibuat otomatis role: <span class="fw-semibold">admin_dl</span>.</div>
      </div>
    </div>
  </div>

  <div class="col-md-7">
    <div class="card shadow-sm">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0 align-middle">
            <thead>
              <tr>
                <th>Username</th>
                <th>Role</th>
                <th style="width:320px" class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="3" class="text-center text-muted py-4">Belum ada admin kurikulum.</td></tr>
              <?php endif; ?>

              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($r['username']) ?></td>
                  <td><span class="badge text-bg-secondary"><?= htmlspecialchars($r['role']) ?></span></td>
                  <td class="text-end">
                    <form method="post" class="d-inline" onsubmit="return confirm('Reset password admin ini?')">
                      <input type="hidden" name="action" value="reset_password">
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <input type="password" name="new_password"
                             class="form-control form-control-sm d-inline-block"
                             style="width:160px"
                             placeholder="Password baru" required>
                      <button class="btn btn-sm btn-outline-primary">Reset</button>
                    </form>

                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus admin ini?')">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>

            </tbody>
          </table>
        </div>

        <div class="p-3 small text-muted">
          Catatan: halaman ini tidak menampilkan admin utama (role <b>admin</b>) dan tidak bisa mengubahnya dari sini.
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>