<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/upload.php';

require_any_role(['admin','admin_dl']);

$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$deadline = new DateTime($config['deadline'], new DateTimeZone('Asia/Jakarta'));
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$isClosed = $now > $deadline;


$pdo = db();

$msgOk = flash_get('ok');
$err = flash_get('err');

// paging + search
$q = trim($_GET['q'] ?? '');
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$perPage = 10;

$where = '';
$params = [];
if ($q !== '') {
  $where = "WHERE m.name LIKE :q OR u.username LIKE :q";
  $params[':q'] = '%' . $q . '%';
}

// total
$stmt = $pdo->prepare("
  SELECT COUNT(*)
  FROM mapels m
  LEFT JOIN users u ON u.mapel_id=m.id AND u.role='guru'
  $where
");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$totalPages = (int)ceil($total / $perPage);
if ($totalPages < 1) $totalPages = 1;
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;

// ambil data mapel + username + count download
$stmt = $pdo->prepare("
  SELECT m.id, m.name, m.admin_zip_download_count, u.username
  FROM mapels m
  LEFT JOIN users u ON u.mapel_id=m.id AND u.role='guru'
  $where
  ORDER BY m.id ASC
  LIMIT :limit OFFSET :offset
");
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$requiredSlots = slot_label_map(); // harus sudah 4 slot (paket A/B + kunci A/B)

// ambil upload counts per mapel (lebih ringan daripada query per baris)
$ids = array_map(fn($r) => (int)$r['id'], $rows);
$countsByMapel = [];
if ($ids) {
  $in = implode(',', array_fill(0, count($ids), '?'));
  $stmt = $pdo->prepare("
    SELECT mapel_id, COUNT(*) AS c
    FROM uploads
    WHERE mapel_id IN ($in)
    GROUP BY mapel_id
  ");
  $stmt->execute($ids);
  while ($r = $stmt->fetch()) {
    $countsByMapel[(int)$r['mapel_id']] = (int)$r['c'];
  }
}

$title = "Rekapan Upload & Download ZIP (Admin)";
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Rekapan Upload & Download ZIP</h1>
    <div class="text-muted small">Tombol download ZIP hanya muncul jika dokumen lengkap (4/4). Download akan dihitung.</div>
  </div>
  <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/dashboard.php">Kembali</a>
</div>

<?php if ($msgOk): ?>
  <div class="alert alert-success"><?= htmlspecialchars($msgOk) ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-10">
        <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari nama mapel atau username...">
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-primary">Cari</button> 
        
      </div>
    </form>
  </div>
</div>
<a class="btn btn-success" href="<?= $base_url ?>/admin/download_all_zip.php">
  Download ZIP Semua (Lengkap)
</a>
<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead>
          <tr>
            <th style="width:60px">No</th>
            <th>Mapel</th>
            <th>Username</th>
            <th>Status Upload</th>
            <th style="width:140px" class="text-center">Download</th>
            <th style="width:120px" class="text-center">CountKlik</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
          <?php endif; ?>

          <?php
            $no = $offset + 1;
            $need = count($requiredSlots); // 4
            foreach ($rows as $r):
              $mapelId = (int)$r['id'];
              $uploadedCount = $countsByMapel[$mapelId] ?? 0;
              $isComplete = ($uploadedCount >= $need);
          ?>
            <tr>
              <td><?= $no++ ?></td>
              <td class="fw-semibold"><?= htmlspecialchars($r['name']) ?></td>
              <td><?= $r['username'] ? htmlspecialchars($r['username']) : '<span class="text-muted">(belum ada akun)</span>' ?></td>
              <td>
                <?php if ($isComplete): ?>
                  <span class="badge text-bg-success">Lengkap <?= $need ?>/<?= $need ?></span>
                <?php elseif ($uploadedCount > 0): ?>
                  <span class="badge text-bg-warning">Sebagian <?= $uploadedCount ?>/<?= $need ?></span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Belum <?= $uploadedCount ?>/<?= $need ?></span>
                <?php endif; ?>
              </td>

              <td class="text-center">
                <?php if ($isComplete): ?>
                  <a class="btn btn-sm btn-primary"
                     href="<?= $base_url ?>/admin/download_zip.php?mapel_id=<?= $mapelId ?>">
                    Download ZIP
                  </a>
                <?php else: ?>
                  <span class="text-muted small">Tidak tersedia</span>
                <?php endif; ?>
              </td>

              <td class="text-center">
                <?= (int)($r['admin_zip_download_count'] ?? 0) ?>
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

        <?php
          $mk = function($p) use ($base_url, $q) {
            $params = ['page' => (int)$p];
            if ($q !== '') $params['q'] = $q;
            return $base_url . '/admin/rekap.php?' . http_build_query($params);
          };

          $start = max(1, $page - 2);
          $end = min($totalPages, $page + 2);
        ?>

        <nav>
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= $page <= 1 ? '#' : $mk($page - 1) ?>">«</a>
            </li>

            <?php if ($start > 1): ?>
              <li class="page-item"><a class="page-link" href="<?= $mk(1) ?>">1</a></li>
              <?php if ($start > 2): ?>
                <li class="page-item disabled"><span class="page-link">…</span></li>
              <?php endif; ?>
            <?php endif; ?>

            <?php for ($p = $start; $p <= $end; $p++): ?>
              <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= $mk($p) ?>"><?= $p ?></a>
              </li>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
              <?php if ($end < $totalPages - 1): ?>
                <li class="page-item disabled"><span class="page-link">…</span></li>
              <?php endif; ?>
              <li class="page-item"><a class="page-link" href="<?= $mk($totalPages) ?>"><?= $totalPages ?></a></li>
            <?php endif; ?>

            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= $page >= $totalPages ? '#' : $mk($page + 1) ?>">»</a>
            </li>
          </ul>
        </nav>
      </div>
    <?php endif; ?>

  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>