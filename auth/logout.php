<?php
require_once __DIR__ . '/../helpers/auth.php';
$config = require __DIR__ . '/../config/config.php';
$base_url = $config['base_url'];
logout_user();
header("Location: {$base_url}/public/");
exit;
