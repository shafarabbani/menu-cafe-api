<?php
// ============================================================
// FILE: api/menu/read_public.php
// Deskripsi: GET - Ambil semua menu (halaman publik, sorted by kategori)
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

$stmt = $menu->readPublic();
$num  = $stmt->rowCount();

if ($num > 0) {
    $menu_arr    = [];
    $kategori_list = [];

    while ($row = $stmt->fetch()) {
        $menu_arr[] = [
            "id"        => (int) $row['id'],
            "nama_menu" => $row['nama_menu'],
            "harga"     => (int) $row['harga'],
            "kategori"  => $row['kategori'],
            "gambar"    => $row['gambar']
        ];
        if (!in_array($row['kategori'], $kategori_list)) {
            $kategori_list[] = $row['kategori'];
        }
    }

    http_response_code(200);
    echo json_encode([
        "status"        => "success",
        "data"          => $menu_arr,
        "total"         => $num,
        "kategori_list" => $kategori_list
    ]);
} else {
    http_response_code(200);
    echo json_encode([
        "status"        => "success",
        "data"          => [],
        "total"         => 0,
        "kategori_list" => []
    ]);
}
