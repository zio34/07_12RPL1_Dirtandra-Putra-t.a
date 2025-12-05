<?php
require_once 'config/database.php';

class ActivityLog {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Log aktivitas
     * @param int $user_id ID user yang melakukan aksi
     * @param string $action_type Jenis aksi (ticket_created, status_changed, assigned, feedback_added, user_created, dll)
     * @param string $entity_type Tipe entitas (ticket, user, feedback, dll)
     * @param int|null $entity_id ID entitas
     * @param string $description Deskripsi aktivitas
     * @param string|null $old_value Nilai lama (untuk update)
     * @param string|null $new_value Nilai baru (untuk update)
     */
    public function logActivity($user_id, $action_type, $entity_type, $entity_id, $description, $old_value = null, $new_value = null) {
        $this->db->query("INSERT INTO activity_logs (user_id, action_type, entity_type, entity_id, description, old_value, new_value) 
                         VALUES (:user_id, :action_type, :entity_type, :entity_id, :description, :old_value, :new_value)");
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':action_type', $action_type);
        $this->db->bind(':entity_type', $entity_type);
        $this->db->bind(':entity_id', $entity_id);
        $this->db->bind(':description', $description);
        $this->db->bind(':old_value', $old_value);
        $this->db->bind(':new_value', $new_value);
        return $this->db->execute();
    }

    /**
     * Dapatkan semua log aktivitas dengan pagination
     */
    public function getAllLogs($limit = 100, $offset = 0, $filter_action = null, $filter_entity = null) {
        $sql = "SELECT al.*, u.nama as user_nama, u.email as user_email, u.role as user_role 
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE 1=1";
        
        if ($filter_action) {
            $sql .= " AND al.action_type = :filter_action";
        }
        if ($filter_entity) {
            $sql .= " AND al.entity_type = :filter_entity";
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT :limit OFFSET :offset";
        
        $this->db->query($sql);
        if ($filter_action) {
            $this->db->bind(':filter_action', $filter_action);
        }
        if ($filter_entity) {
            $this->db->bind(':filter_entity', $filter_entity);
        }
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        
        return $this->db->resultSet();
    }

    /**
     * Dapatkan total jumlah log
     */
    public function getTotalLogs($filter_action = null, $filter_entity = null) {
        $sql = "SELECT COUNT(*) as total FROM activity_logs WHERE 1=1";
        
        if ($filter_action) {
            $sql .= " AND action_type = :filter_action";
        }
        if ($filter_entity) {
            $sql .= " AND entity_type = :filter_entity";
        }
        
        $this->db->query($sql);
        if ($filter_action) {
            $this->db->bind(':filter_action', $filter_action);
        }
        if ($filter_entity) {
            $this->db->bind(':filter_entity', $filter_entity);
        }
        
        $result = $this->db->single();
        return (int)($result['total'] ?? 0);
    }

    /**
     * Dapatkan log berdasarkan entity
     */
    public function getLogsByEntity($entity_type, $entity_id) {
        $this->db->query("SELECT al.*, u.nama as user_nama, u.email as user_email, u.role as user_role 
                         FROM activity_logs al
                         LEFT JOIN users u ON al.user_id = u.id
                         WHERE al.entity_type = :entity_type AND al.entity_id = :entity_id
                         ORDER BY al.created_at DESC");
        $this->db->bind(':entity_type', $entity_type);
        $this->db->bind(':entity_id', $entity_id);
        return $this->db->resultSet();
    }
}
?>

