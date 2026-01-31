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

$query = "SELECT m.nama_mhs, m.nim, m.kontak_mhs, m.ipk, m.fakultas, m.jurusan, m.file_krs, m.file_khs,
          k.judul_kp, k.status_kp, k.file_persetujuan, d.nama_dosen, mt.nama_mitra, u.username
          FROM mahasiswa m
          JOIN users u ON m.user_id = u.id
          LEFT JOIN kp k ON m.nim = k.nim AND (k.status_kp = 'berjalan' OR k.status_kp = 'diterima')
          LEFT JOIN dosen d ON k.nip = d.nip
          LEFT JOIN mitra mt ON k.pj = mt.pj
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
?>

<style>
  /* Backgrounds */
  .card, .p-3.border.rounded-3.bg-light {
    background-color: transparent !important; /* Transparent background for tables */
    border: 1px solid #dee2e6; /* Thin border outline */
  }

  /* Headings */
  .judul-biru {
    color: #1a2a4a; /* Softer dark blue */
    font-weight: 700;
  }
  .judul-ijo {
    color: #145214; /* Deeper green */
    font-weight: 700;
  }
  .judul-kuning {
    color: #b38600; /* Darker gold */
    font-weight: 700;
  }

  /* Text */
  .isi-item {
    color: #212529; /* Dark gray for less harsh contrast */
    font-weight: 500;
  }

  /* Buttons */
  .btn-outline-primary {
    border-color: #145214;
    color: #145214;
  }
  .btn-outline-primary:hover {
    background-color: #145214;
    color: #fff;
  }
  .btn-outline-warning {
    border-color: #b38600;
    color: #b38600;
  }
  .btn-outline-warning:hover {
    background-color: #b38600;
    color: #fff;
  }

  /* Container padding for better spacing on small screens */
  .container.py-3 {
    padding-left: 0.5rem;
    padding-right: 0.5rem;
  }

  /* Add vertical spacing between sections */
  .row.g-4 > .col-12 {
    margin-bottom: 1rem;
  }

  /* Responsive tweaks */
  @media (max-width: 576px) {
    .d-flex.justify-content-between {
      flex-direction: row;
      gap: 0.25rem;
      justify-content: flex-start;
      align-items: center;
      margin-top: 0.25rem;
      margin-bottom: 0.25rem;
      margin-left: 0.25rem;
      margin-right: 0.25rem;
    }
    .d-flex.gap-2.flex-wrap {
      justify-content: flex-start;
    }
    /* Reduce padding in content boxes on mobile */
    .p-3.border.rounded-3.bg-light {
      padding: 0.5rem !important;
    }
    /* Adjust card padding and margin on mobile */
    .card.p-4 {
      padding: 0.75rem !important;
      margin: 0.25rem !important;
    }
    /* File links row: keep KRS and KHS side by side on mobile */
    .file-links-row > div {
      padding-left: 0.25rem;
      padding-right: 0.25rem;
    }
    /* Buttons in header: left and right aligned to corners */
    .d-flex.gap-2.flex-wrap {
      gap: 0 !important;
      justify-content: space-between;
    }
    .d-flex.gap-2.flex-wrap > a.btn:first-child {
      padding: 0.25rem 0.5rem;
      font-size: 0.8rem;
      white-space: nowrap;
      border-radius: 0;
      margin-right: auto;
    }
    .d-flex.gap-2.flex-wrap > a.btn:last-child {
      padding: 0.25rem 0.5rem;
      font-size: 0.8rem;
      white-space: nowrap;
      border-radius: 0;
      margin-left: auto;
    }
  }
</style>

<div class="container py-3">
  <div class="card p-4 shadow-sm rounded-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
      <h3 class="judul-biru fs-4"><i class="fas fa-user-graduate me-2"></i>Profil Mahasiswa</h3>
    </div>
    <div class="mb-3">
      <a href="?menu=edit_profile" class="btn btn-outline-primary btn-sm w-100">Edit Profil</a>
    </div>

    <div class="row g-4">
      <!-- INFORMASI UMUM -->
      <div class="col-12">
        <div class="p-3 border rounded-3 bg-light">
          <h5 class="judul-biru mb-3">Informasi Umum</h5>
          <div class="row g-3">
            <?php
            $info = [
              'Nama' => $profile['nama_mhs'],
              'NIM' => $profile['nim'],
              'Kontak' => $profile['kontak_mhs'],
              'IPK' => $profile['ipk'],
              'Fakultas' => $profile['fakultas'],
              'Jurusan' => $profile['jurusan']
            ];
            foreach ($info as $label => $value): ?>
            <div class="col-12 col-md-6">
              <div class="d-flex justify-content-between">
                <strong class="judul-biru"><?= htmlspecialchars($label) ?>:</strong>
                <span class="isi-item"><?= htmlspecialchars($value) ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- BERKAS PRIBADI -->
      <div class="col-12">
        <div class="p-3 border rounded-3 bg-light">
          <h5 class="judul-ijo mb-3">Berkas Pribadi</h5>
          <div class="row g-3 file-links-row">
            <div class="col-6 col-md-6">
              <div class="d-flex justify-content-between align-items-center">
                <strong class="isi-item">File KRS:</strong>
                <?php if (!empty($profile['file_krs'])): ?>
                  <a href="../upload/krs/<?= htmlspecialchars($profile['file_krs']) ?>" target="_blank" class="btn btn-outline-primary btn-md">Lihat File</a>
                <?php else: ?>
                  <span class="text-muted">Tidak ada file KRS</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-6 col-md-6">
              <div class="d-flex justify-content-between align-items-center">
                <strong class="isi-item">File KHS:</strong>
                <?php if (!empty($profile['file_khs'])): ?>
                  <a href="../upload/khs/<?= htmlspecialchars($profile['file_khs']) ?>" target="_blank" class="btn btn-outline-primary btn-md">Lihat File</a>
                <?php else: ?>
                  <span class="text-muted">Tidak ada file KHS</span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- INFORMASI KP -->
      <div class="col-12">
        <div class="p-3 border rounded-3 bg-light">
          <h5 class="judul-kuning mb-3">Informasi KP</h5>
          <div class="row g-3">
            <?php
            $kp = [
              'Judul KP' => $profile['judul_kp'] ?? '-',
              'Dosen Pembimbing' => $profile['nama_dosen'] ?? '-',
              'Status KP' => $profile['status_kp'] ?? '-',
              'Mitra' => $profile['nama_mitra'] ?? '-'
            ];
            foreach ($kp as $label => $value): ?>
            <div class="col-12 col-md-6">
              <div class="d-flex justify-content-between">
                <strong class="judul-kuning"><?= htmlspecialchars($label) ?>:</strong>
                <span class="isi-item"><?= htmlspecialchars($value) ?></span>
              </div>
            </div>
            <?php endforeach; ?>
            <div class="col-12">
              <div class="d-flex justify-content-between align-items-center">
                <strong class="judul-kuning">File Persetujuan:</strong>
                <?php if (!empty($profile['file_persetujuan'])): ?>
                  <a href="../upload/persetujuan/<?= htmlspecialchars($profile['file_persetujuan']) ?>" target="_blank" class="btn btn-outline-warning btn-md">Lihat File</a>
                <?php else: ?>
                  <span class="text-muted">Tidak ada file persetujuan</span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- INFORMASI PRIBADI -->
      <div class="col-12">
        <div class="p-3 border rounded-3 bg-light">
          <h5 class="judul-biru mb-3">Informasi Pribadi</h5>
          <div class="d-flex justify-content-between">
            <strong class="judul-biru">Username:</strong>
            <span class="isi-item"><?= htmlspecialchars($profile['username']) ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
