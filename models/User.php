<?php
require_once 'config/database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function login($email, $password) {
        $this->db->query("SELECT * FROM users WHERE email = :email");
        $this->db->bind(':email', $email);
        $user = $this->db->single();

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    public function getUserById($id) {
        $this->db->query("SELECT * FROM users WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function getAllHandlers() {
        $this->db->query("SELECT * FROM users WHERE role IN ('admin','technician') ORDER BY role, nama");
        return $this->db->resultSet();
    }

    public function getAllAdmins() {
        $this->db->query("SELECT * FROM users WHERE role = 'admin' ORDER BY nama");
        return $this->db->resultSet();
    }

    // Dapatkan semua user
    public function getAllUsers() {
        $this->db->query("SELECT * FROM users WHERE role = 'user' ORDER BY nama");
        return $this->db->resultSet();
    }

    // Daftar user baru
    public function register($nama, $email, $password, $role = 'user') {
        $this->db->query("INSERT INTO users (nama, email, password, role) VALUES (:nama, :email, :password, :role)");
        $this->db->bind(':nama', $nama);
        $this->db->bind(':email', $email);
        $this->db->bind(':password', password_hash($password, PASSWORD_DEFAULT));
        $this->db->bind(':role', $role);
        
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    // Update kode pegawai untuk admin
    public function updateKodePegawai($id, $kode_pegawai) {
        $this->db->query("UPDATE users SET kode_pegawai = :kode_pegawai WHERE id = :id");
        $this->db->bind(':kode_pegawai', $kode_pegawai);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // Dapatkan semua user (untuk admin)
    public function getAllUsersForAdmin() {
        $this->db->query("SELECT * FROM users ORDER BY role, nama");
        return $this->db->resultSet();
    }

    // Update user
    public function updateUser($id, $nama, $email, $role, $kode_pegawai = null) {
        if ($kode_pegawai !== null) {
            $this->db->query("UPDATE users SET nama = :nama, email = :email, role = :role, kode_pegawai = :kode_pegawai WHERE id = :id");
            $this->db->bind(':kode_pegawai', $kode_pegawai);
        } else {
            $this->db->query("UPDATE users SET nama = :nama, email = :email, role = :role WHERE id = :id");
        }
        $this->db->bind(':nama', $nama);
        $this->db->bind(':email', $email);
        $this->db->bind(':role', $role);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // Update password user
    public function updatePassword($id, $password) {
        $this->db->query("UPDATE users SET password = :password WHERE id = :id");
        $this->db->bind(':password', password_hash($password, PASSWORD_DEFAULT));
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // Hapus user
    public function deleteUser($id) {
        // Jangan izinkan hapus diri sendiri
        $this->db->query("DELETE FROM users WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // Cek apakah email sudah digunakan oleh user lain
    public function isEmailTaken($email, $exclude_id = null) {
        if ($exclude_id) {
            $this->db->query("SELECT id FROM users WHERE email = :email AND id != :exclude_id LIMIT 1");
            $this->db->bind(':exclude_id', $exclude_id);
        } else {
            $this->db->query("SELECT id FROM users WHERE email = :email LIMIT 1");
        }
        $this->db->bind(':email', $email);
        $result = $this->db->single();
        return !!$result;
    }
}
?>
