<?php
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_title ?? 'Dosen - Sistem KP'; ?></title>
    <link rel="icon" href="../../animation/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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

      /* Menu Section Styles */
      .menu-section {
        margin-bottom: 8px;
      }

      .main-menu {
        position: relative;
        cursor: pointer;
      }

      .submenu-container {
        display: none;
        margin-left: 20px;
        margin-top: 4px;
        border-left: 2px solid #e2e8f0;
        padding-left: 12px;
      }

      .submenu-container.show {
        display: block;
      }

      .submenu {
        font-size: 0.85rem !important;
        padding: 8px 16px !important;
        margin: 2px 0 !important;
        color: var(--text-secondary) !important;
        transition: all 0.3s ease;
      }

      .submenu:hover {
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%) !important;
        color: var(--primary-color) !important;
        transform: translateX(4px);
      }

      .submenu.active {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%) !important;
        color: white !important;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(74, 85, 104, 0.3);
      }

      .sidebar .dropdown {
        position: relative;
        margin: 2px 12px;
      }

      .sidebar .dropdown-toggle {
        position: relative;
        padding: 12px 20px;
        margin: 0;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-weight: 500;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
      }

      .sidebar .dropdown-toggle::after {
        content: '\f107';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        margin-left: auto;
        transition: transform 0.3s ease;
      }

      .sidebar .dropdown-toggle[aria-expanded="true"]::after {
        transform: rotate(180deg);
      }

      .sidebar .dropdown-menu {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        margin-top: 8px;
        padding: 12px 0;
        position: static;
        float: none;
        width: 100%;
        transform: none !important;
      }

      .sidebar .dropdown-item {
        padding: 10px 24px;
        font-size: 0.85rem;
        color: var(--text-secondary);
        transition: all 0.3s ease;
        position: relative;
        margin: 2px 8px;
        border-radius: 6px;
        font-weight: 500;
      }

      .sidebar .dropdown-item:hover {
        background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e0 100%);
        color: var(--primary-color);
        transform: translateX(4px);
      }

      .sidebar .dropdown-item.active {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(74, 85, 104, 0.3);
      }

      .sidebar .dropdown-item.active:hover {
        background: linear-gradient(135deg, var(--secondary-color) 0%, var(--primary-color) 100%);
        color: white;
      }

      /* Responsive adjustments for dropdown */
      @media (max-width: 991px) {
        .sidebar .dropdown-menu {
          position: static;
          box-shadow: none;
          border: none;
          background: rgba(248, 250, 252, 0.95);
          margin-top: 4px;
          border-radius: 8px;
        }

        .sidebar .dropdown-item {
          padding: 8px 20px;
          font-size: 0.8rem;
        }

        .sidebar .dropdown-item:hover {
          transform: none;
        }
      }

      @media (max-width: 576px) {
        .sidebar .dropdown-item {
          padding: 6px 16px;
          font-size: 0.75rem;
        }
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
            <?php echo $_SESSION['username'] ?? 'Dosen'; ?>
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

        <!-- KP Section -->
        <div class="menu-section">
          <a class="nav-link main-menu <?php echo in_array($menu ?? '', ['kp', 'add_kp', 'edit_kp']) ? 'active' : ''; ?>" href="?menu=kp">
            <i class="fas fa-clipboard-list me-2"></i>KP
          </a>
          <div class="submenu-container <?php echo in_array($menu ?? '', ['kp', 'add_kp', 'edit_kp']) ? 'show' : ''; ?>">
            <a class="nav-link submenu <?php echo ($menu ?? '') === 'kp' ? 'active' : ''; ?>" href="?menu=kp">
              <i class="fas fa-list me-2"></i>Daftar KP
            </a>
          </div>
        </div>

        <!-- Monitoring Section -->
        <div class="menu-section">
          <a class="nav-link main-menu <?php echo in_array($menu ?? '', ['monitoring', 'monitoring_detail', 'monitoring_edit', 'monitoring_delete']) ? 'active' : ''; ?>" href="?menu=monitoring">
            <i class="fas fa-chart-line me-2"></i>Monitoring
          </a>
          <div class="submenu-container <?php echo in_array($menu ?? '', ['monitoring', 'monitoring_detail', 'monitoring_edit', 'monitoring_delete']) ? 'show' : ''; ?>">
            <a class="nav-link submenu <?php echo ($menu ?? '') === 'monitoring' ? 'active' : ''; ?>" href="?menu=monitoring">
              <i class="fas fa-list me-2"></i>Daftar Monitoring
            </a>
          </div>
        </div>

        <!-- Nilai Section -->
        <div class="menu-section">
          <a class="nav-link main-menu <?php echo in_array($menu ?? '', ['nilai', 'nilai_add', 'edit_nilai', 'rekap_nilai']) ? 'active' : ''; ?>" href="?menu=nilai">
            <i class="fas fa-star me-2"></i>Nilai
          </a>
          <div class="submenu-container <?php echo in_array($menu ?? '', ['nilai', 'nilai_add', 'edit_nilai', 'rekap_nilai']) ? 'show' : ''; ?>">
            <a class="nav-link submenu <?php echo ($menu ?? '') === 'nilai' ? 'active' : ''; ?>" href="?menu=nilai">
              <i class="fas fa-list me-2"></i>Daftar Nilai
            </a>
            <a class="nav-link submenu <?php echo ($menu ?? '') === 'nilai_add' ? 'active' : ''; ?>" href="?menu=nilai_add">
              <i class="fas fa-plus me-2"></i>Tambah Nilai
            </a>
            <a class="nav-link submenu <?php echo ($menu ?? '') === 'rekap_nilai' ? 'active' : ''; ?>" href="?menu=rekap_nilai">
              <i class="fas fa-table me-2"></i>Rekap Nilai
            </a>
          </div>
        </div>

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

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
      function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
      }

      // Menu toggle functionality
      document.addEventListener('DOMContentLoaded', function () {
        // Handle main menu clicks
        const mainMenus = document.querySelectorAll('.main-menu');
        mainMenus.forEach(menu => {
          menu.addEventListener('click', function(e) {
            e.preventDefault();
            const submenuContainer = this.nextElementSibling;
            if (submenuContainer && submenuContainer.classList.contains('submenu-container')) {
              submenuContainer.classList.toggle('show');
            }
          });
        });

        // Enable Bootstrap dropdowns in sidebar (if any remain)
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'))
        dropdownElementList.map(function (dropdownToggleEl) {
          return new bootstrap.Dropdown(dropdownToggleEl)
        })
      });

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
