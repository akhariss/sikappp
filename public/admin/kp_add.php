<?php
ob_start();
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$success_message = '';
$conn = getDBConnection();

// Fetch mahasiswa list
$mahasiswa_list = [];
$mhs_query = "SELECT nim, nama_mhs FROM mahasiswa ORDER BY nama_mhs ASC";
$mhs_result = $conn->query($mhs_query);
if ($mhs_result) {
    while ($row = $mhs_result->fetch_assoc()) {
        $mahasiswa_list[] = $row;
    }
    $mhs_result->free();
}

// Fetch dosen list
$dosen_list = [];
$dosen_query = "SELECT nip, nama_dosen FROM dosen ORDER BY nama_dosen ASC";
$dosen_result = $conn->query($dosen_query);
if ($dosen_result) {
    while ($row = $dosen_result->fetch_assoc()) {
        $dosen_list[] = $row;
    }
    $dosen_result->free();
}

// Fetch mitra list
$mitra_list = [];
$mitra_query = "SELECT id, nama_mitra, pj FROM mitra ORDER BY nama_mitra ASC";
$mitra_result = $conn->query($mitra_query);
if ($mitra_result) {
    while ($row = $mitra_result->fetch_assoc()) {
        $mitra_list[] = $row;
    }
    $mitra_result->free();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nim = isset($_POST['nim']) ? trim($_POST['nim']) : '';
    $nip = isset($_POST['nip']) ? trim($_POST['nip']) : '';
    $id_mitra = isset($_POST['id_mitra']) ? trim($_POST['id_mitra']) : '';
    $judul_kp = isset($_POST['judul_kp']) ? trim($_POST['judul_kp']) : '';
    $status_kp = isset($_POST['status_kp']) ? trim($_POST['status_kp']) : '';

    $upload_dir = dirname(__DIR__) . '/upload/persetujuan/';

    // Check required fields including mitra and file_persetujuan
    if (empty($nim) || empty($nip) || empty($judul_kp) || empty($status_kp) || empty($id_mitra) || !isset($_FILES['file_persetujuan']) || $_FILES['file_persetujuan']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Mahasiswa, Dosen, Judul, Status, Mitra, dan File Persetujuan wajib diisi dan diupload.';
    } elseif ($_FILES['file_persetujuan']['type'] !== 'application/pdf') {
        $message = 'File harus berupa PDF.';
    } elseif ($_FILES['file_persetujuan']['size'] > 5000000) { // 5MB limit
        $message = 'File terlalu besar. Maksimal 5MB.';
    } elseif (strtolower(pathinfo($_FILES['file_persetujuan']['name'], PATHINFO_EXTENSION)) !== 'pdf') {
        $message = 'File harus memiliki ekstensi .pdf.';
    } else {
        // Check if student has active KP
        $stmt_check = $conn->prepare("SELECT id FROM kp WHERE nim = ? AND status_kp NOT IN ('selesai', 'ditolak')");
        $stmt_check->bind_param("s", $nim);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows > 0) {
            // Check if any KP with status 'berjalan' exists for this student
            $stmt_status = $conn->prepare("SELECT id FROM kp WHERE nim = ? AND status_kp = 'berjalan'");
            $stmt_status->bind_param("s", $nim);
            $stmt_status->execute();
            $result_status = $stmt_status->get_result();
            if ($result_status->num_rows > 0) {
                $message = 'Mahasiswa dengan NIM ' . htmlspecialchars($nim) . ' masih memiliki KP dengan status "berjalan" sehingga tidak dapat mendaftar KP baru.';
            } else {
                // Allow if KP status is pengajuan, persetujuan, etc.
                // Proceed with insert
                $stmt_status->close();
                // Insert KP
                $stmt = $conn->prepare("INSERT INTO kp (nim, judul_kp, nip, status_kp) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nim, $judul_kp, $nip, $status_kp);
                if ($stmt->execute()) {
                    $kp_id = $conn->insert_id;
                    $update_query_parts = [];
                    $bind_types = "";
                    $bind_params = [];

                    // Update mitra details if selected
                    if (!empty($id_mitra)) {
                        $stmt_mitra = $conn->prepare("SELECT pj, kontak_pj, alamat, bidang FROM mitra WHERE id = ?");
                        $stmt_mitra->bind_param("i", $id_mitra);
                        $stmt_mitra->execute();
                        $mitra_data = $stmt_mitra->get_result()->fetch_assoc();
                        $stmt_mitra->close();

                        if ($mitra_data) {
                            $update_query_parts[] = "id_mitra = ?";
                            $update_query_parts[] = "pj = ?";
                            $update_query_parts[] = "kontak_pj = ?";
                            $update_query_parts[] = "alamat = ?";
                            $update_query_parts[] = "bidang = ?";
                            $bind_types .= "issss";
                            $bind_params = array_merge($bind_params, [$id_mitra, $mitra_data['pj'], $mitra_data['kontak_pj'], $mitra_data['alamat'], $mitra_data['bidang']]);
                        }
                    }

                    // Handle file upload
                    $file_temp = $_FILES['file_persetujuan']['tmp_name'];
                    $file_ext = pathinfo($_FILES['file_persetujuan']['name'], PATHINFO_EXTENSION);
                    $new_file_name = $nim . '_persetujuan_' . $kp_id . '.' . $file_ext;
                    $target_file = $upload_dir . $new_file_name;

                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    if (move_uploaded_file($file_temp, $target_file)) {
                        $update_query_parts[] = "file_persetujuan = ?";
                        $bind_types .= "s";
                        $bind_params[] = $new_file_name;
                    } else {
                        $message = 'Gagal memindahkan file upload. Data KP tetap tersimpan.';
                    }

                    // Final update KP with mitra and file info
                    if (!empty($update_query_parts)) {
                        $set_clause = implode(', ', $update_query_parts);
                        $update_kp_query = "UPDATE kp SET {$set_clause} WHERE id = ?";
                        $bind_types .= "i";
                        $bind_params[] = $kp_id;

                        $stmt_update = $conn->prepare($update_kp_query);
                        $stmt_update->bind_param($bind_types, ...$bind_params);
                        $stmt_update->execute();
                        $stmt_update->close();
                    }

                    $success_message = 'Data KP berhasil ditambahkan.';
                } else {
                    $message = 'Gagal menyimpan data KP: ' . $conn->error;
                }
                $stmt->close();
            }
        } else {
            // Insert KP
            $stmt = $conn->prepare("INSERT INTO kp (nim, judul_kp, nip, status_kp) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nim, $judul_kp, $nip, $status_kp);
            if ($stmt->execute()) {
                $kp_id = $conn->insert_id;
                $update_query_parts = [];
                $bind_types = "";
                $bind_params = [];

                // Update mitra details if selected
                if (!empty($id_mitra)) {
                    $stmt_mitra = $conn->prepare("SELECT pj, kontak_pj, alamat, bidang FROM mitra WHERE id = ?");
                    $stmt_mitra->bind_param("i", $id_mitra);
                    $stmt_mitra->execute();
                    $mitra_data = $stmt_mitra->get_result()->fetch_assoc();
                    $stmt_mitra->close();

                    if ($mitra_data) {
                        $update_query_parts[] = "id_mitra = ?";
                        $update_query_parts[] = "pj = ?";
                        $update_query_parts[] = "kontak_pj = ?";
                        $update_query_parts[] = "alamat = ?";
                        $update_query_parts[] = "bidang = ?";
                        $bind_types .= "issss";
                        $bind_params = array_merge($bind_params, [$id_mitra, $mitra_data['pj'], $mitra_data['kontak_pj'], $mitra_data['alamat'], $mitra_data['bidang']]);
                    }
                }

                // Handle file upload
                $file_temp = $_FILES['file_persetujuan']['tmp_name'];
                $file_ext = pathinfo($_FILES['file_persetujuan']['name'], PATHINFO_EXTENSION);
                $new_file_name = $nim . '_persetujuan_' . $kp_id . '.' . $file_ext;
                $target_file = $upload_dir . $new_file_name;

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (move_uploaded_file($file_temp, $target_file)) {
                    $update_query_parts[] = "file_persetujuan = ?";
                    $bind_types .= "s";
                    $bind_params[] = $new_file_name;
                } else {
                    $message = 'Gagal memindahkan file upload. Data KP tetap tersimpan.';
                }

                // Final update KP with mitra and file info
                if (!empty($update_query_parts)) {
                    $set_clause = implode(', ', $update_query_parts);
                    $update_kp_query = "UPDATE kp SET {$set_clause} WHERE id = ?";
                    $bind_types .= "i";
                    $bind_params[] = $kp_id;

                    $stmt_update = $conn->prepare($update_kp_query);
                    $stmt_update->bind_param($bind_types, ...$bind_params);
                    $stmt_update->execute();
                    $stmt_update->close();
                }

                $success_message = 'Data KP berhasil ditambahkan.';
            } else {
                $message = 'Gagal menyimpan data KP: ' . $conn->error;
            }
            $stmt->close();
        }
        $stmt_check->close();
    }
}

$status_options = ['pengajuan', 'berjalan', 'selesai', 'ditolak', 'diterima'];
?>

<div class="py-4">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div class="flex-grow-1 min-w-0">
            <h2 class="fw-bold text-primary"><i class="fas fa-plus-circle me-2"></i>Tambah Data KP</h2>
            <p class="text-muted mb-0 text-truncate">Tambahkan data Kerja Praktik baru</p>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="index.php?menu=kp" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>

    <?php if ($message): ?>
    <div id="errorModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-body text-center">
            <i class="fas fa-times-circle text-danger" style="font-size: 3rem;"></i>
            <h5 class="mt-3"><?php echo $message; ?></h5>
            <p>Silakan perbaiki kesalahan dan coba lagi.</p>
          </div>
          <div class="modal-footer justify-content-center">
            <button type="button" class="btn btn-danger" onclick="closeErrorModal()">Tutup</button>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    <?php elseif ($success_message): ?>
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

    <div class="card-modern p-4 shadow-sm rounded-3 bg-white">
        <form method="POST" class="needs-validation" enctype="multipart/form-data" novalidate>
            <div class="row g-4">
                <div class="col-md-12 mb-3">
                    <label for="nim" class="form-label fw-semibold fs-6">Mahasiswa (NIM - Nama) <span class="text-danger">*</span></label>
    <select class="form-select select-search-aktif" id="nim" name="nim" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
        <option value="">Ketik NIM atau Nama Mahasiswa</option>
        <?php foreach ($mahasiswa_list as $mhs): ?>
            <option value="<?php echo htmlspecialchars($mhs['nim']); ?>" <?php echo (isset($_POST['nim']) && $_POST['nim'] === $mhs['nim']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($mhs['nim'] . ' - ' . $mhs['nama_mhs']); ?>
            </option>
        <?php endforeach; ?>
    </select>
                    <div class="invalid-feedback">Mahasiswa wajib dipilih.</div>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="nip" class="form-label fw-semibold fs-6">Dosen Pembimbing <span class="text-danger">*</span></label>
    <select class="form-select select-search-aktif" id="nip" name="nip" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
        <option value="">Ketik NIP atau Nama Dosen</option>
        <?php foreach ($dosen_list as $dosen): ?>
            <option value="<?php echo htmlspecialchars($dosen['nip']); ?>" <?php echo (isset($_POST['nip']) && $_POST['nip'] === $dosen['nip']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($dosen['nip'] . ' - ' . $dosen['nama_dosen']); ?>
            </option>
        <?php endforeach; ?>
    </select>
                    <div class="invalid-feedback">Dosen Pembimbing wajib dipilih.</div>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="id_mitra" class="form-label fw-semibold fs-6">Mitra <span class="text-danger">*</span></label>
    <select class="form-select select-search-aktif" id="id_mitra" name="id_mitra" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
        <option value="">Ketik Nama Mitra atau PJ</option>
        <?php foreach ($mitra_list as $mitra): ?>
            <option value="<?php echo htmlspecialchars($mitra['id']); ?>" <?php echo (isset($_POST['id_mitra']) && $_POST['id_mitra'] == $mitra['id']) ? 'selected' : ''; ?>>
                <?php 
                    $mitra_display = $mitra['nama_mitra'];
                    if (!empty($mitra['pj'])) {
                        $mitra_display .= ' - PJ: ' . $mitra['pj'];
                    }
                    echo htmlspecialchars($mitra_display); 
                ?>
            </option>
        <?php endforeach; ?>
    </select>
                </div>

                <div class="col-md-12 mb-3">
                    <label for="judul_kp" class="form-label fw-semibold fs-6">Judul Kerja Praktik <span class="text-danger">*</span></label>
<input type="text" class="form-control" id="judul_kp" name="judul_kp" value="<?php echo isset($_POST['judul_kp']) ? htmlspecialchars($_POST['judul_kp']) : ''; ?>" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
<div class="invalid-feedback">Judul KP wajib diisi.</div>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="status_kp" class="form-label fw-semibold fs-6">Status KP <span class="text-danger">*</span></label>
<select class="form-select" id="status_kp" name="status_kp" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
    <?php foreach ($status_options as $status): ?>
        <option value="<?php echo $status; ?>" <?php echo (!isset($_POST['status_kp']) && $status === 'pengajuan') || (isset($_POST['status_kp']) && $_POST['status_kp'] === $status) ? 'selected' : ''; ?>>
            <?php echo $status; ?>
        </option>
    <?php endforeach; ?>
</select>
                    <div class="invalid-feedback">Status KP wajib dipilih.</div>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="file_persetujuan" class="form-label fw-semibold fs-6">File Persetujuan KP (PDF) <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" id="file_persetujuan" name="file_persetujuan" accept=".pdf" required style="padding: 6px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-modern btn-primary">
                    <i class="fas fa-save me-2"></i>Simpan Data KP
                </button>
                <a href="index.php?menu=kp" class="btn btn-secondary">Batal</a>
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
})();

// Initialize Select2 for searchable dropdowns
document.addEventListener('DOMContentLoaded', function() {
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
        $('.select-search-aktif').select2({
            placeholder: "Ketik untuk mencari dan memilih dari daftar...",
            allowClear: true,
            theme: 'bootstrap'
        });

        // Set selected values for Select2 after initialization
        <?php if (isset($_POST['nim'])): ?>
        $('#nim').val('<?php echo addslashes($_POST['nim']); ?>').trigger('change');
        <?php endif; ?>
        <?php if (isset($_POST['nip'])): ?>
        $('#nip').val('<?php echo addslashes($_POST['nip']); ?>').trigger('change');
        <?php endif; ?>
        <?php if (isset($_POST['id_mitra'])): ?>
        $('#id_mitra').val('<?php echo addslashes($_POST['id_mitra']); ?>').trigger('change');
        <?php endif; ?>

    } else {
        console.warn("Select2 library not found. Searchable dropdown is disabled.");
    }
});

function closeErrorModal() {
    const modal = document.getElementById('errorModal');
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }
}

<?php if ($success_message): ?>
setTimeout(function() {
    window.location.href = 'index.php?menu=kp';
}, 2000);

function redirectNow() {
    window.location.href = 'index.php?menu=kp';
}
<?php endif; ?>
</script>
