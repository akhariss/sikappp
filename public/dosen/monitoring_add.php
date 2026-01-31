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

// Get list of mahasiswa supervised by current dosen for dropdown
$mahasiswa_list = [];
$query = "SELECT m.nim, m.nama_mhs
          FROM kp k
          JOIN mahasiswa m ON k.nim = m.nim
          WHERE k.nip = ? AND k.status_kp IN ('diterima', 'berjalan', 'selesai')
          ORDER BY m.nama_mhs ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $nip);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $mahasiswa_list[] = $row;
}
$stmt->close();

$error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = $_POST['nim'] ?? '';
    $judul = trim($_POST['judul'] ?? '');
    $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
    $status_akhir = $_POST['status_akhir'] ?? '';

    if (empty($nim) || empty($judul) || empty($tanggal_mulai) || empty($status_akhir)) {
        $error = 'Semua field harus diisi.';
    } else {
        $stmt = $conn->prepare("INSERT INTO monitoring (nim, nip, judul, tanggal_mulai, status_akhir) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $nim, $nip, $judul, $tanggal_mulai, $status_akhir);
        if ($stmt->execute()) {
            $success_message = 'Monitoring berhasil ditambahkan.';
        } else {
            $error = 'Gagal menambahkan monitoring.';
        }
        $stmt->close();
    }
}
?>

<div class="py-4">
  <div class="mb-4">
    <h2 class="fw-bold text-primary"><i class="fas fa-plus me-2"></i>Tambah Monitoring</h2>
    <p class="text-muted mb-0">Tambah Monitoring atau Detail Monitoring Mahasiswa</p>
  </div>

  <div class="card shadow-sm rounded-3 p-3 mb-4 bg-light">
    <form method="POST">
      <?php if ($error): ?>
        <div id="errorModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
          <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
              <div class="modal-body text-center">
                <i class="fas fa-times-circle text-danger" style="font-size: 3rem;"></i>
                <h5 class="mt-3"><?php echo htmlspecialchars($error); ?></h5>
                <p>Silakan perbaiki kesalahan dan coba lagi.</p>
              </div>
              <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-danger" onclick="closeErrorModal()">Tutup</button>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-backdrop fade show"></div>
      <?php elseif ($success_message): ?>
        <div id="successModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
          <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
              <div class="modal-body text-center">
                <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                <h5 class="mt-3"><?php echo htmlspecialchars($success_message); ?></h5>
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

      <div class="mb-3">
        <label for="nim" class="form-label">Mahasiswa</label>
        <select class="form-select" id="nim" name="nim" required>
          <option value="">Pilih Mahasiswa</option>
          <?php foreach ($mahasiswa_list as $mhs): ?>
            <option value="<?php echo htmlspecialchars($mhs['nim']); ?>" <?php echo (isset($nim) && $nim === $mhs['nim']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($mhs['nama_mhs'] . ' (' . $mhs['nim'] . ')'); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label for="judul" class="form-label">Judul Monitoring</label>
        <input type="text" class="form-control" id="judul" name="judul" value="<?php echo htmlspecialchars($judul ?? ''); ?>" required>
      </div>

      <div class="mb-3">
        <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
        <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="<?php echo htmlspecialchars($tanggal_mulai ?? ''); ?>" required>
      </div>

      <div class="mb-3">
        <label for="status_akhir" class="form-label">Status Akhir</label>
        <select class="form-select" id="status_akhir" name="status_akhir" required>
          <option value="proses" <?php echo (isset($status_akhir) && $status_akhir === 'proses') ? 'selected' : ''; ?>>Proses</option>
          <option value="selesai" <?php echo (isset($status_akhir) && $status_akhir === 'selesai') ? 'selected' : ''; ?>>Selesai</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary">Simpan</button>
      <a href="?menu=monitoring" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</div>

<script>
function closeErrorModal() {
  const errorModal = document.getElementById('errorModal');
  if (errorModal) {
    errorModal.style.display = 'none';
    const backdrop = document.querySelector('.modal-backdrop');
    if (backdrop) backdrop.remove();
  }
}

function redirectNow() {
  window.location.href = '?menu=monitoring';
}

if (document.getElementById('successModal')) {
  setTimeout(() => {
    redirectNow();
  }, 2000);
}
</script>
