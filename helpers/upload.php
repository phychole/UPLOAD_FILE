<?php
require_once __DIR__ . '/../config/db.php';

function sanitize_filename(string $name) : string {
  // allow space and dash for readability (Windows friendly)
  $name = preg_replace('/[^a-zA-Z0-9 ._-]+/', ' ', $name);
  $name = preg_replace('/\s+/', ' ', $name);
  $name = trim($name, " ._-");
  if ($name === '') $name = 'file';
  return $name;
}

function slot_label_map() : array {
  return [
    'soal_a' => 'Soal Paket A',
    'soal_b' => 'Soal Paket B',
    'kunci_a' => 'Kunci Paket A',
    'kunci_b' => 'Kunci Paket B',
  ];
}

function build_final_filename(string $mapelName, string $slot, string $ext) : string {
  $labels = slot_label_map();
  $label = $labels[$slot] ?? $slot;
  $base = sanitize_filename($mapelName) . ' - ' . sanitize_filename($label);
  return $base . '.' . strtolower($ext);
}

function ensure_dir(string $dir) {
  if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
  }
}

function is_allowed_upload(array $file, array $configUpload, &$error) : bool {
  if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $error = "Upload error code: " . ($file['error'] ?? 'unknown');
    return false;
  }

  if (($file['size'] ?? 0) > $configUpload['max_size']) {
    $error = "Ukuran file terlalu besar (maks " . round($configUpload['max_size']/1024/1024) . "MB).";
    return false;
  }

  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, $configUpload['allowed_ext'], true)) {
    $error = "Ekstensi tidak diizinkan. Hanya: " . implode(', ', $configUpload['allowed_ext']);
    return false;
  }

  // MIME best effort
  $mime = $file['type'] ?? '';
if ($mime && $mime !== 'application/octet-stream' && !in_array($mime, $configUpload['allowed_mime'], true)) {
  $error = "Tipe file tidak diizinkan (MIME: {$mime}).";
  return false;
}

  return true;
}

function upsert_upload_file(int $mapel_id, string $slot, array $file, array $appConfig) : array {
  $labels = slot_label_map();
  if (!isset($labels[$slot])) {
    return ['ok' => false, 'message' => 'Slot tidak valid.'];
  }

  $uploadCfg = $appConfig['upload'];
  $baseDir = realpath($uploadCfg['dir']) ?: $uploadCfg['dir'];

  ensure_dir($baseDir);
  $mapelDir = $baseDir . DIRECTORY_SEPARATOR . $mapel_id;
  ensure_dir($mapelDir);

  $pdo = db();
  $stmt = $pdo->prepare('SELECT name FROM mapels WHERE id = ? LIMIT 1');
  $stmt->execute([$mapel_id]);
  $mapelName = (string)($stmt->fetchColumn() ?: (string)$mapel_id);

  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  $finalName = build_final_filename($mapelName, $slot, $ext);
  $target = $mapelDir . DIRECTORY_SEPARATOR . $finalName;

  // Hapus file lama untuk slot ini (jika ada)
  $stmt = $pdo->prepare("SELECT file_path FROM uploads WHERE mapel_id = ? AND slot = ? LIMIT 1");
  $stmt->execute([$mapel_id, $slot]);
  $existing = $stmt->fetchColumn();
  if ($existing && file_exists($existing)) {
    @unlink($existing);
  }

  if (!move_uploaded_file($file['tmp_name'], $target)) {
    return ['ok' => false, 'message' => 'Gagal memindahkan file upload. Pastikan folder uploads writable.'];
  }

  $now = date('Y-m-d H:i:s');
  $stmt = $pdo->prepare("INSERT INTO uploads(mapel_id, slot, file_path, original_name, uploaded_at)
    VALUES(?,?,?,?,?)
    ON DUPLICATE KEY UPDATE file_path=VALUES(file_path), original_name=VALUES(original_name), uploaded_at=VALUES(uploaded_at)");
  // Simpan nama file standar
  $stmt->execute([$mapel_id, $slot, $target, $finalName, $now]);

  return ['ok' => true, 'message' => 'Upload berhasil.', 'path' => $target];
}

function get_uploads_by_mapel(int $mapel_id) : array {
  $pdo = db();
  $stmt = $pdo->prepare("SELECT slot, original_name, file_path, uploaded_at FROM uploads WHERE mapel_id = ?");
  $stmt->execute([$mapel_id]);
  $rows = $stmt->fetchAll();
  $out = [];
  foreach ($rows as $r) {
    $out[$r['slot']] = $r;
  }
  return $out;
}
