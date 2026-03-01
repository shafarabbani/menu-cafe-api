<?php
// ============================================================
// FILE: api/menu/update.php
// Deskripsi: POST - Update data menu (dengan opsional ganti gambar)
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
$id        = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$nama_menu = trim($_POST['nama_menu'] ?? '');
$harga     = trim($_POST['harga'] ?? '');
$kategori  = trim($_POST['kategori'] ?? '');

// Validasi ID
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "ID menu tidak valid."]);
    exit;
}

// ===== CEK MENU ADA =====
$database   = new Database();
$db         = $database->getConnection();
$menu_model = new Menu($db);
$menu_model->id = $id;
$stmt = $menu_model->readOne();

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Data menu tidak ditemukan."]);
    exit;
}

$menu_lama    = $stmt->fetch();
$gambar_lama  = $menu_lama['gambar'];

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

// ===== VALIDASI GAMBAR (opsional saat edit) =====
$nama_file_gambar = $gambar_lama; // Default: pakai gambar lama
$upload_baru      = false;
$file_ext         = '';

if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        switch ($_FILES['gambar']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = 'Ukuran file terlalu besar! Maksimal 2MB.';
                break;
            default:
                $errors[] = 'Terjadi kesalahan saat mengunggah file.';
                break;
        }
    } else {
        $file     = $_FILES['gambar'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_ext)) {
            $errors[] = 'Format file tidak didukung! Hanya JPG, JPEG, dan PNG.';
        }
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = 'Tipe file tidak valid!';
        }
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'Ukuran file terlalu besar! Maksimal 2MB.';
        }
        $upload_baru = true;
    }
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "errors" => $errors]);
    exit;
}

// ===== UPLOAD GAMBAR BARU (jika ada) =====
if ($upload_baru) {
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $nama_file_gambar = time() . '_' . uniqid() . '.' . $file_ext;
    $target_path      = UPLOAD_DIR . $nama_file_gambar;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        // Hapus gambar lama
        $gambar_lama_path = UPLOAD_DIR . $gambar_lama;
        if (!empty($gambar_lama) && file_exists($gambar_lama_path)) {
            unlink($gambar_lama_path);
        }
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Gagal mengunggah file gambar."]);
        exit;
    }
}

// ===== UPDATE DATABASE =====
$menu_model->id        = $id;
$menu_model->nama_menu = $nama_menu;
$menu_model->harga     = $harga;
$menu_model->kategori  = $kategori;
$menu_model->gambar    = $nama_file_gambar;

if ($menu_model->update()) {
    http_response_code(200);
    echo json_encode([
        "status"  => "success",
        "message" => "Menu \"$nama_menu\" berhasil diperbarui!"
    ]);
} else {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Gagal memperbarui data menu."]);
}
