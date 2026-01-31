<?php
ob_start();
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mitra') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$success_message = '';

if (isset($_SESSION['nilai_message'])) {
    $message = $_SESSION['nilai_message'];
    if ($message === 'Nilai mitra berhasil ditambahkan.' || $message === 'Nilai mitra berhasil diperbarui.') {
        $success_message = $message;
    }
    unset($_SESSION['nilai_message']);
}

// Ambil id_mitra dari session
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$mitra_stmt = $conn->prepare("SELECT id_mitra FROM mitra WHERE user_id = ?");
$mitra_stmt->bind_param("i", $user_id);
$mitra_stmt->execute();
$mitra_result = $mitra_stmt->get_result();
$mitra_data = $mitra_result->fetch_assoc();
$mitra_stmt->close();

if (!$mitra_data) {
    echo '<div class="alert alert-danger">Data mitra tidak ditemukan.</div>';
    $conn->close();
    exit();
}

$id_mitra = $mitra_data['id_mitra'];

// Ambil data mahasiswa yang berjalan atau selesai untuk dropdown
$mahasiswa_stmt = $conn->prepare("
    SELECT DISTINCT m.nim, m.nama_mhs, kp.judul_kp, mt.nama_mitra
    FROM mahasiswa m
    JOIN kp ON m.nim = kp.nim
    LEFT JOIN mitra mt ON kp.id_mitra = mt.id
    WHERE kp.status_kp IN ('diterima', 'berjalan', 'selesai') AND kp.id_mitra = (SELECT id FROM mitra WHERE id_mitra = ?)");
$mahasiswa_stmt->bind_param("s", $id_mitra);
$mahasiswa_stmt->execute();
$mahasiswa_result = $mahasiswa_stmt->get_result();

$valid_nims = [];
$mahasiswa_data = [];
while ($mhs = $mahasiswa_result->fetch_assoc()) {
    $valid_nims[] = $mhs['nim'];
    $mahasiswa_data[] = $mhs;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_nilai'])) {
    $nim = trim($_POST['nim']);
    $nilai_mitra1 = (float)$_POST['nilai_mitra1'];
    $nilai_mitra2 = (float)$_POST['nilai_mitra2'];
    $nilai_mitra3 = (float)$_POST['nilai_mitra3'];
    $catatan_mitra = sanitize($_POST['catatan_mitra']);

    // Validasi
    if (empty($nim)) {
        $message = 'Mahasiswa wajib dipilih.';
    } elseif (!in_array($nim, $valid_nims)) {
        $message = 'Mahasiswa tidak valid atau tidak dalam mitra Anda.';
    }

    if (empty($message)) {
        if ($_POST['nilai_mitra1'] !== '' && ($nilai_mitra1 < 0 || $nilai_mitra1 > 100)) {
            $message = 'Nilai harus berada dalam range 0-100!';
        }
        if ($_POST['nilai_mitra2'] !== '' && ($nilai_mitra2 < 0 || $nilai_mitra2 > 100)) {
            $message = 'Nilai harus berada dalam range 0-100!';
        }
        if ($_POST['nilai_mitra3'] !== '' && ($nilai_mitra3 < 0 || $nilai_mitra3 > 100)) {
            $message = 'Nilai harus berada dalam range 0-100!';
        }
    }

    if (!empty($message)) {
        // Don't proceed with insert/update if validation failed
        // Continue to show the form with error message
    } else {
        // Fetch nip from kp for this nim and mitra
        $mitra_id_int = $conn->prepare("SELECT id FROM mitra WHERE id_mitra = ?");
        $mitra_id_int->bind_param("s", $id_mitra);
        $mitra_id_int->execute();
        $mitra_id_result = $mitra_id_int->get_result();
        $mitra_id_data = $mitra_id_result->fetch_assoc();
        $mitra_id_int->close();

        if (!$mitra_id_data) {
            $message = 'Data mitra tidak ditemukan.';
        } else {
            $kp_stmt = $conn->prepare("SELECT nip FROM kp WHERE nim = ? AND id_mitra = ?");
            $kp_stmt->bind_param("si", $nim, $mitra_id_data['id']);
            $kp_stmt->execute();
            $kp_result = $kp_stmt->get_result();
            $kp_data = $kp_result->fetch_assoc();
            $kp_stmt->close();

            if (!$kp_data) {
                $message = 'Data KP untuk mahasiswa ini tidak ditemukan.';
            } else {
                $nip = $kp_data['nip'];

                $existing_stmt = $conn->prepare("SELECT id FROM menilai_mitra WHERE nim = ? AND id_mitra = ? AND nip = ?");
                $existing_stmt->bind_param("sss", $nim, $id_mitra, $nip);
                $existing_stmt->execute();
                $existing_result = $existing_stmt->get_result();

                if ($existing_result->num_rows > 0) {
                    $existing_data = $existing_result->fetch_assoc();
                    // Update existing record with mitra nilai
                    $stmt = $conn->prepare("UPDATE menilai_mitra SET nilai_mitra1 = ?, nilai_mitra2 = ?, nilai_mitra3 = ?, catatan_mitra = ? WHERE id = ?");
                    $stmt->bind_param("dddsi", $nilai_mitra1, $nilai_mitra2, $nilai_mitra3, $catatan_mitra, $existing_data['id']);
                    if ($stmt->execute()) {
                        $success_message = 'Nilai mitra berhasil diperbarui.';
                        $_SESSION['nilai_message'] = $success_message;
                    } else {
                        $message = 'Gagal memperbarui nilai mitra.';
                    }
                } else {
                // Insert new record
                $stmt = $conn->prepare("INSERT INTO menilai_mitra (id_mitra, nim, nip, nilai_mitra1, nilai_mitra2, nilai_mitra3, catatan_mitra) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssddds", $id_mitra, $nim, $nip, $nilai_mitra1, $nilai_mitra2, $nilai_mitra3, $catatan_mitra);
                if ($stmt->execute()) {
                    $success_message = 'Nilai mitra berhasil ditambahkan.';
                    $_SESSION['nilai_message'] = $success_message;
                } else {
                    $message = 'Gagal menambahkan nilai mitra: ' . $conn->error;
                }
                }
                $existing_stmt->close();
                $stmt->close();
            }
        }
    }
}

$conn->close();
?>
<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-plus me-2"></i>Tambah Nilai Mahasiswa</h2>
  <p class="text-muted mb-4">Input nilai mahasiswa KP yang magang</p>

  <?php if ($message): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

      <form method="POST" class="needs-validation" novalidate id="nilaiForm">
        <input type="hidden" name="add_nilai" value="1">
        <div class="row">
          <div class="col-md-12 mb-4">
            <label for="nim" class="form-label fw-bold">Mahasiswa <span class="text-danger">*</span></label>
            <select class="form-select select-search-aktif" id="nim" name="nim" required>
              <option value="">Ketik NIM atau Nama Mahasiswa</option>
              <?php foreach ($mahasiswa_data as $mhs): ?>
                <option value="<?php echo $mhs['nim']; ?>" data-judul="<?php echo htmlspecialchars($mhs['judul_kp']); ?>" data-mitra-nama="<?php echo htmlspecialchars($mhs['nama_mitra']); ?>">
                  <?php echo htmlspecialchars($mhs['nama_mhs'] . ' (' . $mhs['nim'] . ') - ' . $mhs['judul_kp']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Mahasiswa wajib dipilih.</div>
            <div class="form-text">Pilih mahasiswa yang ingin diberi nilai</div>
          </div>
        </div>

        <h5 class="mb-4 text-primary"><i class="fas fa-star me-2"></i>Nilai Mitra</h5>
        <div class="row g-3">
          <div class="col-md-4">
            <label for="nilai_mitra1" class="form-label fw-bold">Nilai 1</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_mitra1" name="nilai_mitra1">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
          <div class="col-md-4">
            <label for="nilai_mitra2" class="form-label fw-bold">Nilai 2</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_mitra2" name="nilai_mitra2">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
          <div class="col-md-4">
            <label for="nilai_mitra3" class="form-label fw-bold">Nilai 3</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_mitra3" name="nilai_mitra3">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
        </div>

        <div class="mb-4 mt-4">
          <label for="catatan_mitra" class="form-label fw-bold">Catatan Mitra</label>
          <textarea class="form-control" id="catatan_mitra" name="catatan_mitra" rows="4" placeholder="Tambahkan catatan atau feedback untuk mahasiswa..."></textarea>
          <div class="form-text">Opsional: Berikan feedback atau catatan tambahan</div>
        </div>

        <div class="d-flex justify-content-end mt-4">
          <a href="index.php?menu=nilai" class="btn btn-secondary me-2"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
          <button type="submit" class="btn btn-modern"><i class="fas fa-save me-2"></i>Simpan Nilai</button>
        </div>
      </form>
</div>

<!-- Modal Success -->
<div id="successModal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-3">
      <img src="../../animation/success.png" class="mx-auto mt-3" style="width:120px;">
      <h5 class="mt-3 text-success" id="successMessage">Nilai berhasil disimpan!</h5>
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

// Initialize Select2 for searchable dropdowns
document.addEventListener('DOMContentLoaded', function() {
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
        $('.select-search-aktif').select2({
            placeholder: "Ketik untuk mencari dan memilih dari daftar...",
            allowClear: true,
            theme: 'bootstrap-5',
            width: '100%'
        });
    } else {
        console.warn("Select2 library not found. Searchable dropdown is disabled.");
    }
});

// No need to auto-fill mitra field as it's removed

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
  const nilai1 = document.getElementById('nilai_mitra1').value;
  const nilai2 = document.getElementById('nilai_mitra2').value;
  const nilai3 = document.getElementById('nilai_mitra3').value;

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
