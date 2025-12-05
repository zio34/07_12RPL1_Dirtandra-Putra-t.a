<?php
require_once 'config/database.php';

class Note {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function addNote($ticket_id, $admin_id, $catatan) {
        $this->db->query("INSERT INTO notes (ticket_id, admin_id, catatan) VALUES (:ticket_id, :admin_id, :catatan)");
        $this->db->bind(':ticket_id', $ticket_id);
        $this->db->bind(':admin_id', $admin_id);
        $this->db->bind(':catatan', $catatan);
        return $this->db->execute();
    }

    public function getNotesByTicket($ticket_id) {
        $this->db->query("SELECT n.*, a.nama as admin_nama, a.kode_pegawai FROM notes n LEFT JOIN users a ON n.admin_id = a.id WHERE n.ticket_id = :ticket_id ORDER BY n.created_at DESC");
        $this->db->bind(':ticket_id', $ticket_id);
        return $this->db->resultSet();
    }
}
?>

