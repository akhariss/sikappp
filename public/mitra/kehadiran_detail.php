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
    echo '<div class="alert alert-warning">Data mitra tidak ditemukan.</div>';
    exit();
}

$id_kehadiran = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_kehadiran <= 0) {
    echo '<div class="alert alert-danger">ID kehadiran tidak valid.</div>';
    exit();
}

// Fetch kehadiran header
$query_header = "SELECT tanggal, keterangan FROM kehadiran WHERE id = ? AND id_mitra = ?";
$stmt_header = $conn->prepare($query_header);
$stmt_header->bind_param("ii", $id_kehadiran, $mitra_data['id']);
$stmt_header->execute();
$header = $stmt_header->get_result()->fetch_assoc();
$stmt_header->close();

if (!$header) {
    echo '<div class="alert alert-danger">Data kehadiran tidak ditemukan.</div>';
    exit();
}

// Fetch details
$query_detail = "SELECT kd.nim, m.nama_mhs, kd.status FROM kehadiran_detail kd JOIN mahasiswa m ON kd.nim = m.nim WHERE kd.id_kehadiran = ? ORDER BY m.nama_mhs";
$stmt_detail = $conn->prepare($query_detail);
$stmt_detail->bind_param("i", $id_kehadiran);
$stmt_detail->execute();
$detail_list = $stmt_detail->get_result();
$stmt_detail->close();

$date = new DateTime($header['tanggal']);
$tanggal = $date->format('d');
$bulan = $date->format('m');
$hari = $date->format('l');
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-eye me-2"></i>Detail Kehadiran</h2>
  <p class="text-muted mb-4">Detail Rekap Kehadiran Mahasiswa Kerja Praktik</p>

  <div class="card shadow-sm mb-4">
    <div class="card-header bg-info text-white">
      <h5 class="mb-0">Informasi Kehadiran</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-4">
          <strong>Tanggal:</strong> <?php echo $tanggal; ?>
        </div>
        <div class="col-md-4">
          <strong>Bulan:</strong> <?php echo $bulan; ?>
        </div>
        <div class="col-md-4">
          <strong>Hari:</strong> <?php echo $hari; ?>
        </div>
      </div>
      <div class="mt-3">
        <strong>Keterangan:</strong> <?php echo htmlspecialchars($header['keterangan'] ?? ''); ?>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header bg-secondary text-white">
      <h5 class="mb-0">Daftar Kehadiran Mahasiswa</h5>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover table-striped align-middle">
          <thead class="table-secondary">
            <tr>
              <th>Nama Mahasiswa</th>
              <th>NIM</th>
              <th>Status Kehadiran</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($detail_list->num_rows > 0): ?>
              <?php while ($detail = $detail_list->fetch_assoc()): ?>
                <tr>
                  <td><?php echo htmlspecialchars($detail['nama_mhs']); ?></td>
                  <td><?php echo htmlspecialchars($detail['nim']); ?></td>
                  <td>
                    <?php
                    $badge_class = '';
                    switch ($detail['status']) {
                      case 'hadir':
                        $badge_class = 'bg-success';
                        break;
                      case 'izin':
                        $badge_class = 'bg-warning';
                        break;
                      case 'sakit':
                        $badge_class = 'bg-info';
                        break;
                      case 'alpha':
                        $badge_class = 'bg-danger';
                        break;
                      default:
                        $badge_class = 'bg-secondary';
                    }
                    ?>
                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($detail['status']); ?></span>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" class="text-center text-muted">Tidak ada data detail kehadiran.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="d-flex justify-content-end mt-4">
    <a href="?menu=kehadiran" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
  </div>
</div>
