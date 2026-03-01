<?php
// ============================================================
// FILE: models/Menu.php
// Deskripsi: Model untuk tabel menu - operasi CRUD
// ============================================================

class Menu
{
    private $conn;
    private $table_name = "menu";

    // Properti publik
    public $id;
    public $nama_menu;
    public $harga;
    public $kategori;
    public $gambar;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // ===== READ ALL =====
    public function readAll()
    {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // ===== READ ALL (diurutkan untuk halaman publik) =====
    public function readPublic()
    {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY kategori ASC, nama_menu ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // ===== READ ONE =====
    public function readOne()
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id]);
        return $stmt;
    }

    // ===== CREATE =====
    public function create()
    {
        $query = "INSERT INTO " . $this->table_name . " (nama_menu, harga, kategori, gambar) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $harga_int = (int) $this->harga;
        if ($stmt->execute([$this->nama_menu, $harga_int, $this->kategori, $this->gambar])) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // ===== UPDATE =====
    public function update()
    {
        $query = "UPDATE " . $this->table_name . " SET nama_menu = ?, harga = ?, kategori = ?, gambar = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $harga_int = (int) $this->harga;
        if ($stmt->execute([$this->nama_menu, $harga_int, $this->kategori, $this->gambar, $this->id])) {
            return true;
        }
        return false;
    }

    // ===== DELETE =====
    public function delete()
    {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        if ($stmt->execute([$this->id])) {
            return true;
        }
        return false;
    }

    // ===== STATISTIK kategori =====
    public function countByKategori()
    {
        $query = "SELECT kategori, COUNT(*) as jumlah FROM " . $this->table_name . " GROUP BY kategori";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
