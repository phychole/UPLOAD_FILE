<?php
require_once __DIR__ . '/../helpers/auth.php';

$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];

$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($username === '' || $password === '') {
    $err = "Username dan password wajib diisi.";
  } else {
    if (login_user($username, $password)) {
      $u = current_user();

      // redirect berdasarkan role
      if ($u['role'] === 'guru') {
        header("Location: {$base_url}/guru/dashboard.php");
      } elseif ($u['role'] === 'admin' || $u['role'] === 'admin_dl') {
        header("Location: {$base_url}/admin/dashboard.php");
      } else {
        header("Location: {$base_url}/");
      }
      exit;
    } else {
      $err = "Username atau password salah.";
    }
  }
}

$title = "Login";
include __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h5 mb-3">Login</h1>

        <?php if ($err): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <form method="post">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input class="form-control" name="username" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" class="form-control" name="password" required>
          </div>
          <button class="btn btn-primary w-100">Login</button>
        </form>

      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>