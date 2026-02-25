<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/upload.php';

require_any_role(['admin','admin_dl']);

$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();

$mapel_id = (int)($_GET['mapel_id'] ?? 0);
$partialReq = (int)($_GET['partial'] ?? 0) === 1;

if (!$mapel_id) {
  flash_set('err', 'Mapel tidak valid.');
  header("Location: {$base_url}/admin/rekap.php"); exit;
}

// deadline closed?
$deadline = new DateTime($config['deadline'], new DateTimeZone('Asia/Jakarta'));
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$isClosed = $now > $deadline;

// ambil mapel
$stmt = $pdo->prepare("SELECT id, name, admin_zip_download_count FROM mapels WHERE id = ? LIMIT 1");
$stmt->execute([$mapel_id]);
$mapel = $stmt->fetch();
if (!$mapel) {
  flash_set('err', 'Mapel tidak ditemukan.');
  header("Location: {$base_url}/admin/rekap.php"); exit;
}
$mapelName = (string)$mapel['name'];

$requiredSlots = slot_label_map(); // 4 slot
$need = count($requiredSlots);

$uploads = get_uploads_by_mapel($mapel_id);

// cek lengkap / hitung ada berapa file valid
$files = [];
foreach ($requiredSlots as $slot => $label) {
  if (!empty($uploads[$slot])) {
    $path = (string)($uploads[$slot]['file_path'] ?? '');
    if ($path !== '' && is_file($path)) {
      $files[$slot] = $uploads[$slot];
    }
  }
}

$isComplete = (count($files) >= $need);

// aturan:
if ($isComplete) {
  // boleh download normal
} else {
  // tidak lengkap: hanya boleh kalau request partial=1 dan sudah closed
  if (!$partialReq || !$isClosed) {
    flash_set('err', 'Dokumen belum lengkap. Download hanya tersedia jika lengkap, atau setelah deadline (Download Sebagian).');
    header("Location: {$base_url}/admin/rekap.php"); exit;
  }
  // jika closed tapi tidak ada satupun file
  if (count($files) === 0) {
    flash_set('err', 'Tidak ada file yang bisa didownload (belum ada upload).');
    header("Location: {$base_url}/admin/rekap.php"); exit;
  }
}

// buat ZIP temp
$tmpZip = tempnam(sys_get_temp_dir(), 'zip_mapel_');
$zipPath = $tmpZip . '.zip';
@unlink($zipPath);

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
  @unlink($tmpZip);
  flash_set('err', 'Gagal membuat ZIP.');
  header("Location: {$base_url}/admin/rekap.php"); exit;
}

// isi ZIP (lengkap: 4 file; partial: file yang ada)
foreach ($requiredSlots as $slot => $label) {
  if (!isset($files[$slot])) continue; // untuk partial, skip yang tidak ada

  $row = $files[$slot];
  $fullPath = (string)$row['file_path'];
  $zipEntryName = (string)($row['original_name'] ?? basename($fullPath));
  if ($zipEntryName === '') $zipEntryName = basename($fullPath);

  $zip->addFile($fullPath, $zipEntryName);
}

$zip->close();

// increment counter (hitung 1x per download)
$stmt = $pdo->prepare("UPDATE mapels SET admin_zip_download_count = admin_zip_download_count + 1 WHERE id = ?");
$stmt->execute([$mapel_id]);

// LOG admin download
$admin = current_user();
$adminUserId = (int)($admin['id'] ?? 0);
$adminUsername = (string)($admin['username'] ?? 'admin');

$action = 'zip_mapel';
$filesIncluded = count($files);
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

$stmt = $pdo->prepare("
  INSERT INTO admin_download_logs
  (admin_user_id, admin_username, action, mapel_id, mapel_name, is_complete, files_included, downloaded_at, ip_address, user_agent)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
  $adminUserId ?: null,
  $adminUsername ?: null,
  $action,
  $mapel_id,
  $mapelName,
  $isComplete ? 1 : 0,
  $filesIncluded,
  date('Y-m-d H:i:s'),
  $ip ? substr($ip, 0, 64) : null,
  $ua ? substr($ua, 0, 255) : null,
]);

// nama file download
$downloadName = sanitize_filename($mapelName) . ($isComplete ? ' - Dokumen PSAJ.zip' : ' - Dokumen PSAJ (Sebagian).zip');

// stream ZIP
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($zipPath));
header('Pragma: no-cache');
header('Expires: 0');

readfile($zipPath);

@unlink($zipPath);
@unlink($tmpZip);
exit;