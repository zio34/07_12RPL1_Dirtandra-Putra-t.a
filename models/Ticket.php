<?php
require_once 'config/database.php';

class Ticket {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    // Buat tiket baru (dengan prioritas)
    public function createTicket($judul, $deskripsi, $user_id, $priority = 'Medium') {
        $this->db->query("INSERT INTO tickets (judul, deskripsi, user_id, priority) VALUES (:judul, :deskripsi, :user_id, :priority)");
        $this->db->bind(':judul', $judul);
        $this->db->bind(':deskripsi', $deskripsi);
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':priority', $priority);
        
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    // Dapatkan semua tiket (untuk admin)
    public function getAllTickets($status = null, $priority = null) {
        $sql = "SELECT t.*, u.nama as user_nama, a.nama as admin_nama, a.kode_pegawai 
                FROM tickets t 
                LEFT JOIN users u ON t.user_id = u.id 
                LEFT JOIN users a ON t.admin_id = a.id";
        
        $where = [];
        if ($status) { $where[] = "t.status = :status"; }
        if ($priority) { $where[] = "t.priority = :priority"; }
        if ($where) { $sql .= " WHERE " . implode(' AND ', $where); }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        $this->db->query($sql);
        if ($status) { $this->db->bind(':status', $status); }
        if ($priority) { $this->db->bind(':priority', $priority); }
        
        return $this->db->resultSet();
    }

    // Dapatkan tiket by user ID
    public function getTicketsByUserId($user_id, $status = null, $priority = null) {
        $sql = "SELECT t.*, a.nama as admin_nama, a.kode_pegawai 
                FROM tickets t 
                LEFT JOIN users a ON t.admin_id = a.id 
                WHERE t.user_id = :user_id";
        
        if ($status) { $sql .= " AND t.status = :status"; }
        if ($priority) { $sql .= " AND t.priority = :priority"; }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        $this->db->query($sql);
        $this->db->bind(':user_id', $user_id);
        if ($status) { $this->db->bind(':status', $status); }
        if ($priority) { $this->db->bind(':priority', $priority); }
        
        return $this->db->resultSet();
    }

    // Dapatkan tiket by ID
    public function getTicketById($id) {
        $this->db->query("SELECT t.*, u.nama as user_nama, u.email as user_email, a.nama as admin_nama, a.kode_pegawai 
                         FROM tickets t 
                         LEFT JOIN users u ON t.user_id = u.id 
                         LEFT JOIN users a ON t.admin_id = a.id 
                         WHERE t.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // Update status tiket (set solved_at jika Solved)
    public function updateStatus($id, $status, $admin_id = null) {
        $setSolvedAt = ($status === 'Solved');
        $sql = "UPDATE tickets SET status = :status, admin_id = :admin_id, updated_at = NOW(), solved_at = ".($setSolvedAt?"NOW()":"NULL")." WHERE id = :id";
        $this->db->query($sql);
        $this->db->bind(':status', $status);
        $this->db->bind(':admin_id', $admin_id);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // Update admin yang menangani tiket
    public function assignAdmin($id, $admin_id) {
        $this->db->query("UPDATE tickets SET admin_id = :admin_id, updated_at = NOW() WHERE id = :id");
        $this->db->bind(':admin_id', $admin_id);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // Hapus tiket
    public function deleteTicket($id) {
        $this->db->query("DELETE FROM tickets WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    // Dapatkan statistik tiket
    public function getTicketStats() {
        $this->db->query("SELECT 
                            COUNT(*) as total,
                            SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END) as open,
                            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                            SUM(CASE WHEN status = 'Solved' THEN 1 ELSE 0 END) as solved
                         FROM tickets");
        return $this->db->single();
    }

    // Dapatkan statistik tiket by user
    public function getTicketStatsByUser($user_id) {
        $this->db->query("SELECT 
                            COUNT(*) as total,
                            SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END) as open,
                            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                            SUM(CASE WHEN status = 'Solved' THEN 1 ELSE 0 END) as solved
                         FROM tickets WHERE user_id = :user_id");
        $this->db->bind(':user_id', $user_id);
        return $this->db->single();
    }

    // Dapatkan tiket yang di-assign ke teknisi
    public function getTicketsByAssignedTechnician($technician_id, $status = null, $priority = null) {
        $sql = "SELECT t.*, u.nama as user_nama, a.nama as admin_nama, a.kode_pegawai 
                FROM tickets t 
                LEFT JOIN users u ON t.user_id = u.id 
                LEFT JOIN users a ON t.admin_id = a.id 
                WHERE t.admin_id = :technician_id";
        
        if ($status) { $sql .= " AND t.status = :status"; }
        if ($priority) { $sql .= " AND t.priority = :priority"; }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        $this->db->query($sql);
        $this->db->bind(':technician_id', $technician_id);
        if ($status) { $this->db->bind(':status', $status); }
        if ($priority) { $this->db->bind(':priority', $priority); }
        
        return $this->db->resultSet();
    }

    // Dapatkan statistik tiket by teknisi (assigned tickets)
    public function getTicketStatsByTechnician($technician_id) {
        $this->db->query("SELECT 
                            COUNT(*) as total,
                            SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END) as open,
                            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                            SUM(CASE WHEN status = 'Solved' THEN 1 ELSE 0 END) as solved
                         FROM tickets WHERE admin_id = :technician_id");
        $this->db->bind(':technician_id', $technician_id);
        return $this->db->single();
    }

    // Update prioritas tiket
    public function updatePriority($id, $priority) {
        $this->db->query("UPDATE tickets SET priority = :priority, updated_at = NOW() WHERE id = :id");
        $this->db->bind(':priority', $priority);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}
?>
