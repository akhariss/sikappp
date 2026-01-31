<?php
session_start();
require_once '../../config.php';

// Simple authentication check (for demo purposes)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mitra') {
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

    $totalMahasiswa = getCount($conn, 'MAHASISWA');
    $totalKehadiran = getCount($conn, 'ABSEN');
    $totalNilai = getCount($conn, 'menilai_mitra');

    $conn->close();
}

// Determine content file based on menu
switch ($menu) {
    case 'dashboard':
        $content_file = 'dashboard.php';
        $page_title = 'Mitra - Dashboard - Sistem KP';
        break;
    case 'profile':
        $content_file = 'profile.php';
        $page_title = 'Mitra - Profil - Sistem KP';
        break;
    case 'edit_profile':
        $content_file = 'profile_edit.php';
        $page_title = 'Mitra - Edit Profil - Sistem KP';
        break;
    case 'mahasiswa':
        $content_file = 'mahasiswa.php';
        $page_title = 'Mitra - Tabel Mahasiswa - Sistem KP';
        break;
    case 'mahasiswa_edit':
        $content_file = 'mahasiswa_edit.php';
        $page_title = 'Mitra - Edit Mahasiswa - Sistem KP';
        break;
    case 'kehadiran':
        $content_file = 'kehadiran.php';
        $page_title = 'Mitra - Tabel Kehadiran - Sistem KP';
        break;
    case 'kehadiran_add':
        $content_file = 'kehadiran_add.php';
        $page_title = 'Mitra - Tambah Kehadiran - Sistem KP';
        break;
    case 'kehadiran_edit':
        $content_file = 'kehadiran_edit.php';
        $page_title = 'Mitra - Edit Kehadiran - Sistem KP';
        break;
    case 'kehadiran_detail':
        $content_file = 'kehadiran_detail.php';
        $page_title = 'Mitra - Detail Kehadiran - Sistem KP';
        break;
    case 'rekap_kehadiran':
        $content_file = 'rekap_kehadiran.php';
        $page_title = 'Mitra - Rekap Kehadiran - Sistem KP';
        break;
    case 'nilai':
        $content_file = 'nilai.php';
        $page_title = 'Mitra - Tabel Nilai - Sistem KP';
        break;
    case 'nilai_add':
        $content_file = 'nilai_add.php';
        $page_title = 'Mitra - Tambah Nilai - Sistem KP';
        break;
    case 'nilai_edit':
        $content_file = 'nilai_edit.php';
        $page_title = 'Mitra - Edit Nilai - Sistem KP';
        break;
    default:
        $content_file = '404.php';
        $page_title = 'Page Not Found - Sistem KP';
}

// Handle POST requests for delete kehadiran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['kehadiran_id'])) {
        $conn = getDBConnection();
        $kehadiran_id = (int)$_POST['kehadiran_id'];

        // Fetch mitra ID
        $mitra_id_stmt = $conn->prepare("SELECT id FROM mitra WHERE user_id = ?");
        $mitra_id_stmt->bind_param("i", $_SESSION['user_id']);
        $mitra_id_stmt->execute();
        $mitra_result = $mitra_id_stmt->get_result();
        $mitra_data = $mitra_result->fetch_assoc();
        $mitra_id_stmt->close();

        if ($mitra_data) {
            // Start transaction
            $conn->begin_transaction();

            try {
                // Check if kehadiran belongs to this mitra
                $stmt = $conn->prepare("SELECT id FROM kehadiran WHERE id = ? AND id_mitra = ?");
                $stmt->bind_param("ii", $kehadiran_id, $mitra_data['id']);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    // Delete details first
                    $delete_detail = $conn->prepare("DELETE FROM kehadiran_detail WHERE id_kehadiran = ?");
                    $delete_detail->bind_param("i", $kehadiran_id);
                    $delete_detail->execute();
                    $delete_detail->close();

                    // Delete header
                    $delete_header = $conn->prepare("DELETE FROM kehadiran WHERE id = ? AND id_mitra = ?");
                    $delete_header->bind_param("ii", $kehadiran_id, $mitra_data['id']);
                    $delete_header->execute();
                    $delete_header->close();

                    $conn->commit();
                    $_SESSION['kehadiran_message'] = 'Data kehadiran berhasil dihapus.';
                } else {
                    throw new Exception('Data kehadiran tidak ditemukan.');
                }
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['kehadiran_message'] = 'Gagal menghapus data kehadiran: ' . $e->getMessage();
            }
        }

        header('Location: index.php?menu=kehadiran');
        exit();
    }
}

// Include the layout
include 'layout.php';
