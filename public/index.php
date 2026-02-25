<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/upload.php';
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();
$requiredSlots = slot_label_map();
$slotKeys = array_keys($requiredSlots);

// Summary (semua mapel)
$in = implode(',', array_fill(0, count($slotKeys), '?'));
$stmt = $pdo->prepare("SELECT m.id, COUNT(u.slot) AS c
  FROM mapels m
  LEFT JOIN uploads u ON u.mapel_id=m.id AND u.slot IN ($in)
  GROUP BY m.id");
$stmt->execute($slotKeys);
$complete = 0; $partial = 0; $none = 0;
foreach ($stmt->fetchAll() as $r) {
  $c = (int)$r['c'];
  if ($c === 0) $none++;
  elseif ($c === count($slotKeys)) $complete++;
  else $partial++;
}

// Search + paging
$q = trim($_GET['q'] ?? '');
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
if ($q !== '') {
  $where = 'WHERE m.name LIKE ?';
  $params[] = '%' . $q . '%';
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM mapels m $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

$stmt = $pdo->prepare("SELECT m.id, m.name FROM mapels m $where ORDER BY m.id ASC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$mapels = $stmt->fetchAll();

// Status upload hanya untuk mapel yang sedang tampil
$status = [];
$ids = array_map(fn($m)=>(int)$m['id'], $mapels);
if ($ids) {
  $inIds = implode(',', array_fill(0, count($ids), '?'));
  $inSlots = implode(',', array_fill(0, count($slotKeys), '?'));
  $stmt = $pdo->prepare("SELECT mapel_id, slot FROM uploads WHERE mapel_id IN ($inIds) AND slot IN ($inSlots)");
  $stmt->execute(array_merge($ids, $slotKeys));
  foreach ($stmt->fetchAll() as $r) {
    $status[(int)$r['mapel_id']][$r['slot']] = true;
  }
}

function build_page_link($base_url, $page, $q) {
  $p = ['page' => $page];
  if ($q !== '') $p['q'] = $q;
  return $base_url . '/public/?' . http_build_query($p);
}

//========jam===
// Deadline: 1 April 2026 pukul 23:59:59 WIB (biar full hari)
$deadlineStr = '2026-04-01 23:59:59';
$deadline = new DateTime($deadlineStr, new DateTimeZone('Asia/Jakarta'));
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));

$isLate = $now > $deadline;
$diffSeconds = $deadline->getTimestamp() - $now->getTimestamp();
if ($diffSeconds < 0) $diffSeconds = 0;

$daysLeft = (int) floor($diffSeconds / 86400);
//===========
$title = 'Rekapan Upload';
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Daftar Informasi Upload Dokumen PSAJ</h1>
    <div class="text-muted small">Menampilkan dokumen yang telah di upload oleh guru mapel</div>
  </div>

</div>
<div class="card shadow-sm mb-3">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <div class="fw-semibold">Batas Akhir Pengumpulan</div>
      <div class="text-danger fw-bold">
        <?= htmlspecialchars($deadline->format('d F Y H:i:s')) ?> WIB
      </div>
    </div>

    <div class="text-end">
      <?php if ($isLate): ?>
        <span class="badge text-bg-danger">Waktu Pengumpulan Sudah Lewat</span>
        <div class="small text-muted">Pengumpulan sudah ditutup.</div>
      <?php else: ?>
        <span class="badge text-bg-primary">Sisa <?= $daysLeft ?> hari</span>
        <div class="fw-semibold" id="countdown">—</div>
        
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (!$isLate): ?>
<script>
  // Countdown berdasarkan waktu server (WIB) -> timestamp deadline
  const deadlineTs = <?= (int)$deadline->getTimestamp() ?> * 1000;

  function pad(n){ return String(n).padStart(2,'0'); }

  function tick(){
    const now = Date.now();
    let diff = Math.max(0, deadlineTs - now);

    const totalSeconds = Math.floor(diff / 1000);
    const days = Math.floor(totalSeconds / 86400);
    const hours = Math.floor((totalSeconds % 86400) / 3600);
    const mins = Math.floor((totalSeconds % 3600) / 60);
    const secs = totalSeconds % 60;

    const el = document.getElementById('countdown');
    if (!el) return;

    el.textContent = `${days} hari ${pad(hours)}:${pad(mins)}:${pad(secs)}`;

    if (diff <= 0) {
      // jika sudah habis, refresh supaya badge berubah jadi "terlewat"
      location.reload();
    }
  }

  tick();
  setInterval(tick, 1000);
</script>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Sudah mengumpulkan Lengkap (<?= count($slotKeys) ?>/<?= count($slotKeys) ?> dokumen)</div>
        <div class="fs-4 fw-semibold"><?= (int)$complete ?> Mapel</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Mengumpulkan Sebagian</div>
        <div class="fs-4 fw-semibold"><?= (int)$partial ?> Mapel</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Belum Mengumpulkan</div>
        <div class="fs-4 fw-semibold"><?= (int)$none ?> Mapel</div>
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-center">
      <div class="col-md-6">
        <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari mapel...">
      </div>
      <div class="col-md-3">
        <button class="btn btn-primary w-100">Cari</button>
      </div>
      <div class="col-md-3">
        <a class="btn btn-outline-secondary w-100" href="<?= $base_url ?>/public/">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead>
          <tr>
            <th style="width:60px" class="text-center">No</th>
            <th style="width: 28%">Mata Pelajaran</th>
            <?php foreach ($requiredSlots as $k => $label): ?>
              <th class="text-center"><?= htmlspecialchars($label) ?></th>
            <?php endforeach; ?>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$mapels): ?>
            <tr><td colspan="7" class="text-center text-muted py-4"><?= $q !== '' ? 'Tidak ada mapel yang cocok.' : 'Belum ada mapel.' ?></td></tr>
          <?php endif; ?>

          <?php foreach ($mapels as $idx => $m): 
            $mid = (int)$m['id'];
            $okCount = 0;
          ?>
            <tr>
              <td class="text-center"><?= (int)($offset + $idx + 1) ?></td>
              <td class="fw-semibold"><?= htmlspecialchars($m['name']) ?></td>
              <?php foreach ($requiredSlots as $k => $label):
                $ok = !empty($status[$mid][$k]);
                if ($ok) $okCount++;
              ?>
                <td class="text-center">
                  <?php if ($ok): ?>
                    <span class="text-success fw-bold">✓</span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
              <td class="text-center">
                <?php if ($okCount === count($requiredSlots)): ?>
                  <span class="badge text-bg-success">Lengkap</span>
                <?php elseif ($okCount === 0): ?>
                  <span class="badge text-bg-secondary">Belum</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary"><?= $okCount ?>/<?= count($requiredSlots) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($totalPages > 1): ?>
  <nav class="mt-3" aria-label="Pagination">
    <ul class="pagination justify-content-center flex-wrap">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= htmlspecialchars(build_page_link($base_url, max(1, $page-1), $q)) ?>">&laquo;</a>
      </li>

      <?php
        $start = max(1, $page - 3);
        $end = min($totalPages, $page + 3);
      ?>
      <?php for ($p = $start; $p <= $end; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
          <a class="page-link" href="<?= htmlspecialchars(build_page_link($base_url, $p, $q)) ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>

      <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= htmlspecialchars(build_page_link($base_url, min($totalPages, $page+1), $q)) ?>">&raquo;</a>
      </li>
    </ul>
    <div class="text-center small text-muted">Halaman <?= $page ?> dari <?= $totalPages ?> · Total mapel: <?= (int)$total ?></div>
  </nav>
<?php endif; ?>

<div class="mt-3 small text-muted">
  Untuk mengupload, silakan login sebagai guru mapel.
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
