<?php
require_once 'includes/session.php';
requireLogin();
require_once 'models/Ticket.php';
require_once 'models/User.php';

$ticketModel = new Ticket();
$userModel = new User();

$filterStatus = isset($_GET['status']) ? $_GET['status'] : '';
$filterPriority = isset($_GET['priority']) ? $_GET['priority'] : '';
$validStatuses = ['Open','In Progress','Solved'];
if ($filterStatus && !in_array($filterStatus, $validStatuses)) {
    $filterStatus = '';
}
$validPriorities = ['Low','Medium','High','Critical'];
if ($filterPriority && !in_array($filterPriority, $validPriorities)) {
    $filterPriority = '';
}

if (isAdminOrTechnician()) {
    $tickets = $ticketModel->getAllTickets($filterStatus ?: null, $filterPriority ?: null);
    $stats = $ticketModel->getTicketStats();
} else {
    $tickets = $ticketModel->getTicketsByUserId($_SESSION['user_id'], $filterStatus ?: null, $filterPriority ?: null);
    $stats = $ticketModel->getTicketStatsByUser($_SESSION['user_id']);
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h4>Dashboard</h4>
    </div>
    <div class="col-auto">
        <?php if (isUser() || isTechnician()): ?>
            <a href="ticket_new.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Buat Tiket</a>
        <?php endif; ?>
    </div>
    </div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-muted">Total</div>
                        <div class="fs-4 fw-bold"><?php echo (int)($stats['total'] ?? 0); ?></div>
                    </div>
                    <div class="text-primary"><i class="fas fa-list fa-2x"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-muted">Open</div>
                        <div class="fs-4 fw-bold"><?php echo (int)($stats['open'] ?? 0); ?></div>
                    </div>
                    <div class="text-warning"><i class="fas fa-circle-notch fa-2x"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-muted">In Progress</div>
                        <div class="fs-4 fw-bold"><?php echo (int)($stats['in_progress'] ?? 0); ?></div>
                    </div>
                    <div class="text-info"><i class="fas fa-spinner fa-2x"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-muted">Solved</div>
                        <div class="fs-4 fw-bold"><?php echo (int)($stats['solved'] ?? 0); ?></div>
                    </div>
                    <div class="text-success"><i class="fas fa-check-circle fa-2x"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form class="row g-2 align-items-end mb-3" method="GET">
            <div class="col-auto">
                <label class="form-label">Filter Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach ($validStatuses as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $filterStatus===$s?'selected':''; ?>><?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label">Filter Prioritas</label>
                <select name="priority" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach ($validPriorities as $p): ?>
                        <option value="<?php echo $p; ?>" <?php echo $filterPriority===$p?'selected':''; ?>><?php echo $p; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i>Filter</button>
            </div>
        </form>

        <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Judul</th>
                    <th>Pemilik</th>
                    <th>Status</th>
                    <th>Prioritas</th>
                    <th>Teknisi</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$tickets): ?>
                    <tr><td colspan="7" class="text-center text-muted">Belum ada tiket</td></tr>
                <?php else: ?>
                    <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td><?php echo (int)$t['id']; ?></td>
                            <td><?php echo htmlspecialchars($t['judul']); ?></td>
                            <td><?php echo isset($t['user_nama']) ? htmlspecialchars($t['user_nama']) : '-'; ?></td>
                            <td>
                                <?php
                                    $badge = 'secondary';
                                    if ($t['status']==='Open') $badge='warning';
                                    if ($t['status']==='In Progress') $badge='info';
                                    if ($t['status']==='Solved') $badge='success';
                                ?>
                                <span class="badge bg-<?php echo $badge; ?>"><?php echo $t['status']; ?></span>
                            </td>
                            <td>
                                <?php
                                    $pbadge = 'secondary';
                                    if ($t['priority']==='Low') $pbadge='secondary';
                                    if ($t['priority']==='Medium') $pbadge='primary';
                                    if ($t['priority']==='High') $pbadge='warning';
                                    if ($t['priority']==='Critical') $pbadge='danger';
                                ?>
                                <span class="badge bg-<?php echo $pbadge; ?>"><?php echo htmlspecialchars($t['priority']); ?></span>
                            </td>
                            <td><?php echo $t['admin_nama'] ? htmlspecialchars($t['admin_nama']).' ('.htmlspecialchars($t['kode_pegawai']).')' : '-'; ?></td>
                            <td><?php echo htmlspecialchars($t['created_at']); ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="ticket_view.php?id=<?php echo (int)$t['id']; ?>">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

