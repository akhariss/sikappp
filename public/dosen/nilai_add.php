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
    if ($message === 'Nilai dosen berhasil ditambahkan.' || $message === 'Nilai dosen berhasil diperbarui.') {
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

// Ambil data mahasiswa yang berjalan atau selesai untuk dropdown
$mahasiswa_stmt = $conn->prepare("
    SELECT DISTINCT m.nim, m.nama_mhs, kp.judul_kp, mt.nama_mitra, COALESCE(mt.id_mitra, '') as id_mitra
    FROM mahasiswa m
    JOIN kp ON m.nim = kp.nim
    LEFT JOIN mitra mt ON kp.pj = mt.pj
    WHERE kp.status_kp IN ('diterima', 'berjalan', 'selesai') AND kp.nip = ?
    ORDER BY m.nama_mhs
");
$mahasiswa_stmt->bind_param("s", $nip);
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
    $id_mitra = trim($_POST['id_mitra']);
    $nilai_dosen1 = (float)$_POST['nilai_dosen1'];
    $nilai_dosen2 = (float)$_POST['nilai_dosen2'];
    $nilai_dosen3 = (float)$_POST['nilai_dosen3'];
    $catatan_dosen = sanitize($_POST['catatan_dosen']);

    // Validasi
    if (empty($nim)) {
        $message = 'Mahasiswa wajib dipilih.';
    } elseif (!in_array($nim, $valid_nims)) {
        $message = 'Mahasiswa tidak valid atau tidak dalam bimbingan Anda.';
    }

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

    if (!empty($message)) {
        // Don't proceed with insert/update if validation failed
        // Continue to show the form with error message
    } else {
        $existing_stmt = $conn->prepare("SELECT id FROM menilai_dosen WHERE nim = ? AND nip = ?");
        $existing_stmt->bind_param("ss", $nim, $nip);
        $existing_stmt->execute();
        $existing_result = $existing_stmt->get_result();

        if ($existing_result->num_rows > 0) {
            $existing_data = $existing_result->fetch_assoc();
            // Update existing record with dosen nilai
            $stmt = $conn->prepare("UPDATE menilai_dosen SET nilai_dosen1 = ?, nilai_dosen2 = ?, nilai_dosen3 = ?, catatan_dosen = ? WHERE id = ?");
            $stmt->bind_param("dddsi", $nilai_dosen1, $nilai_dosen2, $nilai_dosen3, $catatan_dosen, $existing_data['id']);
            if ($stmt->execute()) {
                $success_message = 'Nilai dosen berhasil diperbarui.';
                $_SESSION['nilai_message'] = $success_message;
            } else {
                $message = 'Gagal memperbarui nilai dosen.';
            }
        } else {
            // Insert new record
            $stmt = $conn->prepare("INSERT INTO menilai_dosen (nip, nim, nilai_dosen1, nilai_dosen2, nilai_dosen3, catatan_dosen) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssddds", $nip, $nim, $nilai_dosen1, $nilai_dosen2, $nilai_dosen3, $catatan_dosen);
            if ($stmt->execute()) {
                $success_message = 'Nilai dosen berhasil ditambahkan.';
                $_SESSION['nilai_message'] = $success_message;
            } else {
                $message = 'Gagal menambahkan nilai dosen.';
            }
        }
        $existing_stmt->close();
        $stmt->close();
    }
}

$conn->close();
?>
<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-plus me-2"></i>Tambah Nilai Mahasiswa</h2>
  <p class="text-muted mb-4">Input nilai mahasiswa KP yang bimbingan</p>

  <?php if ($message): ?>
    <div class="alert alert-info"><?php echo $message; ?></div>
  <?php endif; ?>

      <form method="POST" class="needs-validation" novalidate id="nilaiForm">
        <input type="hidden" name="add_nilai" value="1">
        <div class="row">
          <div class="col-md-12 mb-3">
            <label for="nim" class="form-label fw-bold">Mahasiswa <span class="text-danger">*</span></label>
            <select class="form-select select-search-aktif" id="nim" name="nim" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
              <option value="">Ketik NIM atau Nama Mahasiswa</option>
              <?php foreach ($mahasiswa_data as $mhs): ?>
                <option value="<?php echo $mhs['nim']; ?>" data-mitra="<?php echo $mhs['id_mitra']; ?>" data-judul="<?php echo htmlspecialchars($mhs['judul_kp']); ?>" data-mitra-nama="<?php echo htmlspecialchars($mhs['nama_mitra']); ?>">
                  <?php echo htmlspecialchars($mhs['nama_mhs'] . ' (' . $mhs['nim'] . ') - ' . $mhs['judul_kp']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Mahasiswa wajib dipilih.</div>
            <div class="form-text">Pilih mahasiswa yang ingin diberi nilai</div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-12 mb-3">
            <label for="nama_mitra" class="form-label fw-bold">Mitra</label>
            <input type="text" class="form-control" id="nama_mitra" readonly>
            <input type="hidden" id="id_mitra_hidden" name="id_mitra">
            <div class="form-text">Mitra akan otomatis terisi berdasarkan mahasiswa yang dipilih</div>
          </div>
        </div>


        <h5 class="mb-3 text-primary"><i class="fas fa-star me-2"></i>Nilai Dosen</h5>
        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="nilai_dosen1" class="form-label fw-bold">Nilai 1</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_dosen1" name="nilai_dosen1">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
          <div class="col-md-4 mb-3">
            <label for="nilai_dosen2" class="form-label fw-bold">Nilai 2</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_dosen2" name="nilai_dosen2">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
          <div class="col-md-4 mb-3">
            <label for="nilai_dosen3" class="form-label fw-bold">Nilai 3</label>
            <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_dosen3" name="nilai_dosen3">
            <div class="form-text">Range: 0.00 - 100.00 (Opsional)</div>
          </div>
        </div>

        <div class="mb-4">
          <label for="catatan_dosen" class="form-label fw-bold">Catatan Dosen</label>
          <textarea class="form-control" id="catatan_dosen" name="catatan_dosen" rows="4" placeholder="Tambahkan catatan atau feedback untuk mahasiswa..."></textarea>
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
            theme: 'bootstrap'
        });
    } else {
        console.warn("Select2 library not found. Searchable dropdown is disabled.");
    }
});

// Auto-fill mitra and show info when mahasiswa is selected
document.getElementById('nim').addEventListener('change', function() {
  const selectedOption = this.options[this.selectedIndex];
  const mitraId = selectedOption.getAttribute('data-mitra');
  const judulKp = selectedOption.getAttribute('data-judul');
  const namaMitra = selectedOption.getAttribute('data-mitra-nama');

  // Update mitra fields
  document.getElementById('nama_mitra').value = namaMitra || '-';
  document.getElementById('id_mitra_hidden').value = mitraId || '';

  // Show info section
  document.getElementById('judulKp').textContent = judulKp || '-';
  document.getElementById('namaMitra').textContent = namaMitra || '-';
  document.getElementById('infoSection').style.display = 'block';
});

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
