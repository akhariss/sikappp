<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

$file_type = $_GET['type'] ?? ''; // 'krs' or 'khs'
$file_name = $_GET['file'] ?? '';

if (empty($file_type) || empty($file_name) || !in_array($file_type, ['krs', 'khs'])) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid request');
}

// Sanitize file name to prevent directory traversal
$file_name = basename($file_name);
if (!preg_match('/^[a-zA-Z0-9_-]+\.(pdf)$/', $file_name)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid file name');
}

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

$conn = getDBConnection();

$allowed = false;
$file_path = '';

if ($role === 'admin') {
    // Admin can view all files
    $allowed = true;
    $file_path = "../upload/{$file_type}/{$file_name}";
} elseif ($role === 'mahasiswa') {
    // Mahasiswa can only view their own files
    $stmt = $conn->prepare("SELECT file_krs, file_khs FROM mahasiswa WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($file_type === 'krs' && $row['file_krs'] === $file_name) {
            $allowed = true;
            $file_path = "../upload/krs/{$file_name}";
        } elseif ($file_type === 'khs' && $row['file_khs'] === $file_name) {
            $allowed = true;
            $file_path = "../upload/khs/{$file_name}";
        }
    }
    $stmt->close();
} elseif ($role === 'dosen') {
    // Dosen can view files of students they supervise
    // Assuming dosen has access to students in kp table where nip matches
    $stmt = $conn->prepare("SELECT m.file_krs, m.file_khs FROM mahasiswa m JOIN kp k ON m.nim = k.nim WHERE k.nip = (SELECT nip FROM dosen WHERE user_id = ?) AND (m.file_krs = ? OR m.file_khs = ?)");
    $stmt->bind_param("iss", $user_id, $file_name, $file_name);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($file_type === 'krs' && $row['file_krs'] === $file_name) {
            $allowed = true;
            $file_path = "../upload/krs/{$file_name}";
        } elseif ($file_type === 'khs' && $row['file_khs'] === $file_name) {
            $allowed = true;
            $file_path = "../upload/khs/{$file_name}";
        }
    }
    $stmt->close();
}

$conn->close();

if (!$allowed || !file_exists($file_path)) {
    header('HTTP/1.1 404 Not Found');
    exit('File not found or access denied');
}

// Serve the file
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $file_name . '"');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);
exit();
?>
