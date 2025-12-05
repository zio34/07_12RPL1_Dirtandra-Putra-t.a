<?php
require_once 'includes/session.php';
requireLogin();
require_once 'models/Ticket.php';
require_once 'models/Note.php';
require_once 'models/Feedback.php';
require_once 'models/User.php';
require_once 'models/Attachment.php';
require_once 'models/Message.php';
require_once 'models/ActivityLog.php';

$ticketModel = new Ticket();
$noteModel = new Note();
$feedbackModel = new Feedback();
$userModel = new User();
$attachmentModel = new Attachment();
$messageModel = new Message();
$activityLog = new ActivityLog();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ticket = $ticketModel->getTicketById($id);
if (!$ticket) {
    header('Location: dashboard.php');
    exit();
}

// Batasi akses: user hanya bisa melihat tiket miliknya, admin dan teknisi bisa melihat semua tiket
if (isUser() && $ticket['user_id'] != $_SESSION['user_id']) {
    header('Location: dashboard.php');
    exit();
}

// Aksi admin: update status / assign admin / tambah catatan
$error = '';
$success = '';

if (isAdminOrTechnician() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['aksi']) && $_POST['aksi'] === 'status') {
        $status = $_POST['status'] ?? '';
        $valid = ['Open','In Progress','Solved'];
        if (!in_array($status, $valid)) {
            $error = 'Status tidak valid';
        } else {
            $oldStatus = $ticket['status'];
            if ($ticketModel->updateStatus($ticket['id'], $status, $_SESSION['user_id'])) {
                // Log aktivitas
                $activityLog->logActivity(
                    $_SESSION['user_id'],
                    'status_changed',
                    'ticket',
                    $ticket['id'],
                    "Status tiket #{$ticket['id']} diubah dari '{$oldStatus}' menjadi '{$status}'",
                    $oldStatus,
                    $status
                );
                header('Location: ticket_view.php?id=' . $ticket['id']);
                exit();
            } else {
                $error = 'Gagal update status';
            }
        }
    } elseif (isset($_POST['aksi']) && $_POST['aksi'] === 'note') {
        $catatan = trim($_POST['catatan'] ?? '');
        if ($catatan === '') {
            $error = 'Catatan tidak boleh kosong';
        } else {
            if ($noteModel->addNote($ticket['id'], $_SESSION['user_id'], $catatan)) {
                // Log aktivitas
                $activityLog->logActivity(
                    $_SESSION['user_id'],
                    'note_added',
                    'ticket',
                    $ticket['id'],
                    "Catatan ditambahkan pada tiket #{$ticket['id']}: " . substr($catatan, 0, 100),
                    null,
                    substr($catatan, 0, 200)
                );
                header('Location: ticket_view.php?id=' . $ticket['id']);
                exit();
            } else {
                $error = 'Gagal menambahkan catatan';
            }
        }
    } elseif (isset($_POST['aksi']) && $_POST['aksi'] === 'assign') {
        // Admin dan teknisi bisa assign ke admin/teknisi
        if (isAdminOrTechnician()) {
            $admin_id = (int)($_POST['admin_id'] ?? 0);
            $handler = $userModel->getUserById($admin_id);
            if (!$handler || !in_array($handler['role'], ['admin','technician'])) {
                $error = 'Penanggung jawab tidak valid';
            } else {
                $oldAdminId = $ticket['admin_id'];
                $oldAdminName = $ticket['admin_nama'] ?: 'Tidak ada';
                if ($ticketModel->assignAdmin($ticket['id'], $admin_id)) {
                    $newAdmin = $userModel->getUserById($admin_id);
                    $newAdminName = $newAdmin ? $newAdmin['nama'] . ' (' . ($newAdmin['kode_pegawai'] ?? '') . ')' : 'Tidak diketahui';
                    // Log aktivitas
                    $activityLog->logActivity(
                        $_SESSION['user_id'],
                        'assigned',
                        'ticket',
                        $ticket['id'],
                        "Tiket #{$ticket['id']} di-assign ke {$newAdminName}",
                        $oldAdminName,
                        $newAdminName
                    );
                    header('Location: ticket_view.php?id=' . $ticket['id']);
                    exit();
                } else {
                    $error = 'Gagal meng-assign penanggung jawab';
                }
            }
        }
    } elseif (isset($_POST['aksi']) && $_POST['aksi'] === 'assign_to_me') {
        // Tombol Assign ke Saya
        if (isAdminOrTechnician()) {
            $oldAdminId = $ticket['admin_id'];
            $oldAdminName = $ticket['admin_nama'] ?: 'Tidak ada';
            if ($ticketModel->assignAdmin($ticket['id'], $_SESSION['user_id'])) {
                $currentUser = $userModel->getUserById($_SESSION['user_id']);
                $newAdminName = $currentUser ? $currentUser['nama'] . ' (' . ($currentUser['kode_pegawai'] ?? '') . ')' : $_SESSION['nama'];
                // Log aktivitas
                $activityLog->logActivity(
                    $_SESSION['user_id'],
                    'assigned',
                    'ticket',
                    $ticket['id'],
                    "Tiket #{$ticket['id']} di-assign ke {$newAdminName}",
                    $oldAdminName,
                    $newAdminName
                );
                header('Location: ticket_view.php?id=' . $ticket['id']);
                exit();
            } else {
                $error = 'Gagal assign ke diri sendiri';
            }
        }
    } elseif (isset($_POST['aksi']) && $_POST['aksi'] === 'priority') {
        $priority = $_POST['priority'] ?? '';
        $validP = ['Low','Medium','High','Critical'];
        if (!in_array($priority, $validP)) {
            $error = 'Prioritas tidak valid';
        } else {
            $oldPriority = $ticket['priority'];
            if ($ticketModel->updatePriority($ticket['id'], $priority)) {
                // Log aktivitas
                $activityLog->logActivity(
                    $_SESSION['user_id'],
                    'priority_changed',
                    'ticket',
                    $ticket['id'],
                    "Prioritas tiket #{$ticket['id']} diubah dari '{$oldPriority}' menjadi '{$priority}'",
                    $oldPriority,
                    $priority
                );
                header('Location: ticket_view.php?id=' . $ticket['id']);
                exit();
            } else {
                $error = 'Gagal update prioritas';
            }
        }
    } elseif (isset($_POST['aksi']) && $_POST['aksi'] === 'upload_solution') {
        // Admin dan teknisi bisa upload solusi
        if (isAdminOrTechnician()) {
            if (isset($_FILES['solution']) && $_FILES['solution']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['solution'];
                $allowedExt = ['png','jpg','jpeg','gif','pdf','txt','log','zip','docx','xlsx'];
                $maxSize = 10 * 1024 * 1024; // 10MB
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExt) && $file['size'] <= $maxSize) {
                    $uploadDir = __DIR__ . '/uploads';
                    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }
                    $stored = uniqid('sol_') . '.' . $ext;
                    $destPath = $uploadDir . '/' . $stored;
                    if (@move_uploaded_file($file['tmp_name'], $destPath)) {
                        $attachmentModel->addAttachment($ticket['id'], $_SESSION['user_id'], 'admin', $stored, $file['name'], ($file['type'] ?? null), (int)$file['size'], 1);
                        // Log aktivitas
                        $activityLog->logActivity(
                            $_SESSION['user_id'],
                            'solution_uploaded',
                            'ticket',
                            $ticket['id'],
                            "Solusi diupload untuk tiket #{$ticket['id']}: {$file['name']}",
                            null,
                            $file['name']
                        );
                        header('Location: ticket_view.php?id=' . $ticket['id']);
                        exit();
                    } else {
                        $error = 'Gagal menyimpan file solusi';
                    }
                } else {
                    $error = 'File tidak valid atau melebihi ukuran maksimum';
                }
            }
        }
    }
}

// Aksi user: tambah feedback jika Solved dan belum ada feedback
if (isUser() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['aksi']) && $_POST['aksi'] === 'feedback') {
        $rating = (int)($_POST['rating'] ?? 0);
        $komentar = trim($_POST['komentar'] ?? '');
        if ($rating < 1 || $rating > 5) {
            $error = 'Rating harus 1-5';
        } else {
            if ($ticket['status'] === 'Solved' && $ticket['user_id'] == $_SESSION['user_id'] && !$feedbackModel->hasFeedback($ticket['id'], $_SESSION['user_id'])) {
                if ($feedbackModel->addFeedback($ticket['id'], $_SESSION['user_id'], $rating, $komentar)) {
                    // Log aktivitas
                    $activityLog->logActivity(
                        $_SESSION['user_id'],
                        'feedback_added',
                        'feedback',
                        $ticket['id'],
                        "Feedback diberikan untuk tiket #{$ticket['id']}: Rating {$rating}/5",
                        null,
                        "Rating: {$rating}|Komentar: " . substr($komentar, 0, 100)
                    );
                    header('Location: ticket_view.php?id=' . $ticket['id']);
                    exit();
                } else {
                    $error = 'Gagal menambahkan feedback';
                }
            }
        }
    }
}

// Aksi kirim pesan (diskusi) untuk admin, teknisi, dan user pemilik tiket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'message') {
    $msg = trim($_POST['message'] ?? '');
    if ($msg === '') {
        $error = 'Pesan tidak boleh kosong';
    } else {
        $role = isAdminOrTechnician() ? 'admin' : 'user';
        $canPost = isAdminOrTechnician() || (isUser() && $ticket['user_id'] == $_SESSION['user_id']);
        if ($canPost) {
            if ($messageModel->addMessage($ticket['id'], $_SESSION['user_id'], $role, $msg)) {
                // Log aktivitas
                $activityLog->logActivity(
                    $_SESSION['user_id'],
                    'message_sent',
                    'ticket',
                    $ticket['id'],
                    "Pesan dikirim pada tiket #{$ticket['id']}",
                    null,
                    substr($msg, 0, 100)
                );
                header('Location: ticket_view.php?id=' . $ticket['id']);
                exit();
            } else {
                $error = 'Gagal mengirim pesan';
            }
        }
    }
}

$ticket = $ticketModel->getTicketById($id);
$notes = $noteModel->getNotesByTicket($id);
$feedbacks = $feedbackModel->getFeedbackByTicket($id);
$attachments = $attachmentModel->getAttachmentsByTicket($id);
$messages = $messageModel->getByTicket($id);
$handlerList = isAdminOrTechnician() ? $userModel->getAllHandlers() : [];

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h5 class="card-title mb-1"><?php echo htmlspecialchars($ticket['judul']); ?></h5>
                <div class="text-muted mb-3">Dibuat: <?php echo htmlspecialchars($ticket['created_at']); ?> oleh <?php echo htmlspecialchars($ticket['user_nama']); ?> (<?php echo htmlspecialchars($ticket['user_email']); ?>)</div>
                <p class="mb-0" style="white-space: pre-line;"><?php echo nl2br(htmlspecialchars($ticket['deskripsi'])); ?></p>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Diskusi</h6>
                <?php if (!$messages): ?>
                    <div class="text-muted">Belum ada pesan.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($messages as $m): ?>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div>
                                        <span class="badge bg-<?php echo $m['role']==='admin' ? 'primary' : 'secondary'; ?> me-2"><?php echo ucfirst($m['role']); ?></span>
                                        <strong><?php echo htmlspecialchars($m['user_nama']); ?></strong>
                                    </div>
                                    <div class="small text-muted"><?php echo htmlspecialchars($m['created_at']); ?></div>
                                </div>
                                <div style="white-space: pre-line;"><?php echo nl2br(htmlspecialchars($m['message'])); ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <form method="POST" class="mt-3">
                    <input type="hidden" name="aksi" value="message">
                    <div class="input-group">
                        <input type="text" name="message" class="form-control" placeholder="Tulis pesan untuk diskusi..." required>
                        <button class="btn btn-outline-primary"><i class="fas fa-paper-plane me-1"></i>Kirim</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Catatan/Instruksi</h6>
                <?php if (!$notes): ?>
                    <div class="text-muted">Belum ada catatan.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($notes as $n): ?>
                            <li class="list-group-item">
                                <div class="small text-muted mb-1"><?php echo htmlspecialchars($n['created_at']); ?> oleh <?php echo htmlspecialchars($n['admin_nama']); ?> (<?php echo htmlspecialchars($n['kode_pegawai']); ?>)</div>
                                <div style="white-space: pre-line;">
                                    <?php echo nl2br(htmlspecialchars($n['catatan'])); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Feedback</h6>
                <?php if (!$feedbacks): ?>
                    <div class="text-muted">Belum ada feedback.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($feedbacks as $f): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <div>
                                    <div class="mb-1">
                                        <?php for ($i=0; $i<(int)$f['rating']; $i++): ?>
                                            <i class="fas fa-star text-warning"></i>
                                        <?php endfor; ?>
                                        <?php for ($i=(int)$f['rating']; $i<5; $i++): ?>
                                            <i class="far fa-star text-warning"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <div><?php echo nl2br(htmlspecialchars($f['komentar'])); ?></div>
                                </div>
                                <div class="small text-muted text-end" style="min-width:120px;"><?php echo htmlspecialchars($f['created_at']); ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Status</div>
                        <div class="fs-5 fw-bold"><?php echo htmlspecialchars($ticket['status']); ?></div>
                    </div>
                    <div>
                        <div class="text-muted small">Teknisi</div>
                        <div class="fw-semibold"><?php echo $ticket['admin_nama'] ? htmlspecialchars($ticket['admin_nama']).' ('.htmlspecialchars($ticket['kode_pegawai']).')' : '-'; ?></div>
                    </div>
                </div>
                <div class="mt-2 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Prioritas</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars($ticket['priority']); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isAdminOrTechnician()): ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Update Status</h6>
                <form method="POST">
                    <input type="hidden" name="aksi" value="status">
                    <div class="input-group">
                        <select name="status" class="form-select">
                            <?php foreach (['Open','In Progress','Solved'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $ticket['status']===$s?'selected':''; ?>><?php echo $s; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary"><i class="fas fa-save me-1"></i>Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Update Prioritas</h6>
                <form method="POST">
                    <input type="hidden" name="aksi" value="priority">
                    <div class="input-group">
                        <select name="priority" class="form-select">
                            <?php foreach (['Low','Medium','High','Critical'] as $p): ?>
                                <option value="<?php echo $p; ?>" <?php echo $ticket['priority']===$p?'selected':''; ?>><?php echo $p; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline-primary"><i class="fas fa-flag me-1"></i>Simpan</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php if (isAdminOrTechnician()): ?>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Assign Penanggung Jawab</h6>
                <form method="POST" class="mb-2">
                    <input type="hidden" name="aksi" value="assign">
                    <div class="input-group">
                        <select name="admin_id" class="form-select" required>
                            <option value="">Pilih admin/teknisi</option>
                            <?php foreach ($handlerList as $h): ?>
                                <option value="<?php echo (int)$h['id']; ?>" <?php echo ($ticket['admin_id']==$h['id'])?'selected':''; ?>>
                                    <?php echo '['.htmlspecialchars($h['role']).'] '.htmlspecialchars($h['nama']); ?><?php echo $h['kode_pegawai']? ' ('.htmlspecialchars($h['kode_pegawai']).')' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline-secondary"><i class="fas fa-user-check me-1"></i>Assign</button>
                    </div>
                </form>
                <form method="POST">
                    <input type="hidden" name="aksi" value="assign_to_me">
                    <button class="btn btn-sm btn-outline-primary"><i class="fas fa-hand-pointer me-1"></i>Assign ke Saya</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Tambah Catatan</h6>
                <form method="POST">
                    <input type="hidden" name="aksi" value="note">
                    <div class="mb-2">
                        <textarea name="catatan" class="form-control" rows="4" placeholder="Instruksi / catatan" required></textarea>
                    </div>
                    <button class="btn btn-outline-primary"><i class="fas fa-plus me-1"></i>Tambah</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Lampiran</h6>
                <?php if (!$attachments): ?>
                    <div class="text-muted">Belum ada lampiran.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($attachments as $att): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-<?php echo $att['is_solution']? 'success':'secondary'; ?> me-2"><?php echo $att['is_solution']? 'Solusi':'Lampiran'; ?></span>
                                    <a href="attachment_download.php?id=<?php echo (int)$att['id']; ?>" class="text-decoration-none">
                                        <i class="fas fa-paperclip me-1"></i><?php echo htmlspecialchars($att['original_name']); ?>
                                    </a>
                                    <span class="text-muted small ms-2"><?php echo (int)($att['size_bytes'] ?? 0); ?> B</span>
                                </div>
                                <div class="small text-muted"><?php echo htmlspecialchars($att['created_at']); ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <?php if (isAdminOrTechnician()): ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Upload Dokumen Solusi</h6>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="aksi" value="upload_solution">
                    <div class="input-group">
                        <input type="file" name="solution" class="form-control" accept=".png,.jpg,.jpeg,.gif,.pdf,.txt,.log,.zip,.docx,.xlsx" required>
                        <button class="btn btn-success"><i class="fas fa-upload me-1"></i>Upload</button>
                    </div>
                    <div class="form-text">Maks 10MB. File akan ditandai sebagai dokumen solusi.</div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php if (isUser() && $ticket['user_id'] == $_SESSION['user_id'] && $ticket['status']==='Solved' && !$feedbackModel->hasFeedback($ticket['id'], $_SESSION['user_id'])): ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="mb-3">Beri Feedback</h6>
                <form method="POST">
                    <input type="hidden" name="aksi" value="feedback">
                    <div class="mb-2">
                        <label class="form-label">Rating</label>
                        <select class="form-select" name="rating" required>
                            <option value="">Pilih rating</option>
                            <?php for ($i=1; $i<=5; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Komentar</label>
                        <textarea class="form-control" name="komentar" rows="3" placeholder="Komentar singkat"></textarea>
                    </div>
                    <button class="btn btn-success"><i class="fas fa-paper-plane me-1"></i>Kirim</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

