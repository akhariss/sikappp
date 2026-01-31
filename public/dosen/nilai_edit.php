<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$success_message = '';

if (isset($_SESSION['nilai_message'])) {
    $message = $_SESSION['nilai_message'];
    if ($message === 'Nilai dosen berhasil diperbarui.') {
        $success_message = $message;
    }
    unset($_SESSION['nilai_message']);
}

// Ambil NIP dosen dari session
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$dosen_stmt = $conn->prepare("SELECT nip FROM dosen WHERE user_id = ?");
$dosen_stmt->bind_param("i", $user_id);
$dosen_stmt->execute();
$dosen_result = $dosen_stmt->get_result();
$dosen_data = $dosen_result->fetch_assoc();
$dosen_stmt->close();

if (!$dosen_data) {
    echo '<div class="alert alert-danger">Data dosen tidak ditemukan.</div>';
    $conn->close();
    exit();
}

$nip = $dosen_data['nip'];

// Get ID from GET parameter
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php?menu=nilai');
    exit();
}

// Inisialisasi variabel
$nim = $id_mitra = $nilai_dosen1 = $nilai_dosen2 = $nilai_dosen3 = $catatan_dosen = '';
$is_edit = $id > 0;

if ($is_edit) {
    $stmt = $conn->prepare("SELECT * FROM menilai_dosen WHERE id = ? AND nip = ?");
    $stmt->bind_param("is", $id, $nip);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $data = $result->fetch_assoc();
        $nim = $data['nim'];
        $nilai_dosen1 = $data['nilai_dosen1'];
        $nilai_dosen2 = $data['nilai_dosen2'];
        $nilai_dosen3 = $data['nilai_dosen3'];
        $catatan_dosen = $data['catatan_dosen'];
    } else {
        header('Location: index.php?menu=nilai');
        exit();
    }
    $stmt->close();

    // Get mahasiswa data for the selected nim
    $mahasiswa_stmt = $conn->prepare("
        SELECT m.nim, m.nama_mhs, kp.judul_kp, mt.nama_mitra, COALESCE(mt.id_mitra, '') as id_mitra
        FROM mahasiswa m
        JOIN kp ON m.nim = kp.nim
        LEFT JOIN mitra mt ON kp.pj = mt.pj
        WHERE m.nim = ? AND kp.nip = ?
    ");
    $mahasiswa_stmt->bind_param("ss", $nim, $nip);
    $mahasiswa_stmt->execute();
    $mahasiswa_result = $mahasiswa_stmt->get_result();
    $mahasiswa_data = $mahasiswa_result->fetch_assoc();
    $mahasiswa_stmt->close();

    if (!$mahasiswa_data) {
        header('Location: index.php?menu=nilai');
        exit();
    }

    $id_mitra = $mahasiswa_data['id_mitra'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_nilai'])) {
    $nilai_dosen1 = (float)$_POST['nilai_dosen1'];
    $nilai_dosen2 = (float)$_POST['nilai_dosen2'];
    $nilai_dosen3 = (float)$_POST['nilai_dosen3'];
    $catatan_dosen = sanitize($_POST['catatan_dosen']);

    // Validasi
    if (empty($message)) {
        if ($_POST['nilai_dosen1'] !== '' && ($nilai_dosen1 < 0 || $nilai_dosen1 > 100)) {
            $message = 'Nilai harus berada dalam range 0-100!';
        }
        if ($_POST['nilai_dosen2'] !== '' && ($nilai_dosen2 < 0 || $nilai_dosen2 > 100)) {
            $message = 'Nilai harus berada dalam range 0-100!';
        }
        if ($_POST['nilai_dosen3'] !== '' && ($nilai_dosen3 < 0 || $nilai_dosen3 > 100)) {
            $message = 'Nilai harus berada dalam range 0-100!';
        }
    }

    if (empty($message)) {
        // Update the record
        $stmt = $conn->prepare("UPDATE menilai_dosen SET nilai_dosen1 = ?, nilai_dosen2 = ?, nilai_dosen3 = ?, catatan_dosen = ? WHERE id = ?");
        $stmt->bind_param("dddsi", $nilai_dosen1, $nilai_dosen2, $nilai_dosen3, $catatan_dosen, $id);
        if ($stmt->execute()) {
            $success_message = 'Nilai dosen berhasil diperbarui.';
            $_SESSION['nilai_message'] = $success_message;
        } else {
            $message = 'Gagal memperbarui nilai dosen.';
        }
        $stmt->close();
    }
}

$conn->close();
?>
<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Nilai Mahasiswa</h2>
  <p class="text-muted mb-4">Edit nilai mahasiswa KP yang bimbingan</p>

  <?php if ($message): ?>
    <div class="alert alert-info"><?php echo $message; ?></div>
  <?php endif; ?>

      <form method="POST" class="needs-validation" novalidate id="nilaiForm">
        <input type="hidden" name="edit_nilai" value="1">
        <div class="row">
          <div class="col-md-12 mb-3">
            <label for="nim" class="form-label fw-bold">Mahasiswa</label>
            <input type="text" class="form-control" id="nim" value="<?php echo htmlspecialchars($mahasiswa_data['nama_mhs'] . ' (' . $mahasiswa_data['nim'] . ') - ' . $mahasiswa_data['judul_kp']); ?>" readonly>
            <div class="form-text">Mahasiswa yang sedang diedit nilainya</div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-12 mb-3">
            <label for="nama_mitra" class="form-label fw-bold">Mitra</label>
            <input type="text" class="form-control" id="nama_mitra" value="<?php echo htmlspecialchars($mahasiswa_data['nama_mitra'] ?? '-'); ?>" readonly>
            <input type="hidden" id="id_mitra_hidden" name="id_mitra" value="<?php echo htmlspecialchars($id_mitra); ?>">
            <div class="form-text">Mitra mahasiswa</div>
          </div>
        </div>


        <h5 class="mb-3 text-primary"><i class="fas fa-star me-2"></i>Nilai Dosen</h5>
        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="nilai_dosen1" class="form-label fw-bold">Nilai 1</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_dosen1" name="nilai_dosen1" value="<?php echo htmlspecialchars($nilai_dosen1); ?>">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
          <div class="col-md-4 mb-3">
            <label for="nilai_dosen2" class="form-label fw-bold">Nilai 2</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_dosen2" name="nilai_dosen2" value="<?php echo htmlspecialchars($nilai_dosen2); ?>">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
          <div class="col-md-4 mb-3">
            <label for="nilai_dosen3" class="form-label fw-bold">Nilai 3</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_dosen3" name="nilai_dosen3" value="<?php echo htmlspecialchars($nilai_dosen3); ?>">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
        </div>

        <div class="mb-4">
          <label for="catatan_dosen" class="form-label fw-bold">Catatan Dosen</label>
          <textarea class="form-control" id="catatan_dosen" name="catatan_dosen" rows="4" placeholder="Tambahkan catatan atau feedback untuk mahasiswa..."><?php echo htmlspecialchars($catatan_dosen); ?></textarea>
          <div class="form-text">Opsional: Berikan feedback atau catatan tambahan</div>
        </div>

        <div class="d-flex justify-content-end mt-4">
          <a href="index.php?menu=nilai" class="btn btn-secondary me-2"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
          <button type="submit" class="btn btn-modern"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
        </div>
      </form>
</div>

<!-- Modal Success -->
<div id="successModal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-3">
      <img src="../../animation/success.png" class="mx-auto mt-3" style="width:120px;">
      <h5 class="mt-3 text-success" id="successMessage">Nilai berhasil diperbarui!</h5>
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
})();

function showError(msg) {
  const modal = document.createElement('div');
  modal.className = 'modal fade';
  modal.innerHTML = `
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-center p-3">
        <img src="../../animation/aja.png" class="mx-auto mt-3" style="width:120px;">
        <h5 class="text-danger mt-3">${msg}</h5>
        <button class="btn btn-danger mt-3" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>`;
  document.body.appendChild(modal);
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
}

// Form validation
document.getElementById('nilaiForm').addEventListener('submit', function(e) {
  const nilai1 = document.getElementById('nilai_dosen1').value;
  const nilai2 = document.getElementById('nilai_dosen2').value;
  const nilai3 = document.getElementById('nilai_dosen3').value;

  if (nilai1 !== '' && (parseFloat(nilai1) < 0 || parseFloat(nilai1) > 100)) {
    e.preventDefault();
    showError('Nilai harus berada dalam range 0-100!');
    return false;
  }
  if (nilai2 !== '' && (parseFloat(nilai2) < 0 || parseFloat(nilai2) > 100)) {
    e.preventDefault();
    showError('Nilai harus berada dalam range 0-100!');
    return false;
  }
  if (nilai3 !== '' && (parseFloat(nilai3) < 0 || parseFloat(nilai3) > 100)) {
    e.preventDefault();
    showError('Nilai harus berada dalam range 0-100!');
    return false;
  }
});

<?php if ($success_message): ?>
document.addEventListener('DOMContentLoaded', function() {
  showModal('success', '<?php echo addslashes($success_message); ?>', 'Halaman akan dimuat ulang dalam 2 detik...', true, 'index.php?menu=nilai');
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
