<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/upload.php';

// dashboard boleh diakses oleh admin utama & admin_dl
require_any_role(['admin', 'admin_dl']);

date_default_timezone_set('Asia/Jakarta');

$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();

$u = current_user();
$isAdmin = (($u['role'] ?? '') === 'admin');
$isDL = (($u['role'] ?? '') === 'admin_dl');

// ===== Statistik Upload =====
$requiredSlots = slot_label_map(); // 4 slot
$need = count($requiredSlots);

$sql = "
SELECT
  SUM(CASE WHEN COALESCE(x.c,0) >= :need THEN 1 ELSE 0 END) AS lengkap,
  SUM(CASE WHEN COALESCE(x.c,0) > 0 AND COALESCE(x.c,0) < :need THEN 1 ELSE 0 END) AS sebagian,
  SUM(CASE WHEN COALESCE(x.c,0) = 0 THEN 1 ELSE 0 END) AS belum,
  COUNT(*) AS total_mapel,
  COALESCE(SUM(m.admin_zip_download_count),0) AS total_download_admin
FROM mapels m
LEFT JOIN (
  SELECT mapel_id, COUNT(*) AS c
  FROM uploads
  GROUP BY mapel_id
) x ON x.mapel_id = m.id
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':need' => $need]);
$stat = $stmt->fetch() ?: [
  'lengkap' => 0,
  'sebagian' => 0,
  'belum' => 0,
  'total_mapel' => 0,
  'total_download_admin' => 0
];

// ===== Deadline Status =====
$deadlineStr = $config['deadline'] ?? '2026-04-01 23:59:59';
$deadline = new DateTime($deadlineStr, new DateTimeZone('Asia/Jakarta'));
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$isClosed = $now > $deadline;

$diffSeconds = $deadline->getTimestamp() - $now->getTimestamp();
if ($diffSeconds < 0) $diffSeconds = 0;
$daysLeft = (int)floor($diffSeconds / 86400);

$title = "Admin Dashboard";
include __DIR__ . '/../partials/header.php';
?>

<div class="row g-3">

  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-2">Dashboard Admin</h1>

        <div class="text-muted mb-3">
          Login sebagai: <span class="fw-semibold"><?= htmlspecialchars($u['username'] ?? '-') ?></span>
          <span class="badge text-bg-secondary ms-2"><?= htmlspecialchars($u['role'] ?? '-') ?></span>
        </div>

        <div class="d-flex gap-2 flex-wrap">
          <?php if ($isAdmin): ?>
            <a class="btn btn-primary" href="<?= $base_url ?>/admin/mapel.php">Mata Pelajaran & Akun</a>
            <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/import.php">Import CSV</a>
            <a class="btn btn-outline-primary" href="<?= $base_url ?>/admin/password.php">Ganti Password Admin</a>
            <a class="btn btn-outline-dark" href="<?= $base_url ?>/admin/admin_users.php">Kelola Admin</a>
          <?php endif; ?>

          <a class="btn btn-outline-success" href="<?= $base_url ?>/admin/rekap.php">Rekap & Download ZIP</a>
          <a class="btn btn-success" href="<?= $base_url ?>/admin/download_all_zip.php">Download ZIP Semua (Lengkap)</a>
          <a class="btn btn-outline-dark" href="<?= $base_url ?>/admin/log_download.php">Log Download</a>

          <a class="btn btn-outline-secondary" href="<?= $base_url ?>/public/">Lihat Rekapan Publik</a>
        </div>

        <?php if ($isDL): ?>
          <div class="alert alert-info mt-3 mb-0">
            Akun ini adalah <b>admin kurikulum (admin_dl)</b>. Akses dibatasi untuk rekap & download.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="fw-semibold">Status Pengumpulan</div>
            <div class="text-muted small">
              Deadline:
              <span class="text-danger fw-bold"><?= htmlspecialchars($deadline->format('d F Y')) ?></span>
              <span class="fw-semibold"><?= htmlspecialchars($deadline->format('H:i:s')) ?> WIB</span>
            </div>
          </div>
          <?php if ($isClosed): ?>
            <span class="badge text-bg-danger">Ditutup</span>
          <?php else: ?>
            <span class="badge text-bg-success">Masih Dibuka</span>
          <?php endif; ?>
        </div>

        <?php if (!$isClosed): ?>
          <div class="mt-2">
            <div class="small text-muted">Sisa waktu</div>
            <div class="fw-semibold" id="countdown">—</div>
            <div class="small text-muted">Perkiraan sisa <?= $daysLeft ?> hari</div>
          </div>

          <script>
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

              if (diff <= 0) location.reload();
            }
            tick();
            setInterval(tick, 1000);
          </script>
        <?php else: ?>
          <div class="mt-2 small text-muted">
            Pengumpulan telah ditutup. Tombol download di rekap akan menyesuaikan (hijau=lengkap, kuning=sebagian).
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="row g-3">

      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <div class="text-muted small">Total Mapel</div>
            <div class="h3 mb-0"><?= (int)$stat['total_mapel'] ?></div>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <div class="text-muted small">Lengkap (<?= $need ?>/<?= $need ?>)</div>
            <div class="h3 mb-0"><?= (int)$stat['lengkap'] ?></div>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <div class="text-muted small">Sebagian</div>
            <div class="h3 mb-0"><?= (int)$stat['sebagian'] ?></div>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <div class="text-muted small">Belum Upload</div>
            <div class="h3 mb-0"><?= (int)$stat['belum'] ?></div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <div class="text-muted small">Total Download (Admin)</div>
            <div class="h3 mb-0"><?= (int)$stat['total_download_admin'] ?></div>
          </div>
        </div>
      </div>

    </div>
  </div>

</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>