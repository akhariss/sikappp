<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

$message = '';
$success_message = '';

// Fetch current user data
$query = "SELECT m.nama_mhs, m.nim, m.kontak_mhs, m.ipk, m.fakultas, m.jurusan, m.file_krs, m.file_khs,
          u.username
          FROM mahasiswa m
          JOIN users u ON m.user_id = u.id
          WHERE m.user_id = ?";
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
    $nama_mhs = htmlspecialchars(trim($_POST['nama_mhs']));
    $kontak = htmlspecialchars(trim($_POST['kontak']));
    $ipk = htmlspecialchars(trim($_POST['ipk']));
    $password = trim($_POST['password']);

    // Validate IPK
    if (!empty($ipk)) {
        $ipk_db = str_replace(',', '.', $ipk);
        if (!is_numeric($ipk_db) || $ipk_db < 0 || $ipk_db > 4) {
            $message = 'IPK harus berupa angka valid antara 0-4, contoh: 3,50';
        }
    } else {
        $ipk_db = null;
    }

    $file_krs = $_FILES['file_krs'] ?? null;
    $file_khs = $_FILES['file_khs'] ?? null;

    $file_krs_name = $profile['file_krs'];
    $file_khs_name = $profile['file_khs'];

    if ($file_krs && $file_krs['error'] === UPLOAD_ERR_OK) {
        $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        $file_mime = mime_content_type($file_krs['tmp_name']);
        if (!in_array($file_mime, $allowed_mimes)) {
            $message = 'File KRS harus berupa PDF atau gambar (JPG, PNG).';
        } else {
            $ext = pathinfo($file_krs['name'], PATHINFO_EXTENSION);
            $new_file_krs_name = $profile['nim'] . '_KRS.' . $ext;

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
    }

    if ($file_khs && $file_khs['error'] === UPLOAD_ERR_OK) {
        $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        $file_mime = mime_content_type($file_khs['tmp_name']);
        if (!in_array($file_mime, $allowed_mimes)) {
            $message = 'File KHS harus berupa PDF atau gambar (JPG, PNG).';
        } else {
            $ext = pathinfo($file_khs['name'], PATHINFO_EXTENSION);
            $new_file_khs_name = $profile['nim'] . '_KHS.' . $ext;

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
    }

    if (empty($nama_mhs)) {
        $message = 'Nama wajib diisi.';
    }

    if (empty($message)) {
        // Update mahasiswa table
        $stmt_update = $conn->prepare("UPDATE mahasiswa SET nama_mhs = ?, kontak_mhs = ?, ipk = ?, file_krs = ?, file_khs = ? WHERE user_id = ?");
        $stmt_update->bind_param("sssssi", $nama_mhs, $kontak, $ipk_db, $file_krs_name, $file_khs_name, $user_id);
        if ($stmt_update->execute()) {
            // Update users table
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt_user = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt_user->bind_param("si", $password_hash, $user_id);
            } else {
                $stmt_user = $conn->prepare("SELECT id FROM users WHERE id = ?");
                $stmt_user->bind_param("i", $user_id);
            }
            if ($stmt_user->execute()) {
                $success_message = 'Data berhasil diperbarui.';
                // Refresh profile data
                $profile['nama_mhs'] = $nama_mhs;
                $profile['kontak_mhs'] = $kontak;
                $profile['ipk'] = $ipk_db;
                $profile['file_krs'] = $file_krs_name;
                $profile['file_khs'] = $file_khs_name;
            } else {
                $message = 'Gagal memperbarui data pengguna.';
            }
            $stmt_user->close();
        } else {
            $message = 'Gagal memperbarui data mahasiswa.';
        }
        $stmt_update->close();
    }
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Informasi Pribadi</h2>
      <p class="text-muted mb-0 text-truncate">Formulir edit profil mahasiswa</p>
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
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-edit"></i>Edit Informasi Pribadi <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Formulir edit profil mahasiswa</p>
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
      <label for="nama_mhs" class="form-label">Nama</label>
      <input type="text" class="form-control" id="nama_mhs" name="nama_mhs" value="<?php echo htmlspecialchars($profile['nama_mhs']); ?>" required>
      <div class="invalid-feedback">Nama wajib diisi.</div>
    </div>
    <div class="mb-3">
      <label for="kontak" class="form-label">Kontak</label>
      <input type="text" class="form-control" id="kontak" name="kontak" value="<?php echo htmlspecialchars($profile['kontak_mhs']); ?>">
    </div>
    <div class="mb-3">
      <label for="ipk" class="form-label">IPK <small>(Gunakan koma, contoh: 3,50)</small></label>
      <input type="text" class="form-control" id="ipk" name="ipk" value="<?php echo htmlspecialchars(str_replace('.', ',', $profile['ipk'])); ?>">
    </div>
    <div class="mb-3">
      <label for="file_krs" class="form-label">File KRS</label>
      <input type="file" class="form-control" id="file_krs" name="file_krs" accept=".pdf,.jpg,.jpeg,.png">
      <?php if (!empty($profile['file_krs'])): ?>
        <small class="form-text text-muted">
          File saat ini: <?php echo htmlspecialchars($profile['file_krs']); ?>
          <a href="../upload/krs/<?php echo htmlspecialchars($profile['file_krs']); ?>" target="_blank" class="ms-2 btn btn-sm btn-outline-primary">Lihat</a>
        </small>
      <?php endif; ?>
    </div>
    <div class="mb-3">
      <label for="file_khs" class="form-label">File KHS</label>
      <input type="file" class="form-control" id="file_khs" name="file_khs" accept=".pdf,.jpg,.jpeg,.png">
      <?php if (!empty($profile['file_khs'])): ?>
        <small class="form-text text-muted">
          File saat ini: <?php echo htmlspecialchars($profile['file_khs']); ?>
          <a href="../upload/khs/<?php echo htmlspecialchars($profile['file_khs']); ?>" target="_blank" class="ms-2 btn btn-sm btn-outline-primary">Lihat</a>
        </small>
      <?php endif; ?>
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
    modal.style.display='block';
    modal.classList.add('show');
    if(autoClose){
        setTimeout(()=>{
            modal.style.display='none';
            modal.classList.remove('show');
            if(redirectUrl) window.location.href=redirectUrl;
        },2000);
    }
}
</script>
