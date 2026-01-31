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

// Fetch all mahasiswa under this mitra
$query_mhs = "SELECT m.nim, m.nama_mhs FROM mahasiswa m JOIN kp k ON m.nim = k.nim WHERE k.id_mitra = ? AND k.status_kp = 'berjalan' ORDER BY m.nama_mhs";
$stmt_mhs = $conn->prepare($query_mhs);
$stmt_mhs->bind_param("i", $mitra_data['id']);
$stmt_mhs->execute();
$mhs_list = $stmt_mhs->get_result();
$stmt_mhs->close();

// Fetch all kehadiran dates for this mitra
$query_dates = "SELECT DISTINCT tanggal FROM kehadiran WHERE id_mitra = ? ORDER BY tanggal ASC";
$stmt_dates = $conn->prepare($query_dates);
$stmt_dates->bind_param("i", $mitra_data['id']);
$stmt_dates->execute();
$dates_list = $stmt_dates->get_result();
$stmt_dates->close();

// Build attendance matrix
$attendance_matrix = [];
$dates_array = [];

// Collect all dates
while ($date_row = $dates_list->fetch_assoc()) {
    $dates_array[] = $date_row['tanggal'];
}

// Initialize matrix with all mahasiswa and dates
while ($mhs = $mhs_list->fetch_assoc()) {
    $attendance_matrix[$mhs['nim']] = [
        'nama' => $mhs['nama_mhs'],
        'kehadiran' => array_fill_keys($dates_array, '-')
    ];
}
$mhs_list->data_seek(0); // Reset pointer

// Fill attendance data
$query_attendance = "SELECT kd.nim, k.tanggal, kd.status FROM kehadiran_detail kd JOIN kehadiran k ON kd.id_kehadiran = k.id WHERE k.id_mitra = ? ORDER BY k.tanggal ASC";
$stmt_attendance = $conn->prepare($query_attendance);
$stmt_attendance->bind_param("i", $mitra_data['id']);
$stmt_attendance->execute();
$attendance_data = $stmt_attendance->get_result();
$stmt_attendance->close();

while ($att = $attendance_data->fetch_assoc()) {
    $status_code = '';
    switch ($att['status']) {
        case 'hadir':
            $status_code = '✓';
            break;
        case 'izin':
            $status_code = 'I';
            break;
        case 'sakit':
            $status_code = 'S';
            break;
        case 'alpha':
            $status_code = 'A';
            break;
        default:
            $status_code = '-';
    }

    if (isset($attendance_matrix[$att['nim']])) {
        $attendance_matrix[$att['nim']]['kehadiran'][$att['tanggal']] = $status_code;
    }
}
?>

<div class="py-4">
  <h2 class="fw-bold text-primary"><i class="fas fa-table me-2"></i>Rekap Kehadiran</h2>
  <p class="text-muted mb-4">Rekapitulasi Kehadiran Mahasiswa Kerja Praktik</p>

  <div class="row mb-3">
    <div class="col-12 d-flex justify-content-between align-items-center">
      <div>
        <span class="badge bg-info">✓ = Hadir</span>
        <span class="badge bg-warning text-dark ms-2">I = Izin</span>
        <span class="badge bg-danger ms-2">S = Sakit</span>
        <span class="badge bg-secondary ms-2">A = Alpha</span>
        <span class="badge bg-light text-dark ms-2">- = Tidak Ada Data</span>
      </div>
      <a href="?menu=kehadiran" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover table-striped align-middle">
      <thead class="table-primary">
        <tr>
          <th style="min-width: 50px; position: sticky; left: 0; background-color: #0d6efd; color: white; z-index: 2;">No</th>
          <th style="min-width: 200px; position: sticky; left: 50px; background-color: #0d6efd; color: white; z-index: 2;">Nama Mahasiswa</th>
          <th style="min-width: 100px; position: sticky; left: 250px; background-color: #0d6efd; color: white; z-index: 2;">NIM</th>
          <?php foreach ($dates_array as $date): ?>
            <th style="min-width: 80px; text-align: center;">
              <?php
              $date_obj = new DateTime($date);
              echo $date_obj->format('d/m');
              ?>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php
        $no = 1;
        foreach ($attendance_matrix as $nim => $data):
        ?>
          <tr>
            <td style="position: sticky; left: 0; background-color: white;"><?php echo $no++; ?></td>
            <td style="position: sticky; left: 50px; background-color: white;"><?php echo htmlspecialchars($data['nama']); ?></td>
            <td style="position: sticky; left: 250px; background-color: white;"><?php echo htmlspecialchars($nim); ?></td>
            <?php foreach ($dates_array as $date): ?>
              <td style="text-align: center;">
                <?php
                $status = $data['kehadiran'][$date] ?? '-';
                $badge_class = '';
                switch ($status) {
                  case '✓':
                    $badge_class = 'badge bg-success';
                    break;
                  case 'I':
                    $badge_class = 'badge bg-warning text-dark';
                    break;
                  case 'S':
                    $badge_class = 'badge bg-danger';
                    break;
                  case 'A':
                    $badge_class = 'badge bg-secondary';
                    break;
                  default:
                    $badge_class = 'badge bg-light text-dark';
                }
                echo "<span class=\"$badge_class\">$status</span>";
                ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($attendance_matrix)): ?>
          <tr>
            <td colspan="<?php echo 3 + count($dates_array); ?>" class="text-center text-muted">Belum ada data mahasiswa dengan status KP berjalan.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<style>
.table-responsive {
  max-height: 70vh;
  overflow-y: auto;
}

.table th, .table td {
  white-space: nowrap;
}

.table th.sticky-left, .table td.sticky-left {
  position: sticky;
  background-color: white;
}
</style>
