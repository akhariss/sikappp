<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-plus me-2"></i>Tambah KP</h2>
  <p class="text-muted mb-4">Form tambah data Kerja Praktik mahasiswa</p>

  <form id="kpAddForm">
    <div class="mb-3">
      <label for="nim" class="form-label">NIM</label>
      <input type="text" class="form-control" id="nim" name="nim" required>
    </div>
    <div class="mb-3">
      <label for="nama_mhs" class="form-label">Nama Mahasiswa</label>
      <input type="text" class="form-control" id="nama_mhs" name="nama_mhs" required>
    </div>
    <div class="mb-3">
      <label for="nama_mitra" class="form-label">Nama Mitra</label>
      <input type="text" class="form-control" id="nama_mitra" name="nama_mitra" required>
    </div>
    <div class="mb-3">
      <label for="bidang" class="form-label">Bidang</label>
      <input type="text" class="form-control" id="bidang" name="bidang" required>
    </div>
    <div class="mb-3">
      <label for="pj" class="form-label">PJ</label>
      <input type="text" class="form-control" id="pj" name="pj" required>
    </div>
    <div class="mb-3">
      <label for="alamat" class="form-label">Alamat</label>
      <textarea class="form-control" id="alamat" name="alamat" rows="3" required></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Submit</button>
  </form>
</div>

<script>
document.getElementById('kpAddForm').addEventListener('submit', function(e) {
  e.preventDefault();
  alert('Data KP berhasil ditambahkan (simulasi).');
  this.reset();
});
</script>
