<?php
// ============================================================
// FILE: api/auth/login.php
// Deskripsi: POST - Login admin, verifikasi username & password
// ============================================================

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Method tidak diizinkan."]);
    exit;
}

include_once '../../config/database.php';
include_once '../../models/User.php';

$data     = json_decode(file_get_contents("php://input"));
$username = trim($data->username ?? '');
$password = trim($data->password ?? '');

// Validasi input
if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Username dan password wajib diisi!"]);
    exit;
}

$database   = new Database();
$db         = $database->getConnection();
$user_model = new User($db);

$user_model->username = $username;
$stmt  = $user_model->findByUsername();

if ($stmt->rowCount() === 1) {
    $user = $stmt->fetch();

    if (password_verify($password, $user['password'])) {
        http_response_code(200);
        echo json_encode([
            "status"   => "success",
            "message"  => "Login berhasil.",
            "user_id"  => (int) $user['id'],
            "username" => $user['username']
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Password yang Anda masukkan salah!"]);
    }
} else {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Username tidak ditemukan!"]);
}
