<?php
require_once __DIR__ . '/session.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f6f7fb; }
        .card { border-radius: 12px; }
        .table thead th { background: #f0f2f7; border-bottom: none; }
        .badge { border-radius: 8px; }
        .navbar-dark .navbar-nav .nav-link.active, .navbar-dark .navbar-nav .nav-link:hover { color: #fff; opacity: 1; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">Service Tracker</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <?php if (isLoggedIn()): ?>
            <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
            <?php if (isAdminOrTechnician()): ?>
                <li class="nav-item"><a class="nav-link" href="reports.php">Laporan</a></li>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
                <li class="nav-item"><a class="nav-link" href="manage_users.php">Manage Users</a></li>
                <li class="nav-item"><a class="nav-link" href="activity_log.php">Activity Log</a></li>
            <?php endif; ?>
            <?php if (isUser()): ?>
                <li class="nav-item"><a class="nav-link" href="ticket_new.php">Buat Tiket</a></li>
            <?php endif; ?>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <?php if (isLoggedIn()): ?>
            <li class="nav-item">
                <span class="navbar-text text-white me-3">
                    <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($_SESSION['nama']); ?>
                    (<?php echo htmlspecialchars($_SESSION['role']); ?>)
                </span>
            </li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
  </nav>
<div class="container">

