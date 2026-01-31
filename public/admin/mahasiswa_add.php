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

if (isset($_SESSION['mahasiswa_message'])) {
    $message = $_SESSION['mahasiswa_message'];
    if ($message === 'Data mahasiswa tersimpan.') {
        $success_message = $message;
    }
    unset($_SESSION['mahasiswa_message']);
}

$conn = getDBConnection();

// Fetch admin's jurusan and fakultas
$admin_data = null;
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
    $username = trim(filter_var($_POST['username'], FILTER_SANITIZE_STRING));
    $password = $_POST['password'];
    $nim = trim(filter_var($_POST['nim'], FILTER_SANITIZE_STRING));
    $nama_mhs = trim(filter_var($_POST['nama_mhs'], FILTER_SANITIZE_STRING));
    $kontak_mhs = trim(filter_var($_POST['kontak_mhs'], FILTER_SANITIZE_STRING));
    $jurusan = trim(filter_var($_POST['jurusan'], FILTER_SANITIZE_STRING));
    $fakultas = trim(filter_var($_POST['fakultas'], FILTER_SANITIZE_STRING));
    $ipk = trim(filter_var($_POST['ipk'], FILTER_SANITIZE_STRING));

    // Convert comma to dot for database storage
    if (!empty($ipk)) {
        $ipk = str_replace(',', '.', $ipk);
        if (!is_numeric($ipk) || $ipk < 0 || $ipk > 4) {
            $_SESSION['mahasiswa_message'] = 'IPK harus berupa angka valid antara 0-4, contoh: 3,50';
            header('Location: index.php?menu=add_mahasiswa');
            exit();
        }
    }

    // Validation
    if (empty($username) || empty($password) || empty($nim) || empty($nama_mhs)) {
        $_SESSION['mahasiswa_message'] = 'Username, password, NIM, dan nama mahasiswa wajib diisi.';
        header('Location: index.php?menu=add_mahasiswa');
        exit();
    } else {
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $_SESSION['mahasiswa_message'] = 'Username sudah digunakan.';
            header('Location: index.php?menu=add_mahasiswa');
            exit();
        } else {
            // Check if NIM exists
            $stmt = $conn->prepare("SELECT id FROM mahasiswa WHERE nim = ?");
            $stmt->bind_param("s", $nim);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $_SESSION['mahasiswa_message'] = 'NIM sudah terdaftar.';
                header('Location: index.php?menu=add_mahasiswa');
                exit();
            } else {
                // Insert user
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'mahasiswa';
                $stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $password_hash, $role);
                if ($stmt->execute()) {
                    $user_id = $conn->insert_id;
                    // Insert mahasiswa
                    $stmt = $conn->prepare("INSERT INTO mahasiswa (user_id, nim, nama_mhs, kontak_mhs, jurusan, fakultas, ipk) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("issssss", $user_id, $nim, $nama_mhs, $kontak_mhs, $jurusan, $fakultas, $ipk);
                    if ($stmt->execute()) {
                        $mahasiswa_id = $conn->insert_id;

                        // Handle file uploads
                        $file_krs_name = '';
                        $file_khs_name = '';

                        $allowed_mime = ['application/pdf'];
                        $allowed_ext = ['pdf'];

                        $file_krs = $_FILES['file_krs'] ?? null;
                        $file_khs = $_FILES['file_khs'] ?? null;

                        if ($file_krs && $file_krs['error'] === UPLOAD_ERR_OK) {
                            $ext = strtolower(pathinfo($file_krs['name'], PATHINFO_EXTENSION));
                            $mime = mime_content_type($file_krs['tmp_name']);
                            if (in_array($mime, $allowed_mime) && in_array($ext, $allowed_ext)) {
                                $file_krs_name = $nim . '_KRS.pdf';
                                move_uploaded_file($file_krs['tmp_name'], '../upload/krs/' . $file_krs_name);
                            } else {
                                $_SESSION['mahasiswa_message'] = 'File KRS harus berupa file PDF.';
                                header('Location: index.php?menu=add_mahasiswa');
                                exit();
                            }
                        }

                        if ($file_khs && $file_khs['error'] === UPLOAD_ERR_OK) {
                            $ext = strtolower(pathinfo($file_khs['name'], PATHINFO_EXTENSION));
                            $mime = mime_content_type($file_khs['tmp_name']);
                            if (in_array($mime, $allowed_mime) && in_array($ext, $allowed_ext)) {
                                $file_khs_name = $nim . '_KHS.pdf';
                                move_uploaded_file($file_khs['tmp_name'], '../upload/khs/' . $file_khs_name);
                            } else {
                                $_SESSION['mahasiswa_message'] = 'File KHS harus berupa file PDF.';
                                header('Location: index.php?menu=add_mahasiswa');
                                exit();
                            }
                        }

                        // Update mahasiswa with file names
                        $stmt_update = $conn->prepare("UPDATE mahasiswa SET file_krs = ?, file_khs = ? WHERE id = ?");
                        $stmt_update->bind_param("ssi", $file_krs_name, $file_khs_name, $mahasiswa_id);
                        $stmt_update->execute();
                        $stmt_update->close();

                        $_SESSION['mahasiswa_message'] = 'Data mahasiswa tersimpan.';
                        header('Location: index.php?menu=add_mahasiswa');
                        exit();
                    } else {
                        $_SESSION['mahasiswa_message'] = 'Gagal menambahkan mahasiswa.';
                        header('Location: index.php?menu=add_mahasiswa');
                        exit();
                    }
                } else {
                    $_SESSION['mahasiswa_message'] = 'Gagal menambahkan user.';
                    header('Location: index.php?menu=add_mahasiswa');
                    exit();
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
      <h2 class="fw-bold text-primary"><i class="fas fa-user-plus me-2"></i>Tambah Mahasiswa</h2>
      <p class="text-muted mb-0 text-truncate">Tambahkan data mahasiswa KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
      <a href="index.php?menu=mahasiswa" class="btn btn-outline-secondary">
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
          <label for="nama_mhs" class="form-label fw-semibold">Nama Mahasiswa</label>
          <input type="text" class="form-control" id="nama_mhs" name="nama_mhs" required>
          <div class="invalid-feedback">Nama mahasiswa wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="nim" class="form-label fw-semibold">NIM</label>
          <input type="text" class="form-control" id="nim" name="nim" required>
          <div class="invalid-feedback">NIM wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="kontak_mhs" class="form-label fw-semibold">Kontak</label>
          <input type="text" class="form-control" id="kontak_mhs" name="kontak_mhs">
        </div>
        <div class="col-md-6">
          <label for="ipk" class="form-label fw-semibold">IPK <small class="text-muted">(Gunakan koma, contoh: 3,50)</small></label>
          <input type="text" class="form-control" id="ipk" name="ipk">
        </div>
        <div class="col-md-6">
          <label for="fakultas" class="form-label fw-semibold">Fakultas</label>
          <select class="form-control" id="fakultas" name="fakultas" required>
            <option value="">Pilih Fakultas</option>
            <option value="FITK" selected>FITK</option>
          </select>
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
        </div>

      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <label for="file_krs" class="form-label fw-semibold">File KRS</label>
          <input type="file" class="form-control" id="file_krs" name="file_krs" accept=".pdf">
        </div>
        <div class="col-md-6">
          <label for="file_khs" class="form-label fw-semibold">File KHS</label>
          <input type="file" class="form-control" id="file_khs" name="file_khs" accept=".pdf">
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-modern">
          <i class="fas fa-save me-2"></i>Simpan
        </button>
        <a href="index.php?menu=mahasiswa" class="btn btn-secondary">Batal</a>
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
  window.location.href = 'index.php?menu=mahasiswa';
}, 2000);

function redirectNow() {
  window.location.href = 'index.php?menu=mahasiswa';
}
<?php endif; ?>
</script>
