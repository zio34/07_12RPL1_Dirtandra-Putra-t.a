<?php
require_once 'includes/session.php';
requireAdmin();
require_once 'models/ActivityLog.php';

$activityLog = new ActivityLog();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

$filter_action = isset($_GET['action']) ? $_GET['action'] : '';
$filter_entity = isset($_GET['entity']) ? $_GET['entity'] : '';

if ($filter_action && !in_array($filter_action, ['ticket_created', 'status_changed', 'assigned', 'priority_changed', 'feedback_added', 'user_created', 'user_updated', 'user_deleted', 'user_password_changed', 'note_added', 'message_sent', 'solution_uploaded'])) {
    $filter_action = '';
}

if ($filter_entity && !in_array($filter_entity, ['ticket', 'user', 'feedback'])) {
    $filter_entity = '';
}

$logs = $activityLog->getAllLogs($limit, $offset, $filter_action ?: null, $filter_entity ?: null);
$totalLogs = $activityLog->getTotalLogs($filter_action ?: null, $filter_entity ?: null);
$totalPages = ceil($totalLogs / $limit);

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h4><i class="fas fa-history me-2"></i>Activity Log</h4>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Filter Aksi</label>
                <select name="action" class="form-select">
                    <option value="">Semua Aksi</option>
                    <option value="ticket_created" <?php echo $filter_action==='ticket_created'?'selected':''; ?>>Tiket Dibuat</option>
                    <option value="status_changed" <?php echo $filter_action==='status_changed'?'selected':''; ?>>Status Berubah</option>
                    <option value="assigned" <?php echo $filter_action==='assigned'?'selected':''; ?>>Assign Teknisi</option>
                    <option value="priority_changed" <?php echo $filter_action==='priority_changed'?'selected':''; ?>>Prioritas Berubah</option>
                    <option value="feedback_added" <?php echo $filter_action==='feedback_added'?'selected':''; ?>>Feedback Ditambahkan</option>
                    <option value="user_created" <?php echo $filter_action==='user_created'?'selected':''; ?>>User Dibuat</option>
                    <option value="user_updated" <?php echo $filter_action==='user_updated'?'selected':''; ?>>User Diupdate</option>
                    <option value="user_deleted" <?php echo $filter_action==='user_deleted'?'selected':''; ?>>User Dihapus</option>
                    <option value="user_password_changed" <?php echo $filter_action==='user_password_changed'?'selected':''; ?>>Password Diubah</option>
                    <option value="note_added" <?php echo $filter_action==='note_added'?'selected':''; ?>>Catatan Ditambahkan</option>
                    <option value="message_sent" <?php echo $filter_action==='message_sent'?'selected':''; ?>>Pesan Dikirim</option>
                    <option value="solution_uploaded" <?php echo $filter_action==='solution_uploaded'?'selected':''; ?>>Solusi Diupload</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Filter Entity</label>
                <select name="entity" class="form-select">
                    <option value="">Semua Entity</option>
                    <option value="ticket" <?php echo $filter_entity==='ticket'?'selected':''; ?>>Ticket</option>
                    <option value="user" <?php echo $filter_entity==='user'?'selected':''; ?>>User</option>
                    <option value="feedback" <?php echo $filter_entity==='feedback'?'selected':''; ?>>Feedback</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i>Filter</button>
                <a href="activity_log.php" class="btn btn-outline-secondary"><i class="fas fa-redo me-1"></i>Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="mb-3">
            <small class="text-muted">Total: <?php echo number_format($totalLogs); ?> log</small>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Aksi</th>
                        <th>Entity</th>
                        <th>Deskripsi</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$logs): ?>
                        <tr><td colspan="6" class="text-center text-muted">Tidak ada log aktivitas</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <small><?php echo htmlspecialchars($log['created_at']); ?></small>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($log['user_nama']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($log['user_email']); ?></small>
                                        <br>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($log['user_role']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                        $actionBadge = 'secondary';
                                        $actionLabel = $log['action_type'];
                                        
                                        $actionLabels = [
                                            'ticket_created' => 'Tiket Dibuat',
                                            'status_changed' => 'Status Berubah',
                                            'assigned' => 'Assign Teknisi',
                                            'priority_changed' => 'Prioritas Berubah',
                                            'feedback_added' => 'Feedback Ditambahkan',
                                            'user_created' => 'User Dibuat',
                                            'user_updated' => 'User Diupdate',
                                            'user_deleted' => 'User Dihapus',
                                            'user_password_changed' => 'Password Diubah',
                                            'note_added' => 'Catatan Ditambahkan',
                                            'message_sent' => 'Pesan Dikirim',
                                            'solution_uploaded' => 'Solusi Diupload'
                                        ];
                                        
                                        if (isset($actionLabels[$log['action_type']])) {
                                            $actionLabel = $actionLabels[$log['action_type']];
                                        }
                                        
                                        if (strpos($log['action_type'], 'user_') === 0) {
                                            $actionBadge = 'danger';
                                        } elseif (strpos($log['action_type'], 'ticket_') === 0 || $log['action_type'] === 'assigned') {
                                            $actionBadge = 'info';
                                        } elseif ($log['action_type'] === 'feedback_added') {
                                            $actionBadge = 'success';
                                        }
                                    ?>
                                    <span class="badge bg-<?php echo $actionBadge; ?>"><?php echo htmlspecialchars($actionLabel); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($log['entity_type']); ?></span>
                                    <?php if ($log['entity_id']): ?>
                                        <br><small class="text-muted">ID: <?php echo (int)$log['entity_id']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="max-width: 300px;">
                                        <?php echo nl2br(htmlspecialchars($log['description'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($log['old_value'] || $log['new_value']): ?>
                                        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo (int)$log['id']; ?>">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo ($page-1); ?><?php echo $filter_action ? '&action='.$filter_action : ''; ?><?php echo $filter_entity ? '&entity='.$filter_entity : ''; ?>">Sebelumnya</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $filter_action ? '&action='.$filter_action : ''; ?><?php echo $filter_entity ? '&entity='.$filter_entity : ''; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo ($page+1); ?><?php echo $filter_action ? '&action='.$filter_action : ''; ?><?php echo $filter_entity ? '&entity='.$filter_entity : ''; ?>">Selanjutnya</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail -->
<?php foreach ($logs as $log): ?>
    <?php if ($log['old_value'] || $log['new_value']): ?>
    <div class="modal fade" id="detailModal<?php echo (int)$log['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Perubahan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($log['old_value']): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nilai Lama:</label>
                            <div class="bg-light p-3 border rounded">
                                <pre class="mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($log['old_value']); ?></pre>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($log['new_value']): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nilai Baru:</label>
                            <div class="bg-light p-3 border rounded">
                                <pre class="mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($log['new_value']); ?></pre>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'includes/footer.php'; ?>

