<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

$conn = getDBConnection();

$id_detail = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_detail <= 0) {
    header('Location: ?menu=monitoring');
    exit();
}

// Ambil data detail + monitoring
$stmt = $conn->prepare("SELECT md.*, m.nim, mah.nama_mhs 
                        FROM monitoring_detail md
                        JOIN monitoring m ON md.id_monitoring = m.id
                        JOIN mahasiswa mah ON m.nim = mah.nim
                        WHERE md.id = ?");
$stmt->bind_param("i", $id_detail);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    header('Location: ?menu=monitoring');
    exit();
}

$data = $result->fetch_assoc();
$stmt->close();

$message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pertemuan_ke = intval($_POST['pertemuan_ke'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $agenda = htmlspecialchars(trim($_POST['agenda'] ?? ''), ENT_QUOTES, 'UTF-8');
    $catatan = htmlspecialchars(trim($_POST['catatan'] ?? ''), ENT_QUOTES, 'UTF-8');
    $status = in_array($_POST['status'] ?? '', ['pengajuan', 'revisi', 'disetujui']) ? $_POST['status'] : 'pengajuan';

    if ($pertemuan_ke <= 0 || empty($agenda)) {
        $message = 'Pertemuan ke dan agenda wajib diisi.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $message = 'Format tanggal tidak valid.';
    } else {
        $upload_dir = '../../public/upload/monitoring/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $file_name = $data['file_monitoring']; // default: file lama
        if (!empty($_FILES['file_monitoring']['name'])) {
            $file = $_FILES['file_monitoring'];
            if ($file['error'] === UPLOAD_ERR_OK) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                if ($mime !== 'application/pdf') {
                    $message = 'File harus dalam format PDF.';
                } else {
                    $nim = preg_replace('/[^a-zA-Z0-9]/', '', $data['nim']);
                    $tgl_sanitized = str_replace('-', '', $tanggal);
                    $file_name = "{$nim}_monitoring_{$tgl_sanitized}.pdf";
                    $target = $upload_dir . $file_name;

                    // hapus file lama kalau ada
                    if (!empty($data['file_monitoring']) && file_exists($upload_dir . $data['file_monitoring'])) {
                        unlink($upload_dir . $data['file_monitoring']);
                    }

                    if (!move_uploaded_file($file['tmp_name'], $target)) {
                        $message = 'Gagal menyimpan file baru.';
                    }
                }
            } else {
                $message = 'Terjadi kesalahan saat upload file.';
            }
        }

        if (empty($message)) {
            $stmt = $conn->prepare("UPDATE monitoring_detail 
                SET pertemuan_ke=?, tanggal=?, agenda=?, file_monitoring=?, catatan=?, status=? 
                WHERE id=?");
            $stmt->bind_param("isssssi", $pertemuan_ke, $tanggal, $agenda, $file_name, $catatan, $status, $id_detail);

            if ($stmt->execute()) {
                $success_message = 'Detail monitoring berhasil diperbarui.';
            } else {
                $message = 'Gagal memperbarui data.';
            }
            $stmt->close();
        }
    }
}

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>

<div class="py-4">
  <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h2 class="fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Detail Monitoring</h2>
      <p class="text-muted mb-0">Mahasiswa: <?= h($data['nim']) ?> - <?= h($data['nama_mhs']) ?></p>
    </div>
    <a href="?menu=monitoring_detail&id=<?= $data['id_monitoring'] ?>" class="btn btn-secondary">
      <i class="fas fa-arrow-left me-2"></i>Kembali
    </a>
  </div>

  <div class="card p-3 bg-light">
    <?php if ($message && !$success_message): ?>
      <div class="alert alert-info"><?= h($message) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="mb-3">
        <label for="pertemuan_ke" class="form-label">Pertemuan Ke</label>
        <input type="number" class="form-control" id="pertemuan_ke" name="pertemuan_ke" min="1" required
               value="<?= h($data['pertemuan_ke']) ?>">
      </div>

      <div class="mb-3">
        <label for="tanggal" class="form-label">Tanggal</label>
        <input type="date" class="form-control" id="tanggal" name="tanggal"
               value="<?= h($data['tanggal']) ?>">
      </div>

      <div class="mb-3">
        <label for="agenda" class="form-label">Agenda</label>
        <input type="text" class="form-control" id="agenda" name="agenda" required
               value="<?= h($data['agenda']) ?>">
      </div>

      <div class="mb-3">
        <label for="file_monitoring" class="form-label">File Monitoring (PDF only)</label>
        <?php if (!empty($data['file_monitoring'])): ?>
          <p class="small text-muted mb-1">File saat ini: 
            <a href="../../public/upload/monitoring/<?= h($data['file_monitoring']) ?>" target="_blank">
              <?= h($data['file_monitoring']) ?>
            </a>
          </p>
        <?php endif; ?>
        <input type="file" class="form-control" id="file_monitoring" name="file_monitoring" accept="application/pdf">
      </div>

      <div class="mb-3">
        <label for="catatan" class="form-label">Catatan</label>
        <textarea class="form-control" id="catatan" name="catatan" rows="3"><?= h($data['catatan']) ?></textarea>
      </div>

      <div class="mb-3">
        <label for="status" class="form-label">Status</label>
        <select class="form-select" id="status" name="status">
          <option value="pengajuan" <?= $data['status'] === 'pengajuan' ? 'selected' : '' ?>>Pengajuan</option>
          <option value="revisi" <?= $data['status'] === 'revisi' ? 'selected' : '' ?>>Revisi</option>
          <option value="disetujui" <?= $data['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
    </form>
  </div>
</div>

<!-- MODAL ERROR -->
<?php if ($message && !$success_message): ?>
<div id="errorModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-body text-center">
        <i class="fas fa-times-circle text-danger" style="font-size: 3rem;"></i>
        <h5 class="mt-3"><?= h($message) ?></h5>
        <p>Silakan perbaiki kesalahan dan coba lagi.</p>
      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-danger" onclick="closeErrorModal()">Tutup</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- MODAL SUCCESS -->
<?php if ($success_message): ?>
<div id="successModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-body text-center">
        <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
        <h5 class="mt-3"><?= h($success_message) ?></h5>
        <p>Halaman akan otomatis kembali dalam 2 detik...</p>
      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-primary" onclick="redirectNow()">OK</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  <?php if ($success_message): ?>
    const successModalEl = document.getElementById('successModal');
    const successModal = new bootstrap.Modal(successModalEl);
    successModal.show();

    setTimeout(() => {
      successModal.hide();
      window.location.href = '?menu=monitoring_detail&id=<?= $data['id_monitoring'] ?>';
    }, 2000);

    window.redirectNow = function () {
      successModal.hide();
      window.location.href = '?menu=monitoring_detail&id=<?= $data['id_monitoring'] ?>';
    };
  <?php endif; ?>

  <?php if ($message && !$success_message): ?>
    const errorModalEl = document.getElementById('errorModal');
    const errorModal = new bootstrap.Modal(errorModalEl);
    errorModal.show();
    window.closeErrorModal = function () {
      errorModal.hide();
    };
  <?php endif; ?>
});
</script>
