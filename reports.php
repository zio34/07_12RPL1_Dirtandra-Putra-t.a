<?php
require_once 'includes/session.php';
requireAdminOrTechnician();
require_once 'models/Ticket.php';
require_once 'models/Feedback.php';

$ticketModel = new Ticket();
$feedbackModel = new Feedback();

// Filter input
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$status = trim($_GET['status'] ?? '');
$priority = trim($_GET['priority'] ?? '');
$technicianId = (int)($_GET['technician_id'] ?? 0);

$validStatuses = ['Open','In Progress','Solved'];
$validPriorities = ['Low','Medium','High','Critical'];
if ($status && !in_array($status, $validStatuses)) { $status = ''; }
if ($priority && !in_array($priority, $validPriorities)) { $priority = ''; }

// Build WHERE clause
$where = [];
$params = [];
if ($dateFrom !== '') { $where[] = 't.created_at >= :date_from'; $params[':date_from'] = $dateFrom . ' 00:00:00'; }
if ($dateTo !== '') { $where[] = 't.created_at <= :date_to'; $params[':date_to'] = $dateTo . ' 23:59:59'; }
if ($status !== '') { $where[] = 't.status = :status'; $params[':status'] = $status; }
if ($priority !== '') { $where[] = 't.priority = :priority'; $params[':priority'] = $priority; }
if ($technicianId > 0) { $where[] = 't.admin_id = :technician_id'; $params[':technician_id'] = $technicianId; }
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

// Query statistik dan data detail
$db = new Database();

// By status
$db->query("SELECT t.status, COUNT(*) cnt FROM tickets t" . $whereSql . " GROUP BY t.status");
foreach ($params as $k=>$v) { $db->bind($k, $v); }
$byStatus = $db->resultSet();

// Avg solve hours (hanya solved)
$db->query("SELECT AVG(TIMESTAMPDIFF(HOUR, t.created_at, t.solved_at)) AS avg_hours FROM tickets t" . ($where ? (' WHERE ' . implode(' AND ', array_map(function($c){return $c;}, $where)) . ' AND t.solved_at IS NOT NULL') : ' WHERE t.solved_at IS NOT NULL'));
foreach ($params as $k=>$v) { $db->bind($k, $v); }
$avgSolve = $db->single();

// Avg rating dari ticket dalam filter
$db->query("SELECT AVG(f.rating) AS avg_rating
            FROM feedback f
            JOIN tickets t ON t.id = f.ticket_id" . $whereSql);
foreach ($params as $k=>$v) { $db->bind($k, $v); }
$avgRating = $db->single();

// Data detail tiket
$db->query("SELECT t.*, u.nama AS user_nama, a.nama AS admin_nama, a.kode_pegawai,
                   TIMESTAMPDIFF(HOUR, t.created_at, t.solved_at) AS solve_hours,
                   (SELECT AVG(rating) FROM feedback ff WHERE ff.ticket_id = t.id) AS avg_ticket_rating
            FROM tickets t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN users a ON t.admin_id = a.id" . $whereSql . " ORDER BY t.created_at DESC");
foreach ($params as $k=>$v) { $db->bind($k, $v); }
$rows = $db->resultSet();

// Daftar teknisi/admin untuk filter
$userDb = new Database();
$userDb->query("SELECT id, nama, role, kode_pegawai FROM users WHERE role IN ('admin','technician') ORDER BY role, nama");
$handlers = $userDb->resultSet();

// Export CSV detail
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=report_service_tracker_detail.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Laporan Service Tracker - Detail']);
    fputcsv($out, ['Filter:', 'Dari', $dateFrom ?: '-', 'Sampai', $dateTo ?: '-', 'Status', $status ?: 'Semua', 'Prioritas', $priority ?: 'Semua', 'Teknisi', $technicianId ?: 'Semua']);
    fputcsv($out, []);
    // Ringkasan
    fputcsv($out, ['Ringkasan']);
    fputcsv($out, ['Rata-rata Waktu Penyelesaian (jam)', round((float)($avgSolve['avg_hours'] ?? 0), 2)]);
    fputcsv($out, ['Rata-rata Rating', round((float)($avgRating['avg_rating'] ?? 0), 2)]);
    fputcsv($out, ['Status', 'Jumlah']);
    foreach ($byStatus as $row) { fputcsv($out, [$row['status'], $row['cnt']]); }
    fputcsv($out, []);
    // Detail
    fputcsv($out, ['#','Judul','User','Teknisi','Status','Prioritas','Dibuat','Selesai','Jam Penyelesaian','Rating Tiket']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['judul'],
            $r['user_nama'],
            $r['admin_nama'] ? ($r['admin_nama'] . ($r['kode_pegawai']? ' ('.$r['kode_pegawai'].')' : '')) : '-',
            $r['status'],
            $r['priority'],
            $r['created_at'],
            $r['solved_at'],
            is_null($r['solve_hours']) ? '-' : (string)$r['solve_hours'],
            is_null($r['avg_ticket_rating']) ? '-' : round((float)$r['avg_ticket_rating'],2)
        ]);
    }
    fclose($out);
    exit;
}

include 'includes/header.php';
?>
<div class="row mb-3">
    <div class="col">
        <h4>Laporan & Statistik</h4>
    </div>
    <div class="col-auto">
        <a href="?<?php echo http_build_query(array_merge($_GET, ['export'=>'csv'])); ?>" class="btn btn-success"><i class="fas fa-file-excel me-1"></i>Export CSV</a>
        <a href="reports_print.php?<?php echo http_build_query($_GET); ?>" target="_blank" class="btn btn-outline-secondary"><i class="fas fa-print me-1"></i>Cetak</a>
    </div>
    </div>

<form class="card border-0 shadow-sm mb-3" method="GET">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach ($validStatuses as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $status===$s?'selected':''; ?>><?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Prioritas</label>
                <select name="priority" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach ($validPriorities as $p): ?>
                        <option value="<?php echo $p; ?>" <?php echo $priority===$p?'selected':''; ?>><?php echo $p; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Teknisi</label>
                <select name="technician_id" class="form-select">
                    <option value="0">Semua</option>
                    <?php foreach ($handlers as $h): ?>
                        <option value="<?php echo (int)$h['id']; ?>" <?php echo $technicianId===$h['id']?'selected':''; ?>><?php echo '['.htmlspecialchars($h['role']).'] '.htmlspecialchars($h['nama']); ?><?php echo $h['kode_pegawai']? ' ('.htmlspecialchars($h['kode_pegawai']).')' : ''; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>Filter</button>
            </div>
        </div>
    </div>
</form>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="mb-3">Tiket per Status</h6>
                <ul class="list-group list-group-flush">
                    <?php if (!$byStatus): ?>
                        <li class="list-group-item text-muted">Tidak ada data</li>
                    <?php else: ?>
                        <?php foreach ($byStatus as $row): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?php echo htmlspecialchars($row['status']); ?></span>
                                <span class="fw-bold"><?php echo (int)$row['cnt']; ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="mb-3">Rata-rata Penyelesaian</h6>
                <div class="display-6"><?php echo round((float)($avgSolve['avg_hours'] ?? 0), 2); ?> <small class="text-muted">jam</small></div>
                <div class="text-muted">Berdasarkan tiket yang sudah Solved</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="mb-3">Rata-rata Rating</h6>
                <div class="display-6"><?php echo round((float)($avgRating['avg_rating'] ?? 0), 2); ?></div>
                <div class="text-muted">Dari seluruh feedback</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mt-3">
    <div class="card-body">
        <h6 class="mb-3">Detail Tiket</h6>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Judul</th>
                        <th>User</th>
                        <th>Teknisi</th>
                        <th>Status</th>
                        <th>Prioritas</th>
                        <th>Dibuat</th>
                        <th>Selesai</th>
                        <th>Jam Penyelesaian</th>
                        <th>Rating Tiket</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="10" class="text-center text-muted">Tidak ada data</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?php echo (int)$r['id']; ?></td>
                                <td><?php echo htmlspecialchars($r['judul']); ?></td>
                                <td><?php echo htmlspecialchars($r['user_nama'] ?? '-'); ?></td>
                                <td><?php echo $r['admin_nama'] ? htmlspecialchars($r['admin_nama']).($r['kode_pegawai']?' ('.htmlspecialchars($r['kode_pegawai']).')':'') : '-'; ?></td>
                                <td><?php echo htmlspecialchars($r['status']); ?></td>
                                <td><?php echo htmlspecialchars($r['priority']); ?></td>
                                <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($r['solved_at'] ?? '-'); ?></td>
                                <td><?php echo is_null($r['solve_hours']) ? '-' : (int)$r['solve_hours']; ?></td>
                                <td><?php echo is_null($r['avg_ticket_rating']) ? '-' : round((float)$r['avg_ticket_rating'],2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>


