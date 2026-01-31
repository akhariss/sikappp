<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

$conn = getDBConnection();

// Get mahasiswa nim
$stmt = $conn->prepare("SELECT nim FROM mahasiswa WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $mahasiswa = $result->fetch_assoc();
    $nim = $mahasiswa['nim'];
} else {
    header('Location: ../../index.php');
    exit();
}
$stmt->close();

// Get dosen pembimbing otomatis (dosen yang membimbing mahasiswa ini untuk KP yang diterima/berjalan/selesai)
$dosen_pembimbing = null;
$query = "SELECT d.nip, d.nama_dosen
          FROM kp k
          JOIN dosen d ON k.nip = d.nip
          WHERE k.nim = ? AND k.status_kp IN ('diterima', 'berjalan', 'selesai')
          ORDER BY d.nama_dosen ASC
          LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $nim);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $dosen_pembimbing = $result->fetch_assoc();
}
$stmt->close();

$error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nip = $_POST['nip'] ?? '';
    $judul = trim($_POST['judul'] ?? '');
    $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';

    if (empty($nip) || empty($judul) || empty($tanggal_mulai)) {
        $error = 'Semua field harus diisi.';
    } else {
        $stmt = $conn->prepare("INSERT INTO monitoring (nim, nip, judul, tanggal_mulai, status_akhir) VALUES (?, ?, ?, ?, 'proses')");
        $stmt->bind_param("ssss", $nim, $nip, $judul, $tanggal_mulai);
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
    <p class="text-muted mb-0">Tambah Monitoring Bimbingan Kerja Praktik</p>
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
        <label for="nip" class="form-label">Dosen Pembimbing</label>
        <input type="text" class="form-control" id="nip_display" value="<?php echo htmlspecialchars($dosen_pembimbing ? $dosen_pembimbing['nama_dosen'] . ' (' . $dosen_pembimbing['nip'] . ')' : 'Tidak ada dosen pembimbing'); ?>" readonly>
        <input type="hidden" id="nip" name="nip" value="<?php echo htmlspecialchars($dosen_pembimbing['nip'] ?? ''); ?>">
      </div>

      <div class="mb-3">
        <label for="judul" class="form-label">Judul Monitoring</label>
        <input type="text" class="form-control" id="judul" name="judul" value="<?php echo htmlspecialchars($judul ?? ''); ?>" required>
      </div>

      <div class="mb-3">
        <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
        <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="<?php echo htmlspecialchars($tanggal_mulai ?? ''); ?>" required>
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
