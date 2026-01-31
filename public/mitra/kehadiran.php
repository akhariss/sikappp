<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mitra') {
    header('Location: ../../index.php');
    exit();
}

$conn = getDBConnection();

// Fetch mitra ID
$mitra_id_stmt = $conn->prepare("SELECT id FROM mitra WHERE user_id = ?");
$mitra_id_stmt->bind_param("i", $_SESSION['user_id']);
$mitra_id_stmt->execute();
$mitra_result = $mitra_id_stmt->get_result();
$mitra_data = $mitra_result->fetch_assoc();
$mitra_id_stmt->close();

if (!$mitra_data) {
    echo '<div class="alert alert-warning">Data mitra tidak ditemukan.</div>';
    exit();
}

// Display info notification if any
$message = '';
if (isset($_SESSION['kehadiran_message'])) {
    $message = $_SESSION['kehadiran_message'];
    unset($_SESSION['kehadiran_message']);
}

// Get search and sort parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal_desc';

// Build ORDER BY clause based on sort parameter
$order_by = "ORDER BY tanggal DESC"; // default
switch ($sort) {
    case 'tanggal_asc':
        $order_by = "ORDER BY tanggal ASC";
        break;
    case 'keterangan_asc':
        $order_by = "ORDER BY keterangan ASC";
        break;
    case 'keterangan_desc':
        $order_by = "ORDER BY keterangan DESC";
        break;
    case 'tanggal_desc':
    default:
        $order_by = "ORDER BY tanggal DESC";
        break;
}

// Query kehadiran records for this mitra
$query = "SELECT id, tanggal, keterangan FROM kehadiran WHERE id_mitra = ? $order_by";
$params = [$mitra_data['id']];
$types = "i";

if (!empty($search)) {
    $query = "SELECT id, tanggal, keterangan FROM kehadiran WHERE id_mitra = ? AND keterangan LIKE ? $order_by";
    $params[] = "%$search%";
    $types .= "s";
}

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$kehadiran_list = $stmt->get_result();
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-calendar-check me-2"></i>Tabel Kehadiran</h2>
  <p class="text-muted mb-4">Daftar Rekap Kehadiran Mahasiswa Kerja Praktik</p>

  <?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
  <?php endif; ?>

  <!-- Search, Sort, and Add Button -->
  <div class="row mb-3 g-3">
    <div class="col-12 col-md-4 col-lg-5">
      <form method="GET" class="d-flex flex-column flex-md-row gap-1" id="searchForm">
        <input type="hidden" name="menu" value="kehadiran">
        <input type="text" name="search" class="form-control mb-2 mb-md-0 me-md-2 flex-grow-1" placeholder="Cari keterangan..." value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
        <button type="submit" class="btn btn-primary mb-2 mb-md-0"><i class="fas fa-search"></i> Cari</button>
        <button type="button" class="btn btn-outline-secondary mb-2 mb-md-0" id="resetBtn"><i class="fas fa-refresh"></i> Reset</button>
      </form>
    </div>
    <div class="col-12 col-md-4 col-lg-4">
      <form method="GET" class="d-flex flex-column flex-md-row" id="sortForm">
        <input type="hidden" name="menu" value="kehadiran">
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        <select name="sort" class="form-select mb-2 mb-md-0 me-md-2">
          <option value="tanggal_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'tanggal_desc') ? 'selected' : ''; ?>>Tanggal Terbaru</option>
          <option value="tanggal_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'tanggal_asc') ? 'selected' : ''; ?>>Tanggal Terlama</option>
          <option value="keterangan_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'keterangan_asc') ? 'selected' : ''; ?>>Keterangan A-Z</option>
          <option value="keterangan_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'keterangan_desc') ? 'selected' : ''; ?>>Keterangan Z-A</option>
        </select>
      </form>
    </div>
    <div class="col-12 col-md-4 col-lg-3 d-flex flex-column flex-md-row gap-2 justify-content-md-end justify-content-start">
      <a href="?menu=rekap_kehadiran" class="btn btn-outline-info w-100 w-md-auto"><i class="fas fa-table me-2"></i>Rekap Kehadiran</a>
      <a href="?menu=kehadiran_add" class="btn btn-modern w-100 w-md-auto"><i class="fas fa-plus me-2"></i>Tambah Kehadiran</a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover table-striped align-middle" id="kehadiranTable" style="width: 100%;">
      <thead class="table-primary">
        <tr>
          <th class="d-none d-md-table-cell" style="min-width: 100px;">Tanggal</th>
          <th class="d-none d-md-table-cell" style="min-width: 80px;">Bulan</th>
          <th class="d-none d-md-table-cell" style="min-width: 100px;">Hari</th>
          <th style="min-width: 200px;">Keterangan</th>
          <th style="min-width: 150px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($kehadiran_list->num_rows > 0): ?>
          <?php $index = 0; while ($row = $kehadiran_list->fetch_assoc()): ?>
            <?php
            $date = new DateTime($row['tanggal']);
            $tanggal = $date->format('d');
            $bulan = $date->format('m');
            $hari = $date->format('l'); // Full day name, e.g., Monday
            ?>
            <tr>
              <td class="d-none d-md-table-cell"><?php echo $tanggal; ?></td>
              <td class="d-none d-md-table-cell"><?php echo $bulan; ?></td>
              <td class="d-none d-md-table-cell"><?php echo $hari; ?></td>
              <td>
                <button class="btn btn-link p-0 text-decoration-none d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#details-<?= $index ?>" aria-expanded="false" aria-controls="details-<?= $index ?>">
                  <?php echo $tanggal; ?>/<?php echo $bulan; ?> - <?php echo $hari; ?> <i class="fas fa-chevron-down ms-1"></i>
                </button>
                <span class="d-none d-md-inline"><?php echo htmlspecialchars($row['keterangan'] ?? ''); ?></span>
              </td>
              <td>
                <div class="d-flex gap-1 flex-wrap d-md-none">
                  <a href="?menu=kehadiran_detail&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                  <a href="?menu=kehadiran_edit&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                  <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $row['id']; ?>)"><i class="fas fa-trash"></i></button>
                </div>
                <div class="d-none d-md-block">
                  <a href="?menu=kehadiran_detail&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info me-1"><i class="fas fa-eye"></i> Detail</a>
                  <a href="?menu=kehadiran_edit&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning me-1"><i class="fas fa-edit"></i> Edit</a>
                  <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $row['id']; ?>)"><i class="fas fa-trash"></i> Hapus</button>
                </div>
              </td>
            </tr>
            <tr class="collapse d-md-none" id="details-<?= $index ?>">
              <td colspan="5" class="bg-light p-3 w-100">
                <div class="row">
                  <div class="col-12">
                    <strong>Keterangan:</strong> <?php echo htmlspecialchars($row['keterangan'] ?? ''); ?>
                  </div>
                </div>
              </td>
            </tr>
            <?php $index++; endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5" class="text-center text-muted py-4 d-none d-md-table-row"></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($kehadiran_list->num_rows == 0): ?>
    <div class="text-center py-5 text-muted d-md-none">
      <i class="fas fa-calendar-check fa-3x mb-3 opacity-50"></i>
      <h5>Belum ada data kehadiran</h5>
      <p class="mb-0">Tambahkan data kehadiran pertama Anda.</p>
    </div>
  <?php endif; ?>
</div>

<script>
// Auto-submit sort form on change
document.getElementById('sortForm').addEventListener('change', function(e) {
  this.submit();
});

// Reset button functionality
document.getElementById('resetBtn').addEventListener('click', function() {
  document.getElementById('searchInput').value = '';
  document.getElementById('searchForm').submit();
});

// Delete confirmation
let currentDeleteId = null;

function confirmDelete(id) {
  currentDeleteId = id;
  const modal = new bootstrap.Modal(document.getElementById('lottie-confirmation'));
  document.getElementById('confirm-text').textContent = 'Apakah Anda yakin ingin menghapus data kehadiran ini?';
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
});

function submitDelete(id) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.style.display = 'none';

  const actionInput = document.createElement('input');
  actionInput.name = 'action';
  actionInput.value = 'delete';
  form.appendChild(actionInput);

  const idInput = document.createElement('input');
  idInput.name = 'kehadiran_id';
  idInput.value = id;
  form.appendChild(idInput);

  document.body.appendChild(form);
  form.submit();
}
</script>

<!-- Confirmation modal -->
<div id="lottie-confirmation" class="modal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <img src="../../animation/arn.png" style="width: 150px; height: 150px; margin: 0 auto;" alt="Warning" />
      <div class="modal-body text-center">
        <p id="confirm-text" class="fw-bold mt-3"></p>
        <div class="d-flex justify-content-center gap-3 mt-4">
          <button id="confirm-yes" class="btn btn-danger" onclick="if (currentDeleteId !== null) { submitDelete(currentDeleteId); }">Ya, hapus</button>
          <button id="confirm-no" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </div>
    </div>
  </div>
</div>
