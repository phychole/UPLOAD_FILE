<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/upload.php';
require_role('guru');
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$u = current_user();
$mapel_id = (int)($u['mapel_id'] ?? 0);
if (!$mapel_id) { http_response_code(400); echo "Mapel belum di-set untuk user ini."; exit; }

$requiredSlots = slot_label_map();
$uploads = get_uploads_by_mapel($mapel_id);

// Deadline: 1 April 2026 pukul 23:59:59 WIB (biar full hari)
$deadlineStr = '2026-04-01 23:59:59';
$deadline = new DateTime($deadlineStr, new DateTimeZone('Asia/Jakarta'));
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));

$isLate = $now > $deadline;
$diffSeconds = $deadline->getTimestamp() - $now->getTimestamp();
if ($diffSeconds < 0) $diffSeconds = 0;

$daysLeft = (int) floor($diffSeconds / 86400);


$title = "Ruang Mapel";
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Halaman Upload Dokumen PSAJ</h1>
    <div class="text-muted small">Selamat Datang TIM Soal Mata Pelajaran: <span class="fw-semibold"><?= htmlspecialchars($u['mapel_name'] ?? ('ID ' . $mapel_id)) ?></span></div>
  </div>
  <?php if (!$isLate): ?>
  <a class="btn btn-primary" href="<?= $base_url ?>/guru/upload.php">Upload File</a>
<?php endif; ?>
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

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead>
          <tr>
            <th>Jenis File</th>
            <th>Status</th>
            <th>Nama File</th>
            <th>Waktu Upload</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requiredSlots as $slot => $label): 
            $row = $uploads[$slot] ?? null;
          ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($label) ?></td>
              <td>
                <?php if ($row): ?>
                  <span class="badge text-bg-success">Sudah</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Belum</span>
                <?php endif; ?>
              </td>
              <td><?= $row ? htmlspecialchars($row['original_name']) : '<span class="text-muted">—</span>' ?></td>
              <td><?= $row ? htmlspecialchars($row['uploaded_at']) : '<span class="text-muted">—</span>' ?></td>
              <td class="text-end">
                <?php if ($row): ?>
                  <?php $q = http_build_query(['slot'=>$slot]); ?>
                  <a class="btn btn-sm btn-outline-primary" href="<?= $base_url ?>/guru/download.php?<?= $q ?>">Download</a>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="mt-3 text-muted small">
  Untuk upload dokumen, silahkan tekan tombol upload. Jika sebelumnya sudah mengupload, maka upload ulang akan mengubah file yang sudah diupload sebelumnya.
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
