<?php
// ============================================================
// FILE: api/menu/read_one.php
// Deskripsi: GET - Ambil satu data menu berdasarkan ID (?id=xx)
// ============================================================

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "Method tidak diizinkan."]);
    exit;
}

include_once '../../config/database.php';
include_once '../../models/Menu.php';

$database = new Database();
$db       = $database->getConnection();
$menu     = new Menu($db);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["message" => "ID menu tidak valid."]);
    exit;
}

$menu->id = $id;
$stmt = $menu->readOne();

if ($stmt->rowCount() > 0) {
    $row = $stmt->fetch();
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "data"   => [
            "id"        => (int) $row['id'],
            "nama_menu" => $row['nama_menu'],
            "harga"     => (int) $row['harga'],
            "kategori"  => $row['kategori'],
            "gambar"    => $row['gambar']
        ]
    ]);
} else {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Data menu tidak ditemukan."]);
}
