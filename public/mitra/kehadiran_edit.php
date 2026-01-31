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
    if ($message === 'Data kehadiran berhasil diperbarui.') {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kehadiran'])) {
    $tanggal = $_POST['tanggal'];
    $keterangan = trim($_POST['keterangan']);
    $statuses = $_POST['status']; // array of nim => status

    // Update kehadiran
    $update_kehadiran = $conn->prepare("UPDATE kehadiran SET tanggal = ?, keterangan = ? WHERE id = ? AND id_mitra = ?");
    $update_kehadiran->bind_param("ssii", $tanggal, $keterangan, $id_kehadiran, $mitra_data['id']);
    if ($update_kehadiran->execute()) {
        // Delete existing details
        $delete_detail = $conn->prepare("DELETE FROM kehadiran_detail WHERE id_kehadiran = ?");
        $delete_detail->bind_param("i", $id_kehadiran);
        $delete_detail->execute();
        $delete_detail->close();

        // Insert new details
        $insert_detail = $conn->prepare("INSERT INTO kehadiran_detail (id_kehadiran, nim, status) VALUES (?, ?, ?)");
        foreach ($statuses as $nim => $status) {
            $insert_detail->bind_param("iss", $id_kehadiran, $nim, $status);
            $insert_detail->execute();
        }
        $insert_detail->close();

            // simpan pesan sukses
            $_SESSION['kehadiran_message'] = 'Data kehadiran berhasil diperbarui.';
            $success_message = 'Data kehadiran berhasil diperbarui.';
    } else {
        $message = 'Gagal memperbarui data kehadiran.';
    }
    $update_kehadiran->close();
}

// Fetch current details
$query_detail = "SELECT kd.nim, m.nama_mhs, kd.status FROM kehadiran_detail kd JOIN mahasiswa m ON kd.nim = m.nim WHERE kd.id_kehadiran = ? ORDER BY m.nama_mhs";
$stmt_detail = $conn->prepare($query_detail);
$stmt_detail->bind_param("i", $id_kehadiran);
$stmt_detail->execute();
$detail_list = $stmt_detail->get_result();
$stmt_detail->close();

// Build status array for form
$current_statuses = [];
while ($detail = $detail_list->fetch_assoc()) {
    $current_statuses[$detail['nim']] = $detail['status'];
}
$detail_list->data_seek(0); // Reset pointer
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Kehadiran</h2>
  <p class="text-muted mb-4">Edit Rekap Kehadiran Mahasiswa Kerja Praktik</p>

  <?php if ($message): ?>
    <div class="alert alert-info"><?php echo $message; ?></div>
  <?php endif; ?>

  <form method="POST" action="" id="kehadiranForm">
    <input type="hidden" name="update_kehadiran" value="1">
    <div class="row mb-3">
      <div class="col-md-6">
        <label for="tanggal" class="form-label">Tanggal</label>
        <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?php echo $header['tanggal']; ?>" required>
      </div>
      <div class="col-md-6">
        <label for="keterangan" class="form-label">Keterangan</label>
        <textarea class="form-control" id="keterangan" name="keterangan" rows="3" placeholder="Masukkan keterangan kehadiran..."><?php echo htmlspecialchars($header['keterangan']); ?></textarea>
      </div>
    </div>

    <h4 class="mt-4">Daftar Mahasiswa</h4>
    <p class="text-muted">Edit status kehadiran untuk setiap mahasiswa</p>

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
          <?php if ($detail_list->num_rows > 0): ?>
            <?php while ($detail = $detail_list->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($detail['nama_mhs']); ?></td>
                <td><?php echo htmlspecialchars($detail['nim']); ?></td>
                <td>
                  <select class="form-select" name="status[<?php echo $detail['nim']; ?>]" style="width: auto;">
                    <option value="hadir" <?php echo ($current_statuses[$detail['nim']] == 'hadir') ? 'selected' : ''; ?>>Hadir</option>
                    <option value="izin" <?php echo ($current_statuses[$detail['nim']] == 'izin') ? 'selected' : ''; ?>>Izin</option>
                    <option value="sakit" <?php echo ($current_statuses[$detail['nim']] == 'sakit') ? 'selected' : ''; ?>>Sakit</option>
                    <option value="alpha" <?php echo ($current_statuses[$detail['nim']] == 'alpha') ? 'selected' : ''; ?>>Alpha</option>
                  </select>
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

    <div class="d-flex justify-content-end mt-4">
      <a href="?menu=kehadiran" class="btn btn-secondary me-2"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
      <button type="submit" class="btn btn-modern"><i class="fas fa-save me-2"></i>Update Kehadiran</button>
    </div>
  </form>
</div>

<!-- Modal Success -->
<div id="successModal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-3">
      <img src="../../animation/success.png" class="mx-auto mt-3" style="width:120px;">
      <h5 class="mt-3 text-success" id="successMessage">Data berhasil diperbarui!</h5>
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


