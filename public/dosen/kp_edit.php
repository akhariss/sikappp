<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

// Sample data for editing
$kp_data = [
    'id' => 1,
    'nim' => '123456789',
    'nama_mhs' => 'Andi Wijaya',
    'nama_mitra' => 'PT. Teknologi Indonesia',
    'bidang' => 'Teknik Informatika',
    'pj' => 'Budi Santoso',
    'alamat' => 'Jl. Sudirman No. 123, Jakarta'
];
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit KP</h2>
  <p class="text-muted mb-4">Form edit data Kerja Praktik mahasiswa</p>

  <form id="kpEditForm">
    <div class="mb-3">
      <label for="nim" class="form-label">NIM</label>
      <input type="text" class="form-control" id="nim" name="nim" value="<?php echo htmlspecialchars($kp_data['nim']); ?>" required>
    </div>
    <div class="mb-3">
      <label for="nama_mhs" class="form-label">Nama Mahasiswa</label>
      <input type="text" class="form-control" id="nama_mhs" name="nama_mhs" value="<?php echo htmlspecialchars($kp_data['nama_mhs']); ?>" required>
    </div>
    <div class="mb-3">
      <label for="nama_mitra" class="form-label">Nama Mitra</label>
      <input type="text" class="form-control" id="nama_mitra" name="nama_mitra" value="<?php echo htmlspecialchars($kp_data['nama_mitra']); ?>" required>
    </div>
    <div class="mb-3">
      <label for="bidang" class="form-label">Bidang</label>
      <input type="text" class="form-control" id="bidang" name="bidang" value="<?php echo htmlspecialchars($kp_data['bidang']); ?>" required>
    </div>
    <div class="mb-3">
      <label for="pj" class="form-label">PJ</label>
      <input type="text" class="form-control" id="pj" name="pj" value="<?php echo htmlspecialchars($kp_data['pj']); ?>" required>
    </div>
    <div class="mb-3">
      <label for="alamat" class="form-label">Alamat</label>
      <textarea class="form-control" id="alamat" name="alamat" rows="3" required><?php echo htmlspecialchars($kp_data['alamat']); ?></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Update</button>
    <a href="index.php?menu=kp" class="btn btn-secondary ms-2">Kembali</a>
  </form>
</div>

<script>
document.getElementById('kpEditForm').addEventListener('submit', function(e) {
  e.preventDefault();
  alert('Data KP berhasil diupdate (simulasi).');
  window.location.href = 'index.php?menu=kp';
});
</script>
