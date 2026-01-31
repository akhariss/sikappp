<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$edit_data = null;

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location:index.php?menu=mitra');
    exit();
}

$mitra_id = (int)$_GET['id'];

$conn = getDBConnection();
$query = "SELECT m.id, m.id_mitra, m.nama_mitra, m.pj, m.kontak_pj, m.bidang, m.alamat, m.email, u.id as user_id, u.username
          FROM mitra m
          JOIN users u ON m.user_id = u.id
          WHERE m.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $mitra_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $edit_data = $result->fetch_assoc();
} else {
    header('Location:index.php?menu=mitra');
    exit();
}

$stmt->close();
// Do not close connection here to avoid issues with static connection
// $conn->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_mitra = trim($_POST['id_mitra']);
    $nama_mitra = trim($_POST['nama_mitra']);
    $pj = trim($_POST['pj']);
    $kontak_pj = trim($_POST['kontak_pj']);
    $bidang = trim($_POST['bidang']);
    $alamat = trim($_POST['alamat']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($id_mitra) || empty($nama_mitra) || empty($pj) || empty($username)) {
        $message = 'ID Mitra, Nama mitra, PJ, dan Username wajib diisi.';
    } else {
        $conn = getDBConnection();

        // Check if username already exists (excluding current user) or id_mitra exists (excluding current mitra)
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ? UNION SELECT id FROM mitra WHERE id_mitra = ? AND id != ?");
        $stmt_check->bind_param("sisi", $username, $edit_data['user_id'], $id_mitra, $mitra_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows > 0) {
            $message = 'Username atau ID Mitra sudah ada.';
        } else {
            // Update mitra table
            $stmt_mitra = $conn->prepare("UPDATE mitra SET id_mitra = ?, nama_mitra = ?, pj = ?, kontak_pj = ?, bidang = ?, alamat = ?, email = ? WHERE id = ?");
            $stmt_mitra->bind_param("sssssssi", $id_mitra, $nama_mitra, $pj, $kontak_pj, $bidang, $alamat, $email, $mitra_id);
            if ($stmt_mitra->execute()) {
                // Update users table
                if (!empty($password)) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt_user = $conn->prepare("UPDATE users SET username = ?, password_hash = ? WHERE id = ?");
                    $stmt_user->bind_param("ssi", $username, $password_hash, $edit_data['user_id']);
                } else {
                    $stmt_user = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
                    $stmt_user->bind_param("si", $username, $edit_data['user_id']);
                }
                if ($stmt_user->execute()) {
                    header('Location:index.php?menu=mitra');
                    exit();
                } else {
                    $message = 'Gagal memperbarui user.';
                }
                $stmt_user->close();
            } else {
                $message = 'Gagal memperbarui mitra.';
            }
            $stmt_mitra->close();
        }
        $stmt_check->close();
        // Do not close connection here to avoid "mysqli object is already closed" error
        // $conn->close();
    }
}
?>

<div class="py-4">
  <!-- Header -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-building me-2"></i>Edit Mitra</h2>
      <p class="text-muted mb-0 text-truncate">Edit data mitra/partner KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
      <a href="index.php?menu=mitra" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Kembali
      </a>
    </div>
  </div>

  <?php if ($message): ?>
    <div class="alert alert-info"><?php echo $message; ?></div>
  <?php endif; ?>

  <!-- Form -->
  <div class="card-modern p-4 shadow-sm rounded-3 bg-white">
    <form method="POST" class="needs-validation" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label for="id_mitra" class="form-label fw-semibold">ID Mitra</label>
          <input type="text" class="form-control" id="id_mitra" name="id_mitra" value="<?php echo htmlspecialchars($edit_data['id_mitra']); ?>" required>
          <div class="invalid-feedback">ID Mitra wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="nama_mitra" class="form-label fw-semibold">Nama Mitra</label>
          <input type="text" class="form-control" id="nama_mitra" name="nama_mitra" value="<?php echo htmlspecialchars($edit_data['nama_mitra']); ?>" required>
          <div class="invalid-feedback">Nama mitra wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="pj" class="form-label fw-semibold">Penanggung Jawab (PJ)</label>
          <input type="text" class="form-control" id="pj" name="pj" value="<?php echo htmlspecialchars($edit_data['pj']); ?>" required>
          <div class="invalid-feedback">Penanggung jawab wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="kontak_pj" class="form-label fw-semibold">Kontak PJ</label>
          <input type="text" class="form-control" id="kontak_pj" name="kontak_pj" value="<?php echo htmlspecialchars($edit_data['kontak_pj']); ?>">
        </div>
        <div class="col-md-6">
          <label for="bidang" class="form-label fw-semibold">Bidang</label>
          <input type="text" class="form-control" id="bidang" name="bidang" value="<?php echo htmlspecialchars($edit_data['bidang']); ?>">
        </div>
        <div class="col-md-6">
          <label for="email" class="form-label fw-semibold">Email</label>
          <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($edit_data['email']); ?>">
        </div>
        <div class="col-md-12">
          <label for="alamat" class="form-label fw-semibold">Alamat</label>
          <textarea class="form-control" id="alamat" name="alamat" rows="3"><?php echo htmlspecialchars($edit_data['alamat']); ?></textarea>
        </div>
      </div>

      <!-- Collapsible Informasi Pribadi -->
      <div class="accordion mt-3" id="informasiPribadiAccordion">
        <div class="accordion-item border-0 shadow-sm">
          <h2 class="accordion-header" id="headingInformasiPribadi">
            <button class="accordion-button collapsed bg-light fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseInformasiPribadi" aria-expanded="false" aria-controls="collapseInformasiPribadi">
              <i class="fas fa-lock me-2 text-warning"></i>Informasi Akun (Username & Password)
            </button>
          </h2>
          <div id="collapseInformasiPribadi" class="accordion-collapse collapse" aria-labelledby="headingInformasiPribadi" data-bs-parent="#informasiPribadiAccordion">
            <div class="accordion-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="username" class="form-label fw-semibold">Username</label>
                  <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($edit_data['username']); ?>" required>
                  <div class="invalid-feedback">Username wajib diisi.</div>
                </div>
                <div class="col-md-6">
                  <label for="password" class="form-label fw-semibold">Password Baru (kosongkan jika tidak diubah)</label>
                  <div class="input-group">
                    <input type="password" class="form-control" id="password" name="password">
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                      <i class="fas fa-eye"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-modern">
          <i class="fas fa-save me-2"></i>Simpan
        </button>
        <a href="index.php?menu=mitra" class="btn btn-secondary">Batal</a>
      </div>
    </form>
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

// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
  const passwordInput = document.getElementById('password');
  const icon = this.querySelector('i');
  if (passwordInput.type === 'password') {
    passwordInput.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    passwordInput.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
});
</script>
