<?php
// Layout file for mitra pages


?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../../animation/logo.png" type="image/png">

    <title><?php echo $page_title ?? 'Mitra - Sistem KP'; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- Bootstrap theme (optional, tapi biar nyatu gaya) -->
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <style>
      html {
        font-size: 80%;
      }
      :root {
        --primary-color: #4a5568;
        --secondary-color: #2d3748;
        --accent-color: #718096;
        --light-bg: #f8fafc;
        --card-bg: #ffffff;
        --text-primary: #2d3748;
        --text-secondary: #718096;
      }

      body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        min-height: 100vh;
        margin: 0;
        color: var(--text-primary);
      }

      .navbar {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        border: none;
      }

      .navbar-brand {
        font-weight: 600;
        color: var(--primary-color) !important;
        font-size: 1.4rem;
      }

      .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 260px;
        height: 100vh;
        background: #ffffff;
        color: var(--text-primary);
        z-index: 1000;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
        padding-top: 80px;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
      }

      .sidebar.show {
        transform: translateX(0);
      }

      .sidebar .nav-link {
        color: var(--text-secondary);
        padding: 12px 20px;
        margin: 4px 12px;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-weight: 500;
        text-decoration: none;
        display: block;
      }

      .sidebar .nav-link:hover {
        background: #f8fafc;
        color: var(--primary-color);
      }

      .sidebar .nav-link.active {
        background: #e2e8f0;
        color: var(--primary-color);
        font-weight: 600;
      }

      .main-content {
        margin-left: 0;
        transition: margin-left 0.3s ease;
        min-height: 100vh;
        background: var(--light-bg);
        border-radius: 12px 0 0 0;
        margin-top: 20px;
        padding: 25px;
      }

      .content-wrapper {
        background: var(--card-bg);
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        padding: 25px;
        margin-bottom: 25px;
      }

      .btn-modern {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        border: none;
        border-radius: 8px;
        padding: 10px 20px;
        color: white;
        font-weight: 500;
        transition: all 0.3s ease;
      }

      .btn-modern:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(74, 85, 104, 0.3);
        color: white;
      }

      .card-modern {
        border: none;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        transition: all 0.3s ease;
        background: var(--card-bg);
      }

      .card-modern:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(0,0,0,0.1);
      }

      @media (min-width: 992px) {
        .sidebar {
          transform: translateX(0);
        }
        .main-content {
          margin-left: 280px;
        }
      }

      @media (max-width: 991px) {
        .main-content {
          margin-top: 80px;
          border-radius: 0;
          padding: 15px;
        }
        .content-wrapper {
          border-radius: 10px;
          padding: 15px;
        }
        .navbar-brand {
          font-size: 1.2rem;
        }
        h1, h2, h3, h4, h5, h6 {
          font-size: 1.1rem;
        }
        .btn {
          font-size: 0.9rem;
          padding: 8px 16px;
        }
        .table {
          font-size: 0.85rem;
        }
        .card-modern {
          margin-bottom: 15px;
        }
      }

      @media (max-width: 576px) {
        .main-content {
          padding: 10px;
        }
        .content-wrapper {
          padding: 10px;
        }
        .navbar-brand {
          font-size: 1rem;
        }
        h1, h2, h3, h4, h5, h6 {
          font-size: 1rem;
        }
        .btn {
          font-size: 0.8rem;
          padding: 6px 12px;
        }
        .table {
          font-size: 0.8rem;
        }
        .form-control, .form-select {
          font-size: 0.9rem;
        }
      }

      .loader {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
      }

      .loader.hidden {
        display: none;
      }

      .spinner {
        width: 50px;
        height: 50px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid var(--primary-color);
        border-radius: 50%;
        animation: spin 1s linear infinite;
      }

      @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
      }
    </style>
  </head>
  <body>
    <!-- Loader -->
    <div class="loader" id="loader">
      <div class="spinner"></div>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top">
      <div class="container-fluid">
        <button class="btn btn-outline-secondary d-lg-none me-2" type="button" onclick="toggleSidebar()">
          <i class="fas fa-bars"></i>
        </button>
        <a class="navbar-brand" href="index.php?p=home">
          <i class="fas fa-graduation-cap me-2"></i>Sistem KP
        </a>
        <div class="d-flex align-items-center">
          <span class="text-muted me-3 d-none d-sm-inline">
            <i class="fas fa-user me-1"></i>
            mitra
          </span>
          <a href="../../logout.php" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-sign-out-alt me-1"></i>Logout
          </a>
        </div>
      </div>
    </nav>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
      <nav class="nav flex-column">
        <a class="nav-link <?php echo ($menu ?? 'dashboard') === 'dashboard' ? 'active' : ''; ?>" href="?menu=dashboard">
          <i class="fas fa-home me-2"></i>Dashboard
        </a>
        <a class="nav-link <?php echo ($menu ?? '') === 'profile' ? 'active' : ''; ?>" href="?menu=profile">
          <i class="fas fa-user me-2"></i>Profil
        </a>
        <a class="nav-link <?php echo ($menu ?? '') === 'mahasiswa' ? 'active' : ''; ?>" href="?menu=mahasiswa">
          <i class="fas fa-users me-2"></i>Tabel Mahasiswa
        </a>
        <a class="nav-link <?php echo ($menu ?? '') === 'kehadiran' ? 'active' : ''; ?>" href="?menu=kehadiran">
          <i class="fas fa-calendar-check me-2"></i>Tabel Kehadiran
        </a>
        <a class="nav-link <?php echo ($menu ?? '') === 'nilai' ? 'active' : ''; ?>" href="?menu=nilai">
          <i class="fas fa-star me-2"></i>Tabel Nilai
        </a>
      </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
      <div class="content-wrapper">
        <?php
        // Include the page content
        if (isset($content_file) && file_exists($content_file)) {
          include $content_file;
        } else {
          echo '<div class="text-center py-5"><h4>Halaman tidak ditemukan</h4></div>';
        }
        ?>
      </div>
    </div>

    <!-- jQuery (WAJIB sebelum Select2) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
      }

      // Close sidebar when clicking outside on mobile
      document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = event.target.closest('button[onclick="toggleSidebar()"]');
        if (!sidebar.contains(event.target) && !toggleBtn && window.innerWidth < 992) {
          sidebar.classList.remove('show');
        }
      });

      // Hide loader when page is loaded
      window.addEventListener('load', function() {
        document.getElementById('loader').classList.add('hidden');
      });
    </script>
  </body>
</html>
