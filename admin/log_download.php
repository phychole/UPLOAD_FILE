<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';

require_any_role(['admin','admin_dl']);

date_default_timezone_set('Asia/Jakarta');

$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();

$q = trim($_GET['q'] ?? '');
$action = trim($_GET['action'] ?? '');
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$perPage = 15;

$where = [];
$params = [];

if ($q !== '') {
  $where[] = "(admin_username LIKE :q OR mapel_name LIKE :q OR ip_address LIKE :q)";
  $params[':q'] = '%' . $q . '%';
}
if ($action !== '' && in_array($action, ['zip_mapel','zip_all'], true)) {
  $where[] = "action = :action";
  $params[':action'] = $action;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM admin_download_logs $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$totalPages = (int)ceil($total / $perPage);
if ($totalPages < 1) $totalPages = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
  SELECT *
  FROM admin_download_logs
  $whereSql
  ORDER BY downloaded_at DESC, id DESC
  LIMIT :limit OFFSET :offset
");
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$title = "Log Download Admin";
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Log Download Admin</h1>
    <div class="text-muted small">Mencatat aktivitas download ZIP (per mapel / semua mapel).</div>
  </div>
  <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/dashboard.php">Kembali</a>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-7">
        <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari admin / mapel / IP...">
      </div>
      <div class="col-md-3">
        <select class="form-select" name="action">
          <option value="">Semua Aksi</option>
          <option value="zip_mapel" <?= $action==='zip_mapel'?'selected':'' ?>>ZIP per Mapel</option>
          <option value="zip_all" <?= $action==='zip_all'?'selected':'' ?>>ZIP Semua</option>
        </select>
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-primary">Filter</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead>
          <tr>
            <th style="width:60px">No</th>
            <th>Waktu</th>
            <th>Admin</th>
            <th>Aksi</th>
            <th>Mapel</th>
            <th>Status</th>
            <th class="text-center">Jumlah File</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada log.</td></tr>
          <?php endif; ?>

          <?php $no = $offset + 1; foreach ($rows as $r): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars($r['downloaded_at']) ?></td>
              <td class="fw-semibold"><?= htmlspecialchars($r['admin_username'] ?? '-') ?></td>
              <td>
                <?= $r['action'] === 'zip_all' ? 'ZIP Semua' : 'ZIP per Mapel' ?>
              </td>
              <td><?= htmlspecialchars($r['mapel_name'] ?? '-') ?></td>
              <td>
                <?php if ((int)$r['is_complete'] === 1): ?>
                  <span class="badge text-bg-success">Lengkap</span>
                <?php else: ?>
                  <span class="badge text-bg-warning">Sebagian</span>
                <?php endif; ?>
              </td>
              <td class="text-center"><?= (int)$r['files_included'] ?></td>
              <td><?= htmlspecialchars($r['ip_address'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <?php
        $mk = function($p) use ($base_url, $q, $action) {
          $params = ['page' => (int)$p];
          if ($q !== '') $params['q'] = $q;
          if ($action !== '') $params['action'] = $action;
          return $base_url . '/admin/log_download.php?' . http_build_query($params);
        };
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
      ?>
      <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small text-muted">
          Menampilkan <?= $total ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $total) ?> dari <?= $total ?> data
        </div>
        <nav>
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $page<=1?'disabled':'' ?>">
              <a class="page-link" href="<?= $page<=1?'#':$mk($page-1) ?>">«</a>
            </li>

            <?php if ($start > 1): ?>
              <li class="page-item"><a class="page-link" href="<?= $mk(1) ?>">1</a></li>
              <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <?php endif; ?>

            <?php for ($p=$start; $p<=$end; $p++): ?>
              <li class="page-item <?= $p===$page?'active':'' ?>">
                <a class="page-link" href="<?= $mk($p) ?>"><?= $p ?></a>
              </li>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
              <?php if ($end < $totalPages-1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
              <li class="page-item"><a class="page-link" href="<?= $mk($totalPages) ?>"><?= $totalPages ?></a></li>
            <?php endif; ?>

            <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
              <a class="page-link" href="<?= $page>=$totalPages?'#':$mk($page+1) ?>">»</a>
            </li>
          </ul>
        </nav>
      </div>
    <?php endif; ?>

  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>