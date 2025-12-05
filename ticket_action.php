<?php
require_once 'includes/session.php';
requireLogin();
require_once 'models/Ticket.php';

$ticketModel = new Ticket();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    
    if ($action === 'delete' && isAdminOrTechnician()) {
        $ticketModel->deleteTicket($id);
    }
}

header('Location: dashboard.php');
exit();
?>
