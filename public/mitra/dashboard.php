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

// Fetch mitra data for profile summary
$stmt = $conn->prepare("SELECT nama_mitra, bidang, pj FROM mitra WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$mitra = $result->fetch_assoc() ?: [];
$stmt->close();

// Query for total mahasiswa with approved KP for this mitra
$totalMahasiswa = 0;
if ($stmt = $conn->prepare("SELECT COUNT(DISTINCT m.id) as total FROM mahasiswa m
JOIN kp k ON m.nim = k.nim
WHERE k.pj = (SELECT pj FROM mitra WHERE user_id = ?) AND k.status_kp IN ('diterima', 'berjalan', 'selesai')")) {
    $stmt->bind_param("i", $_SESSION['user_id']);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $totalMahasiswa = $row['total'] ?? 0;
    }
    $stmt->close();
}

$totalKehadiran = 0;
$totalNilai = 0;

// Hitung total kehadiran untuk mitra ini
if ($stmt = $conn->prepare("SELECT COUNT(DISTINCT a.id) as total FROM absen a
JOIN mahasiswa m ON a.nim = m.nim
JOIN kp k ON m.nim = k.nim
WHERE k.pj = (SELECT pj FROM mitra WHERE user_id = ?) AND k.status_kp IN ('diterima', 'berjalan', 'selesai')")) {
    $stmt->bind_param("i", $_SESSION['user_id']);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $totalKehadiran = $row['total'] ?? 0;
    }
    $stmt->close();
}

// Hitung total nilai untuk mitra ini
if ($stmt = $conn->prepare("SELECT COUNT(DISTINCT mm.id) as total FROM menilai_mitra mm
JOIN mahasiswa m ON mm.nim = m.nim
JOIN kp k ON m.nim = k.nim
WHERE k.pj = (SELECT pj FROM mitra WHERE user_id = ?) AND k.status_kp IN ('diterima', 'berjalan', 'selesai')")) {
    $stmt->bind_param("i", $_SESSION['user_id']);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $totalNilai = $row['total'] ?? 0;
    }
    $stmt->close();
}
?>

<div class="py-4">
  <div class="d-flex align-items-center mb-4">
    <i class="fas fa-home fa-2x text-primary me-3"></i>
    <div>
      <h1 class="h3 mb-0 fw-bold">Dashboard Mitra</h1>
      <p class="text-muted mb-0">Selamat datang di Sistem KP</p>
    </div>
  </div>

  <!-- Mitra Profile Summary -->
  <div class="row mb-4">
    <div class="col-12">
      <div class="card shadow-sm rounded-3 p-3 p-md-4 bg-light">
        <div class="row align-items-center">
          <div class="col-md-3 text-center mb-3 mb-md-0">
            <i class="fas fa-building fa-3x text-primary"></i>
          </div>
          <div class="col-md-6">
            <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($mitra['nama_mitra'] ?? 'Nama Mitra'); ?></h5>
            <p class="text-muted mb-1"><strong>Bidang:</strong> <?php echo htmlspecialchars($mitra['bidang'] ?? 'Bidang'); ?></p>
            <p class="text-muted mb-0"><strong>PJ Mitra:</strong> <?php echo htmlspecialchars($mitra['pj'] ?? 'PJ Mitra'); ?></p>
          </div>
          <div class="col-md-3 text-md-end">
            <a href="?menu=profile" class="btn btn-outline-primary">
              <i class="fas fa-eye me-2"></i>Lihat Detail
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Statistics Cards -->
  <div class="row g-4 mb-5">
    <div class="col-12 col-sm-6 col-lg-4">
      <a href="?menu=mahasiswa" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body">
            <div class="mb-3">
              <i class="fas fa-users fa-3x text-info"></i>
            </div>
            <h3 class="fw-bold mb-1 text-info"><?php echo $totalMahasiswa ?? 0; ?></h3>
            <p class="text-muted mb-0 fw-medium">Total Mahasiswa KP</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
      <a href="?menu=kehadiran" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body">
            <div class="mb-3">
              <i class="fas fa-calendar-check fa-3x text-success"></i>
            </div>
            <p class="text-muted mb-0 fw-medium">Menu Kehadiran</p>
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
            <p class="text-muted mb-0 fw-medium">Menu Penilaian</p>
          </div>
        </div>
      </a>
    </div>
  </div>
</div>
