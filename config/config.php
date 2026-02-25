<?php


date_default_timezone_set('Asia/Jakarta');


// ================================
// Konfigurasi utama
// ================================
return [
  'app_name' => 'Soal Upload',
  'base_url' => '/soalpsaj', // sesuaikan dengan nama folder di Laragon (mis: /soal-upload-php)
  'deadline' => '2026-04-01 23:59:59', // WIB
  'db' => [
    'host' => '127.0.0.1',
    'name' => 'soal_upload',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4'
  ],
  'upload' => [
    'dir' => __DIR__ . '/../uploads',
    'max_size' => 25 * 1024 * 1024, // 25MB
    'allowed_ext' => ['doc','docx','xls','xlsx'],
    // MIME ini hanya "best effort" karena bisa bervariasi antar environment
    'allowed_mime' => [
      'application/msword',
      'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'application/vnd.ms-excel',
      'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      'application/octet-stream'
    ]
  ]
  
];
