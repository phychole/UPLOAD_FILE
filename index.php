<?php
// Redirect root -> public
$config = require __DIR__ . '/config/config.php';
header('Location: ' . $config['base_url'] . '/public/');
exit;
