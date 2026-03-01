<?php
// ============================================================
// FILE: api/menu/create.php
// Deskripsi: POST - Tambah menu baru + upload gambar
// ============================================================

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code(405);
    echo json_encode(["message" => "Method tidak diizinkan."]);
    exit;
}

include_once '../../config/database.php';
include_once '../../models/Menu.php';

// ===== KONSTANTA UPLOAD =====
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('UPLOAD_DIR', __DIR__ . '/../../uploads/');
$allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
$allowed_ext   = ['jpg', 'jpeg', 'png'];

header("Content-Type: application/json; charset=UTF-8");

$errors = [];

// ===== AMBIL INPUT =====
$nama_menu = trim($_POST['nama_menu'] ?? '');
$harga     = trim($_POST['harga'] ?? '');
$kategori  = trim($_POST['kategori'] ?? '');

// ===== VALIDASI INPUT =====
if (empty($nama_menu)) {
    $errors[] = 'Nama menu wajib diisi!';
} elseif (strlen($nama_menu) > 100) {
    $errors[] = 'Nama menu maksimal 100 karakter!';
}

if (empty($harga)) {
    $errors[] = 'Harga wajib diisi!';
} elseif (!is_numeric($harga) || $harga <= 0) {
    $errors[] = 'Harga harus berupa angka positif!';
} elseif ($harga > 99999999) {
    $errors[] = 'Harga terlalu besar!';
}

$kategori_valid = ['Makanan', 'Minuman', 'Cemilan', 'Dessert'];
if (empty($kategori)) {
    $errors[] = 'Kategori wajib dipilih!';
} elseif (!in_array($kategori, $kategori_valid)) {
    $errors[] = 'Kategori tidak valid!';
}

// ===== VALIDASI GAMBAR =====
$nama_file_gambar = '';
$file_ext = '';

if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] === UPLOAD_ERR_NO_FILE) {
    // Berikan info debug: apakah $_FILES kosong total?
    $debug = empty($_FILES)
        ? '(PHP tidak menerima file sama sekali - kemungkinan Content-Type header salah atau ukuran POST melebihi post_max_size)'
        : '(field "gambar" tidak ada dalam $_FILES)';
    $errors[] = 'Gambar menu wajib diunggah! ' . $debug;
} elseif ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
    switch ($_FILES['gambar']['error']) {
        case UPLOAD_ERR_INI_SIZE:
            $errors[] = 'Ukuran file melebihi batas upload_max_filesize di php.ini (' . ini_get('upload_max_filesize') . ').';
            break;
        case UPLOAD_ERR_FORM_SIZE:
            $errors[] = 'Ukuran file melebihi batas MAX_FILE_SIZE dari form.';
            break;
        case UPLOAD_ERR_PARTIAL:
            $errors[] = 'File hanya terupload sebagian. Coba lagi.';
            break;
        default:
            $errors[] = 'Terjadi kesalahan saat mengunggah file. Error code: ' . $_FILES['gambar']['error'];
            break;
    }
} else {
    $file     = $_FILES['gambar'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Validasi ekstensi (lebih reliable dari MIME type di berbagai tools)
    if (!in_array($file_ext, $allowed_ext)) {
        $errors[] = 'Format file tidak didukung! Hanya JPG, JPEG, dan PNG. (Diterima: .' . $file_ext . ')';
    }

    // Validasi ukuran
    if ($file['size'] > MAX_FILE_SIZE) {
        $size_mb = round($file['size'] / 1024 / 1024, 2);
        $errors[] = 'Ukuran file terlalu besar! Maksimal 2MB. (Ukuran file: ' . $size_mb . 'MB)';
    }
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "errors" => $errors]);
    exit;
}

// ===== UPLOAD GAMBAR =====
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$nama_file_gambar = time() . '_' . uniqid() . '.' . $file_ext;
$target_path      = UPLOAD_DIR . $nama_file_gambar;

if (!move_uploaded_file($file['tmp_name'], $target_path)) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Gagal mengunggah file gambar."]);
    exit;
}

// ===== SIMPAN KE DATABASE =====
$database = new Database();
$db       = $database->getConnection();
$menu     = new Menu($db);

$menu->nama_menu = $nama_menu;
$menu->harga     = $harga;
$menu->kategori  = $kategori;
$menu->gambar    = $nama_file_gambar;

$insert_id = $menu->create();

if ($insert_id !== false) {
    http_response_code(201);
    echo json_encode([
        "status"  => "success",
        "message" => "Menu \"$nama_menu\" berhasil ditambahkan!",
        "id"      => (int) $insert_id
    ]);
} else {
    // Hapus file yang sudah diupload jika gagal simpan ke DB
    if (file_exists($target_path)) {
        unlink($target_path);
    }
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan data ke database."]);
}
