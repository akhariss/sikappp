<?php
session_start();
require_once '../../config.php';

// Simple authentication check (for demo purposes)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle POST requests for add or edit dosen/mahasiswa/mitra before output
    if (isset($_GET['menu'])) {
        $menu = $_GET['menu'];
        if ($menu === 'add_dosen') {
            require_once 'dosen_add.php';
            exit();
        } elseif ($menu === 'edit_dosen') {
            require_once 'dosen_edit.php';
            exit();
        } elseif ($menu === 'add_mahasiswa') {
            require_once 'mahasiswa_add.php';
            exit();
        } elseif ($menu === 'edit_mahasiswa') {
            require_once 'mahasiswa_edit.php';
            exit();
        } elseif ($menu === 'add_mitra') {
            require_once 'mitra_add.php';
            exit();
        } elseif ($menu === 'edit_mitra') {
            require_once 'mitra_edit.php';
            exit();
        } elseif ($menu === 'kp' && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['kp_id'])) {
            $conn = getDBConnection();
            $kp_id = (int)$_POST['kp_id'];

            // Start transaction
            $conn->begin_transaction();

            try {
                // Get file_persetujuan path from kp table
                $stmt = $conn->prepare("SELECT file_persetujuan FROM kp WHERE id = ?");
                $stmt->bind_param("i", $kp_id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $file_persetujuan = $row['file_persetujuan'];

                    // Delete KP record
                    $stmt = $conn->prepare("DELETE FROM kp WHERE id = ?");
                    $stmt->bind_param("i", $kp_id);
                    $stmt->execute();

                    // Delete associated file if exists
                    if (!empty($file_persetujuan) && file_exists('../upload/persetujuan/' . $file_persetujuan)) {
                        unlink('../upload/persetujuan/' . $file_persetujuan);
                    }

                    $conn->commit();
                    $_SESSION['kp_message'] = 'Data KP berhasil dihapus.';
                } else {
                    throw new Exception('Data KP tidak ditemukan.');
                }
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['kp_message'] = 'Gagal menghapus data KP: ' . $e->getMessage();
            }

            header('Location: index.php?menu=kp');
            exit();
        }
    }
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

    $totalDosen = getCount($conn, 'dosen');
    $totalMahasiswa = getCount($conn, 'mahasiswa');
    $totalMitra = getCount($conn, 'mitra');
    $totalKP = getCount($conn, 'kp');

    // Get KP status counts
    function getKPStatusCount($conn, $status) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM kp WHERE status_kp = ?");
        $stmt->bind_param("s", $status);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'];
    }

    $kpPengajuan = getKPStatusCount($conn, 'pengajuan');
    $kpDiterima = getKPStatusCount($conn, 'diterima');
    $kpBerjalan = getKPStatusCount($conn, 'berjalan');
    $kpSelesai = getKPStatusCount($conn, 'selesai');
    $kpDitolak = getKPStatusCount($conn, 'ditolak');

    $conn->close();
}

// Determine content file based on menu
switch ($menu) {
    case 'dashboard':
        $content_file = 'dashboard.php';
        $page_title = 'Admin - Dashboard - Sistem KP';
        break;
    case 'dosen':
        $content_file = 'dosen.php';
        $page_title = 'Admin - Dosen - Sistem KP';
        break;
    case 'add_dosen':
        $content_file = 'dosen_add.php';
        $page_title = 'Admin - Tambah Dosen - Sistem KP';
        break;
    case 'edit_dosen':
        $content_file = 'dosen_edit.php';
        $page_title = 'Admin - Edit Dosen - Sistem KP';
        break;
    case 'mahasiswa':
        $content_file = 'mahasiswa.php';
        $page_title = 'Admin - Mahasiswa - Sistem KP';
        break;
    case 'add_mahasiswa':
        $content_file = 'mahasiswa_add.php';
        $page_title = 'Admin - Tambah Mahasiswa - Sistem KP';
        break;
    case 'edit_mahasiswa':
        $content_file = 'mahasiswa_edit.php';
        $page_title = 'Admin - Edit Mahasiswa - Sistem KP';
        break;
    case 'mitra':
        $content_file = 'mitra.php';
        $page_title = 'Admin - Mitra - Sistem KP';
        break;
    case 'add_mitra':
        $content_file = 'mitra_add.php';
        $page_title = 'Admin - Tambah Mitra - Sistem KP';
        break;
    case 'edit_mitra':
        $content_file = 'mitra_edit.php';
        $page_title = 'Admin - Edit Mitra - Sistem KP';
        break;
    case 'kp':
        $content_file = 'kp.php';
        $page_title = 'Admin - KP - Sistem KP';
        break;
    case 'add_kp':
        $content_file = 'kp_add.php';
        $page_title = 'Admin - Tambah KP - Sistem KP';
        break;
    case 'edit_kp':
        $content_file = 'kp_edit.php';
        $page_title = 'Admin - Edit KP - Sistem KP';
        break;
    case 'detail_kp':
        $content_file = 'kp_detail.php';
        $page_title = 'Admin - Detail KP - Sistem KP';
        break;
    default:
        // Prevent infinite loop by checking if already on 404.php
        if ($menu !== '404') {
            header('Location: index.php?menu=404');
            exit();
        }
        $content_file = '404.php';
        $page_title = 'Page Not Found - Sistem KP';
}

// Include the layout
include 'layout.php';
