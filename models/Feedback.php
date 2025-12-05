<?php
require_once 'config/database.php';

class Feedback {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function addFeedback($ticket_id, $user_id, $rating, $komentar) {
        $this->db->query("INSERT INTO feedback (ticket_id, user_id, rating, komentar) VALUES (:ticket_id, :user_id, :rating, :komentar)");
        $this->db->bind(':ticket_id', $ticket_id);
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':rating', $rating);
        $this->db->bind(':komentar', $komentar);
        return $this->db->execute();
    }

    public function getFeedbackByTicket($ticket_id) {
        $this->db->query("SELECT * FROM feedback WHERE ticket_id = :ticket_id ORDER BY created_at DESC");
        $this->db->bind(':ticket_id', $ticket_id);
        return $this->db->resultSet();
    }

    public function hasFeedback($ticket_id, $user_id) {
        $this->db->query("SELECT id FROM feedback WHERE ticket_id = :ticket_id AND user_id = :user_id LIMIT 1");
        $this->db->bind(':ticket_id', $ticket_id);
        $this->db->bind(':user_id', $user_id);
        $row = $this->db->single();
        return !!$row;
    }
}
?>

