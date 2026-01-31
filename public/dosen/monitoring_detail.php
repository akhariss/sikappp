<?php
if (session_status() == PHP_SESSION_NONE) session_start();
require_once '../../config.php';

// 🔒 Cek login & role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

$conn = getDBConnection();

// Ambil ID monitoring
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: ?menu=monitoring');
    exit();
}

/* ======================
   DELETE HANDLER FIXED
====================== */
$message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $delete_id = intval($_POST['id'] ?? 0);
    if ($delete_id > 0) {
        // Ambil file monitoring
        $stmt = $conn->prepare("SELECT file_monitoring FROM monitoring_detail WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $file_monitoring = $result->fetch_assoc()['file_monitoring'] ?? '';
        $stmt->close();

        // Hapus record dulu
        $stmt = $conn->prepare("DELETE FROM monitoring_detail WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $deleted = $stmt->execute();
        $stmt->close();

        if ($deleted) {
            // Cek apakah file masih dipakai record lain
            if (!empty($file_monitoring)) {
                $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM monitoring_detail WHERE file_monitoring = ?");
                $stmt->bind_param("s", $file_monitoring);
                $stmt->execute();
                $count = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
                $stmt->close();

                // Kalau tidak dipakai data lain, hapus fisiknya
                if ($count == 0 && file_exists("../../public/upload/monitoring/$file_monitoring")) {
                    unlink("../../public/upload/monitoring/$file_monitoring");
                }
            }

            $success_message = 'Detail monitoring berhasil dihapus.';
        } else {
            $message = 'Gagal menghapus detail monitoring.';
        }
    }
}

/* ======================
   AMBIL DATA MONITORING
====================== */
$stmt = $conn->prepare("
    SELECT m.*, mah.nama_mhs 
    FROM monitoring m 
    JOIN mahasiswa mah ON m.nim = mah.nim 
    WHERE m.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows != 1) {
    header('Location: ?menu=monitoring');
    exit();
}
$monitoring = $result->fetch_assoc();
$stmt->close();

// Ambil detail pertemuan
$stmt = $conn->prepare("SELECT * FROM monitoring_detail WHERE id_monitoring = ? ORDER BY pertemuan_ke ASC");
$stmt->bind_param("i", $id);
$stmt->execute();
$details = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function h($str) { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }
?>

<div class="py-4">
  <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h2 class="fw-bold text-primary"><i class="fas fa-eye me-2"></i>Detail Monitoring</h2>
      <p class="text-muted mb-0">Riwayat bimbingan mahasiswa dan catatan dosen pembimbing.</p>
    </div>

    <!-- 🔹 Tombol Responsif -->
    <div class="tombol-aksi">
      <a href="?menu=monitoring" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Kembali
      </a>
      <a href="?menu=add_monitoring_detail&id=<?= $id ?>" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Tambah Detail
      </a>
    </div>
  </div>

  <!-- ✅ Notifikasi Modal Animasi -->
  <?php if ($success_message): ?>
  <div id="successModal" class="modal fade show" style="display:block;" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-center p-3">
        <h5 class="mt-3 text-success"><?= h($success_message) ?></h5>
        <p>Halaman akan dimuat ulang dalam 2 detik...</p>
      </div>
    </div>
  </div>
  <div class="modal-backdrop fade show"></div>
  <?php elseif ($message): ?>
  <div id="errorModal" class="modal fade show" style="display:block;" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-center p-3">
        <img src="../../animation/error.gif" class="mx-auto mt-3" style="width:120px;">
        <h5 class="mt-3 text-danger"><?= h($message) ?></h5>
        <p>Silakan coba lagi nanti.</p>
      </div>
    </div>
  </div>
  <div class="modal-backdrop fade show"></div>
  <?php endif; ?>

  <!-- 📘 Info Monitoring -->
  <div class="card p-3 mb-4 bg-light">
    <h5 class="fw-bold text-primary mb-3">
      Monitoring Mahasiswa: <?= h($monitoring['nim']) ?> - <?= h($monitoring['nama_mhs']) ?>
    </h5>
    <div><strong>Judul KP:</strong> <?= h($monitoring['judul']) ?></div>
    <div><strong>Status Akhir:</strong>
      <span class="badge bg-<?= $monitoring['status_akhir'] === 'selesai' ? 'success' : 'warning' ?>">
        <?= ucfirst(h($monitoring['status_akhir'])) ?>
      </span>
    </div>
    <div><strong>Tanggal Mulai:</strong> <?= h($monitoring['tanggal_mulai']) ?></div>
  </div>

  <!-- 📋 Tabel Detail -->
  <div class="card p-3 bg-light">
    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle">
        <thead class="table-primary text-center">
          <tr>
            <th>Pertemuan Ke</th>
            <th>Tanggal</th>
            <th>Agenda</th>
            <th>File Monitoring</th>
            <th>Catatan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($details)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada detail monitoring.</td></tr>
          <?php else: ?>
            <?php foreach ($details as $d): ?>
              <tr>
                <td class="text-center"><?= h($d['pertemuan_ke']) ?></td>
                <td><?= h($d['tanggal']) ?></td>
                <td><?= h($d['agenda']) ?></td>
                <td>
                  <?php if (!empty($d['file_monitoring']) && file_exists('../../public/upload/monitoring/' . $d['file_monitoring'])): ?>
                    <a href="../../public/upload/monitoring/<?= h($d['file_monitoring']) ?>" target="_blank">Lihat File</a>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td><?= nl2br(h($d['catatan'])) ?></td>
                <td><?= h($d['status']) ?></td>
                <td>
                  <a href="?menu=edit_monitoring_detail&id=<?= $d['id'] ?>" class="btn btn-outline-primary btn-sm me-1">Edit</a>
                  <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(<?= $d['id'] ?>, '<?= h($d['agenda']) ?>')">Hapus</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ⚠️ Modal Konfirmasi -->
  <div class="modal fade" id="lottie-confirmation" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-center p-3">
      <img src="../../animation/arn.png" class="mx-auto mt-3" style="width:120px;">
        <p id="confirm-text" class="fw-bold mt-3 mb-2"></p>
        <div class="d-flex justify-content-center gap-3">
          <button id="confirm-yes" class="btn btn-danger">Ya, hapus</button>
          <button id="confirm-no" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let currentDeleteId = null;

function confirmDelete(id, name) {
  currentDeleteId = id;
  document.getElementById('confirm-text').textContent = `Yakin hapus data "${name}"?`;
  new bootstrap.Modal(document.getElementById('lottie-confirmation')).show();
}

document.getElementById('confirm-yes').addEventListener('click', () => {
  if (currentDeleteId) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    form.innerHTML = `<input name="action" value="delete"><input name="id" value="${currentDeleteId}">`;
    document.body.appendChild(form);
    form.submit();
  }
});

// ✅ Auto close modal success & reload halaman
<?php if ($success_message): ?>
setTimeout(() => {
  const modal = document.getElementById('successModal');
  if (modal) modal.style.display = 'none';
  const backdrop = document.querySelector('.modal-backdrop');
  if (backdrop) backdrop.remove();
  window.location.href = '?menu=monitoring_detail&id=<?= $id ?>';
}, 2000);
<?php endif; ?>
</script>

<style>
/* 🌐 Tombol responsif */
.tombol-aksi {
  display: flex;
  gap: 0.5rem;
}

/* Desktop */
@media (min-width: 769px) {
  .tombol-aksi {
    flex-direction: row;
  }
}

/* Mobile: tombol vertikal full width */
@media (max-width: 768px) {
  .tombol-aksi {
    flex-direction: column;
    width: 100%;
  }
  .tombol-aksi a {
    width: 100%;
  }
}
</style>
