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

$conn = getDBConnection();

$message = '';
$success_message = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?menu=kp');
    exit();
}

$kp_id = intval($_GET['id']);

// Fetch KP data
$stmt = $conn->prepare("SELECT kp.*, mahasiswa.nama_mhs, dosen.nama_dosen, mitra.nama_mitra, mitra.pj FROM kp 
    LEFT JOIN mahasiswa ON kp.nim = mahasiswa.nim
    LEFT JOIN dosen ON kp.nip = dosen.nip
    LEFT JOIN mitra ON kp.id_mitra = mitra.id
    WHERE kp.id = ?");
$stmt->bind_param("i", $kp_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    header('Location: index.php?menu=kp');
    exit();
}
$kp_data = $result->fetch_assoc();
$stmt->close();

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

$status_options = ['pengajuan', 'berjalan', 'selesai', 'ditolak', 'diterima'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nim = isset($_POST['nim']) ? trim($_POST['nim']) : '';
    $nip = isset($_POST['nip']) ? trim($_POST['nip']) : '';
    $id_mitra = isset($_POST['id_mitra']) ? trim($_POST['id_mitra']) : '';
    $judul_kp = isset($_POST['judul_kp']) ? trim($_POST['judul_kp']) : '';
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';
    $status_kp = isset($_POST['status_kp']) ? trim($_POST['status_kp']) : '';

    $upload_dir = dirname(__DIR__) . '/upload/persetujuan/';

    // Sanitize inputs to prevent XSS
    $nim = htmlspecialchars($nim, ENT_QUOTES, 'UTF-8');
    $nip = htmlspecialchars($nip, ENT_QUOTES, 'UTF-8');
    $id_mitra = htmlspecialchars($id_mitra, ENT_QUOTES, 'UTF-8');
    $judul_kp = htmlspecialchars($judul_kp, ENT_QUOTES, 'UTF-8');
    $keterangan = htmlspecialchars($keterangan, ENT_QUOTES, 'UTF-8');
    $status_kp = htmlspecialchars($status_kp, ENT_QUOTES, 'UTF-8');

    // Validate required fields and file if uploaded
    if (empty($nim) || empty($nip) || empty($judul_kp) || empty($status_kp) || empty($id_mitra)) {
        $message = 'Mahasiswa, Dosen, Judul, Status, dan Mitra wajib diisi.';
    } elseif (isset($_FILES['file_persetujuan']) && $_FILES['file_persetujuan']['error'] !== UPLOAD_ERR_NO_FILE) {
        // File uploaded, validate it
        if ($_FILES['file_persetujuan']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Error saat upload file.';
        } elseif ($_FILES['file_persetujuan']['type'] !== 'application/pdf') {
            $message = 'File harus berupa PDF.';
        } elseif ($_FILES['file_persetujuan']['size'] > 5000000) {
            $message = 'File terlalu besar. Maksimal 5MB.';
        } elseif (strtolower(pathinfo($_FILES['file_persetujuan']['name'], PATHINFO_EXTENSION)) !== 'pdf') {
            $message = 'File harus memiliki ekstensi .pdf.';
        }
    }

    if (empty($message)) {
        // Update KP data
        $update_query_parts = [];
        $bind_types = "";
        $bind_params = [];

        $update_query_parts[] = "nim = ?";
        $update_query_parts[] = "judul_kp = ?";
        $update_query_parts[] = "keterangan = ?";
        $update_query_parts[] = "nip = ?";
        $update_query_parts[] = "status_kp = ?";
        $update_query_parts[] = "id_mitra = ?";

        $bind_types .= "sssssi";
        $bind_params = array_merge($bind_params, [$nim, $judul_kp, $keterangan, $nip, $status_kp, $id_mitra]);

        // Update mitra details if selected
        $stmt_mitra = $conn->prepare("SELECT pj, kontak_pj, alamat, bidang FROM mitra WHERE id = ?");
        $stmt_mitra->bind_param("i", $id_mitra);
        $stmt_mitra->execute();
        $mitra_data = $stmt_mitra->get_result()->fetch_assoc();
        $stmt_mitra->close();

        if ($mitra_data) {
            $update_query_parts[] = "pj = ?";
            $update_query_parts[] = "kontak_pj = ?";
            $update_query_parts[] = "alamat = ?";
            $update_query_parts[] = "bidang = ?";
            $bind_types .= "ssss";
            $bind_params = array_merge($bind_params, [$mitra_data['pj'], $mitra_data['kontak_pj'], $mitra_data['alamat'], $mitra_data['bidang']]);
        }

        // Handle file upload if new file uploaded
        if (isset($_FILES['file_persetujuan']) && $_FILES['file_persetujuan']['error'] === UPLOAD_ERR_OK) {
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
                $message = 'Gagal memindahkan file upload.';
            }
        }

        if (empty($message)) {
            $set_clause = implode(', ', $update_query_parts);
            $update_kp_query = "UPDATE kp SET {$set_clause} WHERE id = ?";
            $bind_types .= "i";
            $bind_params[] = $kp_id;

            $stmt_update = $conn->prepare($update_kp_query);
            $stmt_update->bind_param($bind_types, ...$bind_params);
            if ($stmt_update->execute()) {
                $success_message = 'Data KP berhasil diperbarui.';
                // Refresh KP data after update
                $stmt = $conn->prepare("SELECT kp.*, mahasiswa.nama_mhs, dosen.nama_dosen, mitra.nama_mitra, mitra.pj FROM kp 
                    LEFT JOIN mahasiswa ON kp.nim = mahasiswa.nim
                    LEFT JOIN dosen ON kp.nip = dosen.nip
                    LEFT JOIN mitra ON kp.id_mitra = mitra.id
                    WHERE kp.id = ?");
                $stmt->bind_param("i", $kp_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $kp_data = $result->fetch_assoc();
                $stmt->close();
            } else {
                $message = 'Gagal memperbarui data KP: ' . $stmt_update->error;
            }
            $stmt_update->close();
        }
    }
}
?>

<div class="py-4">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div class="flex-grow-1 min-w-0">
            <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Data KP</h2>
            <p class="text-muted mb-0 text-truncate">Edit data Kerja Praktik</p>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="index.php?menu=kp" class="btn btn-outline-primary">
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
                            <option value="<?php echo htmlspecialchars($mhs['nim']); ?>" <?php 
                                $selected_nim = isset($_POST['nim']) ? $_POST['nim'] : $kp_data['nim'];
                                echo ($selected_nim === $mhs['nim']) ? 'selected' : ''; ?>>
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
                            <option value="<?php echo htmlspecialchars($dosen['nip']); ?>" <?php 
                                $selected_nip = isset($_POST['nip']) ? $_POST['nip'] : $kp_data['nip'];
                                echo ($selected_nip === $dosen['nip']) ? 'selected' : ''; ?>>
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
                            <option value="<?php echo htmlspecialchars($mitra['id']); ?>" <?php 
                                $selected_mitra = isset($_POST['id_mitra']) ? $_POST['id_mitra'] : $kp_data['id_mitra'];
                                echo ($selected_mitra == $mitra['id']) ? 'selected' : ''; ?>>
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
                    <input type="text" class="form-control" id="judul_kp" name="judul_kp" value="<?php echo isset($_POST['judul_kp']) ? htmlspecialchars($_POST['judul_kp']) : htmlspecialchars($kp_data['judul_kp']); ?>" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
                    <div class="invalid-feedback">Judul KP wajib diisi.</div>
                </div>

                <div class="col-md-12 mb-3">
                    <label for="keterangan" class="form-label fw-semibold fs-6">Keterangan</label>
                    <textarea class="form-control" id="keterangan" name="keterangan" rows="3" style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;"><?php echo isset($_POST['keterangan']) ? htmlspecialchars($_POST['keterangan']) : htmlspecialchars($kp_data['keterangan'] ?? ''); ?></textarea>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="status_kp" class="form-label fw-semibold fs-6">Status KP <span class="text-danger">*</span></label>
                    <select class="form-select" id="status_kp" name="status_kp" required style="padding: 10px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
                        <?php foreach ($status_options as $status): ?>
                            <?php 
                                $selected_status = isset($_POST['status_kp']) ? $_POST['status_kp'] : $kp_data['status_kp'];
                            ?>
                            <option value="<?php echo $status; ?>" <?php echo ($selected_status === $status) ? 'selected' : ''; ?>>
                                <?php echo $status; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Status KP wajib dipilih.</div>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="file_persetujuan" class="form-label fw-semibold fs-6">File Persetujuan KP (PDF) <span class="text-muted">(Kosongkan jika tidak ingin mengganti file)</span></label>
                    <input type="file" class="form-control" id="file_persetujuan" name="file_persetujuan" accept=".pdf" style="padding: 6px; font-size: 1rem; border-radius: 6px; border: 1px solid #ced4da;">
                    <?php if (!empty($kp_data['file_persetujuan'])): ?>
                        <?php
                            $file_path = dirname(__DIR__) . '/upload/persetujuan/' . $kp_data['file_persetujuan'];
                            if (file_exists($file_path)):
                                // Sanitize filename for URL
                                $safe_filename = rawurlencode($kp_data['file_persetujuan']);
                        ?>
                        <small class="text-muted">File saat ini: <a href="../upload/persetujuan/<?php echo $safe_filename; ?>" target="_blank"><?php echo htmlspecialchars($kp_data['file_persetujuan']); ?></a></small>
                        <?php else: ?>
                        <small class="text-muted">File saat ini: <?php echo htmlspecialchars($kp_data['file_persetujuan']); ?> (file tidak ditemukan di server)</small>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-modern btn-primary">
                    <i class="fas fa-save me-2"></i>Perbarui Data KP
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
        <?php 
        $selected_nim = isset($_POST['nim']) ? $_POST['nim'] : $kp_data['nim'];
        $selected_nip = isset($_POST['nip']) ? $_POST['nip'] : $kp_data['nip'];
        $selected_mitra = isset($_POST['id_mitra']) ? $_POST['id_mitra'] : $kp_data['id_mitra'];
        ?>
        $('#nim').val('<?php echo addslashes($selected_nim); ?>').trigger('change');
        $('#nip').val('<?php echo addslashes($selected_nip); ?>').trigger('change');
        $('#id_mitra').val('<?php echo addslashes($selected_mitra); ?>').trigger('change');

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
