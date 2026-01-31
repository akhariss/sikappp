<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mitra') {
    header('Location: ../../index.php');
    exit();
}

// Ambil id_mitra dari session
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$mitra_stmt = $conn->prepare("SELECT id_mitra, nama_mitra, bidang, alamat, kontak_pj, pj FROM mitra WHERE user_id = ?");
$mitra_stmt->bind_param("i", $user_id);
$mitra_stmt->execute();
$mitra_result = $mitra_stmt->get_result();
$mitra_data = $mitra_result->fetch_assoc();
$mitra_stmt->close();

if (!$mitra_data) {
    echo '<div class="alert alert-danger">Data mitra tidak ditemukan.</div>';
    $conn->close();
    exit();
}

$id_mitra = $mitra_data['id_mitra'];
$nama_mitra = $mitra_data['nama_mitra'];
$bidang = $mitra_data['bidang'] ?? 'N/A';
$alamat = $mitra_data['alamat'] ?? 'N/A';
$kontak = $mitra_data['kontak_pj'] ?? 'N/A';
$nama_pj = $mitra_data['pj'] ?? $nama_mitra;

// Query data nilai mitra untuk berjalan dan selesai
$query = "
    SELECT 
        m.nim, 
        m.nama_mhs, 
        kp.judul_kp, 
        mn.nilai_mitra1 as nilai1, 
        mn.nilai_mitra2 as nilai2, 
        mn.nilai_mitra3 as nilai3, 
        kp.status_kp
    FROM menilai_mitra mn
    JOIN kp ON mn.nim = kp.nim
    JOIN mahasiswa m ON mn.nim = m.nim
    WHERE mn.id_mitra = ? 
    AND kp.status_kp IN ('berjalan', 'selesai')
    ORDER BY m.nama_mhs ASC, kp.status_kp ASC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $id_mitra);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// Tanggal export
$tanggal_export = date('d-m-Y H:i:s');

// Output CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="export_nilai_mitra_' . $id_mitra . '_' . str_replace(':', '-', $tanggal_export) . '.csv"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Header CSV
fputcsv($output, [
    'Tanggal Export', $tanggal_export
]);
fputcsv($output, []); // Empty row

// Mitra details at top
fputcsv($output, ['Nama Mitra', $nama_mitra]);
fputcsv($output, ['Bidang', $bidang]);
fputcsv($output, ['Nama PJ', $nama_pj]);
fputcsv($output, ['Kontak', $kontak]);
fputcsv($output, ['Alamat', $alamat]);
fputcsv($output, []); // Empty row

fputcsv($output, [
    'NIM',
    'Nama Mahasiswa',
    'Judul KP',
    'Nilai Mitra 1',
    'Nilai Mitra 2',
    'Nilai Mitra 3',
    'Status KP'
]);

// Data rows
foreach ($data as $row) {
    fputcsv($output, [
        $row['nim'],
        $row['nama_mhs'],
        $row['judul_kp'],
        $row['nilai1'],
        $row['nilai2'],
        $row['nilai3'],
        ucfirst($row['status_kp'])
    ]);
}

fclose($output);
exit();
?>
