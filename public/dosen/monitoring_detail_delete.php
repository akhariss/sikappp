<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id > 0) {
        $conn = getDBConnection();
        // First get the monitoring ID and file_monitoring for this detail
        $stmt = $conn->prepare("SELECT id_monitoring, file_monitoring FROM monitoring_detail WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $detail = $result->fetch_assoc();
            $monitoring_id = $detail['id_monitoring'];
            $file_monitoring = $detail['file_monitoring'];
        } else {
            $monitoring_id = 0;
            $file_monitoring = '';
        }
        $stmt->close();

        // Delete the file if exists
        if (!empty($file_monitoring)) {
            $file_path = '../../public/upload/monitoring/' . $file_monitoring;
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        // Now delete the detail
        $stmt = $conn->prepare("DELETE FROM monitoring_detail WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $stmt->close();
            // Redirect back to monitoring detail page after deletion
            header('Location: ?menu=monitoring_detail&id=' . $monitoring_id);
            exit();
        } else {
            $stmt->close();
            echo "Gagal menghapus detail monitoring.";
            exit();
        }
    } else {
        header('Location: ?menu=monitoring');
        exit();
    }
} else {
    header('Location: ?menu=monitoring');
    exit();
}
?>
