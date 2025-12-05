<?php
require_once 'includes/session.php';
requireLogin();
require_once 'models/Attachment.php';
require_once 'models/Ticket.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$model = new Attachment();
$ticketModel = new Ticket();
$att = $model->getAttachmentById($id);
if (!$att) { http_response_code(404); exit('Not found'); }

$ticket = $ticketModel->getTicketById((int)$att['ticket_id']);
if (!$ticket) { http_response_code(404); exit('Not found'); }

// Izin akses: admin boleh unduh semua; user hanya tiket miliknya
if (isUser() && $ticket['user_id'] != $_SESSION['user_id']) {
    http_response_code(403); exit('Forbidden');
}

$path = __DIR__ . '/uploads/' . $att['stored_name'];
if (!is_file($path)) { http_response_code(404); exit('File missing'); }

$mime = $att['mime_type'] ?: 'application/octet-stream';
header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($att['original_name']) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
?>


