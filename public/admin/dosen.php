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
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['dosen_id'])) {
        $dosen_id = (int)$_POST['dosen_id'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Get user_id from dosen table
            $stmt = $conn->prepare("SELECT user_id FROM dosen WHERE id = ?");
            $stmt->bind_param("i", $dosen_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $user_id = $row['user_id'];
                
                // Delete from dosen table
                $stmt = $conn->prepare("DELETE FROM dosen WHERE id = ?");
                $stmt->bind_param("i", $dosen_id);
                $stmt->execute();
                
                // Delete from users table
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                
                $conn->commit();
                $message = 'Dosen berhasil dihapus.';
            } else {
                throw new Exception('Dosen tidak ditemukan.');
            }
        } catch (Exception $e) {
            $conn->rollback();
            $message = 'Gagal menghapus dosen: ' . $e->getMessage();
        }
    }
}

// Fetch dosen data with mahasiswa count filtered by KP status
$query = "SELECT d.id, d.nama_dosen, d.nip, d.kontak_dosen, d.jurusan, d.fakultas,
          COALESCE(COUNT(DISTINCT CASE WHEN k.status_kp IN ('berjalan', 'diterima') THEN k.nim ELSE NULL END), 0) as mahasiswa_count
          FROM dosen d
          LEFT JOIN kp k ON d.nip = k.nip
          GROUP BY d.id, d.nama_dosen, d.nip, d.kontak_dosen, d.jurusan, d.fakultas
          ORDER BY d.nama_dosen";

$result = $conn->query($query);
$dosen_list = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $dosen_list[] = $row;
    }
    $result->free();
}
$conn->close();

if ($message) {
    $_SESSION['dosen_message'] = $message;
}
?>

<?php
// Display success notification if any
if (isset($_SESSION['dosen_message'])) {
    $dosen_message = $_SESSION['dosen_message'];
    unset($_SESSION['dosen_message']);
} else {
    $dosen_message = '';
}
?>
<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-users me-2"></i>Daftar Dosen</h2>
      <p class="text-muted mb-0 text-truncate">Kelola data dosen pembimbing KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <!-- Dashboard button removed as per feedback -->
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-users"></i>Daftar Dosen <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Kelola data dosen pembimbing KP</p>
    </div>
  </div>

  <!-- Seakarch and Sort -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama dosen atau NIP..." style="max-width: 300px; height: 38px;">
    <select id="sortSelect" class="form-select form-select-sm" aria-label="Urutkan" style="min-width: 180px; height: 38px;">
      <option value="nama_dosen_asc" selected>Urutkan: Nama A-Z</option>
      <option value="nama_dosen_desc">Urutkan: Nama Z-A</option>
      <option value="nip_asc">Urutkan: NIP Ascending</option>
      <option value="nip_desc">Urutkan: NIP Descending</option>
    </select>
<button class="btn btn-secondary w-100" onclick="refreshTable()">
      <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
    <a href="index.php?menu=add_dosen" class="btn btn-primary w-100">
      <i class="fas fa-plus me-2"></i>Tambah Dosen
    </a>
  </div>

  <!-- Table -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light table-responsive">
    <table class="table align-middle table-hover table-sm" id="dosenTable">
        <thead class="table-primary">
          <tr>
            <th class="d-none d-md-table-cell">NIP</th>
            <th>Nama Dosen</th>
            <th class="d-none d-lg-table-cell">Unit</th>
            <th class="d-none d-sm-table-cell">Mahasiswa</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dosen_list as $dosen): ?>
            <tr class="dosen-row" data-id="<?php echo $dosen['id']; ?>" onclick="toggleDetails(<?php echo $dosen['id']; ?>)">
              <td class="d-none d-md-table-cell">
                <small class="text-muted"><?php echo htmlspecialchars($dosen['nip']); ?></small>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 30px; height: 30px; font-size: 12px;">
                    <i class="fas fa-user"></i>
                  </div>
                  <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold text-truncate" style="font-size: 14px;"><?php echo htmlspecialchars($dosen['nama_dosen']); ?></div>
                    <small class="text-muted d-block d-md-none" style="font-size: 11px;">NIP: <?php echo htmlspecialchars($dosen['nip']); ?></small>
                    <small class="text-muted d-none d-md-block" style="font-size: 11px;"><?php echo htmlspecialchars($dosen['kontak_dosen'] ?? '-'); ?></small>
                  </div>
                  <i class="fas fa-chevron-down d-md-none expand-icon" style="font-size: 12px; color: #6c757d;"></i>
                </div>
              </td>
              <td class="d-none d-lg-table-cell">
                <div>
                  <div class="fw-bold text-info" style="font-size: 15px;"><?php echo htmlspecialchars($dosen['jurusan'] ?? '-'); ?></div>
                  <small class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars($dosen['fakultas'] ?? '-'); ?></small>
                </div>
              </td>
              <td class="d-none d-sm-table-cell">
                <small class="badge bg-info text-white" style="font-size: 10px; padding: 2px 6px;">
                  <?php echo $dosen['mahasiswa_count']; ?> Mhs
                </small>
              </td>
              <td>
                <div class="d-flex gap-1 flex-wrap">
                  <a href="?menu=edit_dosen&id=<?php echo $dosen['id']; ?>" class="btn btn-outline-primary btn-xs" style="font-size: 11px; padding: 2px 6px;">
                    <i class="fas fa-edit"></i>
                  </a>
                  <button type="button" class="btn btn-outline-danger btn-xs" style="font-size: 11px; padding: 2px 6px;" onclick="confirmDelete(<?php echo $dosen['id']; ?>, '<?php echo htmlspecialchars($dosen['nama_dosen']); ?>')">
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
            <tr class="detail-row d-none d-md-none" id="detail-<?php echo $dosen['id']; ?>">
              <td colspan="5" class="bg-light">
                <div class="p-3">
                  <div class="row">
                    <div class="col-6">
                      <strong>NIP:</strong> <?php echo htmlspecialchars($dosen['nip']); ?></div>
                    <div class="col-6">
                      <strong>Kontak:</strong> <?php echo htmlspecialchars($dosen['kontak_dosen']); ?></div>
                  </div>
                  <div class="row mt-2">
                    <div class="col-6">
                      <strong>Jurusan:</strong> <?php echo htmlspecialchars($dosen['jurusan'] ?? '-'); ?></div>
                    <div class="col-6">
                      <strong>Fakultas:</strong> <?php echo htmlspecialchars($dosen['fakultas'] ?? '-'); ?></div>
                  </div>
                  <div class="row mt-2">
                    <div class="col-6">
                      <strong>Mahasiswa Bimbingan:</strong> <?php echo $dosen['mahasiswa_count']; ?> Mahasiswa</div>
                  </div>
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

// Search functionality
document.getElementById('searchInput').addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase();
  const rows = document.querySelectorAll('#dosenTable tbody tr.dosen-row');
  const detailRows = document.querySelectorAll('#dosenTable tbody tr.detail-row');
  let hasVisibleRows = false;

  rows.forEach(row => {
    const namaDosen = row.cells[1].textContent.toLowerCase();
    const nip = row.cells[0].textContent.toLowerCase();
    const detailRow = document.getElementById('detail-' + row.dataset.id);

    if (namaDosen.includes(searchTerm) || nip.includes(searchTerm)) {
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
  let noResultsMsg = document.getElementById('noResultsMsg');
  if (!hasVisibleRows && searchTerm.length > 0) {
    if (!noResultsMsg) {
      noResultsMsg = document.createElement('tr');
      noResultsMsg.id = 'noResultsMsg';
      noResultsMsg.innerHTML = '<td colspan="5" class="text-center py-4 text-muted">Tidak ada dosen yang cocok dengan pencarian "' + searchTerm + '"</td>';
      document.querySelector('#dosenTable tbody').appendChild(noResultsMsg);
    }
    noResultsMsg.style.display = '';
  } else if (noResultsMsg) {
    noResultsMsg.style.display = 'none';
  }
});

// Mobile expandable rows
function toggleDetails(dosenId) {
  if (window.innerWidth >= 768) return; // Only work on mobile/tablet

  const detailRow = document.getElementById('detail-' + dosenId);
  const expandIcon = document.querySelector(`[data-id="${dosenId}"] .expand-icon`);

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
  const tbody = document.querySelector('#dosenTable tbody');
  const rows = Array.from(tbody.rows);

  rows.sort((a, b) => {
    let aVal, bVal;
    if (sortValue === 'nama_dosen_asc') {
      aVal = a.cells[1].textContent.toLowerCase();
      bVal = b.cells[1].textContent.toLowerCase();
      return aVal.localeCompare(bVal);
    } else if (sortValue === 'nama_dosen_desc') {
      aVal = a.cells[1].textContent.toLowerCase();
      bVal = b.cells[1].textContent.toLowerCase();
      return bVal.localeCompare(aVal);
    } else if (sortValue === 'nip_asc') {
      aVal = a.cells[0].textContent;
      bVal = b.cells[0].textContent;
      return aVal.localeCompare(bVal);
    } else if (sortValue === 'nip_desc') {
      aVal = a.cells[0].textContent;
      bVal = b.cells[0].textContent;
      return bVal.localeCompare(aVal);
    }
  });

  rows.forEach(row => tbody.appendChild(row));
});
</script>

<!-- Confirmation modal -->
<div id="lottie-confirmation" class="modal fade" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <img src="../../animation/arn.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Warning" />
      <div class="modal-body text-center">
        <p id="confirm-text" class="fw-bold mt-3">Apakah Anda yakin ingin menghapus dosen ini?</p>
        <div class="d-flex justify-content-center gap-3 mt-4">
          <button id="confirm-yes" class="btn btn-danger">Ya, hapus</button>
          <button id="confirm-no" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </div>
    </div>
  </div>
</div>


<script>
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
  const successMessage = <?php echo json_encode($dosen_message); ?>;
  if (successMessage && successMessage.trim() !== '') {
    showSuccess(successMessage);
  }
  });

  function confirmDelete(id, name) {
    currentDeleteId = id;
    currentDeleteName = name;
    document.getElementById('confirm-text').textContent = `Apakah Anda yakin ingin menghapus dosen "${name}"?`;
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
    idInput.name = 'dosen_id';
    idInput.value = id;
    form.appendChild(idInput);

    document.body.appendChild(form);
    form.submit();
  }


</script>
