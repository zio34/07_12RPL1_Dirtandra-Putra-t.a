<?php
require_once 'includes/session.php';
requireAdminOrTechnician();
require_once 'config/database.php';

$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$status = trim($_GET['status'] ?? '');
$priority = trim($_GET['priority'] ?? '');
$technicianId = (int)($_GET['technician_id'] ?? 0);

$validStatuses = ['Open','In Progress','Solved'];
$validPriorities = ['Low','Medium','High','Critical'];
if ($status && !in_array($status, $validStatuses)) { $status = ''; }
if ($priority && !in_array($priority, $validPriorities)) { $priority = ''; }

$where = [];
$params = [];
if ($dateFrom !== '') { $where[] = 't.created_at >= :date_from'; $params[':date_from'] = $dateFrom . ' 00:00:00'; }
if ($dateTo !== '') { $where[] = 't.created_at <= :date_to'; $params[':date_to'] = $dateTo . ' 23:59:59'; }
if ($status !== '') { $where[] = 't.status = :status'; $params[':status'] = $status; }
if ($priority !== '') { $where[] = 't.priority = :priority'; $params[':priority'] = $priority; }
if ($technicianId > 0) { $where[] = 't.admin_id = :technician_id'; $params[':technician_id'] = $technicianId; }
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$db = new Database();
$db->query("SELECT t.*, u.nama AS user_nama, a.nama AS admin_nama, a.kode_pegawai,
                   TIMESTAMPDIFF(HOUR, t.created_at, t.solved_at) AS solve_hours,
                   (SELECT AVG(rating) FROM feedback ff WHERE ff.ticket_id = t.id) AS avg_ticket_rating
            FROM tickets t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN users a ON t.admin_id = a.id" . $whereSql . " ORDER BY t.created_at DESC");
foreach ($params as $k=>$v) { $db->bind($k, $v); }
$rows = $db->resultSet();

// Ringkasan
$sum = new Database();
$sum->query("SELECT t.status, COUNT(*) cnt FROM tickets t" . $whereSql . " GROUP BY t.status");
foreach ($params as $k=>$v) { $sum->bind($k, $v); }
$byStatus = $sum->resultSet();

$avg = new Database();
$avg->query("SELECT AVG(TIMESTAMPDIFF(HOUR, t.created_at, t.solved_at)) AS avg_hours FROM tickets t" . ($where ? (' WHERE ' . implode(' AND ', $where) . ' AND t.solved_at IS NOT NULL') : ' WHERE t.solved_at IS NOT NULL'));
foreach ($params as $k=>$v) { $avg->bind($k, $v); }
$avgSolve = $avg->single();

$rat = new Database();
$rat->query("SELECT AVG(f.rating) AS avg_rating FROM feedback f JOIN tickets t ON t.id = f.ticket_id" . $whereSql);
foreach ($params as $k=>$v) { $rat->bind($k, $v); }
$avgRating = $rat->single();

// Path logo dan nama perusahaan
$logoDir = __DIR__ . '/assets/images/';
$logoPath = $logoDir . 'logo.png';
$logoPathAlt = $logoDir . 'logo.jpg';
$logoExists = file_exists($logoPath) || file_exists($logoPathAlt);
$logoFile = '';
if (file_exists($logoPath)) {
    $logoFile = 'assets/images/logo.png';
} elseif (file_exists($logoPathAlt)) {
    $logoFile = 'assets/images/logo.jpg';
}
$companyName = 'PT. SANGGA DATA NUSANTARA';
$printedAt = date('d/m/Y');
$printedTime = date('H:i:s');
$reportNumber = 'RPT/ST/' . date('Y') . '/' . date('mdHis');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan - Service Tracker</title>
    <style>
        body { font-family: Arial, sans-serif; color: #000; margin: 0; padding: 15px 18px 20px; min-height: 100vh; display: flex; flex-direction: column; }
        .report-body { flex: 1; display: flex; flex-direction: column; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .header-left { display: flex; align-items: center; gap: 14px; }
        .header-logo, .logo-badge { width: 280px; height: 120px; border-radius: 6px; object-fit: contain; }
        .header-logo { background: #fff; border: 1px solid #eee; padding: 6px; }
        .logo-badge { background: #d71920; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 26px; }
        .header-right { font-size: 12px; line-height: 1.5; text-align: right; }
        .header-right strong { display: inline-block; width: 110px; }
        .header-divider { border-bottom: 3px solid #d71920; margin: 12px 0 18px; }
        .filters { font-size: 11px; margin-bottom: 15px; padding: 8px; background: #f9f9f9; border: 1px solid #ddd; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 15px; }
        th, td { border: 1px solid #333; padding: 8px 10px; text-align: left; }
        th { background: #e8e8e8; font-weight: bold; text-align: center; font-size: 11px; }
        td { background: #fff; }
        tbody tr:nth-child(even) { background: #f9f9f9; }
        tbody tr:hover { background: #f0f0f0; }
        .col-id { width: 40px; text-align: center; }
        .col-judul { width: 200px; max-width: 200px; word-wrap: break-word; }
        .col-user { width: 120px; }
        .col-teknisi { width: 150px; }
        .col-status { width: 100px; text-align: center; }
        .col-prioritas { width: 90px; text-align: center; }
        .col-tanggal { width: 140px; text-align: center; font-size: 10px; }
        .col-jam { width: 100px; text-align: center; }
        .col-rating { width: 90px; text-align: center; }
        .summary { margin: 15px 0 15px 0; display: flex; gap: 20px; flex-wrap: wrap; }
        .summary table { width: auto; margin-bottom: 0; min-width: 250px; }
        .summary table th { background: #d0d0d0; padding: 10px 15px; }
        .summary table td { padding: 10px 15px; text-align: center; font-weight: bold; }
        .main-table { margin-top: 20px; }
        .main-table thead th { padding: 10px 8px; }
        .main-table tbody td { padding: 8px 10px; vertical-align: top; }
        .footer { border-top: 2px solid #000; text-align: center; font-size: 11px; padding: 10px 0 0; margin-top: 15px; }
        .footer-company { font-weight: bold; margin-top: 4px; font-size: 12px; }
        .page-number::after { content: "1"; }
        @media print {
            @page { size: A4 portrait; margin: 8mm 10mm 15mm 10mm; }
            body { padding: 0 10mm 10mm; }
            .footer { position: static; }
            .page-number::after { content: counter(page) " dari " counter(pages); }
            tbody tr:hover { background: inherit; }
        }
    </style>
    <script>window.onload = function(){ window.print(); };</script>
</head>
<body>
    <div class="report-body">
        <div class="header">
            <div class="header-left">
                <?php if ($logoExists && $logoFile): ?>
                    <img src="<?php echo htmlspecialchars($logoFile); ?>" alt="Logo Perusahaan" class="header-logo">
                <?php else: ?>
                    <div class="logo-badge">SDN</div>
                <?php endif; ?>
            </div>
            <div class="header-right">
                <div><strong>No. Laporan:</strong> <?php echo $reportNumber; ?></div>
                <div><strong>Tanggal Cetak:</strong> <?php echo $printedAt; ?></div>
                <div><strong>Waktu Cetak:</strong> <?php echo $printedTime; ?></div>
                <div><strong>Halaman:</strong> <span class="page-number"></span></div>
            </div>
        </div>
        <div class="header-divider"></div>
        <div class="filters">
            <strong>Periode:</strong> <?php echo $dateFrom?:'-'; ?> s/d <?php echo $dateTo?:'-'; ?> |
            <strong>Status:</strong> <?php echo $status?:'Semua'; ?> |
            <strong>Prioritas:</strong> <?php echo $priority?:'Semua'; ?> |
            <strong>Teknisi:</strong> <?php echo $technicianId?:'Semua'; ?>
        </div>

        <div class="summary">
            <table>
                <tr>
                    <th>Rata-rata Penyelesaian (jam)</th>
                </tr>
                <tr>
                    <td><?php echo round((float)($avgSolve['avg_hours'] ?? 0), 2); ?></td>
                </tr>
            </table>
            <table>
                <tr>
                    <th>Rata-rata Rating</th>
                </tr>
                <tr>
                    <td><?php echo round((float)($avgRating['avg_rating'] ?? 0), 2); ?></td>
                </tr>
            </table>
            <table>
                <tr><th>Status</th><th>Jumlah</th></tr>
                <?php if ($byStatus): foreach ($byStatus as $s): ?>
                    <tr><td><?php echo htmlspecialchars($s['status']); ?></td><td style="text-align: center;"><?php echo (int)$s['cnt']; ?></td></tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="2" style="text-align: center;">Tidak ada data</td></tr>
                <?php endif; ?>
            </table>
        </div>

        <table class="main-table">
            <thead>
                <tr>
                    <th class="col-id">#</th>
                    <th class="col-judul">Judul</th>
                    <th class="col-user">User</th>
                    <th class="col-teknisi">Teknisi</th>
                    <th class="col-status">Status</th>
                    <th class="col-prioritas">Prioritas</th>
                    <th class="col-tanggal">Dibuat</th>
                    <th class="col-tanggal">Selesai</th>
                    <th class="col-jam">Jam Penyelesaian</th>
                    <th class="col-rating">Rating Tiket</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="10" style="text-align:center; padding: 20px;">Tidak ada data</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="col-id"><?php echo (int)$r['id']; ?></td>
                            <td class="col-judul"><?php echo htmlspecialchars($r['judul']); ?></td>
                            <td class="col-user"><?php echo htmlspecialchars($r['user_nama'] ?? '-'); ?></td>
                            <td class="col-teknisi"><?php echo $r['admin_nama'] ? htmlspecialchars($r['admin_nama']).($r['kode_pegawai']?' ('.htmlspecialchars($r['kode_pegawai']).')':'') : '-'; ?></td>
                            <td class="col-status"><?php echo htmlspecialchars($r['status']); ?></td>
                            <td class="col-prioritas"><?php echo htmlspecialchars($r['priority']); ?></td>
                            <td class="col-tanggal"><?php echo htmlspecialchars($r['created_at']); ?></td>
                            <td class="col-tanggal"><?php echo htmlspecialchars($r['solved_at'] ?? '-'); ?></td>
                            <td class="col-jam"><?php echo is_null($r['solve_hours']) ? '-' : (int)$r['solve_hours']; ?></td>
                            <td class="col-rating"><?php echo is_null($r['avg_ticket_rating']) ? '-' : round((float)$r['avg_ticket_rating'],2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div style="margin-top: 40px; padding-top: 20px;">
        <div style="text-align: right; margin-right: 50px;">
            <div style="font-size: 12px; margin-bottom: 80px;">
                Bekasi, <?php echo date('d F Y'); ?>
            </div>
            <div style="border-top: 2px solid #000; padding-top: 5px; display: inline-block; min-width: 140px; text-align: center;">
                <?php echo htmlspecialchars($_SESSION['nama'] ?? 'Nama User'); ?>
            </div>
        </div>
    </div>

    <div class="footer">
        <div>PT. SANGGA DATA NUSANTARA</div>
        <div>Dicetak pada: <?php echo $printedAt . ' ' . $printedTime; ?> | Halaman: <span class="page-number"></span></div>
        <div class="footer-company"><?php echo htmlspecialchars($companyName); ?></div>
    </div>
</body>
</html>


