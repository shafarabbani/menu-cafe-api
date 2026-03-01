<?php
// ============================================================
// FILE: api/menu/debug.php
// Deskripsi: Debug endpoint - HAPUS SETELAH TESTING!
// ============================================================

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

echo json_encode([
    "method"       => $_SERVER['REQUEST_METHOD'],
    "content_type" => $_SERVER['CONTENT_TYPE'] ?? 'tidak ada',
    "post_data"    => $_POST,
    "files"        => array_map(function($f) {
        return [
            "name"     => $f['name'],
            "type"     => $f['type'],
            "size"     => $f['size'],
            "error"    => $f['error'],
            "error_text" => match($f['error']) {
                0 => 'UPLOAD_ERR_OK (sukses)',
                1 => 'UPLOAD_ERR_INI_SIZE (melebihi upload_max_filesize)',
                2 => 'UPLOAD_ERR_FORM_SIZE (melebihi MAX_FILE_SIZE form)',
                3 => 'UPLOAD_ERR_PARTIAL (upload tidak lengkap)',
                4 => 'UPLOAD_ERR_NO_FILE (tidak ada file)',
                6 => 'UPLOAD_ERR_NO_TMP_DIR (tmp dir tidak ada)',
                7 => 'UPLOAD_ERR_CANT_WRITE (gagal tulis disk)',
                default => 'error tidak dikenal'
            }
        ];
    }, $_FILES),
    "php_limits"   => [
        "upload_max_filesize" => ini_get('upload_max_filesize'),
        "post_max_size"       => ini_get('post_max_size'),
        "max_file_uploads"    => ini_get('max_file_uploads'),
    ]
], JSON_PRETTY_PRINT);
