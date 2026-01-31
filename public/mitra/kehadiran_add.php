<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mitra') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$success_message = '';

if (isset($_SESSION['kehadiran_message'])) {
    $message = $_SESSION['kehadiran_message'];
    if ($message === 'Data kehadiran berhasil ditambahkan.') {
        $success_message = $message;
    }
    unset($_SESSION['kehadiran_message']);
}

// Fetch mitra ID
$conn = getDBConnection();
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_kehadiran'])) {
    $tanggal = $_POST['tanggal'];
    $keterangan = trim($_POST['keterangan']);
    $statuses = $_POST['status']; // array of nim => status

    // Insert kehadiran
    $insert_kehadiran = $conn->prepare("INSERT INTO kehadiran (tanggal, keterangan, id_mitra) VALUES (?, ?, ?)");
    $insert_kehadiran->bind_param("ssi", $tanggal, $keterangan, $mitra_data['id']);
    if ($insert_kehadiran->execute()) {
        $id_kehadiran = $conn->insert_id;

        // Insert details
        $insert_detail = $conn->prepare("INSERT INTO kehadiran_detail (id_kehadiran, nim, status) VALUES (?, ?, ?)");
        foreach ($statuses as $nim => $status) {
            $insert_detail->bind_param("iss", $id_kehadiran, $nim, $status);
            $insert_detail->execute();
        }
        $insert_detail->close();

        // simpan pesan sukses
        $_SESSION['kehadiran_message'] = 'Data kehadiran berhasil ditambahkan.';
        $success_message = 'Data kehadiran berhasil ditambahkan.';
    } else {
        $message = 'Gagal menambahkan data kehadiran.';
    }
    $insert_kehadiran->close();
}

// Fetch mahasiswa with KP status 'berjalan' for this mitra
$query_mhs = "SELECT m.nim, m.nama_mhs FROM mahasiswa m JOIN kp k ON m.nim = k.nim WHERE k.id_mitra = ? AND k.status_kp = 'berjalan' ORDER BY m.nama_mhs";
$stmt_mhs = $conn->prepare($query_mhs);
$stmt_mhs->bind_param("i", $mitra_data['id']);
$stmt_mhs->execute();
$mhs_list = $stmt_mhs->get_result();
$stmt_mhs->close();
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-plus me-2"></i>Tambah Kehadiran</h2>
  <p class="text-muted mb-4">Tambah Rekap Kehadiran Mahasiswa Kerja Praktik</p>

  <?php if ($message): ?>
    <div class="alert alert-info"><?php echo $message; ?></div>
  <?php endif; ?>

  <form method="POST" action="" id="kehadiranForm">
    <input type="hidden" name="add_kehadiran" value="1">
    <div class="row mb-3">
      <div class="col-md-6">
        <label for="tanggal" class="form-label">Tanggal</label>
        <input type="date" class="form-control" id="tanggal" name="tanggal" required>
      </div>
      <div class="col-md-6">
        <label for="keterangan" class="form-label">Keterangan</label>
        <textarea class="form-control" id="keterangan" name="keterangan" rows="3" placeholder="Masukkan keterangan kehadiran..." required></textarea>
      </div>
    </div>

    <h4 class="mt-4">Daftar Mahasiswa</h4>
    <p class="text-muted">Pilih status kehadiran untuk setiap mahasiswa (default: Hadir)</p>

    <div class="table-responsive">
      <table class="table table-hover table-striped align-middle">
        <thead class="table-primary">
          <tr>
            <th style="min-width: 200px;">Nama Mahasiswa</th>
            <th style="min-width: 120px;">NIM</th>
            <th style="min-width: 150px;">Status Kehadiran</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($mhs_list->num_rows > 0): ?>
            <?php while ($mhs = $mhs_list->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($mhs['nama_mhs']); ?></td>
                <td><?php echo htmlspecialchars($mhs['nim']); ?></td>
                <td>
                  <select class="form-select" name="status[<?php echo $mhs['nim']; ?>]" style="width: auto;">
                    <option value="hadir" selected>Hadir</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpha">Alpha</option>
                  </select>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="3" class="text-center text-muted">Tidak ada mahasiswa dengan status KP berjalan.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="d-flex justify-content-end mt-4">
      <a href="?menu=kehadiran" class="btn btn-secondary me-2"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
      <button type="submit" class="btn btn-modern"><i class="fas fa-save me-2"></i>Tambah Kehadiran</button>
    </div>
  </form>
</div>

<!-- Modal Success -->
<div id="successModal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-3">
      <img src="../../animation/success.png" class="mx-auto mt-3" style="width:120px;">
      <h5 class="mt-3 text-success" id="successMessage">Data berhasil ditambahkan!</h5>
      <p id="successSub">Halaman akan dimuat ulang dalam 2 detik...</p>
    </div>
  </div>
</div>

<script>
<?php if ($success_message): ?>
document.addEventListener('DOMContentLoaded', function() {
  showModal('success', '<?php echo addslashes($success_message); ?>', 'Halaman akan dimuat ulang dalam 2 detik...', true, '?menu=kehadiran');
});
<?php endif; ?>

function showModal(type, message, subMessage, autoClose=true, redirectUrl=null){
    const modal = document.getElementById('successModal');
    const messageEl = document.getElementById('successMessage');
    const subEl = document.getElementById('successSub');
    messageEl.textContent = message;
    subEl.textContent = subMessage;
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    if(autoClose){
        setTimeout(()=>{
            bsModal.hide();
            if(redirectUrl) window.location.href=redirectUrl;
        },2000);
    }
}
</script>
