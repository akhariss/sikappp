<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$message = '';
$conn = getDBConnection();

// Handle POST requests for delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['mitra_id'])) {
        $mitra_id = (int)$_POST['mitra_id'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete from mitra table
            $stmt = $conn->prepare("DELETE FROM mitra WHERE id = ?");
            $stmt->bind_param("i", $mitra_id);
            $stmt->execute();
            
            $conn->commit();
            $message = 'Mitra berhasil dihapus.';
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Gagal menghapus mitra: ' . $e->getMessage();
        }
    }
}

$mitra_list = [];

// Query to fetch mitra data with count of mahasiswa KP
$query = "
    SELECT m.id, m.nama_mitra, m.pj, m.kontak_pj, m.bidang, m.alamat, m.email,
           COUNT(CASE WHEN k.status_kp IN ('berjalan', 'diterima') THEN k.nim ELSE NULL END) AS kp_count
    FROM mitra m
    LEFT JOIN kp k ON m.pj = k.pj
    GROUP BY m.id, m.nama_mitra, m.pj, m.kontak_pj, m.bidang, m.alamat, m.email
    ORDER BY m.nama_mitra ASC
";

$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $mitra_list[] = $row;
    }
    $result->free();
} else {
    $message = "Gagal mengambil data mitra: " . $conn->error;
}

if ($message) {
    $_SESSION['mitra_message'] = $message;
}

// Display success notification if any
if (isset($_SESSION['mitra_message'])) {
    $mitra_message = $_SESSION['mitra_message'];
    unset($_SESSION['mitra_message']);
} else {
    $mitra_message = '';
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-building me-2"></i>Daftar Mitra</h2>
      <p class="text-muted mb-0 text-truncate">Kelola data mitra/partner KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <!-- Additional buttons can be added here -->
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-building"></i>Daftar Mitra <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Kelola data mitra/partner KP</p>
    </div>
  </div>

  <!-- Search and Sort -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama mitra atau bidang..." style="max-width: 300px; height: 38px;">
    <select id="sortSelect" class="form-select form-select-sm" aria-label="Urutkan" style="min-width: 180px; height: 38px;">
      <option value="nama_mitra_asc" selected>Urutkan: Nama A-Z</option>
      <option value="nama_mitra_desc">Urutkan: Nama Z-A</option>
      <option value="bidang_asc">Urutkan: Bidang A-Z</option>
      <option value="bidang_desc">Urutkan: Bidang Z-A</option>
    </select>
    <button class="btn btn-secondary w-100" onclick="refreshTable()">
      <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
    <a href="index.php?menu=add_mitra" class="btn btn-primary w-100">
      <i class="fas fa-plus me-2"></i>Tambah Mitra
    </a>
  </div>

  <!-- Table -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light table-responsive">
    <table class="table align-middle table-hover table-sm" id="mitraTable">
      <thead class="table-primary">
        <tr>
          <th>Nama Mitra</th>
          <th class="d-none d-lg-table-cell">Kontak PJ</th>
          <th class="d-none d-md-table-cell">Bidang</th>
          <th class="d-none d-xl-table-cell">Alamat</th>
          <th class="d-none d-xl-table-cell">Email</th>
          <th class="d-none d-sm-table-cell">Jml KP</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($mitra_list as $mitra): ?>
          <tr class="mitra-row" data-id="<?php echo $mitra['id']; ?>" onclick="toggleDetails(<?php echo $mitra['id']; ?>)">
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="bg-info text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 30px; height: 30px; font-size: 12px;">
                  <i class="fas fa-building"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="fw-bold text-truncate" style="font-size: 14px;"><?php echo htmlspecialchars($mitra['nama_mitra']); ?></div>
                  <small class="text-muted d-none d-md-block" style="font-size: 11px;"><?php echo htmlspecialchars($mitra['pj'] ?? '-'); ?></small>
                </div>
                <i class="fas fa-chevron-down d-md-none expand-icon" style="font-size: 12px; color: #6c757d;"></i>
              </div>
            </td>
            <td class="d-none d-lg-table-cell">
              <small class="text-success">
                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($mitra['kontak_pj'] ?? '-'); ?>
              </small>
            </td>
            <td class="d-none d-md-table-cell">
              <small class="badge bg-secondary text-white" style="font-size: 10px; padding: 2px 6px;">
                <?php echo htmlspecialchars($mitra['bidang'] ?? '-'); ?>
              </small>
            </td>
            <td class="d-none d-xl-table-cell">
              <small class="text-muted">
                <?php echo htmlspecialchars($mitra['alamat'] ?? '-'); ?>
              </small>
            </td>
            <td class="d-none d-xl-table-cell">
              <small class="text-primary">
                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($mitra['email'] ?? '-'); ?>
              </small>
            </td>
            <td class="d-none d-sm-table-cell">
              <small class="badge bg-info text-white" style="font-size: 10px; padding: 2px 6px;">
                <?php echo $mitra['kp_count']; ?> KP
              </small>
            </td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <a href="?menu=edit_mitra&id=<?php echo $mitra['id']; ?>" class="btn btn-outline-primary btn-xs" style="font-size: 11px; padding: 2px 6px;">
                  <i class="fas fa-edit"></i>
                </a>
                <button type="button" class="btn btn-outline-danger btn-xs" style="font-size: 11px; padding: 2px 6px;" onclick="confirmDelete(<?php echo $mitra['id']; ?>, '<?php echo htmlspecialchars($mitra['nama_mitra']); ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
          <tr class="detail-row d-none d-md-none" id="detail-<?php echo $mitra['id']; ?>">
            <td colspan="7" class="bg-light">
              <div class="p-3">
                <div class="row">
                  <div class="col-12">
                    <strong>Kontak PJ:</strong> <?php echo htmlspecialchars($mitra['kontak_pj'] ?? '-'); ?>
                  </div>
                </div>
                <div class="row mt-2">
                  <div class="col-12">
                    <strong>Email:</strong> <?php echo htmlspecialchars($mitra['email'] ?? '-'); ?>
                  </div>
                </div>
                <div class="row mt-2">
                  <div class="col-12">
                    <strong>Nama Mitra:</strong> <?php echo htmlspecialchars($mitra['nama_mitra']); ?>
                  </div>
                </div>
                <div class="row mt-2">
                  <div class="col-12">
                    <strong>Aksi:</strong>
                    <div class="d-flex gap-1 flex-wrap mt-1">
                      <a href="?menu=edit_mitra&id=<?php echo $mitra['id']; ?>" class="btn btn-outline-primary btn-xs" style="font-size: 11px; padding: 2px 6px;">
                        <i class="fas fa-edit"></i> Edit
                      </a>
                      <button type="button" class="btn btn-outline-danger btn-xs" style="font-size: 11px; padding: 2px 6px;" onclick="confirmDelete(<?php echo $mitra['id']; ?>, '<?php echo htmlspecialchars($mitra['nama_mitra']); ?>')">
                        <i class="fas fa-trash"></i> Hapus
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function refreshTable() {
  window.location.reload();
}

// Search functionality
document.getElementById('searchInput').addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase();
  const rows = document.querySelectorAll('#mitraTable tbody tr.mitra-row');
  let hasVisibleRows = false;

  rows.forEach(row => {
    const namaMitra = row.cells[0].textContent.toLowerCase();
    const bidang = row.cells[2].textContent.toLowerCase();

    if (namaMitra.includes(searchTerm) || bidang.includes(searchTerm)) {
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
      noResultsMsg.innerHTML = '<td colspan="7" class="text-center py-4 text-muted">Tidak ada mitra yang cocok dengan pencarian "' + searchTerm + '"</td>';
      document.querySelector('#mitraTable tbody').appendChild(noResultsMsg);
    }
    noResultsMsg.style.display = '';
  } else if (noResultsMsg) {
    noResultsMsg.style.display = 'none';
  }
});

// Mobile expandable rows
function toggleDetails(mitraId) {
  if (window.innerWidth >= 768) return; // Only work on mobile/tablet

  const detailRow = document.getElementById('detail-' + mitraId);
  const expandIcon = document.querySelector(`[data-id="${mitraId}"] .expand-icon`);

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
  const tbody = document.querySelector('#mitraTable tbody');
  const rows = Array.from(tbody.rows);

  rows.sort((a, b) => {
    let aVal, bVal;
    if (sortValue === 'nama_mitra_asc') {
      aVal = a.cells[0].textContent.toLowerCase();
      bVal = b.cells[0].textContent.toLowerCase();
      return aVal.localeCompare(bVal);
    } else if (sortValue === 'nama_mitra_desc') {
      aVal = a.cells[0].textContent.toLowerCase();
      bVal = b.cells[0].textContent.toLowerCase();
      return bVal.localeCompare(aVal);
    } else if (sortValue === 'bidang_asc') {
      aVal = a.cells[2].textContent.toLowerCase();
      bVal = b.cells[2].textContent.toLowerCase();
      return aVal.localeCompare(bVal);
    } else if (sortValue === 'bidang_desc') {
      aVal = a.cells[2].textContent.toLowerCase();
      bVal = b.cells[2].textContent.toLowerCase();
      return bVal.localeCompare(aVal);
    }
  });

  rows.forEach(row => tbody.appendChild(row));
});

// Show success notification
function showSuccess(message) {
  const successDiv = document.getElementById('lottie-success');
  document.getElementById('success-text').textContent = message;
  successDiv.style.display = 'flex';

  setTimeout(() => {
    hideSuccess();
  }, 3000);
}

function hideSuccess() {
  document.getElementById('lottie-success').style.display = 'none';
}

let currentDeleteId = null;
let currentDeleteName = '';

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('confirm-yes').addEventListener('click', () => {
    if (currentDeleteId !== null) {
      submitDelete(currentDeleteId);
    }
  });

  document.getElementById('confirm-no').addEventListener('click', () => {
    hideConfirmation();
  });

  // Show success notification if message exists
  const successMessage = <?php echo json_encode($mitra_message); ?>;
  if (successMessage) {
    showSuccess(successMessage);
  }
});

function confirmDelete(id, name) {
  currentDeleteId = id;
  currentDeleteName = name;
  document.getElementById('confirm-text').textContent = `Apakah Anda yakin ingin menghapus mitra "${name}"?`;
  // Show Bootstrap modal instead of direct display
  const modal = new bootstrap.Modal(document.getElementById('lottie-confirmation'));
  modal.show();
}

function hideConfirmation() {
  document.getElementById('lottie-confirmation').style.display = 'none';
  currentDeleteId = null;
  currentDeleteName = '';
}

function submitDelete(id) {
  // Create a form and submit POST request for deletion
  const form = document.createElement('form');
  form.method = 'POST';
  form.style.display = 'none';

  const actionInput = document.createElement('input');
  actionInput.name = 'action';
  actionInput.value = 'delete';
  form.appendChild(actionInput);

  const idInput = document.createElement('input');
  idInput.name = 'mitra_id';
  idInput.value = id;
  form.appendChild(idInput);

  document.body.appendChild(form);
  form.submit();
}
</script>

<!-- Success modal -->
<div id="lottie-success" class="modal fade" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true" style="display: none;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <img src="../../animation/logo.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Success" />
      <div class="modal-body text-center">
        <p id="success-text" class="fw-bold mt-3">Success message</p>
      </div>
    </div>
  </div>
</div>

<!-- Confirmation modal -->
<div id="lottie-confirmation" class="modal fade" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <img src="../../animation/arn.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Warning" />
      <div class="modal-body text-center">
        <p id="confirm-text" class="fw-bold mt-3">Apakah Anda yakin ingin menghapus mitra ini?</p>
        <div class="d-flex justify-content-center gap-3 mt-4">
          <button id="confirm-yes" class="btn btn-danger">Ya, hapus</button>
          <button id="confirm-no" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </div>
    </div>
  </div>
</div>
