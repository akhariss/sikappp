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
$success_message = '';

if (isset($_SESSION['mitra_message'])) {
    $message = $_SESSION['mitra_message'];
    if ($message === 'Data mitra tersimpan.') {
        $success_message = $message;
    }
    unset($_SESSION['mitra_message']);
}

// Fetch admin's jurusan and fakultas (if needed, but mitra doesn't have jurusan/fakultas)
$admin_data = null;
$conn = getDBConnection();
$query_admin = "SELECT jurusan, fakultas FROM admin WHERE user_id = ?";
$stmt_admin = $conn->prepare($query_admin);
$stmt_admin->bind_param("i", $_SESSION['user_id']);
$stmt_admin->execute();
$result_admin = $stmt_admin->get_result();
if ($result_admin->num_rows > 0) {
    $admin_data = $result_admin->fetch_assoc();
}
$stmt_admin->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $id_mitra = trim($_POST['id_mitra']);
    $nama_mitra = trim($_POST['nama_mitra']);
    $bidang = trim($_POST['bidang']);
    $alamat = trim($_POST['alamat']);
    $pemilik = trim($_POST['pemilik']);
    $pj = trim($_POST['pj']);
    $kontak_pj = trim($_POST['kontak_pj']);
    $email = trim($_POST['email']);

    // File persetujuan removed as per requirements

    // Validation
    if (empty($username) || empty($password) || empty($id_mitra) || empty($nama_mitra)) {
        $_SESSION['mitra_message'] = 'Username, password, ID Mitra, dan nama mitra wajib diisi.';
        header('Location: index.php?menu=add_mitra');
        exit();
    } else {
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $_SESSION['mitra_message'] = 'Username sudah digunakan.';
            header('Location: index.php?menu=add_mitra');
            exit();
        } else {
            // Check if id_mitra exists
            $stmt = $conn->prepare("SELECT id FROM mitra WHERE id_mitra = ?");
            $stmt->bind_param("s", $id_mitra);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $_SESSION['mitra_message'] = 'ID Mitra sudah terdaftar.';
                header('Location: index.php?menu=add_mitra');
                exit();
            } else {
                // Insert user
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'mitra';
                $stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $password_hash, $role);
                if ($stmt->execute()) {
                    $user_id = $conn->insert_id;
                    // Insert mitra
                    $stmt = $conn->prepare("INSERT INTO mitra (user_id, id_mitra, nama_mitra, bidang, alamat, pemilik, pj, kontak_pj, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("issssssss", $user_id, $id_mitra, $nama_mitra, $bidang, $alamat, $pemilik, $pj, $kontak_pj, $email);
                    if ($stmt->execute()) {
                        $_SESSION['mitra_message'] = 'Data mitra tersimpan.';
                        header('Location: index.php?menu=add_mitra');
                        exit();
                    } else {
                        error_log("Error inserting mitra: " . $stmt->error);
                        $message = 'Gagal menambahkan mitra.';
                    }
                } else {
                    $message = 'Gagal menambahkan user.';
                }
            }
        }
        $stmt->close();
    }
}
$conn->close();
?>

<div class="py-4">
  <!-- Header -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-building me-2"></i>Tambah Mitra</h2>
      <p class="text-muted mb-0 text-truncate">Tambahkan data mitra/partner KP</p>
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
    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label for="username" class="form-label fw-semibold">Username</label>
          <input type="text" class="form-control" id="username" name="username" required>
          <div class="invalid-feedback">Username wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="password" class="form-label fw-semibold">Password</label>
          <div class="input-group">
            <input type="password" class="form-control" id="password" name="password" required>
            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
              <i class="fas fa-eye"></i>
            </button>
          </div>
          <div class="invalid-feedback">Password wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="id_mitra" class="form-label fw-semibold">ID Mitra</label>
          <input type="text" class="form-control" id="id_mitra" name="id_mitra" required>
          <div class="invalid-feedback">ID Mitra wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="nama_mitra" class="form-label fw-semibold">Nama Mitra</label>
          <input type="text" class="form-control" id="nama_mitra" name="nama_mitra" required>
          <div class="invalid-feedback">Nama mitra wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="bidang" class="form-label fw-semibold">Bidang</label>
          <input type="text" class="form-control" id="bidang" name="bidang">
        </div>
        <div class="col-md-6">
          <label for="alamat" class="form-label fw-semibold">Alamat</label>
          <input type="text" class="form-control" id="alamat" name="alamat">
        </div>
        <div class="col-md-6">
          <label for="pemilik" class="form-label fw-semibold">Pemilik</label>
          <input type="text" class="form-control" id="pemilik" name="pemilik">
        </div>
        <div class="col-md-6">
          <label for="pj" class="form-label fw-semibold">Penanggung Jawab (PJ)</label>
          <input type="text" class="form-control" id="pj" name="pj">
        </div>
        <div class="col-md-6">
          <label for="kontak_pj" class="form-label fw-semibold">Kontak PJ</label>
          <input type="text" class="form-control" id="kontak_pj" name="kontak_pj">
        </div>
        <div class="col-md-6">
          <label for="email" class="form-label fw-semibold">Email</label>
          <input type="email" class="form-control" id="email" name="email">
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

<?php if ($success_message): ?>
<div id="successModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-body text-center">
        <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
        <h5 class="mt-3"><?php echo $success_message; ?></h5>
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

// Auto redirect after 2 seconds for success
<?php if ($success_message): ?>
setTimeout(function() {
  window.location.href = 'index.php?menu=mitra';
}, 2000);

function redirectNow() {
  window.location.href = 'index.php?menu=mitra';
}
<?php endif; ?>
</script>
