<?php
// ============================================================
// FILE: api/menu/get_image.php
// Deskripsi: GET - Serve file gambar dari folder uploads API
// ============================================================

$filename = $_GET['file'] ?? '';

// Sanitasi nama file - larang path traversal
$filename = basename($filename);

if (empty($filename)) {
    http_response_code(400);
    exit;
}

$upload_dir = __DIR__ . '/../../uploads/';
$filepath   = $upload_dir . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    exit;
}

// Deteksi tipe MIME
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimetype = $finfo->file($filepath);

$allowed_mime = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
if (!in_array($mimetype, $allowed_mime)) {
    http_response_code(403);
    exit;
}

header("Content-Type: " . $mimetype);
header("Content-Length: " . filesize($filepath));
header("Cache-Control: max-age=86400");
readfile($filepath);
exit;
