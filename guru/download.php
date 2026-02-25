<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/upload.php';
require_role('guru');

$slot = $_GET['slot'] ?? '';
$allowed = array_keys(slot_label_map());
if (!in_array($slot, $allowed, true)) { http_response_code(400); echo "Slot tidak valid."; exit; }

$u = current_user();
$mapel_id = (int)($u['mapel_id'] ?? 0);
$uploads = get_uploads_by_mapel($mapel_id);
$row = $uploads[$slot] ?? null;

if (!$row || !file_exists($row['file_path'])) {
  http_response_code(404); echo "File tidak ditemukan."; exit;
}

$path = $row['file_path'];
$fname = basename($path);

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
