<?php
ob_start();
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
$query = "SELECT k.id, CONCAT(m.nim, ' - ', m.nama_mhs) AS mahasiswa, m.nim, k.judul_kp, mt.nama_mitra,
          md.nilai_dosen1, md.nilai_dosen2, md.nilai_dosen3, md.catatan_dosen,
          mm.nilai_mitra1, mm.nilai_mitra2, mm.nilai_mitra3, mm.catatan_mitra, k.status_kp
          FROM kp k
          JOIN mahasiswa m ON k.nim = m.nim
          LEFT JOIN mitra mt ON k.id_mitra = mt.id
          LEFT JOIN menilai_dosen md ON k.nim = md.nim AND k.nip = md.nip
          LEFT JOIN menilai_mitra mm ON k.nim = mm.nim AND mm.id_mitra = mt.id_mitra
          WHERE k.nip = ? AND k.status_kp IN ('berjalan', 'selesai')";

if ($status_filter !== 'all') {
    $query .= " AND k.status_kp = ?";
}

$query .= " ORDER BY FIELD(k.status_kp, 'berjalan', 'selesai'), m.nama_mhs, m.nim";

if ($status_filter === 'all') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $nip);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $nip, $status_filter);
}

$stmt->execute();
$result = $stmt->get_result();
$nilai_list = [];
while ($row = $result->fetch_assoc()) {
    $nilai_list[] = $row;
}
$stmt->close();


// Handle export
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];

    if ($export_type === 'xls') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename=rekap_nilai_' . date('Y-m-d') . '.xls');

        // Output Excel-compatible HTML table
        echo '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><title>Rekap Nilai KP</title></head><body>';
        echo '<table border="1">';
        echo '<tr><th>NIM</th><th>Nama Mahasiswa</th><th>Judul KP</th><th>Mitra</th><th>Nilai Dosen 1</th><th>Nilai Dosen 2</th><th>Nilai Dosen 3</th><th>Catatan Dosen</th><th>Nilai Mitra 1</th><th>Nilai Mitra 2</th><th>Nilai Mitra 3</th><th>Catatan Mitra</th><th>Status KP</th></tr>';

        foreach ($nilai_list as $nilai) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($nilai['nim']) . '</td>';
            echo '<td>' . htmlspecialchars(explode(' - ', $nilai['mahasiswa'])[1]) . '</td>';
            echo '<td>' . htmlspecialchars($nilai['judul_kp']) . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nama_mitra'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_dosen1'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_dosen2'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_dosen3'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['catatan_dosen'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_mitra1'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_mitra2'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_mitra3'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['catatan_mitra'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['status_kp']) . '</td>';
            echo '</tr>';
        }

        echo '</table></body></html>';
        exit();
    } elseif ($export_type === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=rekap_nilai_' . date('Y-m-d') . '.csv');
        $output = fopen('php://output', 'w');

        // CSV header
        fputcsv($output, ['NIM', 'Nama Mahasiswa', 'Judul KP', 'Mitra', 'Nilai Dosen 1', 'Nilai Dosen 2', 'Nilai Dosen 3', 'Catatan Dosen', 'Nilai Mitra 1', 'Nilai Mitra 2', 'Nilai Mitra 3', 'Catatan Mitra', 'Status KP']);

        // CSV data
        foreach ($nilai_list as $nilai) {
            fputcsv($output, [
                $nilai['nim'],
                explode(' - ', $nilai['mahasiswa'])[1],
                $nilai['judul_kp'],
                $nilai['nama_mitra'] ?? '-',
                $nilai['nilai_dosen1'] ?? '-',
                $nilai['nilai_dosen2'] ?? '-',
                $nilai['nilai_dosen3'] ?? '-',
                $nilai['catatan_dosen'] ?? '-',
                $nilai['nilai_mitra1'] ?? '-',
                $nilai['nilai_mitra2'] ?? '-',
                $nilai['nilai_mitra3'] ?? '-',
                $nilai['catatan_mitra'] ?? '-',
                $nilai['status_kp']
            ]);
        }
        fclose($output);
        exit();
    } elseif ($export_type === 'pdf') {
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename=rekap_nilai_' . date('Y-m-d') . '.html');

        // Output HTML that can be saved and printed as PDF
        echo '<!DOCTYPE html><html><head><title>Rekap Nilai KP</title><style>body{font-family:Arial,sans-serif;} table{border-collapse:collapse;width:100%;} th,td{border:1px solid #000;padding:8px;text-align:left;} th{background-color:#f2f2f2;}</style></head><body>';
        echo '<h1>Rekap Nilai KP - ' . date('Y-m-d') . '</h1>';
        echo '<table>';
        echo '<tr><th>NIM</th><th>Nama Mahasiswa</th><th>Judul KP</th><th>Mitra</th><th>Nilai Dosen 1</th><th>Nilai Dosen 2</th><th>Nilai Dosen 3</th><th>Catatan Dosen</th><th>Nilai Mitra 1</th><th>Nilai Mitra 2</th><th>Nilai Mitra 3</th><th>Catatan Mitra</th><th>Status KP</th></tr>';

        foreach ($nilai_list as $nilai) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($nilai['nim']) . '</td>';
            echo '<td>' . htmlspecialchars(explode(' - ', $nilai['mahasiswa'])[1]) . '</td>';
            echo '<td>' . htmlspecialchars($nilai['judul_kp']) . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nama_mitra'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_dosen1'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_dosen2'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_dosen3'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['catatan_dosen'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_mitra1'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_mitra2'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['nilai_mitra3'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['catatan_mitra'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($nilai['status_kp']) . '</td>';
            echo '</tr>';
        }

        echo '</table></body></html>';
        exit();
    }
}

// Display info notification if any
if (isset($_SESSION['nilai_message'])) {
    $nilai_message = $_SESSION['nilai_message'];
    unset($_SESSION['nilai_message']);
} else {
    $nilai_message = '';
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-table me-2"></i>Rekap Nilai KP</h2>
      <p class="text-muted mb-0 text-truncate">Rekapitulasi nilai mahasiswa KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <!-- Additional buttons can be added here -->
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-table"></i>Rekap Nilai KP <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Rekapitulasi nilai mahasiswa KP</p>
    </div>
  </div>

  <!-- Filter and Search -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
  <select id="statusFilter" class="form-select" style="min-width: 150px; height: 38px;">
    <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Semua Status</option>
    <option value="berjalan" <?php echo $status_filter == 'berjalan' ? 'selected' : ''; ?>>Berjalan</option>
    <option value="selesai" <?php echo $status_filter == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
  </select>
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama mahasiswa atau judul KP..." style="max-width: 300px; height: 38px;">
    <button class="btn btn-secondary w-100" onclick="refreshTable()">
      <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
    <a href="?menu=export_rekap_nilai&status=<?php echo $status_filter; ?>&export=csv" class="btn btn-success w-100">
      <i class="fas fa-file-csv me-2"></i>Export CSV
    </a>
  </div>

  <!-- Table -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light">
    <div class="table-responsive">
      <table class="table align-middle table-hover table-sm" id="nilaiTable" style="table-layout: fixed; width: 100%;">
        <thead class="table-primary">
          <tr>
            <th style="min-width: 150px;">Nama Mahasiswa (NIM)</th>
            <th class="d-none d-md-table-cell" style="min-width: 150px;">Judul KP</th>
            <th style="min-width: 120px;">Mitra</th>
            <th style="min-width: 80px;">Nilai Dosen 1</th>
            <th style="min-width: 80px;">Nilai Dosen 2</th>
            <th style="min-width: 80px;">Nilai Dosen 3</th>
            <th class="d-none d-md-table-cell" style="min-width: 120px;">Catatan Dosen</th>
            <th style="min-width: 80px;">Nilai Mitra 1</th>
            <th style="min-width: 80px;">Nilai Mitra 2</th>
            <th style="min-width: 80px;">Nilai Mitra 3</th>
            <th class="d-none d-md-table-cell" style="min-width: 120px;">Catatan Mitra</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($nilai_list as $nilai): ?>
            <tr class="nilai-row" data-id="<?php echo $nilai['id']; ?>">
              <td style="overflow-wrap: break-word;">
                <div class="d-flex flex-column">
                  <div class="fw-bold text-truncate" style="font-size: 16px;"><?php echo htmlspecialchars(explode(' - ', $nilai['mahasiswa'])[1]); ?></div>
                  <small class="text-muted" style="font-size: 13px;"><?php echo htmlspecialchars($nilai['nim']); ?></small>
                </div>
              </td>
              <td class="d-none d-md-table-cell" style="overflow-wrap: break-word;">
                <ul style="padding-left: 20px; margin: 0; font-size: 14px; font-weight: 600; color:black;">
                  <li><?php echo htmlspecialchars($nilai['judul_kp']); ?></li>
                </ul>
              </td>
              <td style="overflow-wrap: break-word;">
                  <span class="text-primary fw-bold"><?php echo htmlspecialchars($nilai['nama_mitra'] ?? '-'); ?></span>
              </td>
              <td><?php echo $nilai['nilai_dosen1'] !== null ? htmlspecialchars($nilai['nilai_dosen1']) : '-'; ?></td>
              <td><?php echo $nilai['nilai_dosen2'] !== null ? htmlspecialchars($nilai['nilai_dosen2']) : '-'; ?></td>
              <td><?php echo $nilai['nilai_dosen3'] !== null ? htmlspecialchars($nilai['nilai_dosen3']) : '-'; ?></td>
              <td class="d-none d-md-table-cell" style="overflow-wrap: break-word;"><?php echo htmlspecialchars($nilai['catatan_dosen'] ?? '-'); ?></td>
              <td><?php echo $nilai['nilai_mitra1'] !== null ? htmlspecialchars($nilai['nilai_mitra1']) : '-'; ?></td>
              <td><?php echo $nilai['nilai_mitra2'] !== null ? htmlspecialchars($nilai['nilai_mitra2']) : '-'; ?></td>
              <td><?php echo $nilai['nilai_mitra3'] !== null ? htmlspecialchars($nilai['nilai_mitra3']) : '-'; ?></td>
              <td class="d-none d-md-table-cell" style="overflow-wrap: break-word;"><?php echo htmlspecialchars($nilai['catatan_mitra'] ?? '-'); ?></td>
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
  const rows = document.querySelectorAll('#nilaiTable tbody tr.nilai-row');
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
      noResultsMsg.innerHTML = '<td colspan="11" class="text-center py-4 text-muted">Tidak ada nilai yang cocok dengan pencarian "' + searchTerm + '"</td>';
      document.querySelector('#nilaiTable tbody').appendChild(noResultsMsg);
    }
    noResultsMsg.style.display = '';
  } else if (noResultsMsg) {
    noResultsMsg.style.display = 'none';
  }
});
</script>
