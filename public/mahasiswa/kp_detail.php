<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: kp.php');
    exit();
}

$kp_id = (int)$_GET['id'];
$conn = getDBConnection();

// Get mahasiswa nim for current user
$stmt = $conn->prepare("SELECT nim FROM mahasiswa WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $mahasiswa = $result->fetch_assoc();
    $nim = $mahasiswa['nim'];
} else {
    header('Location: kp.php');
    exit();
}
$stmt->close();

$query = "SELECT k.id, m.nama_mhs, m.nim, m.fakultas, m.jurusan, m.kontak_mhs, m.ipk, k.judul_kp, d.nama_dosen, mt.nama_mitra, k.pj, k.kontak_pj, k.alamat, k.file_persetujuan, k.status_kp
          FROM kp k
          JOIN mahasiswa m ON k.nim = m.nim
          JOIN dosen d ON k.nip = d.nip
          LEFT JOIN mitra mt ON k.pj = mt.pj
          WHERE k.id = ? AND k.nim = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $kp_id, $nim);
$stmt->execute();
$result = $stmt->get_result();
$kp = $result->fetch_assoc();
$stmt->close();

if (!$kp) {
    echo "<p>Data KP tidak ditemukan atau Anda tidak memiliki akses.</p>";
    exit();
}

// File names from database or constructed
$file_khs_db_name = 'khs/' . $kp['nim'] . '_KHS.pdf'; // KHS files in khs subfolder
$file_krs_db_name = 'krs/' . $kp['nim'] . '_KRS.pdf'; // KRS files in krs subfolder
$file_persetujuan_db_name = 'persetujuan/' . $kp['file_persetujuan']; // Persetujuan files in persetujuan subfolder

function fileLink($fileName, $label, $baseDir = '../upload/') {
    if (empty($fileName)) {
        return "$label: <span class='text-danger'>Tidak ada file</span>";
    }
    $physicalPath = __DIR__ . '/../upload/' . $fileName;
    $urlPath = $baseDir . $fileName;
    if (file_exists($physicalPath)) {
        return "<a href='$urlPath' target='_blank' class='text-success fw-bold'>$label</a>";
    } else {
        return "$label: <span class='text-danger'>File tidak ditemukan di server</span>";
    }
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-eye me-2"></i>Detail KP</h2>
      <p class="text-muted mb-0 text-truncate">Informasi lengkap Kerja Praktik</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <a href="?menu=kp" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar KP
      </a>
      <a href="?menu=edit_kp&id=<?= $kp_id ?>" class="btn btn-warning">
        <i class="fas fa-edit me-2"></i>Edit KP
      </a>
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-eye"></i>Detail KP <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Informasi lengkap Kerja Praktik</p>
      <div class="d-flex flex-column gap-2">
        <a href="?menu=kp" class="btn btn-secondary">
          <i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar KP
        </a>
        <a href="?menu=edit_kp&id=<?= $kp_id ?>" class="btn btn-warning w-100">
          <i class="fas fa-edit me-2"></i>Edit KP
        </a>
      </div>
    </div>
  </div>

  <!-- Detail Card -->
  <div class="card shadow-sm rounded-3 p-2 p-md-4 mb-4 bg-light">
    <div class="row g-3">
      <!-- Mahasiswa Info -->
      <div class="col-12">
        <div class="bg-primary text-white p-3 rounded-3 mb-3">
          <h5 class="mb-0"><i class="fas fa-user-graduate me-2"></i>Informasi Mahasiswa</h5>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Nama Mahasiswa:</strong><br>
          <span class="fw-bold"><?php echo htmlspecialchars($kp['nama_mhs']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">NIM:</strong><br>
          <span class="fw-bold"><?php echo htmlspecialchars($kp['nim']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Fakultas:</strong><br>
          <span><?php echo htmlspecialchars($kp['fakultas']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Jurusan:</strong><br>
          <span><?php echo htmlspecialchars($kp['jurusan']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Kontak Mahasiswa:</strong><br>
          <span><?php echo htmlspecialchars($kp['kontak_mhs']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">IPK:</strong><br>
          <span class="fw-bold"><?php echo htmlspecialchars(str_replace('.', ',', $kp['ipk'])); ?></span>
        </div>
      </div>

      <!-- KP Info -->
      <div class="col-12">
        <div class="bg-info text-white p-3 rounded-3 mb-3 mt-4">
          <h5 class="mb-0"><i class="fas fa-briefcase me-2"></i>Informasi Kerja Praktik</h5>
        </div>
      </div>
      <div class="col-12">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Judul KP:</strong><br>
          <span class="fw-bold"><?php echo htmlspecialchars($kp['judul_kp']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Dosen Pembimbing:</strong><br>
          <span><?php echo htmlspecialchars($kp['nama_dosen']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Mitra:</strong><br>
          <span><?php echo htmlspecialchars($kp['nama_mitra'] ?? '-'); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">PJ Mitra:</strong><br>
          <span><?php echo htmlspecialchars($kp['pj']); ?></span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Kontak PJ:</strong><br>
          <span><?php echo htmlspecialchars($kp['kontak_pj']); ?></span>
        </div>
      </div>
      <div class="col-12">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">Alamat Mitra:</strong><br>
          <span><?php echo htmlspecialchars($kp['alamat']); ?></span>
        </div>
      </div>

      <!-- Files and Status -->
      <div class="col-12">
        <div class="bg-success text-white p-3 rounded-3 mb-3 mt-4">
          <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>Berkas & Status</h5>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">File KHS:</strong><br>
          <?php echo fileLink($file_khs_db_name, '<i class="fas fa-file-pdf me-1"></i>Lihat File KHS'); ?>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">File KRS:</strong><br>
          <?php echo fileLink($file_krs_db_name, '<i class="fas fa-file-pdf me-1"></i>Lihat File KRS'); ?>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 border rounded-3 bg-white">
          <strong class="text-primary">File Persetujuan:</strong><br>
          <?php echo fileLink($file_persetujuan_db_name, '<i class="fas fa-file-pdf me-1"></i>Lihat File Persetujuan'); ?>
        </div>
      </div>
      <div class="col-12">
        <div class="p-3 border rounded-3 bg-white text-center">
          <strong class="text-primary">Status KP:</strong><br>
          <span class="badge bg-<?php echo $kp['status_kp'] === 'selesai' ? 'success' : ($kp['status_kp'] === 'berjalan' ? 'warning' : 'primary'); ?> text-white fs-6 px-3 py-2 mt-2">
            <i class="fas fa-<?php echo $kp['status_kp'] === 'selesai' ? 'check-circle' : ($kp['status_kp'] === 'berjalan' ? 'play-circle' : 'clock'); ?> me-1"></i>
            <?php echo ucfirst(htmlspecialchars($kp['status_kp'])); ?>
          </span>
        </div>
      </div>
    </div>
  </div>
</div>
