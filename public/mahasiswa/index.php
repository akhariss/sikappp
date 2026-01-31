<?php
session_start();
require_once '../../config.php';

// Simple authentication check (for demo purposes)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

// Determine active menu from query param, default to dashboard
$menu = isset($_GET['menu']) ? $_GET['menu'] : 'dashboard';

// Fetch counts for dashboard (only needed for dashboard)
if ($menu === 'dashboard') {
    $conn = getDBConnection();

    function getCount($conn, $table) {
        $result = $conn->query("SELECT COUNT(*) as count FROM $table");
        if ($result) {
            $row = $result->fetch_assoc();
            return $row['count'];
        }
        return 0;
    }

    $totalKP = getCount($conn, 'KP');
    $totalMonitoring = getCount($conn, 'MONITORING');

    $conn->close();
}

switch ($menu) {
    case 'dashboard':
        $content_file = 'dashboard.php';
        $page_title = 'Mahasiswa - Dashboard - Sistem KP';
        break;
    case 'profile':
        $content_file = 'profile.php';
        $page_title = 'Mahasiswa - Profil - Sistem KP';
        break;
    case 'edit_profile':
        $content_file = 'profile_edit.php';
        $page_title = 'Mahasiswa - Edit Profil - Sistem KP';
        break;
    case 'daftar_kp':
        $content_file = 'kp_add.php';
        $page_title = 'Mahasiswa - Daftar KP - Sistem KP';
        break;
    case 'kp':
        $content_file = 'kp.php';
        $page_title = 'Mahasiswa - Tabel KP - Sistem KP';
        break;
    case 'add_kp':
        $content_file = 'kp_add.php';
        $page_title = 'Mahasiswa - Daftar KP - Sistem KP';
        break;
    case 'edit_kp':
        $content_file = 'kp_edit.php';
        $page_title = 'Mahasiswa - Edit KP - Sistem KP';
        break;
    case 'monitoring':
        $content_file = 'monitoring.php';
        $page_title = 'Mahasiswa - Tabel Monitoring - Sistem KP';
        break;
    case 'add_monitoring':
        $content_file = 'monitoring_add.php';
        $page_title = 'Mahasiswa - Tambah Monitoring - Sistem KP';
        break;
    case 'add_monitoring_detail':
        $content_file = 'monitoring_detail_add.php';
        $page_title = 'Mahasiswa - Tambah Detail Monitoring - Sistem KP';
        break;
    case 'detail_kp':
        $content_file = 'kp_detail.php';
        $page_title = 'Mahasiswa - Detail KP - Sistem KP';
        break;
    case 'monitoring_detail':
        $content_file = 'monitoring_detail.php';
        $page_title = 'Mahasiswa - Detail Monitoring - Sistem KP';
        break;
    default:
        $content_file = '404.php';
        $page_title = 'Page Not Found - Sistem KP';
}

// Include the layout
include 'layout.php';
