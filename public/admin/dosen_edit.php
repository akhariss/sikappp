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
    if ($message === 'Data dosen berhasil diperbarui.') {
        $success_message = $message;
    }
    unset($_SESSION['dosen_message']);
}

$edit_data = null;

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location:index.php?menu=dosen');
    exit();
}

$dosen_id = (int)$_GET['id'];

$conn = getDBConnection();
$query = "SELECT d.id, d.nama_dosen, d.nip, d.kontak_dosen, d.jurusan, d.fakultas, u.id as user_id, u.username
          FROM dosen d
          JOIN users u ON d.user_id = u.id
          WHERE d.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $dosen_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $edit_data = $result->fetch_assoc();
} else {
    header('Location:index.php?menu=dosen');
    exit();
}

$stmt->close();
// Do not close connection here to avoid issues with static connection
// $conn->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_dosen = trim($_POST['nama_dosen']);
    $nip = trim($_POST['nip']);
    $kontak = trim($_POST['kontak']);
    $jurusan = trim($_POST['jurusan']);
    $fakultas = trim($_POST['fakultas']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($nama_dosen) || empty($nip) || empty($username)) {
        $_SESSION['dosen_message'] = 'Nama dosen, NIP, dan Username wajib diisi.';
        header('Location: index.php?menu=edit_dosen&id=' . $dosen_id);
        exit();
    } else {
        $conn = getDBConnection();

        // Check if username already exists (excluding current user)
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt_check->bind_param("si", $username, $edit_data['user_id']);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows > 0) {
            $_SESSION['dosen_message'] = 'Username sudah ada.';
            header('Location: index.php?menu=edit_dosen&id=' . $dosen_id);
            exit();
        } else {
            // Update dosen table
            $stmt_dosen = $conn->prepare("UPDATE dosen SET nama_dosen = ?, nip = ?, kontak_dosen = ?, jurusan = ?, fakultas = ? WHERE id = ?");
            $stmt_dosen->bind_param("sssssi", $nama_dosen, $nip, $kontak, $jurusan, $fakultas, $dosen_id);
            if ($stmt_dosen->execute()) {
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
                    $_SESSION['dosen_message'] = 'Data dosen berhasil diperbarui.';
                    header('Location: index.php?menu=edit_dosen&id=' . $dosen_id);
                    exit();
                } else {
                    $_SESSION['dosen_message'] = 'Gagal memperbarui user.';
                    header('Location: index.php?menu=edit_dosen&id=' . $dosen_id);
                    exit();
                }
                $stmt_user->close();
            } else {
                $_SESSION['dosen_message'] = 'Gagal memperbarui dosen.';
                header('Location: index.php?menu=edit_dosen&id=' . $dosen_id);
                exit();
            }
            $stmt_dosen->close();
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
      <h2 class="fw-bold text-primary"><i class="fas fa-user-edit me-2"></i>Edit Dosen</h2>
      <p class="text-muted mb-0 text-truncate">Edit data dosen pembimbing KP</p>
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
          <label for="nama_dosen" class="form-label fw-semibold">Nama Dosen</label>
          <input type="text" class="form-control" id="nama_dosen" name="nama_dosen" value="<?php echo htmlspecialchars($edit_data['nama_dosen']); ?>" required>
          <div class="invalid-feedback">Nama dosen wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="nip" class="form-label fw-semibold">NIP</label>
          <input type="text" class="form-control" id="nip" name="nip" value="<?php echo htmlspecialchars($edit_data['nip']); ?>" required>
          <div class="invalid-feedback">NIP wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="kontak" class="form-label fw-semibold">Kontak</label>
          <input type="text" class="form-control" id="kontak" name="kontak" value="<?php echo htmlspecialchars($edit_data['kontak_dosen']); ?>">
        </div>
        <div class="col-md-6">
          <label for="jurusan" class="form-label fw-semibold">Jurusan</label>
          <select class="form-control" id="jurusan" name="jurusan" required>
            <option value="">Pilih Jurusan</option>
            <option value="Pendidikan Agama Islam (PAI)" <?php if (($edit_data['jurusan'] ?? '') === 'Pendidikan Agama Islam (PAI)') echo 'selected'; ?>>Pendidikan Agama Islam (PAI)</option>
            <option value="Pendidikan Bahasa Arab (PBA)" <?php if (($edit_data['jurusan'] ?? '') === 'Pendidikan Bahasa Arab (PBA)') echo 'selected'; ?>>Pendidikan Bahasa Arab (PBA)</option>
            <option value="Pendidikan Guru Madrasah Ibtidaiyah (PGMI)" <?php if (($edit_data['jurusan'] ?? '') === 'Pendidikan Guru Madrasah Ibtidaiyah (PGMI)') echo 'selected'; ?>>Pendidikan Guru Madrasah Ibtidaiyah (PGMI)</option>
            <option value="Pendidikan Islam Anak Usia Dini (PIAUD)" <?php if (($edit_data['jurusan'] ?? '') === 'Pendidikan Islam Anak Usia Dini (PIAUD)') echo 'selected'; ?>>Pendidikan Islam Anak Usia Dini (PIAUD)</option>
            <option value="Manajemen Pendidikan Islam (MPI)" <?php if (($edit_data['jurusan'] ?? '') === 'Manajemen Pendidikan Islam (MPI)') echo 'selected'; ?>>Manajemen Pendidikan Islam (MPI)</option>
            <option value="Tadris Bahasa Indonesia" <?php if (($edit_data['jurusan'] ?? '') === 'Tadris Bahasa Indonesia') echo 'selected'; ?>>Tadris Bahasa Indonesia</option>
            <option value="Tadris Bahasa Inggris" <?php if (($edit_data['jurusan'] ?? '') === 'Tadris Bahasa Inggris') echo 'selected'; ?>>Tadris Bahasa Inggris</option>
            <option value="Tadris Ilmu Pengetahuan Sosial (IPS)" <?php if (($edit_data['jurusan'] ?? '') === 'Tadris Ilmu Pengetahuan Sosial (IPS)') echo 'selected'; ?>>Tadris Ilmu Pengetahuan Sosial (IPS)</option>
            <option value="Tadris Matematika" <?php if (($edit_data['jurusan'] ?? '') === 'Tadris Matematika') echo 'selected'; ?>>Tadris Matematika</option>
            <option value="Matematika" <?php if (($edit_data['jurusan'] ?? '') === 'Matematika') echo 'selected'; ?>>Matematika</option>
            <option value="Tadris Biologi" <?php if (($edit_data['jurusan'] ?? '') === 'Tadris Biologi') echo 'selected'; ?>>Tadris Biologi</option>
            <option value="Tadris Kimia" <?php if (($edit_data['jurusan'] ?? '') === 'Tadris Kimia') echo 'selected'; ?>>Tadris Kimia</option>
            <option value="Informatika" <?php if (($edit_data['jurusan'] ?? '') === 'Informatika') echo 'selected'; ?>>Informatika</option>
            <option value="PJJ Pendidikan Agama Islam (PAI)" <?php if (($edit_data['jurusan'] ?? '') === 'PJJ Pendidikan Agama Islam (PAI)') echo 'selected'; ?>>PJJ Pendidikan Agama Islam (PAI)</option>
            <option value="PJJ Pendidikan Bahasa Arab (PBA)" <?php if (($edit_data['jurusan'] ?? '') === 'PJJ Pendidikan Bahasa Arab (PBA)') echo 'selected'; ?>>PJJ Pendidikan Bahasa Arab (PBA)</option>
            <option value="PJJ Pendidikan Guru Madrasah Ibtidaiyah (PGMI)" <?php if (($edit_data['jurusan'] ?? '') === 'PJJ Pendidikan Guru Madrasah Ibtidaiyah (PGMI)') echo 'selected'; ?>>PJJ Pendidikan Guru Madrasah Ibtidaiyah (PGMI)</option>
          </select>
        </div>
        <div class="col-md-6">
          <label for="fakultas" class="form-label fw-semibold">Fakultas</label>
          <select class="form-control" id="fakultas" name="fakultas" required>
            <option value="">Pilih Fakultas</option>
            <option value="FITK" <?php if (($edit_data['fakultas'] ?? '') === 'FITK') echo 'selected'; ?>>FITK</option>
          </select>
        </div>
      </div>

      <!-- Collapsible Informasi Pribadi -->
      <div class="accordion mt-3" id="informasiPribadiAccordion">
        <div class="accordion-item border-0 shadow-sm">
          <h2 class="accordion-header" id="headingInformasiPribadi">
            <button class="accordion-button collapsed bg-light fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseInformasiPribadi" aria-expanded="false" aria-controls="collapseInformasiPribadi">
              <i class="fas fa-lock me-2 text-warning"></i>Informasi Pribadi (Username & Password)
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
