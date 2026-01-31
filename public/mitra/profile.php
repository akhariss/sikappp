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

// Get mitra data
$stmt = $conn->prepare("SELECT * FROM mitra WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $mitra = $result->fetch_assoc();
} else {
    header('Location: ../../index.php');
    exit();
}
$stmt->close();

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-user me-2"></i>Profil Mitra</h2>
      <p class="text-muted mb-0 text-truncate">Informasi lengkap <?php echo h($mitra['nama_mitra']); ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <a href="?menu=edit_profile" class="btn btn-warning">
        <i class="fas fa-edit me-2"></i>Edit Profil
      </a>
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-user"></i>Profil Mitra <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Informasi lengkap <?php echo h($mitra['nama_mitra']); ?></p>
      <a href="?menu=edit_profile" class="btn btn-warning w-100">
        <i class="fas fa-edit me-2"></i>Edit Profil
      </a>
    </div>
  </div>

  <!-- Profile Card -->
  <div class="card shadow-sm rounded-3 p-2 p-md-4 mb-4 bg-light">
    <div class="row g-3">
      <!-- Mitra Info -->
      <div class="col-12">
        <div class="bg-primary text-white p-3 rounded-3 mb-3">
          <h5 class="mb-0"><i class="fas fa-building me-2"></i>Informasi Mitra</h5>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Nama Mitra:</strong><br>
          <span class="fw-bold"><?php echo h($mitra['nama_mitra']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Bidang:</strong><br>
          <span><?php echo h($mitra['bidang']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Alamat:</strong><br>
          <span><?php echo h($mitra['alamat']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Pemilik:</strong><br>
          <span><?php echo h($mitra['pemilik']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">PJ Mitra:</strong><br>
          <span><?php echo h($mitra['pj']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Kontak PJ:</strong><br>
          <span><?php echo h($mitra['kontak_pj']); ?></span>
        </div>
      </div>
    </div>
  </div>
</div>
