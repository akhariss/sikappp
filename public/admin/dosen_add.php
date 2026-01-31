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

if (isset($_SESSION['dosen_message'])) {
    $message = $_SESSION['dosen_message'];
    if ($message === 'Data dosen tersimpan.') {
        $success_message = $message;
    }
    unset($_SESSION['dosen_message']);
}

// Fetch admin's jurusan and fakultas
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
    $password = trim($_POST['password']);
    $nama_dosen = trim($_POST['nama_dosen']);
    $nip = trim($_POST['nip']);
    $kontak = trim($_POST['kontak']);
    $jurusan = trim($_POST['jurusan']);
    $fakultas = trim($_POST['fakultas']);

    if (empty($username) || empty($password) || empty($nama_dosen) || empty($nip)) {
        $_SESSION['dosen_message'] = 'Semua field wajib diisi.';
        header('Location: index.php?menu=add_dosen');
        exit();
    } else {
        $conn = getDBConnection();

        // Check if username or nip already exists
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ? UNION SELECT id FROM dosen WHERE nip = ?");
        $stmt_check->bind_param("ss", $username, $nip);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows > 0) {
            $_SESSION['dosen_message'] = 'Username atau NIP sudah ada.';
            header('Location: index.php?menu=add_dosen');
            exit();
        } else {
            // Insert into users
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt_user = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'dosen')");
            $stmt_user->bind_param("ss", $username, $password_hash);
            if ($stmt_user->execute()) {
                $user_id = $conn->insert_id;

                // Insert into dosen
                $stmt_dosen = $conn->prepare("INSERT INTO dosen (user_id, nama_dosen, nip, kontak_dosen, jurusan, fakultas) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt_dosen->bind_param("isssss", $user_id, $nama_dosen, $nip, $kontak, $jurusan, $fakultas);
                if ($stmt_dosen->execute()) {
                    $_SESSION['dosen_message'] = 'Data dosen tersimpan.';
                    header('Location: index.php?menu=add_dosen');
                    exit();
                } else {
                    $_SESSION['dosen_message'] = 'Gagal menambahkan dosen.';
                    header('Location: index.php?menu=add_dosen');
                    exit();
                }
                $stmt_dosen->close();
            } else {
                $_SESSION['dosen_message'] = 'Gagal menambahkan user.';
                header('Location: index.php?menu=add_dosen');
                exit();
            }
            $stmt_user->close();
        }
        $stmt_check->close();
        $conn->close();
    }
}
?>

<div class="py-4">
  <!-- Header -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-user-plus me-2"></i>Tambah Dosen</h2>
      <p class="text-muted mb-0 text-truncate">Tambahkan data <br> dosen pembimbing KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
      <a href="index.php?menu=dosen" class="btn btn-outline-secondary">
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
          <label for="nama_dosen" class="form-label fw-semibold">Nama Dosen</label>
          <input type="text" class="form-control" id="nama_dosen" name="nama_dosen" required>
          <div class="invalid-feedback">Nama dosen wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="nip" class="form-label fw-semibold">NIP</label>
          <input type="text" class="form-control" id="nip" name="nip" required>
          <div class="invalid-feedback">NIP wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="kontak" class="form-label fw-semibold">Kontak</label>
          <input type="text" class="form-control" id="kontak" name="kontak">
        </div>
        <div class="col-md-6">
          <label for="jurusan" class="form-label fw-semibold">Jurusan</label>
          <select class="form-control" id="jurusan" name="jurusan" required>
            <option value="">Pilih Jurusan</option>
            <option value="Pendidikan Agama Islam (PAI)" <?php if (($admin_data['jurusan'] ?? '') === 'Pendidikan Agama Islam (PAI)') echo 'selected'; ?>>Pendidikan Agama Islam (PAI)</option>
            <option value="Pendidikan Bahasa Arab (PBA)" <?php if (($admin_data['jurusan'] ?? '') === 'Pendidikan Bahasa Arab (PBA)') echo 'selected'; ?>>Pendidikan Bahasa Arab (PBA)</option>
            <option value="Pendidikan Guru Madrasah Ibtidaiyah (PGMI)" <?php if (($admin_data['jurusan'] ?? '') === 'Pendidikan Guru Madrasah Ibtidaiyah (PGMI)') echo 'selected'; ?>>Pendidikan Guru Madrasah Ibtidaiyah (PGMI)</option>
            <option value="Pendidikan Islam Anak Usia Dini (PIAUD)" <?php if (($admin_data['jurusan'] ?? '') === 'Pendidikan Islam Anak Usia Dini (PIAUD)') echo 'selected'; ?>>Pendidikan Islam Anak Usia Dini (PIAUD)</option>
            <option value="Manajemen Pendidikan Islam (MPI)" <?php if (($admin_data['jurusan'] ?? '') === 'Manajemen Pendidikan Islam (MPI)') echo 'selected'; ?>>Manajemen Pendidikan Islam (MPI)</option>
            <option value="Tadris Bahasa Indonesia" <?php if (($admin_data['jurusan'] ?? '') === 'Tadris Bahasa Indonesia') echo 'selected'; ?>>Tadris Bahasa Indonesia</option>
            <option value="Tadris Bahasa Inggris" <?php if (($admin_data['jurusan'] ?? '') === 'Tadris Bahasa Inggris') echo 'selected'; ?>>Tadris Bahasa Inggris</option>
            <option value="Tadris Ilmu Pengetahuan Sosial (IPS)" <?php if (($admin_data['jurusan'] ?? '') === 'Tadris Ilmu Pengetahuan Sosial (IPS)') echo 'selected'; ?>>Tadris Ilmu Pengetahuan Sosial (IPS)</option>
            <option value="Tadris Matematika" <?php if (($admin_data['jurusan'] ?? '') === 'Tadris Matematika') echo 'selected'; ?>>Tadris Matematika</option>
            <option value="Matematika" <?php if (($admin_data['jurusan'] ?? '') === 'Matematika') echo 'selected'; ?>>Matematika</option>
            <option value="Tadris Biologi" <?php if (($admin_data['jurusan'] ?? '') === 'Tadris Biologi') echo 'selected'; ?>>Tadris Biologi</option>
            <option value="Tadris Kimia" <?php if (($admin_data['jurusan'] ?? '') === 'Tadris Kimia') echo 'selected'; ?>>Tadris Kimia</option>
            <option value="Informatika" selected>Informatika</option>
            <option value="PJJ Pendidikan Agama Islam (PAI)" <?php if (($admin_data['jurusan'] ?? '') === 'PJJ Pendidikan Agama Islam (PAI)') echo 'selected'; ?>>PJJ Pendidikan Agama Islam (PAI)</option>
            <option value="PJJ Pendidikan Bahasa Arab (PBA)" <?php if (($admin_data['jurusan'] ?? '') === 'PJJ Pendidikan Bahasa Arab (PBA)') echo 'selected'; ?>>PJJ Pendidikan Bahasa Arab (PBA)</option>
            <option value="PJJ Pendidikan Guru Madrasah Ibtidaiyah (PGMI)" <?php if (($admin_data['jurusan'] ?? '') === 'PJJ Pendidikan Guru Madrasah Ibtidaiyah (PGMI)') echo 'selected'; ?>>PJJ Pendidikan Guru Madrasah Ibtidaiyah (PGMI)</option>
          </select>
        </div>
        <div class="col-md-6">
          <label for="fakultas" class="form-label fw-semibold">Fakultas</label>
          <select class="form-control" id="fakultas" name="fakultas" required>
            <option value="">Pilih Fakultas</option>
            <option value="FITK" selected>FITK</option>
          </select>
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-modern">
          <i class="fas fa-save me-2"></i>Simpan
        </button>
        <a href="index.php?menu=dosen" class="btn btn-secondary">Batal</a>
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

// Auto redirect after success
<?php if ($success_message): ?>
setTimeout(function() {
  window.location.href = 'index.php?menu=dosen';
}, 2000);

function redirectNow() {
  window.location.href = 'index.php?menu=dosen';
}
<?php endif; ?>
</script>
