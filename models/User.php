<?php
// ============================================================
// FILE: models/User.php
// Deskripsi: Model untuk tabel users - autentikasi admin
// ============================================================

class User
{
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $password;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // ===== CARI USER BERDASARKAN USERNAME =====
    public function findByUsername()
    {
        $query = "SELECT id, username, password FROM " . $this->table_name . " WHERE username = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->username]);
        return $stmt;
    }
}
