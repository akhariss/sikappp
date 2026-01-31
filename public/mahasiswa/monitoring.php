<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$conn = getDBConnection();

// Get mahasiswa nim and nama
$stmt = $conn->prepare("SELECT nim, nama_mhs FROM mahasiswa WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 1) {
    $mahasiswa = $result->fetch_assoc();
    $nim = $mahasiswa['nim'];
    $nama_mhs = $mahasiswa['nama_mhs'];
} else {
    header('Location: ../../index.php');
    exit();
}
$stmt->close();

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$year_filter = isset($_GET['year']) ? $_GET['year'] : 'all';

// Get distinct years for filter
$years_query = "SELECT DISTINCT YEAR(tanggal_mulai) as year FROM monitoring WHERE nim = ? ORDER BY year DESC";
$stmt = $conn->prepare($years_query);
$stmt->bind_param("s", $nim);
$stmt->execute();
$years_result = $stmt->get_result();
$years = [];
while ($row = $years_result->fetch_assoc()) {
    $years[] = $row['year'];
}
$stmt->close();

// Build query
$query = "SELECT m.id, m.judul, m.tanggal_mulai, m.status_akhir, d.nama_dosen, d.nip
          FROM monitoring m
          JOIN dosen d ON m.nip = d.nip
          WHERE m.nim = ?";

if ($status_filter !== 'all') {
    $query .= " AND m.status_akhir = ?";
}

if ($year_filter !== 'all') {
    $query .= " AND YEAR(m.tanggal_mulai) = ?";
}

$query .= " ORDER BY m.tanggal_mulai DESC";

if ($status_filter === 'all' && $year_filter === 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $nim);
} elseif ($status_filter !== 'all' && $year_filter === 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $nim, $status_filter);
} elseif ($status_filter === 'all' && $year_filter !== 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $nim, $year_filter);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssi", $nim, $status_filter, $year_filter);
}

$stmt->execute();
$result = $stmt->get_result();
$monitoring_list = [];
while ($row = $result->fetch_assoc()) {
    $monitoring_list[] = $row;
}
$stmt->close();

// Display info notification if any
if (isset($_SESSION['monitoring_message'])) {
    $monitoring_message = $_SESSION['monitoring_message'];
    unset($_SESSION['monitoring_message']);
} else {
    $monitoring_message = '';
}
?>

<div class="py-4">
  <!-- Student Info -->
  <div class="mb-3">
    <h2 class="fw-bold text-primary">Nama: <?php echo htmlspecialchars($nama_mhs); ?></h2>
    <p class="text-muted mb-0">NIM: <?php echo htmlspecialchars($nim); ?></p>
  </div>

  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-list me-2"></i>Daftar Monitoring</h2>
      <p class="text-muted mb-0 text-truncate">Kelola data Monitoring Kerja Praktik</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <button class="btn btn-secondary w-100" onclick="refreshTable()">
        <i class="fas fa-sync-alt me-2"></i>Refresh
      </button>
      <a href="index.php?menu=add_monitoring" class="btn btn-primary w-100">
        <i class="fas fa-plus me-2"></i>Tambah Monitoring
      </a>
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-list"></i>Daftar Monitoring <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Kelola data Monitoring Kerja Praktik</p>
    </div>
    <div class="d-flex gap-2 mb-3">
      <button class="btn btn-secondary flex-fill" onclick="refreshTable()">
        <i class="fas fa-sync-alt me-1"></i>Refresh
      </button>
      <a href="index.php?menu=add_monitoring" class="btn btn-primary flex-fill">
        <i class="fas fa-plus me-1"></i>Tambah Monitoring
      </a>
    </div>
  </div>

  <!-- Filter and Search -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
    <select id="statusFilter" class="form-select" style="min-width: 150px; height: 38px;">
      <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Semua Status</option>
      <option value="Berlangsung" <?php echo $status_filter == 'Berlangsung' ? 'selected' : ''; ?>>Berlangsung</option>
      <option value="Selesai" <?php echo $status_filter == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
      <!-- Add more if needed -->
    </select>
    <select id="yearFilter" class="form-select" style="min-width: 120px; height: 38px;">
      <option value="all" <?php echo $year_filter == 'all' ? 'selected' : ''; ?>>Semua Tahun</option>
      <?php foreach ($years as $year): ?>
        <option value="<?php echo $year; ?>" <?php echo $year_filter == $year ? 'selected' : ''; ?>><?php echo $year; ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama dosen atau judul..." style="max-width: 300px; height: 38px;">
  </div>

  <style>
    /* Responsive adjustments */
    @media (max-width: 767.98px) {
      #monitoringTable thead tr th {
        font-size: 12px;
        padding: 6px 8px;
      }
      #monitoringTable tbody tr td {
        font-size: 11px;
        padding: 6px 8px;
      }
      #monitoringTable tbody tr td div.fw-bold {
        font-size: 13px;
      }
      #monitoringTable tbody tr td small {
        font-size: 10px;
      }
      #monitoringTable tbody tr td .btn-xs {
        font-size: 10px;
        padding: 2px 4px;
      }
      #monitoringTable tbody tr td .d-flex.gap-1.flex-wrap {
        flex-wrap: wrap;
        gap: 4px;
      }
    }
    #monitoringTable tbody tr td div.fw-bold.text-truncate {
      white-space: normal !important;
    }
    /* Make table more compact on larger screens */
    @media (min-width: 768px) {
      #monitoringTable thead tr th {
        font-size: 14px;
        padding: 8px 12px;
      }
      #monitoringTable tbody tr td {
        font-size: 13px;
        padding: 8px 12px;
      }
    }
    /* Reduce min-width for better fit */
    #monitoringTable thead tr th:nth-child(1) { min-width: 120px; }
    #monitoringTable thead tr th:nth-child(2) { min-width: 150px; }
    #monitoringTable thead tr th:nth-child(3) { min-width: 70px; }
    #monitoringTable thead tr th:nth-child(4) { min-width: 100px; }
  </style>

  <!-- Table -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light">
    <div class="table-responsive">
      <table class="table align-middle table-hover table-sm" id="monitoringTable" style="table-layout: fixed; width: 100%;">
        <thead class="table-primary">
          <tr>
            <th style="min-width: 150px;">Dosen Pembimbing</th>
            <th style="min-width: 200px;">Judul KP</th>
            <th style="min-width: 80px;">Status</th>
            <th style="min-width: 120px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($monitoring_list)): ?>
            <tr id="noResultsMsg">
              <td colspan="4" class="text-center py-4 text-muted">Belum ada data monitoring.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($monitoring_list as $m): ?>
              <tr class="monitoring-row" data-id="<?php echo $m['id']; ?>">
                <td style="overflow-wrap: break-word;">
                  <div class="fw-bold"><?php echo htmlspecialchars($m['nama_dosen']); ?></div>
                  <small class="text-muted">NIP: <?php echo htmlspecialchars($m['nip']); ?></small>
                </td>
                <td style="overflow-wrap: break-word;">
                  <?php echo htmlspecialchars($m['judul']); ?>
                </td>
                <td>
                  <small class="badge bg-<?php echo $m['status_akhir']==='Selesai'?'success':($m['status_akhir']==='Berlangsung'?'warning':'primary'); ?> text-white" style="font-size: 10px; padding: 2px 6px;">
                    <?php echo ucfirst(htmlspecialchars($m['status_akhir'])); ?>
                  </small>
                </td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <a href="index.php?menu=monitoring_detail&id=<?php echo $m['id']; ?>" class="btn btn-outline-info btn-xs" style="font-size: 11px; padding: 2px 6px;">
                      <i class="fas fa-eye"></i> Detail
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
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

document.getElementById('yearFilter').addEventListener('change', function() {
  const selectedYear = this.value;
  const url = new URL(window.location);
  if (selectedYear === 'all') {
    url.searchParams.delete('year');
  } else {
    url.searchParams.set('year', selectedYear);
  }
  window.location.href = url.toString();
});

// Search functionality
document.getElementById('searchInput').addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase();
  const rows = document.querySelectorAll('#monitoringTable tbody tr.monitoring-row');
  let hasVisibleRows = false;

  rows.forEach(row => {
    const dosen = row.cells[0].textContent.toLowerCase();
    const judul = row.cells[1].textContent.toLowerCase();

    if (dosen.includes(searchTerm) || judul.includes(searchTerm)) {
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
      noResultsMsg.innerHTML = '<td colspan="4" class="text-center py-4 text-muted">Tidak ada monitoring yang cocok dengan pencarian "' + searchTerm + '"</td>';
      document.querySelector('#monitoringTable tbody').appendChild(noResultsMsg);
    }
    noResultsMsg.style.display = '';
  } else if (noResultsMsg) {
    noResultsMsg.style.display = 'none';
  }
});
</script>
