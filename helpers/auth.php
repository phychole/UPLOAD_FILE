<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once __DIR__ . '/../config/db.php';

/**
 * Login user berdasarkan tabel users (username + password_hash).
 * Menyimpan session: id, username, role, mapel_id
 */
function login_user(string $username, string $password) : bool {
  $pdo = db();

  $stmt = $pdo->prepare("SELECT id, username, password_hash, role, mapel_id FROM users WHERE username = ? LIMIT 1");
  $stmt->execute([$username]);
  $user = $stmt->fetch();

  if (!$user) return false;
  if (!password_verify($password, $user['password_hash'])) return false;

  $_SESSION['user'] = [
    'id' => (int)$user['id'],
    'username' => (string)$user['username'],
    'role' => (string)$user['role'],
    'mapel_id' => $user['mapel_id'] !== null ? (int)$user['mapel_id'] : null,
  ];

  return true;
}

function logout_user() : void {
  $_SESSION = [];
  if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
  }
}

function current_user() : ?array {
  return $_SESSION['user'] ?? null;
}

function require_login() : void {
  if (!current_user()) {
    header("Location: ../auth/login.php");
    exit;
  }
}

function require_role(string $role) : void {
  require_login();
  $u = current_user();
  if (($u['role'] ?? '') !== $role) {
    http_response_code(403);
    exit('Akses ditolak.');
  }
}

function require_any_role(array $roles) : void {
  require_login();
  $u = current_user();
  $r = $u['role'] ?? '';
  if (!in_array($r, $roles, true)) {
    http_response_code(403);
    exit('Akses ditolak.');
  }
}

/* ===== Flash message helpers ===== */
function flash_set(string $key, string $val) : void {
  $_SESSION['_flash'][$key] = $val;
}

function flash_get(string $key) : ?string {
  if (!isset($_SESSION['_flash'][$key])) return null;
  $v = $_SESSION['_flash'][$key];
  unset($_SESSION['_flash'][$key]);
  return $v;
}