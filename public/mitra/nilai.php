<?php
// nilai.php - Halaman Nilai untuk Mitra
// Menampilkan tabel nilai mahasiswa berjalan dan selesai berdasarkan status KP

// Pastikan session sudah dimulai di index.php

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_nilai') {
    $nilai_id = $_POST['nilai_id'] ?? null;

    if ($nilai_id) {
        $conn = getDBConnection();

        // Get nilai details for message
        $stmt = $conn->prepare("SELECT m.nama_mhs FROM menilai_mitra mn JOIN mahasiswa m ON mn.nim = m.nim WHERE mn.id = ?");
        $stmt->bind_param("i", $nilai_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $nilai = $result->fetch_assoc();
        $nama_mhs = $nilai['nama_mhs'] ?? 'Unknown';
        $stmt->close();

        // Delete from menilai_mitra table
        $stmt = $conn->prepare("DELETE FROM menilai_mitra WHERE id = ?");
        $stmt->bind_param("i", $nilai_id);

        if ($stmt->execute()) {
            $message = "Nilai mahasiswa '{$nama_mhs}' berhasil dihapus.";
        } else {
            $message = "Gagal menghapus nilai mahasiswa '{$nama_mhs}'.";
        }

        $stmt->close();
        // Do NOT close $conn here to avoid "mysqli object is already closed" error
        // $conn->close();
    }
}

// Ambil id_mitra dari session
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$mitra_stmt = $conn->prepare("SELECT id_mitra FROM mitra WHERE user_id = ?");
$mitra_stmt->bind_param("i", $user_id);
$mitra_stmt->execute();
$mitra_result = $mitra_stmt->get_result();
$mitra_data = $mitra_result->fetch_assoc();
$mitra_stmt->close();

if (!$mitra_data) {
    echo '<div class="alert alert-danger">Data mitra tidak ditemukan.</div>';
    $conn->close();
    exit();
}

$id_mitra = $mitra_data['id_mitra'];

// Handle search dan sort
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'm.nama_mhs';
$order = $_GET['order'] ?? 'ASC';

// Toggle order
$next_order = ($order === 'ASC') ? 'DESC' : 'ASC';

// Fungsi untuk query data
function getNilaiData($conn, $status_kp, $id_mitra, $search, $sort, $order, $table = 'menilai_mitra') {
    $nilai_prefix = $table === 'menilai_mitra' ? 'nilai_mitra' : 'nilai_dosen';
    $id_field = $table === 'menilai_mitra' ? 'mn.id_mitra' : 'kp.id_mitra';
    $query = "SELECT mn.id, m.nama_mhs, m.nim, COALESCE(mt.nama_mitra, 'N/A') as nama_mitra, kp.judul_kp, mn.{$nilai_prefix}1 as nilai1, mn.{$nilai_prefix}2 as nilai2, mn.{$nilai_prefix}3 as nilai3
              FROM $table mn
              JOIN kp ON mn.nim = kp.nim
              JOIN mahasiswa m ON mn.nim = m.nim
              LEFT JOIN mitra mt ON kp.id_mitra = mt.id
              WHERE kp.status_kp = ? AND $id_field = ?
              AND (m.nim LIKE ? OR m.nama_mhs LIKE ?)
              ORDER BY $sort $order";

    $stmt = $conn->prepare($query);
    $search_param = "%$search%";
    $stmt->bind_param("ssss", $status_kp, $id_mitra, $search_param, $search_param);
    $stmt->execute();
    return $stmt->get_result();
}

// Ambil data untuk diterima, berjalan dan selesai
$diterima_result = getNilaiData($conn, 'diterima', $id_mitra, $search, $sort, $order, 'menilai_dosen');
$berjalan_result = getNilaiData($conn, 'berjalan', $id_mitra, $search, $sort, $order, 'menilai_mitra');
$selesai_result = getNilaiData($conn, 'selesai', $id_mitra, $search, $sort, $order, 'menilai_mitra');

$conn->close();
?>

<?php
// Display success notification if any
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
      <h2 class="fw-bold text-primary"><i class="fas fa-star me-2"></i>Tabel Nilai Mahasiswa</h2>
      <p class="text-muted mb-0 text-truncate">Kelola nilai mahasiswa KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <!-- Dashboard button removed as per feedback -->
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-star"></i>Tabel Nilai Mahasiswa <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Kelola nilai mahasiswa KP</p>
    </div>
  </div>

  <!-- Search and Sort -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama mahasiswa atau NIM..." style="max-width: 300px; height: 38px;">
    <select id="sortSelect" class="form-select form-select-sm" aria-label="Urutkan" style="min-width: 180px; height: 38px;">
      <option value="nama_mhs_asc" selected>Urutkan: Nama A-Z</option>
      <option value="nama_mhs_desc">Urutkan: Nama Z-A</option>
      <option value="nim_asc">Urutkan: NIM Ascending</option>
      <option value="nim_desc">Urutkan: NIM Descending</option>
    </select>
    <button class="btn btn-secondary w-100" onclick="refreshTable()">
      <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
    <a href="export_nilai.php" class="btn btn-success w-100">
      <i class="fas fa-download me-2"></i>Export Nilai
    </a>
    <a href="?menu=nilai_add" class="btn btn-primary w-100">
      <i class="fas fa-plus me-2"></i>Tambah Nilai
    </a>
  </div>

  <!-- Table Berjalan -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0"><i class="fas fa-play-circle me-2"></i>Nilai Mahasiswa Berjalan</h5>
    </div>
    <div class="table-responsive">
      <table class="table align-middle table-hover table-sm" id="nilaiBerjalanTable">
        <thead class="table-primary">
          <tr>
            <th class="d-none d-md-table-cell">NIM</th>
            <th>Nama Mahasiswa</th>
            <th class="d-none d-lg-table-cell">Mitra</th>
            <th class="d-none d-sm-table-cell">Judul KP</th>
            <th class="d-none d-md-table-cell">Nilai 1</th>
            <th class="d-none d-md-table-cell">Nilai 2</th>
            <th class="d-none d-md-table-cell">Nilai 3</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($berjalan_result->num_rows > 0): ?>
            <?php while ($row = $berjalan_result->fetch_assoc()): ?>
              <tr class="nilai-row" data-id="<?php echo $row['id']; ?>" onclick="toggleDetails(<?php echo $row['id']; ?>)">
                <td class="d-none d-md-table-cell">
                  <small class="text-muted"><?php echo htmlspecialchars($row['nim']); ?></small>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 30px; height: 30px; font-size: 12px;">
                      <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                      <div class="fw-bold text-truncate" style="font-size: 14px;"><?php echo htmlspecialchars($row['nama_mhs']); ?></div>
                      <small class="text-muted d-block d-md-none" style="font-size: 11px;">NIM: <?php echo htmlspecialchars($row['nim']); ?></small>
                    </div>
                    <i class="fas fa-chevron-down d-md-none expand-icon" style="font-size: 12px; color: #6c757d;"></i>
                  </div>
                </td>
                <td class="d-none d-lg-table-cell">
                  <div class="fw-bold text-info" style="font-size: 14px;"><?php echo htmlspecialchars($row['nama_mitra']); ?></div>
                </td>
                <td class="d-none d-sm-table-cell">
                  <small class="text-truncate d-block" style="max-width: 150px;"><?php echo htmlspecialchars($row['judul_kp']); ?></small>
                </td>
                <td class="d-none d-md-table-cell">
                  <span class="badge bg-primary"><?php echo htmlspecialchars($row['nilai1']); ?></span>
                </td>
                <td class="d-none d-md-table-cell">
                  <span class="badge bg-primary"><?php echo htmlspecialchars($row['nilai2']); ?></span>
                </td>
                <td class="d-none d-md-table-cell">
                  <span class="badge bg-primary"><?php echo htmlspecialchars($row['nilai3']); ?></span>
                </td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <a href="index.php?menu=nilai_edit&id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-xs" style="font-size: 11px; padding: 2px 6px;">
                      <i class="fas fa-edit"></i>
                    </a>
                    <button type="button" class="btn btn-outline-danger btn-xs" style="font-size: 11px; padding: 2px 6px;" onclick="event.stopPropagation(); confirmDelete(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama_mhs']); ?>')">
                      <i class="fas fa-trash"></i> Hapus
                    </button>
                  </div>
                </td>
              </tr>
              <tr class="detail-row d-none d-md-none" id="detail-<?php echo $row['id']; ?>">
                <td colspan="8" class="bg-light">
                  <div class="p-3">
                    <div class="row">
                      <div class="col-6">
                        <strong>NIM:</strong> <?php echo htmlspecialchars($row['nim']); ?></div>
                      <div class="col-6">
                        <strong>Mitra:</strong> <?php echo htmlspecialchars($row['nama_mitra']); ?></div>
                    </div>
                    <div class="row mt-2">
                      <div class="col-12">
                        <strong>Judul KP:</strong> <?php echo htmlspecialchars($row['judul_kp']); ?></div>
                    </div>
                    <div class="row mt-2">
                      <div class="col-4">
                        <strong>Nilai 1:</strong> <?php echo htmlspecialchars($row['nilai1']); ?></div>
                      <div class="col-4">
                        <strong>Nilai 2:</strong> <?php echo htmlspecialchars($row['nilai2']); ?></div>
                      <div class="col-4">
                        <strong>Nilai 3:</strong> <?php echo htmlspecialchars($row['nilai3']); ?></div>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" class="text-center py-4 text-muted">Tidak ada data nilai mahasiswa berjalan.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Table Selesai -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Nilai Mahasiswa Selesai</h5>
    </div>
    <div class="table-responsive">
      <table class="table align-middle table-hover table-sm" id="nilaiSelesaiTable">
        <thead class="table-success">
          <tr>
            <th class="d-none d-md-table-cell">NIM</th>
            <th>Nama Mahasiswa</th>
            <th class="d-none d-lg-table-cell">Mitra</th>
            <th class="d-none d-sm-table-cell">Judul KP</th>
            <th class="d-none d-md-table-cell">Nilai 1</th>
            <th class="d-none d-md-table-cell">Nilai 2</th>
            <th class="d-none d-md-table-cell">Nilai 3</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($selesai_result->num_rows > 0): ?>
            <?php while ($row = $selesai_result->fetch_assoc()): ?>
              <tr class="nilai-row" data-id="<?php echo $row['id']; ?>" onclick="toggleDetails(<?php echo $row['id']; ?>)">
                <td class="d-none d-md-table-cell">
                  <small class="text-muted"><?php echo htmlspecialchars($row['nim']); ?></small>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 30px; height: 30px; font-size: 12px;">
                      <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                      <div class="fw-bold text-truncate" style="font-size: 14px;"><?php echo htmlspecialchars($row['nama_mhs']); ?></div>
                      <small class="text-muted d-block d-md-none" style="font-size: 11px;">NIM: <?php echo htmlspecialchars($row['nim']); ?></small>
                    </div>
                    <i class="fas fa-chevron-down d-md-none expand-icon" style="font-size: 12px; color: #6c757d;"></i>
                  </div>
                </td>
                <td class="d-none d-lg-table-cell">
                  <div class="fw-bold text-info" style="font-size: 14px;"><?php echo htmlspecialchars($row['nama_mitra']); ?></div>
                </td>
                <td class="d-none d-sm-table-cell">
                  <small class="text-truncate d-block" style="max-width: 150px;"><?php echo htmlspecialchars($row['judul_kp']); ?></small>
                </td>
                <td class="d-none d-md-table-cell">
                  <span class="badge bg-success"><?php echo htmlspecialchars($row['nilai1']); ?></span>
                </td>
                <td class="d-none d-md-table-cell">
                  <span class="badge bg-success"><?php echo htmlspecialchars($row['nilai2']); ?></span>
                </td>
                <td class="d-none d-md-table-cell">
                  <span class="badge bg-success"><?php echo htmlspecialchars($row['nilai3']); ?></span>
                </td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <a href="index.php?menu=edit_nilai&id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-xs" style="font-size: 11px; padding: 2px 6px;">
                      <i class="fas fa-edit"></i>
                    </a>
                    <button type="button" class="btn btn-outline-danger btn-xs" style="font-size: 11px; padding: 2px 6px;" onclick="event.stopPropagation(); confirmDelete(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama_mhs']); ?>')">
                      <i class="fas fa-trash"></i> Hapus
                    </button>
                  </div>
                </td>
              </tr>
              <tr class="detail-row d-none d-md-none" id="detail-<?php echo $row['id']; ?>">
                <td colspan="8" class="bg-light">
                  <div class="p-3">
                    <div class="row">
                      <div class="col-6">
                        <strong>NIM:</strong> <?php echo htmlspecialchars($row['nim']); ?></div>
                      <div class="col-6">
                        <strong>Mitra:</strong> <?php echo htmlspecialchars($row['nama_mitra']); ?></div>
                    </div>
                    <div class="row mt-2">
                      <div class="col-12">
                        <strong>Judul KP:</strong> <?php echo htmlspecialchars($row['judul_kp']); ?></div>
                    </div>
                    <div class="row mt-2">
                      <div class="col-4">
                        <strong>Nilai 1:</strong> <?php echo htmlspecialchars($row['nilai1']); ?></div>
                      <div class="col-4">
                        <strong>Nilai 2:</strong> <?php echo htmlspecialchars($row['nilai2']); ?></div>
                      <div class="col-4">
                        <strong>Nilai 3:</strong> <?php echo htmlspecialchars($row['nilai3']); ?></div>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" class="text-center py-4 text-muted">Tidak ada data nilai mahasiswa selesai.</td>
            </tr>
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

// Search functionality
document.getElementById('searchInput').addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase();
  const tables = ['nilaiBerjalanTable', 'nilaiSelesaiTable'];

  tables.forEach(tableId => {
    const rows = document.querySelectorAll(`#${tableId} tbody tr.nilai-row`);
    const detailRows = document.querySelectorAll(`#${tableId} tbody tr.detail-row`);
    let hasVisibleRows = false;

    rows.forEach(row => {
      const namaMhs = row.cells[1].textContent.toLowerCase();
      const nim = row.cells[0].textContent.toLowerCase();
      const detailRow = document.getElementById('detail-' + row.dataset.id);

      if (namaMhs.includes(searchTerm) || nim.includes(searchTerm)) {
        row.style.display = '';
        if (detailRow && detailRow.classList.contains('d-table-row')) {
          detailRow.style.display = '';
        }
        hasVisibleRows = true;
      } else {
        row.style.display = 'none';
        if (detailRow) {
          detailRow.style.display = 'none';
        }
      }
    });

    // Show "no results" message if no matches
    let noResultsMsg = document.getElementById(`noResultsMsg-${tableId}`);
    if (!hasVisibleRows && searchTerm.length > 0) {
      if (!noResultsMsg) {
        noResultsMsg = document.createElement('tr');
        noResultsMsg.id = `noResultsMsg-${tableId}`;
        noResultsMsg.innerHTML = '<td colspan="8" class="text-center py-4 text-muted">Tidak ada nilai yang cocok dengan pencarian "' + searchTerm + '"</td>';
        document.querySelector(`#${tableId} tbody`).appendChild(noResultsMsg);
      }
      noResultsMsg.style.display = '';
    } else if (noResultsMsg) {
      noResultsMsg.style.display = 'none';
    }
  });
});

// Show success notification with animation
function showSuccess(message) {
  const modal = document.getElementById('successModal');
  const messageEl = document.getElementById('successMessage');
  const subEl = document.getElementById('successSub');
  messageEl.textContent = message;
  subEl.textContent = 'Halaman akan dimuat ulang...';
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
  // Immediate reload without delay
  bsModal.hide();
  window.location.reload();
}

document.addEventListener('DOMContentLoaded', () => {
  const successMessage = <?php echo json_encode($nilai_message); ?>;
  if (successMessage && successMessage.trim() !== '') {
    showSuccess(successMessage);
  }

  // Attach event listeners for modal buttons
  document.getElementById('confirm-yes').addEventListener('click', () => {
    if (currentDeleteId !== null) {
      submitDelete(currentDeleteId);
    }
  });

  document.getElementById('confirm-no').addEventListener('click', () => {
    hideConfirmation();
  });
});

function hideConfirmation() {
  const modal = bootstrap.Modal.getInstance(document.getElementById('lottie-confirmation'));
  modal.hide();
  currentDeleteId = null;
  currentDeleteName = '';
}

// Mobile expandable rows
function toggleDetails(nilaiId) {
  if (window.innerWidth >= 768) return; // Only work on mobile/tablet

  const detailRow = document.getElementById('detail-' + nilaiId);
  const expandIcon = document.querySelector(`[data-id="${nilaiId}"] .expand-icon`);

  if (detailRow.classList.contains('d-table-row')) {
    detailRow.classList.remove('d-table-row');
    detailRow.classList.add('d-none');
    if (expandIcon) {
      expandIcon.classList.remove('fa-chevron-up');
      expandIcon.classList.add('fa-chevron-down');
    }
  } else {
    // Close other open details first
    document.querySelectorAll('.detail-row.d-table-row').forEach(row => {
      row.classList.remove('d-table-row');
      row.classList.add('d-none');
    });
    document.querySelectorAll('.expand-icon.fa-chevron-up').forEach(icon => {
      icon.classList.remove('fa-chevron-up');
      icon.classList.add('fa-chevron-down');
    });

    // Open this detail
    detailRow.classList.remove('d-none');
    detailRow.classList.add('d-table-row');
    if (expandIcon) {
      expandIcon.classList.remove('fa-chevron-down');
      expandIcon.classList.add('fa-chevron-up');
    }
  }
}

// Sort functionality
document.getElementById('sortSelect').addEventListener('change', function() {
  const sortValue = this.value;
  const tables = ['nilaiBerjalanTable', 'nilaiSelesaiTable'];

  tables.forEach(tableId => {
    const tbody = document.querySelector(`#${tableId} tbody`);
    const rows = Array.from(tbody.rows).filter(row => row.classList.contains('nilai-row'));

    rows.sort((a, b) => {
      let aVal, bVal;
      if (sortValue === 'nama_mhs_asc') {
        aVal = a.cells[1].textContent.toLowerCase();
        bVal = b.cells[1].textContent.toLowerCase();
        return aVal.localeCompare(bVal);
      } else if (sortValue === 'nama_mhs_desc') {
        aVal = a.cells[1].textContent.toLowerCase();
        bVal = b.cells[1].textContent.toLowerCase();
        return bVal.localeCompare(aVal);
      } else if (sortValue === 'nim_asc') {
        aVal = a.cells[0].textContent;
        bVal = b.cells[0].textContent;
        return aVal.localeCompare(bVal);
      } else if (sortValue === 'nim_desc') {
        aVal = a.cells[0].textContent;
        bVal = b.cells[0].textContent;
        return bVal.localeCompare(aVal);
      }
    });

    rows.forEach(row => {
      tbody.appendChild(row);
      // Also move the corresponding detail row
      const detailRow = document.getElementById('detail-' + row.dataset.id);
      if (detailRow) {
        tbody.appendChild(detailRow);
      }
    });
  });
});

// Delete confirmation
let currentDeleteId = null;
let currentDeleteName = '';

function confirmDelete(id, name) {
  currentDeleteId = id;
  currentDeleteName = name;
  const modal = new bootstrap.Modal(document.getElementById('lottie-confirmation'));
  document.getElementById('confirm-text').textContent = `Apakah Anda yakin ingin menghapus nilai milik "${name}"?`;
  modal.show();
}

document.getElementById('confirm-yes').addEventListener('click', () => {
  if (currentDeleteId !== null) {
    submitDelete(currentDeleteId);
  }
});

document.getElementById('confirm-no').addEventListener('click', () => {
  const modal = bootstrap.Modal.getInstance(document.getElementById('lottie-confirmation'));
  modal.hide();
  currentDeleteId = null;
  currentDeleteName = '';
});

function submitDelete(id) {
  // Create a form and submit POST request for deletion
  const form = document.createElement('form');
  form.method = 'POST';
  form.style.display = 'none';

  const actionInput = document.createElement('input');
  actionInput.name = 'action';
  actionInput.value = 'delete_nilai';
  form.appendChild(actionInput);

  const idInput = document.createElement('input');
  idInput.name = 'nilai_id';
  idInput.value = id;
  form.appendChild(idInput);

  document.body.appendChild(form);
  form.submit();
}
</script>

<!-- Modal Konfirmasi -->
<div id="lottie-confirmation" class="modal fade" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <img src="../../animation/arn.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Warning" />
      <div class="modal-body text-center">
        <p id="confirm-text" class="fw-bold mt-3">Apakah Anda yakin ingin menghapus nilai ini?</p>
        <div class="d-flex justify-content-center gap-3 mt-4">
          <button id="confirm-yes" class="btn btn-danger">Ya, hapus</button>
          <button id="confirm-no" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Success -->
<div id="successModal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-3">
      <img src="../../animation/success.png" class="mx-auto mt-3" style="width:120px;">
      <h5 class="mt-3 text-success" id="successMessage">Nilai berhasil disimpan!</h5>
      <p id="successSub">Halaman akan dimuat ulang dalam 2 detik...</p>
    </div>
  </div>
</div>
