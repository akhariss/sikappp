<?php
ob_start();
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

// Cek akses login dosen
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dosen') {
    header('Location: ../../index.php');
    exit();
}

$conn = getDBConnection();
$message = '';

// ============ HANDLE DELETE MONITORING ============
$message = '';
$delete_error = '';
$delete_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_monitoring') {
    $monitoring_id = intval($_POST['monitoring_id']);
    $conn->begin_transaction();

    try {
        // Ambil nip dosen
        $stmt = $conn->prepare("SELECT nip FROM dosen WHERE user_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $nip = $stmt->get_result()->fetch_assoc()['nip'] ?? null;
        $stmt->close();

        if (!$nip) throw new Exception('Dosen tidak ditemukan.');

        // Hapus detail dan monitoring utama
        $stmt = $conn->prepare("DELETE FROM monitoring_detail WHERE id_monitoring = ?");
        $stmt->bind_param("i", $monitoring_id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM monitoring WHERE id = ? AND nip = ?");
        $stmt->bind_param("is", $monitoring_id, $nip);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        $delete_success = 'Monitoring berhasil dihapus.';
    } catch (Exception $e) {
        $conn->rollback();
        $delete_error = 'Gagal menghapus monitoring: ' . $e->getMessage();
    }
}

// ============ AMBIL DATA DOSEN ============
$stmt = $conn->prepare("SELECT nip, nama_dosen FROM dosen WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows !== 1) {
    header('Location: ../../index.php');
    exit();
}
$dosen = $result->fetch_assoc();
$nip = $dosen['nip'];
$nama_dosen = $dosen['nama_dosen'];
$stmt->close();

// ============ FILTER STATUS ============
$status_filter = $_GET['status'] ?? 'all';
$status_options = [];
$stmt = $conn->prepare("SELECT DISTINCT status_akhir FROM monitoring WHERE nip = ?");
$stmt->bind_param("s", $nip);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $status_options[] = $row['status_akhir'];
$stmt->close();

// ============ DATA MONITORING ============
$query = "SELECT m.id, m.nim, m.judul, m.tanggal_mulai, m.status_akhir, mah.nama_mhs, mah.kontak_mhs
          FROM monitoring m
          JOIN mahasiswa mah ON m.nim = mah.nim
          WHERE m.nip = ?";
if ($status_filter !== 'all') $query .= " AND m.status_akhir = ?";
$query .= " ORDER BY m.nim ASC";

$stmt = ($status_filter === 'all')
    ? $conn->prepare($query)
    : $conn->prepare($query);
($status_filter === 'all')
    ? $stmt->bind_param("s", $nip)
    : $stmt->bind_param("ss", $nip, $status_filter);
$stmt->execute();
$result = $stmt->get_result();
$monitoring_list = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ============ NOTIFIKASI ============
$monitoring_message = $_SESSION['monitoring_message'] ?? '';
unset($_SESSION['monitoring_message']);
?>

<div class="py-4">
  <div class="mb-4">
    <h2 class="text-muted mb-1"><?= htmlspecialchars($nama_dosen) ?></h2>
    <div class="text-muted mb-2"><?= htmlspecialchars($nip) ?></div>
    <h3 class="fw-bold text-primary"><i class="fas fa-chart-line me-2"></i>Daftar Monitoring</h3>
    <p class="text-muted mb-0">Kelola data monitoring bimbingan mahasiswa</p>
  </div>

  <style>
    #monitoringTable th, #monitoringTable td {
        word-break: break-word;
        white-space: normal;
    }

    #monitoringTable {
        min-height: 200px; /* menjaga tinggi tabel */
    }

    #monitoringTable tbody tr.empty-row td {
        height: 150px;
        vertical-align: middle;
        text-align: center;
        font-style: italic;
        color: #6c757d;
        background: #f8f9fa;
    }

    @media (max-width: 767.98px) {
        #monitoringTable th, #monitoringTable td {
            font-size: 12px;
            padding: 6px;
        }
    }
  </style>

  <!-- Filter dan Tombol -->
  <div class="d-flex flex-column flex-sm-row gap-2 mb-3">
    <select id="statusFilter" class="form-select" style="min-width: 150px; height: 38px;">
      <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Semua Status</option>
      <?php foreach ($status_options as $status): ?>
        <option value="<?= htmlspecialchars($status) ?>" <?= $status_filter === $status ? 'selected' : '' ?>>
          <?= ucfirst(htmlspecialchars($status)) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama atau judul..." style="max-width: 300px; height: 38px;">
    <button type="button" class="btn btn-secondary" onclick="refreshTable()">
      <i class="fas fa-sync-alt me-2"></i>Refresh
    </button>
    <a href="?menu=add_monitoring" class="btn btn-primary w-100">
      <i class="fas fa-plus me-2"></i>Tambah Monitoring
    </a>  

  </div>

  <?php if ($delete_error): ?>
    <div id="deleteErrorModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-body text-center">
            <i class="fas fa-times-circle text-danger" style="font-size: 3rem;"></i>
            <h5 class="mt-3"><?php echo htmlspecialchars($delete_error); ?></h5>
            <p>Silakan coba lagi.</p>
          </div>
          <div class="modal-footer justify-content-center">
            <button type="button" class="btn btn-danger" onclick="closeDeleteErrorModal()">Tutup</button>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-backdrop fade show"></div>
  <?php elseif ($delete_success): ?>
    <div id="deleteSuccessModal" class="modal fade show" style="display: block;" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-body text-center">
          <img src="../../animation/arn.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Warning" />
          <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
            <h5 class="mt-3"><?php echo htmlspecialchars($delete_success); ?></h5>
            <p>Halaman akan otomatis kembali dalam 2 detik...</p>
          </div>
          <div class="modal-footer justify-content-center">
            <button type="button" class="btn btn-primary" onclick="redirectNow()">OK</button>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-backdrop fade show"></div>
  <?php endif; ?>
  <?php if ($delete_success): ?>
<script>
  // Tunggu 2 detik, lalu redirect otomatis
  setTimeout(() => {
    window.location.href = '?menu=monitoring';
  }, 2000);

  // Backup: kalau user pencet OK, langsung redirect
  function redirectNow() {
    window.location.href = '?menu=monitoring';
  }
</script>
<?php endif; ?>

  <!-- Tabel -->
  <div class="card shadow-sm p-3 bg-light">
    <div class="table-responsive">
      <table class="table table-hover table-sm align-middle" id="monitoringTable">
        <thead class="table-primary">
          <tr>
            <th>Nama Mahasiswa</th>
            <th>Kontak</th>
            <th class="d-none d-md-table-cell">Judul Monitoring</th>
            <th class="d-none d-lg-table-cell">Tgl Mulai</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($monitoring_list)): ?>
            <tr class="empty-row"><td colspan="5">Belum ada data monitoring.</td></tr>
          <?php else: ?>
            <?php foreach ($monitoring_list as $m): ?>
              <tr class="monitoring-row" data-id="<?= $m['id'] ?>">
                <td>
                  <div class="fw-bold text-primary"><?= htmlspecialchars($m['nama_mhs']) ?></div>
                  <small class="text-muted"><?= htmlspecialchars($m['nim']) ?></small>
                </td>
                <td><?= htmlspecialchars($m['kontak_mhs'] ?? '-') ?></td>
                <td class="d-none d-md-table-cell"><?= htmlspecialchars($m['judul']) ?></td>
                <td class="d-none d-lg-table-cell">
                  <small class="text-primary fw-bold"><?= htmlspecialchars($m['tanggal_mulai']) ?></small>
                </td>
                <td>
                  <span class="badge bg-<?= $m['status_akhir'] === 'selesai' ? 'success' : 'warning' ?>">
                    <?= ucfirst($m['status_akhir']) ?>
                  </span>
                </td>
                <td>
                  <div class="d-flex flex-wrap gap-1 justify-content-center">
                    <a href="?menu=monitoring_detail&id=<?= $m['id'] ?>" class="btn btn-outline-info btn-xs"><i class="fas fa-eye"></i> Detail</a>
                    <a href="?menu=edit_monitoring&id=<?= $m['id'] ?>" class="btn btn-outline-primary btn-xs"><i class="fas fa-edit"></i> Edit</a>
                    <button class="btn btn-outline-danger btn-xs" onclick="confirmDelete(<?= $m['id'] ?>, '<?= htmlspecialchars($m['nama_mhs']) ?>')"><i class="fas fa-trash"></i> Hapus</button>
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
function refreshTable() { window.location.reload(); }

document.addEventListener('DOMContentLoaded', () => {
  const alert = document.querySelector('.alert');
  if (alert) setTimeout(() => alert.style.display = 'none', 2000);
});

// Search filter
document.getElementById('searchInput').addEventListener('input', function() {
  const term = this.value.toLowerCase();
  const rows = document.querySelectorAll('.monitoring-row');
  let found = false;

  rows.forEach(row => {
    const nama = row.cells[0].textContent.toLowerCase();
    const judul = row.cells[1]?.textContent.toLowerCase() || '';
    const visible = nama.includes(term) || judul.includes(term);
    row.style.display = visible ? '' : 'none';
    if (visible) found = true;
  });

  let msg = document.getElementById('noResultsMsg');
  if (!found && term.length > 0) {
    if (!msg) {
      msg = document.createElement('tr');
      msg.id = 'noResultsMsg';
      msg.innerHTML = `<td colspan="5" class="text-center py-4 text-muted">Tidak ada hasil untuk "${term}"</td>`;
      document.querySelector('#monitoringTable tbody').appendChild(msg);
    }
    msg.style.display = '';
  } else if (msg) msg.style.display = 'none';
});

document.getElementById('statusFilter').addEventListener('change', function() {
  const url = new URL(window.location);
  if (this.value === 'all') url.searchParams.delete('status');
  else url.searchParams.set('status', this.value);
  window.location.href = url.toString();
});

// Delete confirmation
let currentDeleteId = null;

function confirmDelete(id, name) {
  currentDeleteId = id;
  const modal = new bootstrap.Modal(document.getElementById('lottie-confirmation'));
  document.getElementById('confirm-text').textContent = `Yakin ingin hapus monitoring "${name}"?`;
  modal.show();
}

function submitDelete(id) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.style.display = 'none';
  form.innerHTML = `<input name="action" value="delete_monitoring"><input name="monitoring_id" value="${id}">`;
  document.body.appendChild(form);
  form.submit();
}
</script>

<!-- Modal Konfirmasi -->
<div id="lottie-confirmation" class="modal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-3">
    <img src="../../animation/arn.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Warning" />
      <p id="confirm-text" class="fw-bold mt-3"></p>
      <div class="d-flex justify-content-center gap-3 mt-3">
        <button id="confirm-yes" class="btn btn-danger" onclick="submitDelete(currentDeleteId)">Ya, hapus</button>
        <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>
