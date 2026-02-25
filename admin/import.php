<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];
$pdo = db();

$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_FILES['csv']) || ($_FILES['csv']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $err = "File CSV wajib diupload.";
  } else {
    $tmp = $_FILES['csv']['tmp_name'];
    $fh = fopen($tmp, 'r');
    if (!$fh) {
      $err = "Gagal membaca CSV.";
    } else {
      $header = fgetcsv($fh);
      $expected = ['mapel','username','password'];
      $headerNorm = array_map(fn($s)=>strtolower(trim($s ?? '')), $header ?: []);
      if ($headerNorm !== $expected) {
        $err = "Header CSV harus: mapel,username,password";
      } else {
        $count = 0;
        $pdo->beginTransaction();
        try {
          while (($row = fgetcsv($fh)) !== false) {
            $mapel = trim($row[0] ?? '');
            $username = trim($row[1] ?? '');
            $password = (string)($row[2] ?? '');

            if ($mapel === '' || $username === '' || $password === '') continue;

            // upsert mapel
            $stmt = $pdo->prepare('SELECT id FROM mapels WHERE name = ? LIMIT 1');
            $stmt->execute([$mapel]);
            $mapel_id = (int)($stmt->fetchColumn() ?: 0);
            if (!$mapel_id) {
              $stmt = $pdo->prepare('INSERT INTO mapels(name) VALUES(?)');
              $stmt->execute([$mapel]);
              $mapel_id = (int)$pdo->lastInsertId();
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);

            // pastikan 1 akun guru per mapel
            $stmt = $pdo->prepare("SELECT id, username FROM users WHERE role='guru' AND mapel_id=? LIMIT 1");
            $stmt->execute([$mapel_id]);
            $existingGuru = $stmt->fetch();

            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $userIdByUsername = (int)($stmt->fetchColumn() ?: 0);

            if ($userIdByUsername && (!$existingGuru || (int)$existingGuru['id'] !== $userIdByUsername)) {
              // username sudah ada di user lain -> re-assign ke mapel ini
              $stmt = $pdo->prepare("UPDATE users SET password_hash=?, role='guru', mapel_id=? WHERE id=?");
              $stmt->execute([$hash, $mapel_id, $userIdByUsername]);

              // jika mapel sudah punya guru lain, hapus agar tetap satu akun
              if ($existingGuru && (int)$existingGuru['id'] !== $userIdByUsername) {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
                $stmt->execute([(int)$existingGuru['id']]);
              }
            } elseif ($existingGuru) {
              // update guru yang sudah ada untuk mapel ini
              $stmt = $pdo->prepare('UPDATE users SET username=?, password_hash=? WHERE id=?');
              $stmt->execute([$username, $hash, (int)$existingGuru['id']]);
            } else {
              // buat guru baru
              $stmt = $pdo->prepare("INSERT INTO users(username, password_hash, role, mapel_id) VALUES(?, ?, 'guru', ?)");
              $stmt->execute([$username, $hash, $mapel_id]);
            }

            $count++;
          }
          $pdo->commit();
          $msg = "Import selesai. Baris diproses: {$count}";
        } catch (Exception $e) {
          $pdo->rollBack();
          $err = "Gagal import: " . $e->getMessage();
        }
      }
      fclose($fh);
    }
  }
}

$title = "Import CSV";
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Import Mapel & Akun Guru</h1>
    <div class="text-muted small">Impor nama mapel, username, dan password (1 akun guru per mapel).</div>
  </div>
  <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/dashboard.php">Kembali</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body p-4">
    <h2 class="h6 mb-3">Upload CSV</h2>
    <form method="post" enctype="multipart/form-data">
      <div class="mb-3">
        <input type="file" name="csv" accept=".csv" class="form-control" required>
        <div class="form-text">Header wajib: <code>mapel,username,password</code></div>
      </div>
      <button class="btn btn-primary">Import</button>
    </form>

    <hr class="my-4">

    <div class="small text-muted">
      Contoh CSV:
      <pre class="mt-2 mb-0"><code>mapel,username,password
Matematika,mtk,mtk123
Bahasa Indonesia,bind,bind123</code></pre>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
