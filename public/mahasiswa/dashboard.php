<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Fetch profile data with KP info
$query = "SELECT m.nama_mhs, m.nim,
          k.judul_kp, d.nama_dosen, mt.nama_mitra, k.status_kp
          FROM mahasiswa m
          JOIN users u ON m.user_id = u.id
          LEFT JOIN kp k ON m.nim = k.nim AND (k.status_kp = 'berjalan' OR k.status_kp = 'diterima')
          LEFT JOIN dosen d ON k.nip = d.nip
          LEFT JOIN mitra mt ON k.pj = mt.pj
          WHERE m.user_id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->num_rows > 0 ? $result->fetch_assoc() : null;
$stmt->close();

// Fetch total KP registrations
$queryKP = "SELECT COUNT(*) as total FROM kp WHERE nim = (SELECT nim FROM mahasiswa WHERE user_id = ?)";
$stmtKP = $conn->prepare($queryKP);
$stmtKP->bind_param("i", $user_id);
$stmtKP->execute();
$resultKP = $stmtKP->get_result();
$totalKP = $resultKP->fetch_assoc()['total'] ?? 0;
$stmtKP->close();

// Fetch total monitoring entries
$queryMonitoring = "SELECT COUNT(*) as total FROM monitoring WHERE nim = (SELECT nim FROM mahasiswa WHERE user_id = ?)";
$stmtMonitoring = $conn->prepare($queryMonitoring);
$stmtMonitoring->bind_param("i", $user_id);
$stmtMonitoring->execute();
$resultMonitoring = $stmtMonitoring->get_result();
$totalMonitoring = $resultMonitoring->fetch_assoc()['total'] ?? 0;
$stmtMonitoring->close();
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
  <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold judul-biru fs-4"><i class="fas fa-home me-2"></i>Dashboard Mahasiswa</h2>
    </div>
  </div>

  <!-- Profile Section -->
  <div class="card p-3 shadow-sm rounded-4 bg-white mb-4">
    <h4 class="mb-2 judul-biru d-flex justify-content-between align-items-center">
      <span><i class="fas fa-user-graduate me-2"></i>Informasi Mahasiswa</span>
      <a href="index.php?menu=profile" class="btn btn-outline-primary btn-md">Lihat Profil</a>
    </h4>
    <table class="table table-borderless" style="border: 1px solid #dee2e6; border-radius: 0.375rem;">
      <thead style="background-color: transparent;">
        <tr>
          <th style="border: none;"></th>
          <th style="border: none;"></th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><strong class="judul-biru">Nama Mahasiswa:</strong></td>
          <td class="isi-item"><?php echo htmlspecialchars($profile['nama_mhs'] ?? '-'); ?></td>
        </tr>
        <tr>
          <td><strong class="judul-biru">NIM:</strong></td>
          <td class="isi-item"><?php echo htmlspecialchars($profile['nim'] ?? '-'); ?></td>
        </tr>
        <tr>
          <td><strong class="judul-biru">Judul KP:</strong></td>
          <td class="isi-item"><?php echo htmlspecialchars($profile['judul_kp'] ?? '-'); ?></td>
        </tr>
        <tr>
          <td><strong class="judul-biru">Dosen Pembimbing:</strong></td>
          <td class="isi-item"><?php echo htmlspecialchars($profile['nama_dosen'] ?? '-'); ?></td>
        </tr>
        <tr>
          <td><strong class="judul-biru">Mitra:</strong></td>
          <td class="isi-item"><?php echo htmlspecialchars($profile['nama_mitra'] ?? '-'); ?></td>
        </tr>
        <tr>
          <td><strong class="judul-biru">Status KP:</strong></td>
          <td class="isi-item"><?php echo htmlspecialchars($profile['status_kp'] ?? '-'); ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="row g-4">
    <div class="col-12 col-md-6 col-lg-4">
      <a href="index.php?menu=kp" class="text-decoration-none">
        <div class="card shadow-sm rounded-3 p-3 bg-light border border-primary">
          <div class="d-flex align-items-center gap-3">
            <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 50px; height: 50px;">
              <i class="fas fa-clipboard-list fa-lg"></i>
            </div>
            <div>
              <h5 class="mb-0 judul-biru">Total Pendaftaran KP</h5>
              <h3 class="fw-bold judul-biru"><?php echo $totalKP; ?></h3>
            </div>
          </div>
        </div>
      </a>
    </div>

    <div class="col-12 col-md-6 col-lg-4">
      <a href="index.php?menu=monitoring" class="text-decoration-none">
        <div class="card shadow-sm rounded-3 p-3 bg-light border border-success">
          <div class="d-flex align-items-center gap-3">
            <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 50px; height: 50px;">
              <i class="fas fa-chart-line fa-lg"></i>
            </div>
            <div>
              <h5 class="mb-0 judul-ijo">Total Monitoring KP</h5>
              <h3 class="fw-bold judul-ijo"><?php echo $totalMonitoring; ?></h3>
            </div>
          </div>
        </div>
      </a>
    </div>
  </div>
</div>
