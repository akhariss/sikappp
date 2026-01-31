<?php
session_start();
require_once '../../config.php';

// Simple authentication check (for demo purposes)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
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

    $totalKP = getCount($conn, 'kp');
    $totalMonitoring = getCount($conn, 'monitoring');
    $totalNilai = getCount($conn, 'menilai_dosen');

    $conn->close();
}

if ($menu === 'nilai' || $menu === 'nilai_add' || $menu === 'edit_nilai' || $menu === 'rekap_nilai' || $menu === 'export_rekap_nilai') {
    // Group nilai menus
    if ($menu === 'nilai') {
        $content_file = 'nilai.php';
        $page_title = 'Dosen - Tabel Nilai Mhs - Sistem KP';
    } elseif ($menu === 'nilai_add') {
        $content_file = 'nilai_add.php';
        $page_title = 'Dosen - Tambah Nilai - Sistem KP';
    } elseif ($menu === 'edit_nilai') {
        $content_file = 'nilai_edit.php';
        $page_title = 'Dosen - Edit Nilai - Sistem KP';
    } elseif ($menu === 'rekap_nilai') {
        $content_file = 'rekap_nilai.php';
        $page_title = 'Dosen - Rekap Nilai - Sistem KP';
    } elseif ($menu === 'export_rekap_nilai') {
        include __DIR__ . '/export_rekap_nilai.php';
        exit();
    }
} else {
    switch ($menu) {
        case 'dashboard':
            $content_file = 'dashboard.php';
            $page_title = 'Dosen - Dashboard - Sistem KP';
            break;
        case 'kp':
            $content_file = 'kp.php';
            $page_title = 'Dosen - Tabel KP - Sistem KP';
            break;
        case 'add_kp':
            $content_file = 'kp_add.php';
            $page_title = 'Dosen - Tambah KP - Sistem KP';
            break;
        case 'detail_kp':
                $content_file = 'kp_detail.php';
                $page_title = 'Dosen - Tambah KP - Sistem KP';
                break;
        case 'edit_kp':
            $content_file = 'kp_edit.php';
            $page_title = 'Dosen - Edit KP - Sistem KP';
            break;
        case 'monitoring':
            $content_file = 'monitoring.php';
            $page_title = 'Dosen - Tabel Monitoring Mhs - Sistem KP';
            break;
        case 'add_monitoring':
            $content_file = 'monitoring_add.php';
            $page_title = 'Dosen - Tambah Monitoring - Sistem KP';
            break;
        case 'edit_monitoring':
            $content_file = 'monitoring_edit.php';
            $page_title = 'Dosen - Edit Monitoring - Sistem KP';
            break;
        case 'monitoring_detail':
            $content_file = 'monitoring_detail.php';
            $page_title = 'Dosen - Daftar  Monitoring - Sistem KP';
            break;
        case 'edit_monitoring_detail':
                $content_file = 'monitoring_detail_edit.php';
                $page_title = 'Dosen - Daftar  Monitoring - Sistem KP';
            break;
            case 'add_monitoring_detail':
                $content_file = 'monitoring_detail_add.php';
                $page_title = 'Dosen - Daftar  Monitoring - Sistem KP';
            break;        default:
            $content_file = '404.php';
            $page_title = 'Page Not Found - Sistem KP';
    }
}

// Include the layout
include 'layout.php';
