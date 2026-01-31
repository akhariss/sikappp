<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../../index.php');
    exit();
}
?>

<div class="py-4">
  <!-- Desktop Layout -->
  <div class="d-none d-md-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div class="flex-grow-1 min-w-0">
      <h2 class="fw-bold text-primary"><i class="fas fa-clipboard-list me-2"></i>Tabel Pendaftaran KP</h2>
      <p class="text-muted mb-0 text-truncate">Kelola pendaftaran kerja praktik mahasiswa</p>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-3 flex-shrink-0">
      <button class="btn btn-secondary w-100" onclick="refreshTable()">
        <i class="fas fa-sync-alt me-2"></i>Refresh
      </button>
      <a href="index.php?menu=add_kp" class="btn btn-primary w-100">
        <i class="fas fa-plus me-2"></i>Daftar KP
      </a>
    </div>
  </div>

  <!-- Mobile Layout -->
  <div class="d-md-none">
    <div class="mb-3">
      <h2 class="fw-bold text-primary d-flex align-items-center gap-2"><i class="fas fa-clipboard-list"></i>Tabel Pendaftaran KP <div style="flex-grow:1"></div></h2>
      <p class="text-muted mb-3">Kelola pendaftaran kerja praktik mahasiswa</p>
    </div>
    <div class="d-flex gap-2 mb-3">
      <button class="btn btn-secondary flex-fill" onclick="refreshTable()">
        <i class="fas fa-sync-alt me-1"></i>Refresh
      </button>
      <a href="index.php?menu=add_kp" class="btn btn-primary flex-fill">
        <i class="fas fa-plus me-1"></i>Daftar KP
      </a>
    </div>
  </div>

  <!-- Search and Sort -->
  <div class="d-flex flex-column flex-sm-row mb-3 gap-2 align-items-center">
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama mahasiswa atau NIM..." style="max-width: 300px; height: 38px;">
    <select id="sortSelect" class="form-select form-select-sm" aria-label="Urutkan" style="min-width: 180px; height: 38px;">
      <option value="nama_mhs_asc" selected>Urutkan: Nama A-Z</option>
      <option value="nama_mhs_desc">Urutkan: Nama Z-A</option>
      <option value="nim_asc">Urutkan: NIM Terendah</option>
      <option value="nim_desc">Urutkan: NIM Tertinggi</option>
      <option value="status_asc">Urutkan: Status</option>
    </select>
  </div>

  <!-- Table -->
  <div class="card shadow-sm rounded-3 p-2 p-md-3 mb-4 bg-light table-responsive">
    <table class="table align-middle table-hover table-sm" id="kpTable">
      <thead class="table-primary">
        <tr>
          <th>NIM</th>
          <th>Nama Mahasiswa</th>
          <th>Jurusan</th>
          <th>IPK</th>
          <th>File KHS</th>
          <th>File KRS</th>
          <th>Persetujuan Mitra</th>
          <th>PJ</th>
          <th>Alamat</th>
          <th>Judul KP</th>
          <th>Kontak Mhs</th>
          <th>Kontak PJ</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $kp_list = [
          [
            'id' => 1,
            'nim' => '123456789',
            'nama_mhs' => 'Andi Wijaya',
            'jurusan' => 'Teknik Informatika',
            'ipk' => 3.75,
            'file_khs' => 'khs_andi.pdf',
            'file_krs' => 'krs_andi.pdf',
            'persetujuan_mitra' => 'Ya',
            'pj' => 'Budi Santoso',
            'alamat' => 'Jl. Sudirman No. 123, Jakarta',
            'judul_kp' => 'Sistem Informasi Akademik',
            'kontak_mhs' => '08123456789',
            'kontak_pj' => '08198765432',
            'status' => 'Disetujui'
          ],
          [
            'id' => 2,
            'nim' => '987654321',
            'nama_mhs' => 'Sari Dewi',
            'jurusan' => 'Sistem Informasi',
            'ipk' => 3.60,
            'file_khs' => 'khs_sari.pdf',
            'file_krs' => 'krs_sari.pdf',
            'persetujuan_mitra' => 'Ya',
            'pj' => 'Agus Wijaya',
            'alamat' => 'Jl. Thamrin No. 456, Jakarta',
            'judul_kp' => 'Aplikasi E-Commerce',
            'kontak_mhs' => '08234567890',
            'kontak_pj' => '08234567891',
            'status' => 'Proses'
          ],
          [
            'id' => 3,
            'nim' => '112233445',
            'nama_mhs' => 'Joko Susilo',
            'jurusan' => 'Teknik Komputer',
            'ipk' => 3.45,
            'file_khs' => 'khs_joko.pdf',
            'file_krs' => 'krs_joko.pdf',
            'persetujuan_mitra' => 'Tidak',
            'pj' => 'Rina Kurnia',
            'alamat' => 'Jl. Ahmad Yani No. 202, Jakarta',
            'judul_kp' => 'Jaringan Komputer',
            'kontak_mhs' => '08567890123',
            'kontak_pj' => '08567890124',
            'status' => 'Ditolak'
          ],
          [
            'id' => 4,
            'nim' => '556677889',
            'nama_mhs' => 'Maya Sari',
            'jurusan' => 'Teknik Informatika',
            'ipk' => 3.85,
            'file_khs' => 'khs_maya.pdf',
            'file_krs' => 'krs_maya.pdf',
            'persetujuan_mitra' => 'Ya',
            'pj' => 'Dedi Pratama',
            'alamat' => 'Jl. Gatot Subroto No. 789, Jakarta',
            'judul_kp' => 'Machine Learning',
            'kontak_mhs' => '08765432109',
            'kontak_pj' => '08765432110',
            'status' => 'Disetujui'
          ],
          [
            'id' => 5,
            'nim' => '998877665',
            'nama_mhs' => 'Rudi Hartono',
            'jurusan' => 'Sistem Informasi',
            'ipk' => 3.70,
            'file_khs' => 'khs_rudi.pdf',
            'file_krs' => 'krs_rudi.pdf',
            'persetujuan_mitra' => 'Ya',
            'pj' => 'Siti Aminah',
            'alamat' => 'Jl. Malioboro No. 101, Yogyakarta',
            'judul_kp' => 'Web Development',
            'kontak_mhs' => '08987654321',
            'kontak_pj' => '08987654322',
            'status' => 'Proses'
          ]
        ];

        foreach ($kp_list as $kp):
        ?>
          <tr class="kp-row" data-id="<?php echo $kp['id']; ?>">
            <td>
              <small class="text-primary fw-bold">
                <?php echo htmlspecialchars($kp['nim']); ?>
              </small>
            </td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="bg-warning text-white rounded-circle d-flex justify-content-center align-items-center" style="width: 30px; height: 30px; font-size: 12px;">
                  <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="fw-bold text-truncate" style="font-size: 14px;"><?php echo htmlspecialchars($kp['nama_mhs']); ?></div>
                  <small class="text-muted d-none d-md-block" style="font-size: 11px;">Mahasiswa</small>
                </div>
              </div>
            </td>
            <td class="d-none d-sm-table-cell">
              <small class="badge bg-info text-white" style="font-size: 10px; padding: 2px 6px;">
                <?php echo htmlspecialchars($kp['jurusan']); ?>
              </small>
            </td>
            <td>
              <small class="badge bg-success text-white fw-bold" style="font-size: 11px; padding: 3px 8px;">
                <?php echo $kp['ipk']; ?>
              </small>
            </td>
            <td>
              <small class="text-info">
                <i class="fas fa-file-pdf me-1"></i><?php echo htmlspecialchars($kp['file_khs']); ?>
              </small>
            </td>
            <td>
              <small class="text-info">
                <i class="fas fa-file-pdf me-1"></i><?php echo htmlspecialchars($kp['file_krs']); ?>
              </small>
            </td>
            <td>
              <small class="badge bg-<?php echo $kp['persetujuan_mitra'] === 'Ya' ? 'success' : 'danger'; ?> text-white" style="font-size: 10px; padding: 2px 6px;">
                <?php echo $kp['persetujuan_mitra']; ?>
              </small>
            </td>
            <td class="d-none d-md-table-cell">
              <small class="text-primary">
                <?php echo htmlspecialchars($kp['pj']); ?>
              </small>
            </td>
            <td class="d-none d-lg-table-cell">
              <small class="text-muted">
                <?php echo htmlspecialchars($kp['alamat']); ?>
              </small>
            </td>
            <td class="d-none d-xl-table-cell">
              <small class="text-dark fw-bold">
                <?php echo htmlspecialchars($kp['judul_kp']); ?>
              </small>
            </td>
            <td>
              <small class="text-success">
                <?php echo htmlspecialchars($kp['kontak_mhs']); ?>
              </small>
            </td>
            <td class="d-none d-sm-table-cell">
              <small class="text-primary">
                <?php echo htmlspecialchars($kp['kontak_pj']); ?>
              </small>
            </td>
            <td>
              <small class="badge bg-<?php echo $kp['status'] === 'Disetujui' ? 'success' : ($kp['status'] === 'Proses' ? 'warning' : 'danger'); ?> text-white" style="font-size: 10px; padding: 2px 6px;">
                <?php echo $kp['status']; ?>
              </small>
            </td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <button type="button" class="btn btn-outline-primary btn-xs" style="font-size: 11px; padding: 2px 6px;" onclick="editKP(<?php echo $kp['id']; ?>)">
                  <i class="fas fa-edit"></i>
                </button>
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

function editKP(id) {
  window.location.href = 'index.php?menu=edit_kp&id=' + id;
}

// Search functionality
document.getElementById('searchInput').addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase();
  const rows = document.querySelectorAll('#kpTable tbody tr.kp-row');
  let hasVisibleRows = false;

  rows.forEach(row => {
    const nim = row.cells[0].textContent.toLowerCase();
    const namaMhs = row.cells[1].textContent.toLowerCase();

    if (nim.includes(searchTerm) || namaMhs.includes(searchTerm)) {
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
      noResultsMsg.innerHTML = '<td colspan="14" class="text-center py-4 text-muted">Tidak ada data KP yang cocok dengan pencarian "' + searchTerm + '"</td>';
      document.querySelector('#kpTable tbody').appendChild(noResultsMsg);
    }
    noResultsMsg.style.display = '';
  } else if (noResultsMsg) {
    noResultsMsg.style.display = 'none';
  }
});

// Sort functionality
document.getElementById('sortSelect').addEventListener('change', function() {
  const sortValue = this.value;
  const tbody = document.querySelector('#kpTable tbody');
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
      aVal = a.cells[0].textContent.toLowerCase();
      bVal = b.cells[0].textContent.toLowerCase();
      return aVal.localeCompare(bVal);
    } else if (sortValue === 'nim_desc') {
      aVal = a.cells[0].textContent.toLowerCase();
      bVal = b.cells[0].textContent.toLowerCase();
      return bVal.localeCompare(aVal);
    } else if (sortValue === 'status_asc') {
      aVal = a.cells[12].textContent.toLowerCase();
      bVal = b.cells[12].textContent.toLowerCase();
      return aVal.localeCompare(bVal);
    }
  });

  rows.forEach(row => tbody.appendChild(row));
});
</script>
