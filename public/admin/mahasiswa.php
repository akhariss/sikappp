<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

// Simple authentication check (for demo purposes)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$message = '';

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $mahasiswa_id = $_POST['mahasiswa_id'] ?? null;

    if ($mahasiswa_id) {
        $conn = getDBConnection();

        // Get mahasiswa details including file names for deletion
        $stmt = $conn->prepare("SELECT nama_mhs, file_krs, file_khs FROM mahasiswa WHERE id = ?");
        $stmt->bind_param("i", $mahasiswa_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $mahasiswa = $result->fetch_assoc();
        $nama_mhs = $mahasiswa['nama_mhs'] ?? 'Unknown';
        $file_krs = $mahasiswa['file_krs'] ?? null;
        $file_khs = $mahasiswa['file_khs'] ?? null;
        $stmt->close();

        // Delete physical files if they exist
        if (!empty($file_krs)) {
            $krs_path = "../upload/krs/" . $file_krs;
            if (file_exists($krs_path)) {
                unlink($krs_path);
            }
        }

        if (!empty($file_khs)) {
            $khs_path = "../upload/khs/" . $file_khs;
            if (file_exists($khs_path)) {
                unlink($khs_path);
            }
        }

        // Delete from mahasiswa table
        $stmt = $conn->prepare("DELETE FROM mahasiswa WHERE id = ?");
        $stmt->bind_param("i", $mahasiswa_id);

        if ($stmt->execute()) {
            $message = "Mahasiswa '{$nama_mhs}' berhasil dihapus.";
        } else {
            $message = "Gagal menghapus mahasiswa '{$nama_mhs}'.";
        }

        $stmt->close();
        // Do NOT close $conn here to avoid "mysqli object is already closed" error
        // $conn->close();
    }
}

// Fetch mahasiswa data from database
$conn = getDBConnection();
$query = "SELECT m.id, m.nim, m.nama_mhs, m.kontak_mhs, m.jurusan, m.ipk, m.file_khs, m.file_krs,
          d.nama_dosen, mt.nama_mitra, k.status_kp
          FROM mahasiswa m
          LEFT JOIN (
            SELECT nim, nip, pj, status_kp
            FROM kp
            WHERE status_kp = 'berjalan'
          ) k ON m.nim = k.nim
          LEFT JOIN dosen d ON k.nip = d.nip
          LEFT JOIN mitra mt ON k.pj = mt.pj
          ORDER BY m.nama_mhs ASC";
$result = $conn->query($query);
$mahasiswa_list = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $mahasiswa_list[] = $row;
    }
    $result->free();
}
$conn->close();

if ($message) {
    $_SESSION['mahasiswa_message'] = $message;
}
?>

<?php
// Display success notification if any
if (isset($_SESSION['mahasiswa_message'])) {
    $mahasiswa_message = $_SESSION['mahasiswa_message'];
    unset($_SESSION['mahasiswa_message']);
} else {
    $mahasiswa_message = '';
}
?>


<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-users me-2"></i>Daftar Mahasiswa</h2>
      <p class="text-muted mb-0 text-truncate">Kelola data mahasiswa KP</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <!-- Dashboard button removed as per feedback -->
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-users"></i>Daftar Mahasiswa <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Kelola data mahasiswa KP</p>
    </div>
  </div>

  <!-- Search and Sort -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
    <input type="text" id="searchInput" class="form-control" placeholder="Cari NIM atau nama mahasiswa..." style="max-width: 300px; height: 38px;">
    <select id="sortSelect" class="form-select form-select-sm" aria-label="Urutkan" style="min-width: 180px; height: 38px;">
      <option value="nama_mhs_asc" selected>Urutkan: Nama A-Z</option>
      <option value="nama_mhs_desc">Urutkan: Nama Z-A</option>
      <option value="nim_asc">Urutkan: NIM Ascending</option>
      <option value="nim_desc">Urutkan: NIM Descending</option>
    </select>
    <button class="btn btn-secondary w-100" onclick="refreshTable()">
      <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
    <a href="index.php?menu=add_mahasiswa" class="btn btn-primary w-100">
      <i class="fas fa-plus me-2"></i>Mahasiswa
    </a>
  </div>

  <!-- Table -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light table-responsive">
    <table class="table align-middle table-hover table-sm" id="mahasiswaTable">
      <thead class="table-primary">
        <tr>
          <th>Nama Mahasiswa</th>
          <th class="d-none d-lg-table-cell">IPK</th>
          <th class="d-none d-lg-table-cell">KRS</th>
          <th class="d-none d-lg-table-cell">KHS</th>
          <th class="d-none d-lg-table-cell">Pembimbing</th>
          <th class="d-none d-lg-table-cell">Mitra</th>
          <th class="d-none d-lg-table-cell">Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($mahasiswa_list as $mahasiswa): ?>
          <tr class="mahasiswa-row" data-id="<?php echo $mahasiswa['id']; ?>" onclick="toggleDetails(<?php echo $mahasiswa['id']; ?>)">
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="bg-success text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 30px; height: 30px; font-size: 12px;">
                  <i class="fas fa-user-graduate"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="fw-bold text-truncate" style="font-size: 14px;"><?php echo htmlspecialchars($mahasiswa['nama_mhs']); ?></div>
                  <small class="text-muted d-block d-md-none" style="font-size: 11px;">NIM: <?php echo htmlspecialchars($mahasiswa['nim']); ?></small>
                  <small class="text-muted d-none d-md-block" style="font-size: 11px;"><?php echo htmlspecialchars($mahasiswa['kontak_mhs'] ?? '-'); ?></small>
                </div>
                <i class="fas fa-chevron-down d-md-none expand-icon" style="font-size: 12px; color: #6c757d;"></i>
              </div>
            </td>
            <td class="d-none d-lg-table-cell">
              <small>
                <?php echo htmlspecialchars(str_replace('.', ',', $mahasiswa['ipk'] ?? '-')); ?>
              </small>
            </td>
            <td class="d-none d-lg-table-cell text-center">
              <?php if (!empty($mahasiswa['file_krs'])): ?>
                    <a href="../upload/krs/<?php echo htmlspecialchars($mahasiswa['file_krs']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat KRS</a>
                  <?php else: ?>
                <i class="fas fa-times text-danger"></i>
              <?php endif; ?>
            </td>
            <td class="d-none d-lg-table-cell text-center">
              <?php if (!empty($mahasiswa['file_khs'])): ?>
                <a href="../upload/khs/<?php echo htmlspecialchars($mahasiswa['file_khs']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat KHS</a>
              <?php else: ?>
                <i class="fas fa-times text-danger"></i>
              <?php endif; ?>
            </td>
            <td class="d-none d-lg-table-cell">
              <small class="text-success">
                <?php echo htmlspecialchars($mahasiswa['nama_dosen'] ?? '-'); ?>
              </small>
            </td>
            <td class="d-none d-lg-table-cell">
              <small class="text-info">
                <?php echo htmlspecialchars($mahasiswa['nama_mitra'] ?? '-'); ?>
              </small>
            </td>
            <td class="d-none d-lg-table-cell">
              <small class="text-warning">
                <?php echo htmlspecialchars($mahasiswa['status_kp'] ?? '-'); ?>
              </small>
            </td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <a href="?menu=edit_mahasiswa&id=<?php echo $mahasiswa['id']; ?>" class="btn btn-outline-primary btn-xs" style="font-size: 11px; padding: 2px 6px;">
                  <i class="fas fa-edit"></i>
                </a>
                <button type="button" class="btn btn-outline-danger btn-xs" style="font-size: 11px; padding: 2px 6px;" onclick="confirmDelete(<?php echo $mahasiswa['id']; ?>, '<?php echo htmlspecialchars($mahasiswa['nama_mhs']); ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
          <tr class="detail-row d-none d-md-none" id="detail-<?php echo $mahasiswa['id']; ?>">
            <td colspan="9" class="bg-light">
              <div class="p-3">
                <div class="row">
                  <div class="col-6">
                    <strong>NIM:</strong> <?php echo htmlspecialchars($mahasiswa['nim']); ?>
                  </div>
                  <div class="col-6">
                    <strong>IPK:</strong> <?php echo htmlspecialchars(str_replace('.', ',', $mahasiswa['ipk'] ?? '-')); ?>
                  </div>
                </div>
                <div class="row mt-2">
                  <div class="col-6">
                    <strong>Kontak:</strong> <?php echo htmlspecialchars($mahasiswa['kontak_mhs'] ?? '-'); ?>
                  </div>
                  <div class="col-6">
                    <strong>KRS:</strong>
                    <?php if (!empty($mahasiswa['file_krs'])): ?>
                      <a href="../upload/krs/<?php echo htmlspecialchars($mahasiswa['file_krs']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat KRS</a>
                    <?php else: ?>
                      <i class="fas fa-times text-danger"></i>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="row mt-2">
                  <div class="col-6">
                    <strong>KHS:</strong>
                    <?php if (!empty($mahasiswa['file_khs'])): ?>
                      <a href="../upload/khs/<?php echo htmlspecialchars($mahasiswa['file_khs']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat KHS</a>
                    <?php else: ?>
                      <i class="fas fa-times text-danger"></i>
                    <?php endif; ?>
                  </div>
                  <div class="col-6">
                    <strong>Pembimbing:</strong> <?php echo htmlspecialchars($mahasiswa['nama_dosen'] ?? '-'); ?>
                  </div>
                </div>
                <div class="row mt-2">
                  <div class="col-6">
                    <strong>Mitra:</strong> <?php echo htmlspecialchars($mahasiswa['nama_mitra'] ?? '-'); ?>
                  </div>
                  <div class="col-6">
                    <strong>Status KP:</strong> <?php echo htmlspecialchars($mahasiswa['status_kp'] ?? '-'); ?>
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
  const rows = document.querySelectorAll('#mahasiswaTable tbody tr.mahasiswa-row');
  let hasVisibleRows = false;

  rows.forEach(row => {
    const namaMhs = row.cells[1].textContent.toLowerCase();
    const nim = row.cells[0].textContent.toLowerCase();

    if (namaMhs.includes(searchTerm) || nim.includes(searchTerm)) {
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
      noResultsMsg.innerHTML = '<td colspan="9" class="text-center py-4 text-muted">Tidak ada mahasiswa yang cocok dengan pencarian "' + searchTerm + '"</td>';
      document.querySelector('#mahasiswaTable tbody').appendChild(noResultsMsg);
    }
    noResultsMsg.style.display = '';
  } else if (noResultsMsg) {
    noResultsMsg.style.display = 'none';
  }
});

// Mobile expandable rows
function toggleDetails(mahasiswaId) {
  if (window.innerWidth >= 768) return; // Only work on mobile/tablet

  const detailRow = document.getElementById('detail-' + mahasiswaId);
  const expandIcon = document.querySelector(`[data-id="${mahasiswaId}"] .expand-icon`);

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
  const tbody = document.querySelector('#mahasiswaTable tbody');
  const rows = Array.from(tbody.rows);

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
  const successMessage = <?php echo json_encode($mahasiswa_message); ?>;
  if (successMessage) {
    showSuccess(successMessage);
  }
});

function confirmDelete(id, name) {
  currentDeleteId = id;
  currentDeleteName = name;
  document.getElementById('confirm-text').textContent = `Apakah Anda yakin ingin menghapus mahasiswa "${name}"?`;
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
  idInput.name = 'mahasiswa_id';
  idInput.value = id;
  form.appendChild(idInput);

  document.body.appendChild(form);
  form.submit();
}
</script>

<!-- Confirmation modal -->
<div id="lottie-confirmation" class="modal fade" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <img src="../../animation/arn.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Warning" />
      <div class="modal-body text-center">
        <p id="confirm-text" class="fw-bold mt-3">Apakah Anda yakin ingin menghapus mahasiswa ini?</p>
        <div class="d-flex justify-content-center gap-3 mt-4">
          <button id="confirm-yes" class="btn btn-danger">Ya, hapus</button>
          <button id="confirm-no" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </div>
    </div>
  </div>
</div>
