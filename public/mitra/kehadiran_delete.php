<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mitra') {
    header('Location: ../../index.php');
    exit();
}

$conn = getDBConnection();

// Fetch mitra ID
$mitra_id_stmt = $conn->prepare("SELECT id FROM mitra WHERE user_id = ?");
$mitra_id_stmt->bind_param("i", $_SESSION['user_id']);
$mitra_id_stmt->execute();
$mitra_result = $mitra_id_stmt->get_result();
$mitra_data = $mitra_result->fetch_assoc();
$mitra_id_stmt->close();

if (!$mitra_data) {
    header('Location: ?menu=kehadiran');
    exit();
}

$id_kehadiran = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_kehadiran <= 0) {
    header('Location: ?menu=kehadiran');
    exit();
}

// Check if kehadiran belongs to this mitra
$query_check = "SELECT id FROM kehadiran WHERE id = ? AND id_mitra = ?";
$stmt_check = $conn->prepare($query_check);
$stmt_check->bind_param("ii", $id_kehadiran, $mitra_data['id']);
$stmt_check->execute();
$check_result = $stmt_check->get_result();
$stmt_check->close();

if ($check_result->num_rows == 0) {
    header('Location: ?menu=kehadiran');
    exit();
}

// Delete details first (due to foreign key)
$delete_detail = $conn->prepare("DELETE FROM kehadiran_detail WHERE id_kehadiran = ?");
$delete_detail->bind_param("i", $id_kehadiran);
$delete_detail->execute();
$delete_detail->close();

// Delete header
$delete_header = $conn->prepare("DELETE FROM kehadiran WHERE id = ? AND id_mitra = ?");
$delete_header->bind_param("ii", $id_kehadiran, $mitra_data['id']);
$delete_header->execute();
$delete_header->close();

header('Location: ?menu=kehadiran');
exit();
?>
