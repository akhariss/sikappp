<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

// Simple authentication check (for demo purposes)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

$page_title = 'Page Not Found - Sistem KP';

include 'layout.php';
?>

<div class="container text-center py-5">
    <img src="../../animation/404.png" alt="404 Not Found" style="max-width: 300px; width: 100%; margin-bottom: 20px;">
    <h1 class="display-4">Maaf, menu tidak ditemukan</h1>
    <p class="lead">Halaman yang Anda cari tidak tersedia atau URL salah.</p>
    <a href="index.php?menu=dashboard" class="btn btn-primary mt-3">Kembali ke Dashboard</a>
</div>
