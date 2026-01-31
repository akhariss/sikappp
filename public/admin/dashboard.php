<div class="py-4">
  <div class="d-flex align-items-center mb-4">
    <i class="fas fa-gauge-high fa-2x text-primary me-3"></i>
    <div>
      <h1 class="h3 mb-0 fw-bold">Dashboard Admin</h1>
      <p class="text-muted mb-0">Selamat datang di panel administrasi Sistem Kerja Praktik</p>
    </div>
  </div>
 
  <!-- Statistics Cards -->
  <div class="row g-4 mb-5">
    <div class="col-12 col-sm-6 col-lg-3">
      <a href="?menu=dosen" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-3">
              <i class="fas fa-users fa-3x text-primary"></i>
            </div>
            <h3 class="fw-bold mb-1 text-primary">
              <?php echo $totalDosen ?? 0; ?>
            </h3>
            <p class="text-muted mb-0 fw-medium">Total Dosen</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <a href="?menu=mahasiswa" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-3">
              <i class="fas fa-user-graduate fa-3x text-success"></i>
            </div>
            <h3 class="fw-bold mb-1 text-success">
              <?php echo $totalMahasiswa ?? 0; ?>
            </h3>
            <p class="text-muted mb-0 fw-medium">Total Mahasiswa</p>
          </div>
        </div>
      </a>
    </div>
    
    <div class="col-12 col-sm-6 col-lg-3">
      <a href="?menu=mitra" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-3">
              <i class="fas fa-building fa-3x text-warning"></i>
            </div>
            <h3 class="fw-bold mb-1 text-warning">
              <?php echo $totalMitra ?? 0; ?>
            </h3>
            <p class="text-muted mb-0 fw-medium">Total Mitra</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <a href="?menu=kp" class="text-decoration-none">
        <div class="card-modern text-center p-4 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-3">
              <i class="fas fa-clipboard-list fa-3x text-info"></i>
            </div>
            <h3 class="fw-bold mb-1 text-info">
              <?php echo $totalKP ?? 0; ?>
            </h3>
            <p class="text-muted mb-0 fw-medium">Total KP</p>
          </div>
        </div>
      </a>
    </div>
  </div>

  <!-- KP Status Statistics -->
  <div class="card-modern p-4 mb-5">
    <h4 class="fw-bold mb-4"><i class="fas fa-chart-bar me-2"></i>Status Kerja Praktik</h4>
    <div class="row g-4">
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="card-modern text-center p-3 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-2">
              <i class="fas fa-clock fa-2x text-secondary"></i>
            </div>
            <h4 class="fw-bold mb-1 text-secondary">
              <?php echo $kpPengajuan ?? 0; ?>
            </h4>
            <p class="text-muted mb-0 fw-medium">Pengajuan KP</p>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="card-modern text-center p-3 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-2">
              <i class="fas fa-check-circle fa-2x text-success"></i>
            </div>
            <h4 class="fw-bold mb-1 text-success">
              <?php echo $kpDiterima ?? 0; ?>
            </h4>
            <p class="text-muted mb-0 fw-medium">KP Diterima</p>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="card-modern text-center p-3 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-2">
              <i class="fas fa-play-circle fa-2x text-primary"></i>
            </div>
            <h4 class="fw-bold mb-1 text-primary">
              <?php echo $kpBerjalan ?? 0; ?>
            </h4>
            <p class="text-muted mb-0 fw-medium">Berjalan</p>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="card-modern text-center p-3 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-2">
              <i class="fas fa-check-double fa-2x text-info"></i>
            </div>
            <h4 class="fw-bold mb-1 text-info">
              <?php echo $kpSelesai ?? 0; ?>
            </h4>
            <p class="text-muted mb-0 fw-medium">Selesai</p>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <div class="card-modern text-center p-3 h-100">
          <div class="card-body d-flex flex-column justify-content-center">
            <div class="mb-2">
              <i class="fas fa-times-circle fa-2x text-danger"></i>
            </div>
            <h4 class="fw-bold mb-1 text-danger">
              <?php echo $kpDitolak ?? 0; ?>
            </h4>
            <p class="text-muted mb-0 fw-medium">Ditolak</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="card-modern p-4">
    <h4 class="fw-bold mb-4"><i class="fas fa-bolt me-2"></i>Aksi Cepat</h4>
    <div class="row g-3">
      <div class="col-12 col-md-6 col-lg-3">
        <a href="?menu=dosen" class="btn btn-modern w-100 d-flex align-items-center justify-content-center">
          <i class="fas fa-users me-2"></i>Dosen
        </a>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <a href="?menu=mahasiswa" class="btn btn-modern w-100 d-flex align-items-center justify-content-center">
          <i class="fas fa-user-graduate me-2"></i>Mahasiswa
        </a>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <a href="?menu=mitra" class="btn btn-modern w-100 d-flex align-items-center justify-content-center">
          <i class="fas fa-building me-2"></i>Mitra
        </a>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <a href="?menu=kp" class="btn btn-modern w-100 d-flex align-items-center justify-content-center">
          <i class="fas fa-clipboard-list me-2"></i>KP
        </a>
      </div>
    </div>
  </div>
</div>
