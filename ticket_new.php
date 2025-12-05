<?php
require_once 'includes/session.php';
requireUser();
require_once 'models/Ticket.php';
require_once 'models/Attachment.php';
require_once 'models/ActivityLog.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $validPriorities = ['Low','Medium','High','Critical'];

    if ($judul === '' || $deskripsi === '') {
        $error = 'Judul dan deskripsi wajib diisi.';
    } elseif (!in_array($priority, $validPriorities)) {
        $error = 'Prioritas tidak valid.';
    } else {
        $ticketModel = new Ticket();
        $activityLog = new ActivityLog();
        $id = $ticketModel->createTicket($judul, $deskripsi, $_SESSION['user_id'], $priority);
        if ($id) {
            // Log aktivitas
            $activityLog->logActivity(
                $_SESSION['user_id'],
                'ticket_created',
                'ticket',
                $id,
                "Tiket baru dibuat: {$judul} (Prioritas: {$priority})",
                null,
                "{$judul}|{$priority}"
            );
            // Upload lampiran jika ada
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['attachment'];
                if ($file['error'] === UPLOAD_ERR_OK) {
                    $allowedExt = ['png','jpg','jpeg','gif','pdf','txt','log','zip'];
                    $maxSize = 5 * 1024 * 1024; // 5MB
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExt)) {
                        // tidak fatal; tetap lanjut tanpa lampiran
                    } elseif ($file['size'] > $maxSize) {
                        // tidak fatal; tetap lanjut tanpa lampiran
                    } else {
                        $uploadDir = __DIR__ . '/uploads';
                        if (!is_dir($uploadDir)) {
                            @mkdir($uploadDir, 0775, true);
                        }
                        $stored = uniqid('att_') . '.' . $ext;
                        $destPath = $uploadDir . '/' . $stored;
                        if (@move_uploaded_file($file['tmp_name'], $destPath)) {
                            $att = new Attachment();
                            $mime = $file['type'] ?? null;
                            $att->addAttachment($id, $_SESSION['user_id'], 'user', $stored, $file['name'], $mime, (int)$file['size'], 0);
                        }
                    }
                }
            }

            header('Location: ticket_view.php?id=' . $id);
            exit();
        } else {
            $error = 'Gagal membuat tiket.';
        }
    }
}

include 'includes/header.php';
?>
<div class="row">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">Buat Tiket Baru</h5>
                <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Judul Masalah</label>
                        <input type="text" name="judul" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="6" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Prioritas</label>
                        <select name="priority" class="form-select" required>
                            <?php foreach (['Low','Medium','High','Critical'] as $p): ?>
                                <option value="<?php echo $p; ?>" <?php echo $p==='Medium'?'selected':''; ?>><?php echo $p; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lampiran (opsional)</label>
                        <input type="file" name="attachment" class="form-control" accept=".png,.jpg,.jpeg,.gif,.pdf,.txt,.log,.zip">
                        <div class="form-text">Maks 5MB. Format: gambar, PDF, TXT/LOG, ZIP.</div>
                    </div>
                    <button class="btn btn-primary"><i class="fas fa-save me-1"></i>Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

