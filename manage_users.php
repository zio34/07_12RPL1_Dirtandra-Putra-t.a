<?php
require_once 'includes/session.php';
requireAdmin();
require_once 'models/User.php';
require_once 'models/ActivityLog.php';

$userModel = new User();
$activityLog = new ActivityLog();

$error = '';
$success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';
        $kode_pegawai = trim($_POST['kode_pegawai'] ?? '');
        
        if (empty($nama) || empty($email) || empty($password)) {
            $error = 'Nama, email, dan password wajib diisi!';
        } elseif (!in_array($role, ['admin', 'user', 'technician'])) {
            $error = 'Role tidak valid!';
        } elseif ($userModel->isEmailTaken($email)) {
            $error = 'Email sudah digunakan!';
        } else {
            $user_id = $userModel->register($nama, $email, $password, $role);
            if ($user_id) {
                if ($kode_pegawai && in_array($role, ['admin', 'technician'])) {
                    $userModel->updateKodePegawai($user_id, $kode_pegawai);
                }
                $activityLog->logActivity(
                    $_SESSION['user_id'],
                    'user_created',
                    'user',
                    $user_id,
                    "User baru dibuat: {$nama} ({$email}) dengan role {$role}",
                    null,
                    "{$nama}|{$email}|{$role}"
                );
                $success = 'User berhasil dibuat!';
            } else {
                $error = 'Gagal membuat user!';
            }
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'user';
        $kode_pegawai = trim($_POST['kode_pegawai'] ?? '');
        
        if (empty($nama) || empty($email)) {
            $error = 'Nama dan email wajib diisi!';
        } elseif (!in_array($role, ['admin', 'user', 'technician'])) {
            $error = 'Role tidak valid!';
        } else {
            $oldUser = $userModel->getUserById($id);
            if (!$oldUser) {
                $error = 'User tidak ditemukan!';
            } elseif ($userModel->isEmailTaken($email, $id)) {
                $error = 'Email sudah digunakan oleh user lain!';
            } else {
                $oldValue = "{$oldUser['nama']}|{$oldUser['email']}|{$oldUser['role']}";
                $newValue = "{$nama}|{$email}|{$role}";
                
                if ($userModel->updateUser($id, $nama, $email, $role, ($kode_pegawai ?: null))) {
                    // Update kode pegawai jika diperlukan
                    if ($kode_pegawai && in_array($role, ['admin', 'technician'])) {
                        $userModel->updateKodePegawai($id, $kode_pegawai);
                    } elseif (empty($kode_pegawai) && in_array($oldUser['role'], ['admin', 'technician'])) {
                        $userModel->updateKodePegawai($id, null);
                    }
                    
                    $activityLog->logActivity(
                        $_SESSION['user_id'],
                        'user_updated',
                        'user',
                        $id,
                        "User diupdate: {$nama} ({$email})",
                        $oldValue,
                        $newValue
                    );
                    $success = 'User berhasil diupdate!';
                } else {
                    $error = 'Gagal mengupdate user!';
                }
            }
        }
    } elseif ($action === 'update_password') {
        $id = (int)($_POST['id'] ?? 0);
        $password = $_POST['password'] ?? '';
        
        if (empty($password)) {
            $error = 'Password wajib diisi!';
        } else {
            $user = $userModel->getUserById($id);
            if (!$user) {
                $error = 'User tidak ditemukan!';
            } else {
                if ($userModel->updatePassword($id, $password)) {
                    $activityLog->logActivity(
                        $_SESSION['user_id'],
                        'user_password_changed',
                        'user',
                        $id,
                        "Password diubah untuk user: {$user['nama']} ({$user['email']})",
                        null,
                        null
                    );
                    $success = 'Password berhasil diubah!';
                } else {
                    $error = 'Gagal mengubah password!';
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id == $_SESSION['user_id']) {
            $error = 'Tidak dapat menghapus akun sendiri!';
        } else {
            $user = $userModel->getUserById($id);
            if (!$user) {
                $error = 'User tidak ditemukan!';
            } else {
                if ($userModel->deleteUser($id)) {
                    $activityLog->logActivity(
                        $_SESSION['user_id'],
                        'user_deleted',
                        'user',
                        $id,
                        "User dihapus: {$user['nama']} ({$user['email']})",
                        "{$user['nama']}|{$user['email']}|{$user['role']}",
                        null
                    );
                    $success = 'User berhasil dihapus!';
                } else {
                    $error = 'Gagal menghapus user!';
                }
            }
        }
    }
}

$users = $userModel->getAllUsersForAdmin();

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h4><i class="fas fa-users me-2"></i>Manage Users</h4>
    </div>
    <div class="col-auto">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="fas fa-plus me-1"></i>Tambah User
        </button>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Kode Pegawai</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$users): ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada user</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo (int)$u['id']; ?></td>
                                <td><?php echo htmlspecialchars($u['nama']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>
                                    <?php
                                        $roleBadge = 'secondary';
                                        if ($u['role'] === 'admin') $roleBadge = 'danger';
                                        if ($u['role'] === 'technician') $roleBadge = 'info';
                                    ?>
                                    <span class="badge bg-<?php echo $roleBadge; ?>"><?php echo htmlspecialchars($u['role']); ?></span>
                                </td>
                                <td><?php echo $u['kode_pegawai'] ? htmlspecialchars($u['kode_pegawai']) : '-'; ?></td>
                                <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?php echo (int)$u['id']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#changePasswordModal<?php echo (int)$u['id']; ?>">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteUserModal<?php echo (int)$u['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Create User -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah User Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                            <option value="technician">Technician</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kode Pegawai (opsional, untuk admin/technician)</label>
                        <input type="text" name="kode_pegawai" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<?php foreach ($users as $u): ?>
<div class="modal fade" id="editUserModal<?php echo (int)$u['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($u['nama']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($u['email']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="user" <?php echo $u['role']==='user'?'selected':''; ?>>User</option>
                            <option value="admin" <?php echo $u['role']==='admin'?'selected':''; ?>>Admin</option>
                            <option value="technician" <?php echo $u['role']==='technician'?'selected':''; ?>>Technician</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kode Pegawai (opsional, untuk admin/technician)</label>
                        <input type="text" name="kode_pegawai" class="form-control" value="<?php echo htmlspecialchars($u['kode_pegawai'] ?? ''); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Change Password -->
<div class="modal fade" id="changePasswordModal<?php echo (int)$u['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ubah Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_password">
                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Ubah Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Delete User -->
<?php if ($u['id'] != $_SESSION['user_id']): ?>
<div class="modal fade" id="deleteUserModal<?php echo (int)$u['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                    <p>Apakah Anda yakin ingin menghapus user <strong><?php echo htmlspecialchars($u['nama']); ?></strong>?</p>
                    <p class="text-danger"><small>Peringatan: Tindakan ini tidak dapat dibatalkan!</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'includes/footer.php'; ?>

