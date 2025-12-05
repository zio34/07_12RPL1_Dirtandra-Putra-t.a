<?php
require_once 'config/database.php';

class Message {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function addMessage($ticket_id, $user_id, $role, $message) {
        $this->db->query("INSERT INTO messages (ticket_id, user_id, role, message) VALUES (:ticket_id, :user_id, :role, :message)");
        $this->db->bind(':ticket_id', $ticket_id);
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':role', $role);
        $this->db->bind(':message', $message);
        return $this->db->execute();
    }

    public function getByTicket($ticket_id) {
        $this->db->query("SELECT m.*, u.nama as user_nama FROM messages m LEFT JOIN users u ON m.user_id = u.id WHERE m.ticket_id = :ticket_id ORDER BY m.created_at ASC");
        $this->db->bind(':ticket_id', $ticket_id);
        return $this->db->resultSet();
    }
}
?>


