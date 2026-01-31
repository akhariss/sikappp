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

// Get search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build base WHERE conditions
$base_where = "k.id_mitra = ?";
$params = [$mitra_data['id']];
$types = "i";

// Add status filter
$status_conditions = [];
if ($filter === 'all') {
    $status_conditions[] = "k.status_kp IN ('diterima', 'berjalan', 'selesai')";
} else {
    $status_conditions[] = "k.status_kp = ?";
    $params[] = $filter;
    $types .= "s";
}

// Add search filter
if (!empty($search)) {
    $status_conditions[] = "(m.nama_mhs LIKE ? OR m.nim LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$where_clause = implode(" AND ", $status_conditions);

// Query with ordering: berjalan first, then diterima, then selesai
$query = "SELECT m.nama_mhs, m.nim, m.jurusan, k.judul_kp, m.kontak_mhs, k.status_kp 
          FROM mahasiswa m 
          JOIN kp k ON m.nim = k.nim 
          WHERE $base_where AND " . $where_clause . "
          ORDER BY 
            CASE 
              WHEN k.status_kp = 'berjalan' THEN 1 
              WHEN k.status_kp = 'diterima' THEN 2 
              WHEN k.status_kp = 'selesai' THEN 3 
            END, m.nama_mhs";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$mahasiswa_list = $stmt->get_result();
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-users me-2"></i>Tabel Mahasiswa</h2>
  <p class="text-muted mb-4">Daftar Mahasiswa Kerja Praktik (Status Diterima, Berjalan, Selesai)</p>

  <!-- Search and Filter -->
  <div class="row mb-3 g-3">
    <div class="col-12 col-md-6 col-lg-7">
      <form method="GET" class="d-flex">
        <input type="hidden" name="menu" value="mahasiswa">
        <input type="text" name="search" class="form-control me-2" placeholder="Cari nama atau NIM..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-outline-primary"><i class="fas fa-search"></i> Cari</button>
      </form>
    </div>
    <div class="col-12 col-md-6 col-lg-5">
      <form method="GET" class="d-flex justify-content-md-end justify-content-start">
        <input type="hidden" name="menu" value="mahasiswa">
        <?php if (!empty($search)): ?>
          <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        <?php endif; ?>
        <select name="filter" class="form-select" style="width: auto; min-width: 150px;" onchange="this.form.submit()">
          <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
          <option value="diterima" <?php echo $filter === 'diterima' ? 'selected' : ''; ?>>Diterima</option>
          <option value="berjalan" <?php echo $filter === 'berjalan' ? 'selected' : ''; ?>>Berjalan</option>
          <option value="selesai" <?php echo $filter === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
        </select>
      </form>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover table-striped align-middle">
      <thead class="table-primary">
        <tr>
          <th>Nama Mahasiswa</th>
          <th>Jurusan</th>
          <th>Judul KP</th>
          <th>Kontak Mahasiswa</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($mahasiswa_list->num_rows > 0): ?>
          <?php while ($row = $mahasiswa_list->fetch_assoc()): ?>
            <tr>
              <td>
                <strong><?php echo htmlspecialchars($row['nama_mhs']); ?></strong><br>
                <small class="text-muted"><?php echo htmlspecialchars($row['nim']); ?></small>
              </td>
              <td><?php echo htmlspecialchars($row['jurusan'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($row['judul_kp'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($row['kontak_mhs'] ?? ''); ?></td>
              <td>
                <?php
                $badge_class = '';
                $badge_text = '';
                switch ($row['status_kp']) {
                  case 'diterima':
                    $badge_class = 'bg-info';
                    $badge_text = 'Diterima';
                    break;
                  case 'berjalan':
                    $badge_class = 'bg-success';
                    $badge_text = 'Berjalan';
                    break;
                  case 'selesai':
                    $badge_class = 'bg-primary';
                    $badge_text = 'Selesai';
                    break;
                  default:
                    $badge_class = 'bg-secondary';
                    $badge_text = ucfirst($row['status_kp']);
                }
                ?>
                <span class="badge <?php echo $badge_class; ?>"><?php echo $badge_text; ?></span>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="text-center text-muted">Belum ada mahasiswa dengan KP diterima, berjalan, atau selesai.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
