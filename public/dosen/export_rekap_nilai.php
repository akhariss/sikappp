<?php
ob_start();
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$conn = getDBConnection();

// Get dosen nip and name
$stmt = $conn->prepare("SELECT nip, nama_dosen FROM dosen WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $dosen = $result->fetch_assoc();
    $nip = $dosen['nip'];
    $nama_dosen = $dosen['nama_dosen'];
} else {
    // Handle error, perhaps redirect or set error
    header('Location: ../../index.php');
    exit();
}
$stmt->close();

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$query = "SELECT k.id, CONCAT(m.nim, ' - ', m.nama_mhs) AS mahasiswa, m.nim, k.judul_kp, mt.nama_mitra,
          md.nilai_dosen1, md.nilai_dosen2, md.nilai_dosen3, md.catatan_dosen,
          mm.nilai_mitra1, mm.nilai_mitra2, mm.nilai_mitra3, mm.catatan_mitra, k.status_kp
          FROM kp k
          JOIN mahasiswa m ON k.nim = m.nim
          LEFT JOIN mitra mt ON k.id_mitra = mt.id
          LEFT JOIN menilai_dosen md ON k.nim = md.nim AND k.nip = md.nip
          LEFT JOIN menilai_mitra mm ON k.nim = mm.nim AND mm.id_mitra = mt.id_mitra
          WHERE k.nip = ? AND k.status_kp IN ('berjalan', 'selesai')";

if ($status_filter !== 'all') {
    $query .= " AND k.status_kp = ?";
}

$query .= " ORDER BY FIELD(k.status_kp, 'berjalan', 'selesai'), m.nama_mhs, m.nim";

if ($status_filter === 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $nip);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $nip, $status_filter);
}

$stmt->execute();
$result = $stmt->get_result();
$nilai_list = [];
while ($row = $result->fetch_assoc()) {
    $nilai_list[] = $row;
}
$stmt->close();

// Handle export
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];

    if ($export_type === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=rekap_nilai_' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');

        // Add header info
        fputcsv($output, ['Rekap Nilai KP']);
        fputcsv($output, ['Dosen: ' . $nama_dosen]);
        fputcsv($output, ['NIP: ' . $nip]);
        fputcsv($output, ['Tanggal Export: ' . date('d-m-Y H:i:s')]);
        fputcsv($output, []); // Empty row

        // CSV header
        fputcsv($output, ['NIM', 'Nama Mahasiswa', 'Judul KP', 'Mitra', 'Nilai Dosen 1', 'Nilai Dosen 2', 'Nilai Dosen 3', 'Catatan Dosen', 'Nilai Mitra 1', 'Nilai Mitra 2', 'Nilai Mitra 3', 'Catatan Mitra', 'Status KP']);

        // CSV data
        foreach ($nilai_list as $nilai) {
            fputcsv($output, [
                $nilai['nim'],
                explode(' - ', $nilai['mahasiswa'])[1],
                $nilai['judul_kp'],
                $nilai['nama_mitra'] ?? '-',
                $nilai['nilai_dosen1'] ?? '-',
                $nilai['nilai_dosen2'] ?? '-',
                $nilai['nilai_dosen3'] ?? '-',
                $nilai['catatan_dosen'] ?? '-',
                $nilai['nilai_mitra1'] ?? '-',
                $nilai['nilai_mitra2'] ?? '-',
                $nilai['nilai_mitra3'] ?? '-',
                $nilai['catatan_mitra'] ?? '-',
                $nilai['status_kp']
            ]);
        }
        fclose($output);
        exit();
    }
}
?>
