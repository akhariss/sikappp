<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

// Get ID from URL parameter
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Mock data for editing (in real app, this would come from database)
$kp_data = [
  1 => [
    'id' => 1,
    'nim' => '123456789',
    'nama_mhs' => 'Andi Wijaya',
    'jurusan' => 'Teknik Informatika',
    'ipk' => 3.75,
    'file_khs' => 'khs_andi.pdf',
    'file_krs' => 'krs_andi.pdf',
    'persetujuan_mitra' => 'Ya',
    'pj' => 'Budi Santoso',
    'alamat' => 'Jl. Sudirman No. 123, Jakarta',
    'judul_kp' => 'Sistem Informasi Akademik',
    'kontak_mhs' => '08123456789',
    'kontak_pj' => '08198765432',
    'status' => 'Disetujui'
  ],
  2 => [
    'id' => 2,
    'nim' => '987654321',
    'nama_mhs' => 'Sari Dewi',
    'jurusan' => 'Sistem Informasi',
    'ipk' => 3.60,
    'file_khs' => 'khs_sari.pdf',
    'file_krs' => 'krs_sari.pdf',
    'persetujuan_mitra' => 'Ya',
    'pj' => 'Agus Wijaya',
    'alamat' => 'Jl. Thamrin No. 456, Jakarta',
    'judul_kp' => 'Aplikasi E-Commerce',
    'kontak_mhs' => '08234567890',
    'kontak_pj' => '08234567891',
    'status' => 'Proses'
  ]
];

$current_kp = isset($kp_data[$id]) ? $kp_data[$id] : null;

if (!$current_kp) {
  header('Location: index.php?menu=kp');
  exit();
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Pendaftaran KP</h2>
      <p class="text-muted mb-0 text-truncate">Edit data pendaftaran kerja praktik - <?php echo htmlspecialchars($current_kp['nama_mhs']); ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <a href="index.php?menu=kp" class="btn btn-secondary w-100">
        <i class="fas fa-arrow-left me-2"></i>Kembali
      </a>
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-edit"></i>Edit KP <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Edit data - <?php echo htmlspecialchars($current_kp['nama_mhs']); ?></p>
    </div>
    <div class="mb-3">
      <a href="index.php?menu=kp" class="btn btn-secondary w-100">
        <i class="fas fa-arrow-left me-1"></i>Kembali
      </a>
    </div>
  </div>

  <!-- Form -->
  <div class="card shadow-sm rounded-3 p-3 p-md-4 mb-4 bg-light">
    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
      <input type="hidden" name="id" value="<?php echo $current_kp['id']; ?>">

      <div class="row g-3">
        <!-- Read-only fields -->
        <div class="col-md-6">
          <label class="form-label fw-bold">NIM</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-id-card"></i></span>
            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($current_kp['nim']); ?>" readonly>
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-bold">Nama Mahasiswa</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-user"></i></span>
            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($current_kp['nama_mhs']); ?>" readonly>
          </div>
        </div>

        <!-- Editable fields -->
        <div class="col-md-6">
          <label for="ipk" class="form-label fw-bold">IPK <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-chart-line"></i></span>
            <input type="number" class="form-control" id="ipk" name="ipk" step="0.01" min="0" max="4" value="<?php echo $current_kp['ipk']; ?>" required>
            <div class="invalid-feedback">IPK wajib diisi (0-4).</div>
          </div>
        </div>

        <div class="col-md-6">
          <label for="jurusan" class="form-label fw-bold">Jurusan</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-graduation-cap"></i></span>
            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($current_kp['jurusan']); ?>" readonly>
          </div>
        </div>

        <!-- File KHS -->
        <div class="col-md-6">
          <label for="file_khs" class="form-label fw-bold">File KHS Baru (Opsional)</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-file-pdf"></i></span>
            <input type="file" class="form-control" id="file_khs" name="file_khs" accept=".pdf">
          </div>
          <small class="text-muted">File saat ini: <?php echo htmlspecialchars($current_kp['file_khs']); ?></small>
        </div>

        <!-- File KRS -->
        <div class="col-md-6">
          <label for="file_krs" class="form-label fw-bold">File KRS Baru (Opsional)</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-file-pdf"></i></span>
            <input type="file" class="form-control" id="file_krs" name="file_krs" accept=".pdf">
          </div>
          <small class="text-muted">File saat ini: <?php echo htmlspecialchars($current_kp['file_krs']); ?></small>
        </div>

        <!-- Persetujuan Mitra -->
        <div class="col-md-6">
          <label for="persetujuan_mitra" class="form-label fw-bold">Persetujuan Mitra <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-handshake"></i></span>
            <select class="form-select" id="persetujuan_mitra" name="persetujuan_mitra" required>
              <option value="Ya" <?php echo $current_kp['persetujuan_mitra'] === 'Ya' ? 'selected' : ''; ?>>Ya</option>
              <option value="Tidak" <?php echo $current_kp['persetujuan_mitra'] === 'Tidak' ? 'selected' : ''; ?>>Tidak</option>
            </select>
            <div class="invalid-feedback">Persetujuan mitra wajib dipilih.</div>
          </div>
        </div>

        <!-- PJ (Penanggung Jawab) -->
        <div class="col-md-6">
          <label for="pj" class="form-label fw-bold">Penanggung Jawab <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-user-tie"></i></span>
            <input type="text" class="form-control" id="pj" name="pj" value="<?php echo htmlspecialchars($current_kp['pj']); ?>" required>
            <div class="invalid-feedback">Penanggung jawab wajib diisi.</div>
          </div>
        </div>

        <!-- Alamat -->
        <div class="col-12">
          <label for="alamat" class="form-label fw-bold">Alamat <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
            <textarea class="form-control" id="alamat" name="alamat" rows="2" required><?php echo htmlspecialchars($current_kp['alamat']); ?></textarea>
            <div class="invalid-feedback">Alamat wajib diisi.</div>
          </div>
        </div>

        <!-- Judul KP -->
        <div class="col-12">
          <label for="judul_kp" class="form-label fw-bold">Judul KP <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-book"></i></span>
            <input type="text" class="form-control" id="judul_kp" name="judul_kp" value="<?php echo htmlspecialchars($current_kp['judul_kp']); ?>" required>
            <div class="invalid-feedback">Judul KP wajib diisi.</div>
          </div>
        </div>

        <!-- Kontak Mahasiswa -->
        <div class="col-md-6">
          <label for="kontak_mhs" class="form-label fw-bold">Kontak Mahasiswa <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-phone"></i></span>
            <input type="tel" class="form-control" id="kontak_mhs" name="kontak_mhs" value="<?php echo htmlspecialchars($current_kp['kontak_mhs']); ?>" required>
            <div class="invalid-feedback">Kontak mahasiswa wajib diisi.</div>
          </div>
        </div>

        <!-- Kontak PJ -->
        <div class="col-md-6">
          <label for="kontak_pj" class="form-label fw-bold">Kontak PJ <span class="text-danger">*</span></label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-phone"></i></span>
            <input type="tel" class="form-control" id="kontak_pj" name="kontak_pj" value="<?php echo htmlspecialchars($current_kp['kontak_pj']); ?>" required>
            <div class="invalid-feedback">Kontak PJ wajib diisi.</div>
          </div>
        </div>
      </div>

      <!-- Submit Button -->
      <div class="d-flex justify-content-end mt-4 gap-2">
        <a href="index.php?menu=kp" class="btn btn-secondary">
          <i class="fas fa-times me-2"></i>Batal
        </a>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-save me-2"></i>Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Form validation
(function () {
  'use strict'
  var forms = document.querySelectorAll('.needs-validation')
  Array.prototype.slice.call(forms)
    .forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
          event.preventDefault()
          event.stopPropagation()
        } else {
          event.preventDefault()
          alert('Data KP berhasil diperbarui!');
          window.location.href = 'index.php?menu=kp';
        }
        form.classList.add('was-validated')
      }, false)
    })
})()

// File validation
document.getElementById('file_khs').addEventListener('change', function() {
  validateFile(this, 'File KHS');
});

document.getElementById('file_krs').addEventListener('change', function() {
  validateFile(this, 'File KRS');
});

function validateFile(input, fileName) {
  const file = input.files[0];
  if (file) {
    const allowedTypes = ['application/pdf'];
    const maxSize = 5 * 1024 * 1024; // 5MB

    if (!allowedTypes.includes(file.type)) {
      alert(fileName + ' harus berformat PDF');
      input.value = '';
      return;
    }

    if (file.size > maxSize) {
      alert(fileName + ' maksimal 5MB');
      input.value = '';
      return;
    }
  }
}
</script>
