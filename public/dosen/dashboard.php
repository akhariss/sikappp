<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

$conn = getDBConnection();

// Ambil NIP dosen dari session
$user_id = $_SESSION['user_id'];
$dosen_stmt = $conn->prepare("SELECT nip FROM dosen WHERE user_id = ?");
$dosen_stmt->bind_param("i", $user_id);
$dosen_stmt->execute();
$dosen_stmt->bind_result($nip);
$dosen_stmt->fetch();
$dosen_stmt->close();

if (!$nip) {
    echo '<div class="alert alert-danger">Data dosen tidak ditemukan.</div>';
    $conn->close();
    exit();
}

// Query untuk total KP
$totalKP = 0;
$kp_stmt = $conn->prepare("SELECT COUNT(*) as total FROM kp WHERE nip = ? AND status_kp IN ('diterima', 'berjalan', 'selesai')");
$kp_stmt->bind_param("s", $nip);
$kp_stmt->execute();
$kp_stmt->bind_result($totalKP);
$kp_stmt->fetch();
$kp_stmt->close();

// Query untuk total Monitoring
$totalMonitoring = 0;
$monitoring_stmt = $conn->prepare("SELECT COUNT(*) as total FROM monitoring WHERE nip = ?");
$monitoring_stmt->bind_param("s", $nip);
$monitoring_stmt->execute();
$monitoring_stmt->bind_result($totalMonitoring);
$monitoring_stmt->fetch();
$monitoring_stmt->close();

// Query untuk total Nilai
$totalNilai = 0;
$nilai_stmt = $conn->prepare("SELECT COUNT(*) as total FROM menilai_dosen WHERE nip = ?");
$nilai_stmt->bind_param("s", $nip);
$nilai_stmt->execute();
$nilai_stmt->bind_result($totalNilai);
$nilai_stmt->fetch();
$nilai_stmt->close();

$conn->close();
?>

<div class="py-4">
  <div class="d-flex align-items-center mb-4">
    <i class="fas fa-home fa-2x text-primary me-3"></i>
    <div>
      <h1 class="h3 mb-0 fw-bold">Dashboard Dosen</h1>
      <p class="text-muted mb-0">Selamat datang di Sistem KP</p>
    </div>
  </div>

  <!-- Statistics Cards -->
  <div class="row g-4 mb-5">
    <div class="col-12 col-sm-6 col-lg-4">
      <a href="?menu=kp" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body">
            <div class="mb-3">
              <i class="fas fa-clipboard-list fa-3x text-info"></i>
            </div>
            <h3 class="fw-bold mb-1 text-info"><?php echo $totalKP; ?></h3>
            <p class="text-muted mb-0 fw-medium">Total KP</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
      <a href="?menu=monitoring" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body">
            <div class="mb-3">
              <i class="fas fa-chart-line fa-3x text-success"></i>
            </div>
            <h3 class="fw-bold mb-1 text-success"><?php echo $totalMonitoring; ?></h3>
            <p class="text-muted mb-0 fw-medium">Total Monitoring</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
      <a href="?menu=nilai" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body">
            <div class="mb-3">
              <i class="fas fa-star fa-3x text-warning"></i>
            </div>
            <h3 class="fw-bold mb-1 text-warning"><?php echo $totalNilai; ?></h3>
            <p class="text-muted mb-0 fw-medium">Total Nilai</p>
          </div>
        </div>
      </a>
    </div>
  </div>
</div>
