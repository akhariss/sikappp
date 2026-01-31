<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mitra') {
    header('Location: ../../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

$message = '';
$success_message = '';

// Fetch current mitra data
$query = "SELECT nama_mitra, bidang, alamat, pemilik, pj, kontak_pj FROM mitra WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<div class='alert alert-warning'>Data profil tidak ditemukan.</div>";
    exit();
}

$profile = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_mitra = htmlspecialchars(trim($_POST['nama_mitra']));
    $bidang = htmlspecialchars(trim($_POST['bidang']));
    $alamat = htmlspecialchars(trim($_POST['alamat']));
    $pemilik = htmlspecialchars(trim($_POST['pemilik']));
    $pj = htmlspecialchars(trim($_POST['pj']));
    $kontak_pj = htmlspecialchars(trim($_POST['kontak_pj']));
    $password = trim($_POST['password']);

    if (empty($nama_mitra) || empty($bidang) || empty($alamat) || empty($pemilik) || empty($pj) || empty($kontak_pj)) {
        $message = 'Semua field harus diisi.';
    }

    if (empty($message)) {
        // Update mitra table
        $stmt_update = $conn->prepare("UPDATE mitra SET nama_mitra = ?, bidang = ?, alamat = ?, pemilik = ?, pj = ?, kontak_pj = ? WHERE user_id = ?");
        $stmt_update->bind_param("ssssssi", $nama_mitra, $bidang, $alamat, $pemilik, $pj, $kontak_pj, $user_id);
        if ($stmt_update->execute()) {
            // Update users table password if provided
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt_user = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt_user->bind_param("si", $password_hash, $user_id);
                $stmt_user->execute();
                $stmt_user->close();
            }

            $success_message = 'Data berhasil diperbarui.';
            // Refresh profile data
            $profile['nama_mitra'] = $nama_mitra;
            $profile['bidang'] = $bidang;
            $profile['alamat'] = $alamat;
            $profile['pemilik'] = $pemilik;
            $profile['pj'] = $pj;
            $profile['kontak_pj'] = $kontak_pj;
        } else {
            $message = 'Gagal memperbarui data mitra.';
        }
        $stmt_update->close();
    }
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Profil Mitra</h2>
      <p class="text-muted mb-0 text-truncate">Formulir edit profil mitra</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <a href="?menu=profile" class="btn btn-secondary w-100">
        <i class="fas fa-arrow-left me-2"></i>Kembali
      </a>
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-edit"></i>Edit Profil Mitra <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Formulir edit profil mitra</p>
    </div>
    <div class="mb-3">
      <a href="?menu=profile" class="btn btn-secondary w-100">
        <i class="fas fa-arrow-left me-1"></i>Kembali
      </a>
    </div>
  </div>

  <!-- Form -->
  <div class="card shadow-sm rounded-3 p-3 p-md-4 mb-4 bg-light">
    <?php if ($message): ?>
      <div class="alert alert-danger"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate id="profileForm">
      <div class="mb-3">
        <label for="nama_mitra" class="form-label">Nama Mitra</label>
        <input type="text" class="form-control" id="nama_mitra" name="nama_mitra" value="<?php echo htmlspecialchars($profile['nama_mitra']); ?>" required>
        <div class="invalid-feedback">Nama Mitra wajib diisi.</div>
      </div>
      <div class="mb-3">
        <label for="bidang" class="form-label">Bidang</label>
        <input type="text" class="form-control" id="bidang" name="bidang" value="<?php echo htmlspecialchars($profile['bidang']); ?>" required>
        <div class="invalid-feedback">Bidang wajib diisi.</div>
      </div>
      <div class="mb-3">
        <label for="alamat" class="form-label">Alamat</label>
        <textarea class="form-control" id="alamat" name="alamat" rows="3" required><?php echo htmlspecialchars($profile['alamat']); ?></textarea>
        <div class="invalid-feedback">Alamat wajib diisi.</div>
      </div>
      <div class="mb-3">
        <label for="pemilik" class="form-label">Pemilik</label>
        <input type="text" class="form-control" id="pemilik" name="pemilik" value="<?php echo htmlspecialchars($profile['pemilik']); ?>" required>
        <div class="invalid-feedback">Pemilik wajib diisi.</div>
      </div>
      <div class="mb-3">
        <label for="pj" class="form-label">PJ Mitra</label>
        <input type="text" class="form-control" id="pj" name="pj" value="<?php echo htmlspecialchars($profile['pj']); ?>" required>
        <div class="invalid-feedback">PJ Mitra wajib diisi.</div>
      </div>
      <div class="mb-3">
        <label for="kontak_pj" class="form-label">Kontak PJ</label>
        <input type="text" class="form-control" id="kontak_pj" name="kontak_pj" value="<?php echo htmlspecialchars($profile['kontak_pj']); ?>" required>
        <div class="invalid-feedback">Kontak PJ wajib diisi.</div>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Password Baru (kosongkan jika tidak diubah)</label>
        <input type="password" class="form-control" id="password" name="password">
      </div>
      <!-- Submit Button -->
      <div class="d-flex justify-content-end mt-4 gap-2">
        <a href="?menu=profile" class="btn btn-secondary">
          <i class="fas fa-times me-2"></i>Batal
        </a>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-save me-2"></i>Simpan
        </button>
      </div>
    </form>
  </div>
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
// Bootstrap form validation
(() => {
  'use strict'
  const forms = document.querySelectorAll('.needs-validation')
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
      }
      form.classList.add('was-validated')
    }, false)
  })
})()

<?php if ($success_message): ?>
document.addEventListener('DOMContentLoaded', function() {
  showModal('success', '<?php echo addslashes($success_message); ?>', 'Halaman akan dimuat ulang dalam 2 detik...', true, '?menu=profile');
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
