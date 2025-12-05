<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function isUser() {
    return isLoggedIn() && $_SESSION['role'] === 'user';
}

function isTechnician() {
    return isLoggedIn() && $_SESSION['role'] === 'technician';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function isAdminOrTechnician() {
    return isLoggedIn() && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'technician');
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit();
    }
}

// Fungsi untuk redirect jika bukan admin atau teknisi
function requireAdminOrTechnician() {
    requireLogin();
    if (!isAdminOrTechnician()) {
        header('Location: dashboard.php');
        exit();
    }
}

// Fungsi untuk redirect jika bukan user
function requireUser() {
    requireLogin();
    if (!isUser()) {
        header('Location: dashboard.php');
        exit();
    }
}

// Fungsi untuk redirect jika bukan technician
function requireTechnician() {
    requireLogin();
    if (!isTechnician()) {
        header('Location: dashboard.php');
        exit();
    }
}

// Fungsi untuk logout
function logout() {
    session_destroy();
    header('Location: login.php');
    exit();
}
?>
