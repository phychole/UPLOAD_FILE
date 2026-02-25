<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/upload.php';

require_any_role(['admin','admin_dl']);

$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$pdo = db();

$requiredSlots = slot_label_map(); // 4
$need = count($requiredSlots);

// ambil semua mapel
$mapels = $pdo->query("SELECT id, name FROM mapels ORDER BY id ASC")->fetchAll();
if (!$mapels) {
  flash_set('err', 'Belum ada mapel.');
  header("Location: {$base_url}/admin/rekap.php"); exit;
}

// buat ZIP temp
$tmpZip = tempnam(sys_get_temp_dir(), 'zip_all_');
$zipPath = $tmpZip . '.zip';
@unlink($zipPath);

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
  @unlink($tmpZip);
  flash_set('err', 'Gagal membuat ZIP.');
  header("Location: {$base_url}/admin/rekap.php"); exit;
}

$includedMapelIds = [];
$totalFilesIncluded = 0;

foreach ($mapels as $m) {
  $mapelId = (int)$m['id'];
  $mapelName = (string)$m['name'];

  $uploads = get_uploads_by_mapel($mapelId);

  // cek lengkap + file fisik ada
  $complete = true;
  $files = [];

  foreach ($requiredSlots as $slot => $label) {
    if (empty($uploads[$slot])) { $complete = false; break; }
    $path = (string)($uploads[$slot]['file_path'] ?? '');
    if ($path === '' || !is_file($path)) { $complete = false; break; }
    $files[$slot] = $uploads[$slot];
  }

  if (!$complete) continue;

  // folder per mapel
  $folder = sanitize_filename($mapelName);
  if ($folder === '') $folder = 'Mapel_' . $mapelId;
  $folder .= '/';

  foreach ($requiredSlots as $slot => $label) {
    $row = $files[$slot];
    $fullPath = (string)$row['file_path'];
    $zipEntryName = (string)($row['original_name'] ?? basename($fullPath));
    if ($zipEntryName === '') $zipEntryName = basename($fullPath);

    $zip->addFile($fullPath, $folder . $zipEntryName);
    $totalFilesIncluded++;
  }

  $includedMapelIds[] = $mapelId;
}

$zip->close();

if (!$includedMapelIds) {
  @unlink($zipPath);
  @unlink($tmpZip);
  flash_set('err', 'Tidak ada mapel lengkap untuk didownload.');
  header("Location: {$base_url}/admin/rekap.php"); exit;
}

// increment counter untuk mapel yang ikut
$in = implode(',', array_fill(0, count($includedMapelIds), '?'));
$stmt = $pdo->prepare("UPDATE mapels SET admin_zip_download_count = admin_zip_download_count + 1 WHERE id IN ($in)");
$stmt->execute($includedMapelIds);

// LOG admin download all
$admin = current_user();
$adminUserId = (int)($admin['id'] ?? 0);
$adminUsername = (string)($admin['username'] ?? 'admin');
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

$stmt = $pdo->prepare("
  INSERT INTO admin_download_logs
  (admin_user_id, admin_username, action, mapel_id, mapel_name, is_complete, files_included, downloaded_at, ip_address, user_agent)
  VALUES (?, ?, 'zip_all', NULL, NULL, 1, ?, ?, ?, ?)
");
$stmt->execute([
  $adminUserId ?: null,
  $adminUsername ?: null,
  $totalFilesIncluded,
  date('Y-m-d H:i:s'),
  $ip ? substr($ip, 0, 64) : null,
  $ua ? substr($ua, 0, 255) : null,
]);

// nama file download
$dateStr = date('Y-m-d_His');
$downloadName = "Rekap_Dokumen_PSAJ_Lengkap_{$dateStr}.zip";

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($zipPath));
header('Pragma: no-cache');
header('Expires: 0');

readfile($zipPath);

@unlink($zipPath);
@unlink($tmpZip);
exit;