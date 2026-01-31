<?php
if (session_status() == PHP_SESSION_NONE) session_start();
require_once '../../config.php';

// 🔒 Cek login & role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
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

// Ambil data mahasiswa untuk verifikasi
$stmt = $conn->prepare("SELECT nim FROM mahasiswa WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user_nim = $stmt->get_result()->fetch_assoc()['nim'] ?? null;
$stmt->close();

if (!$user_nim) {
    header('Location: ../../index.php');
    exit();
}

/* ======================
   AMBIL DATA MONITORING
====================== */
$stmt = $conn->prepare("
    SELECT m.*, d.nama_dosen
    FROM monitoring m
    JOIN dosen d ON m.nip = d.nip
    WHERE m.id = ? AND m.nim = ?
");
$stmt->bind_param("is", $id, $user_nim);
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
      <p class="text-muted mb-0">Riwayat bimbingan dan catatan dosen pembimbing.</p>
    </div>

    <!-- 🔹 Tombol Responsif -->
    <div class="tombol-aksi">
      <a href="index.php?menu=monitoring" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Kembali
      </a>
      <a href="index.php?menu=add_monitoring_detail&id=<?= $id ?>" class="btn btn-success">
        <i class="fas fa-plus me-2"></i>Tambah Detail
      </a>
    </div>
  </div>

  <!-- 📘 Info Monitoring -->
  <div class="card p-3 mb-4 bg-light">
    <h5 class="fw-bold text-primary mb-3">
      Monitoring: <?= h($monitoring['judul']) ?>
    </h5>
    <div><strong>Dosen Pembimbing:</strong> <?= h($monitoring['nama_dosen']) ?> (<?= h($monitoring['nip']) ?>)</div>
    <div><strong>Status Akhir:</strong>
      <span class="badge bg-<?= $monitoring['status_akhir'] === 'selesai' ? 'success' : 'warning' ?>">
        <?= ucfirst(h($monitoring['status_akhir'])) ?>
      </span>
    </div>
    <div><strong>Tanggal Mulai:</strong> <?= h($monitoring['tanggal_mulai']) ?></div>
  </div>

  <!-- 📋 Tabel Detail -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light">
    <div class="table-responsive">
      <table class="table align-middle table-hover table-sm" id="monitoringDetailTable" style="table-layout: fixed; width: 100%;">
        <thead class="table-primary">
          <tr>
            <th class="d-none d-md-table-cell" style="min-width: 100px;">Tanggal</th>
            <th class="d-none d-md-table-cell" style="min-width: 200px;">Catatan</th>
            <th class="d-none d-md-table-cell" style="min-width: 100px;">File</th>
            <th style="min-width: 80px;">Pertemuan</th>
            <th style="min-width: 200px;">Agenda</th>
            <th style="min-width: 100px;">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($details)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4 d-none d-md-table-row"></td></tr>
          <?php else: ?>
            <?php foreach ($details as $index => $d): ?>
              <tr>
                <td class="d-none d-md-table-cell"><?= h($d['tanggal']) ?></td>
                <td class="d-none d-md-table-cell"><?= nl2br(h($d['catatan'])) ?></td>
                <td class="d-none d-md-table-cell">
                  <?php if (!empty($d['file_monitoring']) && file_exists('../../public/upload/monitoring/' . $d['file_monitoring'])): ?>
                    <a href="../../public/upload/monitoring/<?= h($d['file_monitoring']) ?>" target="_blank">Lihat File</a>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td class="text-center"><?= h($d['pertemuan_ke']) ?></td>
                <td>
                  <button class="btn btn-link p-0 text-decoration-none d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#details-<?= $index ?>" aria-expanded="false" aria-controls="details-<?= $index ?>">
                    <?= h($d['agenda']) ?> <i class="fas fa-chevron-down"></i>
                  </button>
                  <span class="d-none d-md-inline"><?= h($d['agenda']) ?></span>
                </td>
                <td class="text-center">
                  <span class="badge bg-<?= $d['status'] === 'Selesai' ? 'success' : ($d['status'] === 'Berlangsung' ? 'warning' : 'primary') ?>">
                    <?= h($d['status']) ?>
                  </span>
                </td>
              </tr>
              <tr class="collapse d-md-none" id="details-<?= $index ?>">
                <td colspan="3" class="bg-light">
                  <div class="p-2">
                    <strong>Tanggal:</strong> <?= h($d['tanggal']) ?><br>
                    <strong>Catatan:</strong> <?= nl2br(h($d['catatan'])) ?><br>
                    <strong>File:</strong>
                    <?php if (!empty($d['file_monitoring']) && file_exists('../../public/upload/monitoring/' . $d['file_monitoring'])): ?>
                      <a href="../../public/upload/monitoring/<?= h($d['file_monitoring']) ?>" target="_blank">Lihat File</a>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if (empty($details)): ?>
      <div class="text-center py-5 text-muted d-md-none">
        <i class="fas fa-clipboard-list fa-3x mb-3 opacity-50"></i>
        <h5>Belum ada detail monitoring</h5>
        <p class="mb-0">Tambahkan detail pertemuan pertama Anda.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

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

/* Responsive adjustments for table */
@media (max-width: 767.98px) {
  #monitoringDetailTable thead tr th {
    font-size: 12px;
    padding: 6px 8px;
  }
  #monitoringDetailTable tbody tr td {
    font-size: 11px;
    padding: 6px 8px;
  }
  #monitoringDetailTable tbody tr td div.fw-bold {
    font-size: 13px;
  }
  #monitoringDetailTable tbody tr td small {
    font-size: 10px;
  }
  #monitoringDetailTable tbody tr td .btn-xs {
    font-size: 10px;
    padding: 2px 4px;
  }
  #monitoringDetailTable tbody tr td .d-flex.gap-1.flex-wrap {
    flex-wrap: wrap;
    gap: 4px;
  }
}
#monitoringDetailTable tbody tr td div.fw-bold.text-truncate {
  white-space: normal !important;
}
/* Make table more compact on larger screens */
@media (min-width: 768px) {
  #monitoringDetailTable thead tr th {
    font-size: 14px;
    padding: 8px 12px;
  }
  #monitoringDetailTable tbody tr td {
    font-size: 13px;
    padding: 8px 12px;
  }
}
</style>
