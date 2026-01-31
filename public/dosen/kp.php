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
$conn = getDBConnection();

// Get dosen nip
$stmt = $conn->prepare("SELECT nip FROM dosen WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $dosen = $result->fetch_assoc();
    $nip = $dosen['nip'];
} else {
    // Handle error, perhaps redirect or set error
    header('Location: ../../index.php');
    exit();
}
$stmt->close();

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$query = "SELECT k.id, CONCAT(m.nim, ' - ', m.nama_mhs) AS mahasiswa, m.nim, m.fakultas, m.jurusan, m.kontak_mhs, m.ipk, k.judul_kp, mt.nama_mitra, mt.bidang, mt.kontak_pj, d.nama_dosen, k.pj, k.status_kp
          FROM kp k
          JOIN mahasiswa m ON k.nim = m.nim
          JOIN dosen d ON k.nip = d.nip
          LEFT JOIN mitra mt ON k.pj = mt.pj
          WHERE k.nip = ? AND k.status_kp IN ('diterima', 'berjalan', 'selesai')";

if ($status_filter !== 'all') {
    $query .= " AND k.status_kp = ?";
}

$query .= " ORDER BY FIELD(k.status_kp, 'diterima', 'berjalan', 'selesai'), m.nama_mhs, m.nim";

if ($status_filter === 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $nip);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $nip, $status_filter);
}

$stmt->execute();
$result = $stmt->get_result();
$kp_list = [];
while ($row = $result->fetch_assoc()) {
    $kp_list[] = $row;
}
$stmt->close();

// Display info notification if any
if (isset($_SESSION['kp_message'])) {
    $kp_message = $_SESSION['kp_message'];
    unset($_SESSION['kp_message']);
} else {
    $kp_message = '';
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-briefcase me-2"></i>Daftar KP - <?php echo htmlspecialchars($kp_list[0]['nama_dosen'] ?? '') . ' - ' . htmlspecialchars($nip); ?></h2>
      <p class="text-muted mb-0 text-truncate">Kelola data Kerja Praktik</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <!-- Additional buttons can be added here -->
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-briefcase"></i>Daftar KP <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Kelola data Kerja Praktik</p>
    </div>
  </div>

  <!-- Filter and Search -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
  <select id="statusFilter" class="form-select" style="min-width: 150px; height: 38px;">
    <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Semua Status</option>
    <option value="diterima" <?php echo $status_filter == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
    <option value="berjalan" <?php echo $status_filter == 'berjalan' ? 'selected' : ''; ?>>Berjalan</option>
    <option value="selesai" <?php echo $status_filter == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
  </select>
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama mahasiswa atau judul KP..." style="max-width: 300px; height: 38px;">
    <button class="btn btn-secondary w-100" onclick="refreshTable()">
      <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
  </div>
  <style>
    /* Responsive adjustments */
    @media (max-width: 767.98px) {
      #kpTable thead tr th {
        font-size: 12px;
        padding: 6px 8px;
      }
      #kpTable tbody tr td {
        font-size: 11px;
        padding: 6px 8px;
      }
      #kpTable tbody tr td div.fw-bold {
        font-size: 13px;
      }
      #kpTable tbody tr td small {
        font-size: 10px;
      }
      #kpTable tbody tr td .btn-xs {
        font-size: 10px;
        padding: 2px 4px;
      }
      #kpTable tbody tr td .d-flex.gap-1.flex-wrap {
        flex-wrap: wrap;
        gap: 4px;
      }
    }
    #kpTable tbody tr td div.fw-bold.text-truncate {
      white-space: normal !important;
    }
    #kpTable thead tr th:nth-child(2),
    #kpTable tbody tr td:nth-child(2) {
    }
  </style>

  <!-- Table -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light">
    <div class="table-responsive">
      <table class="table align-middle table-hover table-sm" id="kpTable" style="table-layout: fixed; width: 100%;">
        <thead class="table-primary">
          <tr>
            <th style="min-width: 150px;">Nama Mahasiswa</th>
            <th class="d-none d-md-table-cell" style="min-width: 150px;">Judul KP</th>
            <th style="min-width: 120px;">Nama Mitra</th>
            <th class="d-none d-md-table-cell" style="min-width: 120px;">PJ</th>
            <th style="min-width: 80px;">Status</th>
            <th style="min-width: 120px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($kp_list as $kp): ?>
            <tr class="kp-row" data-id="<?php echo $kp['id']; ?>">
              <td style="overflow-wrap: break-word;">
                <div class="d-flex flex-column">
                  <div class="fw-bold text-truncate" style="font-size: 16px;"><?php echo htmlspecialchars(explode(' - ', $kp['mahasiswa'])[1]); ?></div>
                  <small class="text-muted" style="font-size: 13px;"><?php echo htmlspecialchars($kp['nim']); ?></small>
                </div>
              </td>
              <td class="d-none d-md-table-cell" style="overflow-wrap: break-word;">
                <ul style="padding-left: 20px; margin: 0; font-size: 14px; font-weight: 600; color:black;">
                  <li><?php echo htmlspecialchars($kp['judul_kp']); ?></li>
                </ul>
              </td>
              <td style="overflow-wrap: break-word;">
                  <span class="text-primary fw-bold"><?php echo htmlspecialchars($kp['nama_mitra'] ?? '-'); ?></span><br>
                  <small class="text-muted"><?php echo htmlspecialchars($kp['bidang'] ?? '-'); ?></small>
              </td>
              <td class="d-none d-md-table-cell" style="overflow-wrap: break-word;">
                  <span class="text-success fw-bold"><?php echo htmlspecialchars($kp['pj']); ?></span><br>
                  <small class="text-muted"><?php echo htmlspecialchars($kp['kontak_pj'] ?? '-'); ?></small>
              </td>
              <td>
                <small class="badge bg-<?php echo $kp['status_kp'] === 'selesai' ? 'success' : ($kp['status_kp'] === 'berjalan' ? 'warning' : ($kp['status_kp'] === 'diterima' ? 'info' : 'primary')); ?> text-white" style="font-size: 10px; padding: 2px 6px;">
                  <?php echo ucfirst($kp['status_kp']); ?>
                </small>
              </td>
              <td>
                <div class="d-flex gap-1 flex-wrap">
                  <a href="?menu=detail_kp&id=<?php echo $kp['id']; ?>" class="btn btn-outline-info btn-xs" style="font-size: 11px; padding: 2px 6px;">
                    <i class="fas fa-eye"></i> Detail
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function refreshTable() {
  window.location.reload();
}

document.getElementById('statusFilter').addEventListener('change', function() {
  const selectedStatus = this.value;
  const url = new URL(window.location);
  if (selectedStatus === 'all') {
    url.searchParams.delete('status');
  } else {
    url.searchParams.set('status', selectedStatus);
  }
  window.location.href = url.toString();
});

// Search functionality
document.getElementById('searchInput').addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase();
  const rows = document.querySelectorAll('#kpTable tbody tr.kp-row');
  let hasVisibleRows = false;

  rows.forEach(row => {
    const namaMhs = row.cells[0].textContent.toLowerCase();
    const judulKp = row.cells[1].textContent.toLowerCase();

    if (namaMhs.includes(searchTerm) || judulKp.includes(searchTerm)) {
      row.style.display = '';
      hasVisibleRows = true;
    } else {
      row.style.display = 'none';
    }
  });

  // Show "no results" message if no matches
  let noResultsMsg = document.getElementById('noResultsMsg');
  if (!hasVisibleRows && searchTerm.length > 0) {
    if (!noResultsMsg) {
      noResultsMsg = document.createElement('tr');
      noResultsMsg.id = 'noResultsMsg';
      noResultsMsg.innerHTML = '<td colspan="6" class="text-center py-4 text-muted">Tidak ada KP yang cocok dengan pencarian "' + searchTerm + '"</td>';
      document.querySelector('#kpTable tbody').appendChild(noResultsMsg);
    }
    noResultsMsg.style.display = '';
  } else if (noResultsMsg) {
    noResultsMsg.style.display = 'none';
  }
});


</script>


