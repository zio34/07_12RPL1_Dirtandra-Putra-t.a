<?php
require_once 'config/database.php';

class Attachment {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function addAttachment($ticket_id, $user_id, $role, $stored_name, $original_name, $mime_type, $size_bytes, $is_solution = 0) {
        $this->db->query("INSERT INTO attachments (ticket_id, user_id, role, is_solution, stored_name, original_name, mime_type, size_bytes) VALUES (:ticket_id, :user_id, :role, :is_solution, :stored_name, :original_name, :mime_type, :size_bytes)");
        $this->db->bind(':ticket_id', $ticket_id);
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':role', $role);
        $this->db->bind(':is_solution', $is_solution ? 1 : 0);
        $this->db->bind(':stored_name', $stored_name);
        $this->db->bind(':original_name', $original_name);
        $this->db->bind(':mime_type', $mime_type);
        $this->db->bind(':size_bytes', $size_bytes);
        return $this->db->execute();
    }

    public function getAttachmentsByTicket($ticket_id) {
        $this->db->query("SELECT * FROM attachments WHERE ticket_id = :ticket_id ORDER BY created_at DESC");
        $this->db->bind(':ticket_id', $ticket_id);
        return $this->db->resultSet();
    }

    public function getAttachmentById($id) {
        $this->db->query("SELECT * FROM attachments WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
}
?>


