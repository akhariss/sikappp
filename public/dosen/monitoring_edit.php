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

// Get dosen nip
$stmt = $conn->prepare("SELECT nip FROM dosen WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $dosen = $result->fetch_assoc();
    $nip = $dosen['nip'];
} else {
    header('Location: ../../index.php');
    exit();
}
$stmt->close();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: ?menu=monitoring');
    exit();
}

// Get monitoring
$stmt = $conn->prepare("SELECT m.*, mah.nama_mhs FROM monitoring m JOIN mahasiswa mah ON m.nim = mah.nim WHERE m.id = ? AND m.nip = ?");
$stmt->bind_param("is", $id, $nip);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows != 1) {
    header('Location: ?menu=monitoring');
    exit();
}
$monitoring = $result->fetch_assoc();
$stmt->close();

// Handle form submission
$update_error = '';
$update_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul']);
    $tanggal_mulai = trim($_POST['tanggal_mulai']);
    $status_akhir = trim($_POST['status_akhir']);

    if (empty($judul) || empty($tanggal_mulai) || empty($status_akhir)) {
        $update_error = 'Semua field harus diisi.';
    } else {
        $stmt = $conn->prepare("UPDATE monitoring SET judul = ?, tanggal_mulai = ?, status_akhir = ? WHERE id = ?");
        $stmt->bind_param("sssi", $judul, $tanggal_mulai, $status_akhir, $id);
        if ($stmt->execute()) {
            $update_success = 'Monitoring berhasil diupdate.';
        } else {
            $update_error = 'Gagal mengupdate monitoring.';
        }
        $stmt->close();
    }
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Monitoring</h2>
      <p class="text-muted mb-0 text-truncate">Edit Monitoring untuk <br> <?php echo htmlspecialchars($monitoring['nama_mhs'] . ' (' . $monitoring['nim'] . ')'); ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <a href="?menu=monitoring" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Kembali
      </a>
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-edit"></i>Edit Monitoring <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Edit Monitoring untuk <br><?php echo htmlspecialchars($monitoring['nama_mhs'] . ' (' . $monitoring['nim'] . ')'); ?></p>
      <a href="?menu=monitoring" class="btn btn-secondary w-100">
        <i class="fas fa-arrow-left me-2"></i>Kembali
      </a>
    </div>
  </div>

  <!-- Form -->
  <div class="card shadow-sm rounded-3 p-3 mb-4 bg-light">
    <form method="POST">
      <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <div class="mb-3">
        <label for="judul" class="form-label">Judul Monitoring</label>
        <input type="text" class="form-control" id="judul" name="judul" value="<?php echo htmlspecialchars($monitoring['judul']); ?>" required>
      </div>
      <div class="mb-3">
        <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
        <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="<?php echo htmlspecialchars($monitoring['tanggal_mulai']); ?>" required>
      </div>
      <div class="mb-3">
        <label for="status_akhir" class="form-label">Status Akhir</label>
        <select class="form-select" id="status_akhir" name="status_akhir" required>
          <option value="proses" <?php echo $monitoring['status_akhir'] == 'proses' ? 'selected' : ''; ?>>Proses</option>
          <option value="selesai" <?php echo $monitoring['status_akhir'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Update</button>
    </form>
  </div>

  <?php if ($update_error): ?>
    <div id="updateErrorModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-body text-center">
            <i class="fas fa-times-circle text-danger" style="font-size: 3rem;"></i>
            <h5 class="mt-3"><?php echo htmlspecialchars($update_error); ?></h5>
            <p>Silakan coba lagi.</p>
          </div>
          <div class="modal-footer justify-content-center">
            <button type="button" class="btn btn-danger" onclick="closeUpdateErrorModal()">Tutup</button>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-backdrop fade show"></div>
  <?php elseif ($update_success): ?>
    <div id="updateSuccessModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-body text-center">
            <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
            <h5 class="mt-3"><?php echo htmlspecialchars($update_success); ?></h5>
            <p>Halaman akan otomatis kembali dalam 2 detik...</p>
          </div>
          <div class="modal-footer justify-content-center">
            <button type="button" class="btn btn-primary" onclick="redirectNow()">OK</button>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-backdrop fade show"></div>
  <?php endif; ?>
</div>

<script>
function closeUpdateErrorModal() {
  const errorModal = document.getElementById('updateErrorModal');
  if (errorModal) {
    errorModal.style.display = 'none';
    const backdrop = document.querySelector('.modal-backdrop');
    if (backdrop) backdrop.remove();
  }
}

function redirectNow() {
  window.location.href = '?menu=monitoring';
}

if (document.getElementById('updateSuccessModal')) {
  setTimeout(() => {
    redirectNow();
  }, 2000);
}
</script>
