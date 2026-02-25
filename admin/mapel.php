<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();

$err = null;
$msgOk = flash_get('ok');
$errFlash = flash_get('err');
if ($errFlash) $err = $errFlash;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $username === '' || $password === '') {
      flash_set('err', 'Nama mapel, username, dan password wajib diisi.');
      header("Location: {$base_url}/admin/mapel.php"); exit;
    }

    $pdo->beginTransaction();
    try {
      // mapel unique
      $stmt = $pdo->prepare('SELECT id FROM mapels WHERE name = ? LIMIT 1');
      $stmt->execute([$name]);
      if ($stmt->fetchColumn()) {
        throw new Exception('Nama mapel sudah ada.');
      }

      // username unique
      $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
      $stmt->execute([$username]);
      if ($stmt->fetchColumn()) {
        throw new Exception('Username sudah digunakan.');
      }

      $stmt = $pdo->prepare('INSERT INTO mapels(name) VALUES(?)');
      $stmt->execute([$name]);
      $mapel_id = (int)$pdo->lastInsertId();

      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare("INSERT INTO users(username, password_hash, role, mapel_id) VALUES(?, ?, 'guru', ?)");
      $stmt->execute([$username, $hash, $mapel_id]);

      $pdo->commit();
      flash_set('ok', 'Mapel & akun guru berhasil ditambahkan.');
    } catch (Exception $e) {
      $pdo->rollBack();
      flash_set('err', 'Gagal menambah: ' . $e->getMessage());
    }

    header("Location: {$base_url}/admin/mapel.php"); exit;
  }

  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      $pdo->beginTransaction();
      try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE mapel_id = ? AND role = 'guru'");
        $stmt->execute([$id]);
        $stmt = $pdo->prepare("DELETE FROM mapels WHERE id = ?");
        $stmt->execute([$id]);
        $pdo->commit();
        flash_set('ok', 'Mapel berhasil dihapus.');
      } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('err', 'Gagal menghapus: ' . $e->getMessage());
      }
    }
    header("Location: {$base_url}/admin/mapel.php"); exit;
  }
}

/**
 * PAGING
 */
$perPage = 10; // silakan ubah (misal 20)
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$total = (int)$pdo->query("SELECT COUNT(*) FROM mapels")->fetchColumn();
$totalPages = (int)ceil($total / $perPage);
if ($totalPages < 1) $totalPages = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
  SELECT m.id, m.name, u.username
  FROM mapels m
  LEFT JOIN users u ON u.mapel_id=m.id AND u.role='guru'
  ORDER BY m.id ASC
  LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$title = 'CRUD Mapel & Akun Guru';
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">CRUD Mapel & Akun Guru</h1>
    <div class="text-muted small">Tambah/edit/hapus mapel beserta username & password login gurunya.</div>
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
        <h2 class="h6 mb-3">Tambah Mapel</h2>
        <form method="post" class="row g-2">
          <input type="hidden" name="action" value="add">
          <div class="col-12">
            <label class="form-label">Nama Mapel</label>
            <input class="form-control" name="name" placeholder="Contoh: Matematika" required>
          </div>
          <div class="col-12">
            <label class="form-label">Username</label>
            <input class="form-control" name="username" placeholder="Contoh: mtk" required>
          </div>
          <div class="col-12">
            <label class="form-label">Password</label>
            <input type="password" class="form-control" name="password" placeholder="Password awal" required>
          </div>
          <div class="col-12">
            <button class="btn btn-primary">Tambah</button>
          </div>
        </form>
        <div class="small text-muted mt-2">Tip: untuk tambah banyak sekaligus, gunakan menu Import CSV.</div>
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
                <th style="width:60px">No</th>
                <th>Mapel</th>
                <th>Username</th>
                <th style="width:160px" class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada mapel.</td></tr>
              <?php endif; ?>

              <?php
                $no = $offset + 1;
                foreach ($rows as $r):
              ?>
                <tr>
                  <td><?= $no++ ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($r['name']) ?></td>
                  <td><?= $r['username'] ? htmlspecialchars($r['username']) : '<span class="text-muted">(belum ada akun)</span>' ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="<?= $base_url ?>/admin/mapel_edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus mapel ini beserta akun gurunya?')">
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

        <?php if ($totalPages > 1): ?>
          <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted">
              Menampilkan <?= $total ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $total) ?> dari <?= $total ?> data
            </div>

            <nav>
              <ul class="pagination pagination-sm mb-0">
                <?php
                  $prev = $page - 1;
                  $next = $page + 1;

                  $mk = function($p) use ($base_url) {
                    return $base_url . '/admin/mapel.php?page=' . (int)$p;
                  };
                ?>

                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                  <a class="page-link" href="<?= $page <= 1 ? '#' : $mk($prev) ?>">«</a>
                </li>

                <?php
                  // window halaman biar rapi
                  $start = max(1, $page - 2);
                  $end = min($totalPages, $page + 2);

                  if ($start > 1) {
                    echo '<li class="page-item"><a class="page-link" href="'.$mk(1).'">1</a></li>';
                    if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                  }

                  for ($p = $start; $p <= $end; $p++) {
                    $active = $p === $page ? 'active' : '';
                    echo '<li class="page-item '.$active.'"><a class="page-link" href="'.$mk($p).'">'.$p.'</a></li>';
                  }

                  if ($end < $totalPages) {
                    if ($end < $totalPages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                    echo '<li class="page-item"><a class="page-link" href="'.$mk($totalPages).'">'.$totalPages.'</a></li>';
                  }
                ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                  <a class="page-link" href="<?= $page >= $totalPages ? '#' : $mk($next) ?>">»</a>
                </li>
              </ul>
            </nav>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>