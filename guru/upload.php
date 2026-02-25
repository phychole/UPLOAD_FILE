<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/upload.php';
require_role('guru');
$config = require __DIR__ . '/../config/config.php';
$deadline = new DateTime($config['deadline'], new DateTimeZone('Asia/Jakarta'));
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
if ($now > $deadline) {
  http_response_code(403);
  exit('Pengumpulan ditutup. Waktu pengumpulan sudah terlewat.');
}
$base_url = $config['base_url'];



$u = current_user();
$mapel_id = (int)($u['mapel_id'] ?? 0);
if (!$mapel_id) { http_response_code(400); echo "Mapel belum di-set."; exit; }

$requiredSlots = slot_label_map();

$msgOk = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $slot = $_POST['slot'] ?? '';
  if (!isset($requiredSlots[$slot])) {
    $err = "Slot tidak valid.";
  } else {
    $file = $_FILES['file'] ?? null;
    if (!$file) {
      $err = "File wajib dipilih.";
    } else {
      $uploadCfg = $config['upload'];
      $e = null;
      if (!is_allowed_upload($file, $uploadCfg, $e)) {
        $err = $e;
      } else {
        $res = upsert_upload_file($mapel_id, $slot, $file, $config);
        if ($res['ok']) $msgOk = $res['message'];
        else $err = $res['message'];
      }
    }
  }
}

$title = "Upload File";
include __DIR__ . '/../partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Upload / Replace</h1>
    <div class="text-muted small">Upload ulang akan menggantikan file lama untuk jenis yang sama. Nama file otomatis menjadi <span class="fw-semibold">Nama Mapel - Jenis File</span>.</div>
  </div>
  <a class="btn btn-outline-primary" href="<?= $base_url ?>/guru/dashboard.php">Kembali</a>
</div>

<?php if ($msgOk): ?>
  <div class="alert alert-success"><?= htmlspecialchars($msgOk) ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body p-4">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <div class="col-md-5">
        <label class="form-label">Jenis File</label>
        <select class="form-select" name="slot" required>
          <?php foreach ($requiredSlots as $k => $label): ?>
            <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-7">
        <label class="form-label">File</label>
        <input type="file" class="form-control" name="file" accept=".doc,.docx,.xls,.xlsx" required>
        <div class="form-text">Format: doc/docx/xls/xlsx (maks <?= round($config['upload']['max_size']/1024/1024) ?>MB)</div>
      </div>
      <div class="col-12">
        <button class="btn btn-primary">Upload</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
