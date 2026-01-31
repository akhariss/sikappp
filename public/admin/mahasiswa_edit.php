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
    if ($message === 'Data mahasiswa berhasil diperbarui.') {
        $success_message = $message;
    }
    unset($_SESSION['mahasiswa_message']);
}

$edit_data = null;

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location:index.php?menu=mahasiswa');
    exit();
}

$mahasiswa_id = (int)$_GET['id'];

$conn = getDBConnection();
$query = "SELECT m.id, m.nama_mhs, m.nim, m.kontak_mhs, m.jurusan, m.fakultas, m.ipk, m.file_krs, m.file_khs, u.id as user_id, u.username,
                 k.nip, k.pj as mitra_pj, k.status_kp, d.nama_dosen, mt.nama_mitra
          FROM mahasiswa m
          JOIN users u ON m.user_id = u.id
          LEFT JOIN kp k ON m.nim = k.nim
          LEFT JOIN dosen d ON k.nip = d.nip
          LEFT JOIN mitra mt ON k.pj = mt.pj
          WHERE m.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $mahasiswa_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $edit_data = $result->fetch_assoc();
} else {
    header('Location:index.php?menu=mahasiswa');
    exit();
}

$stmt->close();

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

// Fetch list of dosen for dropdown
$query_dosen = "SELECT nip, nama_dosen FROM dosen ORDER BY nama_dosen ASC";
$result_dosen = $conn->query($query_dosen);
$dosen_list = [];
if ($result_dosen) {
    while ($row = $result_dosen->fetch_assoc()) {
        $dosen_list[] = $row;
    }
    $result_dosen->free();
}

// Fetch list of mitra for dropdown
$query_mitra = "SELECT pj, nama_mitra FROM mitra ORDER BY nama_mitra ASC";
$result_mitra = $conn->query($query_mitra);
$mitra_list = [];
if ($result_mitra) {
    while ($row = $result_mitra->fetch_assoc()) {
        $mitra_list[] = $row;
    }
    $result_mitra->free();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_mhs = htmlspecialchars(trim($_POST['nama_mhs']));
    $nim = htmlspecialchars(trim($_POST['nim']));
    $kontak = htmlspecialchars(trim($_POST['kontak']));
    $jurusan = htmlspecialchars(trim($_POST['jurusan']));
    $fakultas = htmlspecialchars(trim($_POST['fakultas']));
    $username = htmlspecialchars(trim($_POST['username']));
    $password = trim($_POST['password']);
    $ipk = htmlspecialchars(trim($_POST['ipk']));

    // Convert comma to dot for database storage
    if (!empty($ipk)) {
        $ipk = str_replace(',', '.', $ipk);
        if (!is_numeric($ipk) || $ipk < 0 || $ipk > 4) {
            $_SESSION['mahasiswa_message'] = 'IPK harus berupa angka valid antara 0-4, contoh: 3,50';
            header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
            exit();
        }
    }

    $file_krs = $_FILES['file_krs'] ?? null;
    $file_khs = $_FILES['file_khs'] ?? null;

    $file_krs_name = $edit_data['file_krs'];
    $file_khs_name = $edit_data['file_khs'];

    if ($file_krs && $file_krs['error'] === UPLOAD_ERR_OK) {
        $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        $file_mime = mime_content_type($file_krs['tmp_name']);
        if (!in_array($file_mime, $allowed_mimes)) {
            $_SESSION['mahasiswa_message'] = 'File KRS harus berupa PDF atau gambar (JPG, PNG).';
            header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
            exit();
        }
        $ext = pathinfo($file_krs['name'], PATHINFO_EXTENSION);
        $new_file_krs_name = $nim . '_KRS.' . $ext;

        // Delete old file if it exists and is different from the new file
        if (!empty($file_krs_name) && $file_krs_name !== $new_file_krs_name) {
            $old_krs_path = '../upload/krs/' . $file_krs_name;
            if (file_exists($old_krs_path)) {
                unlink($old_krs_path);
            }
        }

        move_uploaded_file($file_krs['tmp_name'], '../upload/krs/' . $new_file_krs_name);
        $file_krs_name = $new_file_krs_name;
    }

    if ($file_khs && $file_khs['error'] === UPLOAD_ERR_OK) {
        $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        $file_mime = mime_content_type($file_khs['tmp_name']);
        if (!in_array($file_mime, $allowed_mimes)) {
            $_SESSION['mahasiswa_message'] = 'File KHS harus berupa PDF atau gambar (JPG, PNG).';
            header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
            exit();
        }
        $ext = pathinfo($file_khs['name'], PATHINFO_EXTENSION);
        $new_file_khs_name = $nim . '_KHS.' . $ext;

        // Delete old file if it exists and is different from the new file
        if (!empty($file_khs_name) && $file_khs_name !== $new_file_khs_name) {
            $old_khs_path = '../upload/khs/' . $file_khs_name;
            if (file_exists($old_khs_path)) {
                unlink($old_khs_path);
            }
        }

        move_uploaded_file($file_khs['tmp_name'], '../upload/khs/' . $new_file_khs_name);
        $file_khs_name = $new_file_khs_name;
    }

    // Handle NIM change - rename existing files
    if ($nim !== $edit_data['nim']) {
        if (!empty($file_krs_name)) {
            $old_krs_path = '../upload/krs/' . $file_krs_name;
            $new_krs_name = $nim . '_KRS.' . pathinfo($file_krs_name, PATHINFO_EXTENSION);
            $new_krs_path = '../upload/krs/' . $new_krs_name;

            if (file_exists($old_krs_path) && $old_krs_path !== $new_krs_path) {
                rename($old_krs_path, $new_krs_path);
                $file_krs_name = $new_krs_name;
            }
        }

        if (!empty($file_khs_name)) {
            $old_khs_path = '../upload/khs/' . $file_khs_name;
            $new_khs_name = $nim . '_KHS.' . pathinfo($file_khs_name, PATHINFO_EXTENSION);
            $new_khs_path = '../upload/khs/' . $new_khs_name;

            if (file_exists($old_khs_path) && $old_khs_path !== $new_khs_path) {
                rename($old_khs_path, $new_khs_path);
                $file_khs_name = $new_khs_name;
            }
        }
    }

    if (empty($nama_mhs) || empty($nim) || empty($username)) {
        $_SESSION['mahasiswa_message'] = 'Nama mahasiswa, NIM, dan Username wajib diisi.';
        header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
        exit();
    } else {
        $conn = getDBConnection();

        // Check if username already exists (excluding current user)
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt_check->bind_param("si", $username, $edit_data['user_id']);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows > 0) {
            $_SESSION['mahasiswa_message'] = 'Username sudah ada.';
            header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
            exit();
        } else {
            // If NIM changed, update all related tables first
            if ($nim !== $edit_data['nim']) {
                $stmt_update_kp = $conn->prepare("UPDATE kp SET nim = ? WHERE nim = ?");
                $stmt_update_kp->bind_param("ss", $nim, $edit_data['nim']);
                $stmt_update_kp->execute();
                $stmt_update_kp->close();

                $stmt_update_monitoring = $conn->prepare("UPDATE monitoring SET nim = ? WHERE nim = ?");
                $stmt_update_monitoring->bind_param("ss", $nim, $edit_data['nim']);
                $stmt_update_monitoring->execute();
                $stmt_update_monitoring->close();

                $stmt_update_absen = $conn->prepare("UPDATE absen SET nim = ? WHERE nim = ?");
                $stmt_update_absen->bind_param("ss", $nim, $edit_data['nim']);
                $stmt_update_absen->execute();
                $stmt_update_absen->close();

                $stmt_update_menilai = $conn->prepare("UPDATE menilai SET nim = ? WHERE nim = ?");
                $stmt_update_menilai->bind_param("ss", $nim, $edit_data['nim']);
                $stmt_update_menilai->execute();
                $stmt_update_menilai->close();
            }

            // Update mahasiswa table
            $stmt_mahasiswa = $conn->prepare("UPDATE mahasiswa SET nama_mhs = ?, nim = ?, kontak_mhs = ?, jurusan = ?, fakultas = ?, ipk = ?, file_krs = ?, file_khs = ? WHERE id = ?");
            $stmt_mahasiswa->bind_param("ssssssssi", $nama_mhs, $nim, $kontak, $jurusan, $fakultas, $ipk, $file_krs_name, $file_khs_name, $mahasiswa_id);
            if ($stmt_mahasiswa->execute()) {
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
                // Removed handling of KP table mitra as per user request
                    $_SESSION['mahasiswa_message'] = 'Data mahasiswa berhasil diperbarui.';
                    header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
                    exit();
                } else {
                    $_SESSION['mahasiswa_message'] = 'Gagal memperbarui user.';
                    header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
                    exit();
                }
                $stmt_user->close();
            } else {
                $_SESSION['mahasiswa_message'] = 'Gagal memperbarui mahasiswa.';
                header('Location: index.php?menu=edit_mahasiswa&id=' . $mahasiswa_id);
                exit();
            }
            $stmt_mahasiswa->close();
        }
        $stmt_check->close();
    }
}
?>

<div class="py-4">
  <!-- Header -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-user-edit me-2"></i>Edit Mahasiswa</h2>
      <p class="text-muted mb-0 text-truncate">Edit data mahasiswa KP</p>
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

  <!-- Form -->
  <div class="card-modern p-4 shadow-sm rounded-3 bg-white">
    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
      <div class="row g-3">
        <div class="col-md-6">
          <label for="nama_mhs" class="form-label fw-semibold">Nama Mahasiswa</label>
          <input type="text" class="form-control" id="nama_mhs" name="nama_mhs" value="<?php echo htmlspecialchars($edit_data['nama_mhs']); ?>" required>
          <div class="invalid-feedback">Nama mahasiswa wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label for="nim" class="form-label fw-semibold">NIM</label>
          <input type="text" class="form-control" id="nim" name="nim" value="<?php echo htmlspecialchars($edit_data['nim']); ?>" readonly>
          <small class="form-text text-muted">NIM tidak dapat diubah untuk menjaga integritas data.</small>
        </div>
        <div class="col-md-6">
          <label for="kontak" class="form-label fw-semibold">Kontak</label>
          <input type="text" class="form-control" id="kontak" name="kontak" value="<?php echo htmlspecialchars($edit_data['kontak_mhs']); ?>">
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
        <div class="col-md-6">
          <label for="ipk" class="form-label fw-semibold">IPK <small class="text-muted">(Gunakan koma, contoh: 3,50)</small></label>
          <input type="text" class="form-control" id="ipk" name="ipk" value="<?php echo htmlspecialchars(str_replace('.', ',', $edit_data['ipk'] ?? '')); ?>">
        </div>
        <!-- Removed Mitra field as per user request -->
        <div class="col-md-6">
          <!-- Removed Status KP field as per feedback -->
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <label for="file_krs" class="form-label fw-semibold">File KRS</label>
          <input type="file" class="form-control" id="file_krs" name="file_krs" accept=".pdf,.jpg,.jpeg,.png">
          <?php if (!empty($edit_data['file_krs'])): ?>
            <small class="form-text text-muted">
              File saat ini: <?php echo htmlspecialchars($edit_data['file_krs']); ?>
              <a href="../upload/krs/<?php echo htmlspecialchars($edit_data['file_krs']); ?>" target="_blank" class="ms-2 btn btn-sm btn-outline-primary">Lihat</a>
            </small>
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <label for="file_khs" class="form-label fw-semibold">File KHS</label>
          <input type="file" class="form-control" id="file_khs" name="file_khs" accept=".pdf,.jpg,.jpeg,.png">
          <?php if (!empty($edit_data['file_khs'])): ?>
            <small class="form-text text-muted">
              File saat ini: <?php echo htmlspecialchars($edit_data['file_khs']); ?>
              <a href="../upload/khs/<?php echo htmlspecialchars($edit_data['file_khs']); ?>" target="_blank" class="ms-2 btn btn-sm btn-outline-primary">Lihat</a>
            </small>
          <?php endif; ?>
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
        <a href="index.php?menu=mahasiswa" class="btn btn-secondary">Batal</a>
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
