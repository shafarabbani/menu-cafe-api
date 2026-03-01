<?php
// ============================================================
// FILE: api/menu/delete.php
// Deskripsi: DELETE - Hapus menu dan file gambarnya
// ============================================================

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(["message" => "Method tidak diizinkan."]);
    exit;
}

include_once '../../config/database.php';
include_once '../../models/Menu.php';

define('UPLOAD_DIR', __DIR__ . '/../../uploads/');

$data = json_decode(file_get_contents("php://input"));
$id   = isset($data->id) ? (int) $data->id : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "ID menu tidak valid."]);
    exit;
}

$database   = new Database();
$db         = $database->getConnection();
$menu_model = new Menu($db);

// Ambil data menu untuk mendapatkan nama file gambar
$menu_model->id = $id;
$stmt = $menu_model->readOne();

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Data menu tidak ditemukan atau sudah dihapus."]);
    exit;
}

$menu_data = $stmt->fetch();
$nama_menu = $menu_data['nama_menu'];
$gambar    = $menu_data['gambar'];

// Hapus dari database
if ($menu_model->delete()) {
    // Hapus file gambar
    $gambar_path = UPLOAD_DIR . $gambar;
    if (!empty($gambar) && file_exists($gambar_path)) {
        unlink($gambar_path);
    }

    http_response_code(200);
    echo json_encode([
        "status"  => "success",
        "message" => "Menu \"$nama_menu\" berhasil dihapus!"
    ]);
} else {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Gagal menghapus menu."]);
}
