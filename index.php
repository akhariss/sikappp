<?php
// Secure session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

session_start();

require_once 'config.php';
$conn = getDBConnection();

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password_hash, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $username;

            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                    header("Location: public/admin/index.php");
                    break;
                case 'dosen':
                    header("Location: public/dosen/index.php");
                    break;
                case 'mahasiswa':
                    header("Location: public/mahasiswa/index.php");
                    break;
                case 'mitra':
                    header("Location: public/mitra/index.php");
                    break;
                default:
                    $error = "Role tidak dikenali.";
            }
            exit();
        } else {
            $error = "Password salah.";
        }
    } else {
        $error = "Username tidak ditemukan.";
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Login - Sistem KP</title>
    <link rel="icon" href="animation/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-color: #4a5568;
            --secondary-color: #2d3748;
            --accent-color: #718096;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --text-primary: #2d3748;
            --text-secondary: #718096;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
            width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--light-bg) 0%, var(--accent-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .login-wrapper {
            width: 100%;
            max-width: 450px;
            margin: 0 auto;
        }

        .login-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            padding: 2.5rem;
            width: 100%;
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .welcome-img {
            max-width: 140px;
            height: auto;
            margin-bottom: 1rem;
        }

        .login-header h2 {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin: 0;
        }

        .form-label {
            color: var(--text-primary);
            font-weight: 500;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .input-group {
            margin-bottom: 0;
        }

        .input-group-text {
            background: var(--light-bg);
            border: 1px solid #e2e8f0;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: var(--accent-color);
            padding: 0.75rem 1rem;
        }

        .form-control {
            border: 1px solid #e2e8f0;
            border-left: none;
            border-radius: 0 10px 10px 0;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(74, 85, 104, 0.15);
            outline: none;
        }

        .form-control:focus + .input-group-text {
            border-color: var(--primary-color);
        }

        .mb-3 {
            margin-bottom: 1.25rem !important;
        }

        .btn-login {
            background: var(--primary-color);
            border: none;
            border-radius: 10px;
            padding: 0.875rem 1.5rem;
            font-weight: 500;
            font-size: 1rem;
            width: 100%;
            color: white;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
        }

        .btn-login:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: 10px;
            padding: 0.875rem 1rem;
            margin-bottom: 1.25rem;
            font-size: 0.9rem;
        }

        .alert i {
            margin-right: 0.5rem;
        }

        .invalid-feedback {
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }

        /* Responsive untuk tablet */
        @media (max-width: 768px) {
            .login-card {
                padding: 2rem;
            }

            .login-header h2 {
                font-size: 1.5rem;
            }

            .welcome-img {
                max-width: 120px;
            }
        }

        /* Responsive untuk mobile */
        @media (max-width: 576px) {
            body {
                padding: 0.75rem;
            }

            .login-card {
                padding: 1.75rem 1.5rem;
                border-radius: 15px;
            }

            .login-header {
                margin-bottom: 1.5rem;
            }

            .welcome-img {
                max-width: 100px;
                margin-bottom: 0.75rem;
            }

            .login-header h2 {
                font-size: 1.35rem;
            }

            .login-header p {
                font-size: 0.875rem;
            }

            .form-label {
                font-size: 0.9rem;
            }

            .input-group-text {
                padding: 0.625rem 0.875rem;
            }

            .form-control {
                padding: 0.625rem 0.875rem;
                font-size: 0.9rem;
            }

            .btn-login {
                padding: 0.75rem 1.25rem;
                font-size: 0.95rem;
            }

            .mb-3 {
                margin-bottom: 1rem !important;
            }
        }

        /* Responsive untuk mobile kecil */
        @media (max-width: 375px) {
            .login-card {
                padding: 1.5rem 1.25rem;
            }

            .welcome-img {
                max-width: 90px;
            }

            .login-header h2 {
                font-size: 1.25rem;
            }
        }

        /* Responsive untuk desktop besar */
        @media (min-width: 1200px) {
            .login-wrapper {
                max-width: 480px;
            }

            .login-card {
                padding: 3rem;
            }

            .welcome-img {
                max-width: 160px;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <img src="animation/uinssc3.png" alt="Welcome" class="welcome-img" />
                <h2>Selamat Datang</h2>
                <p>Silakan login untuk melanjutkan</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i><?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required>
                        <div class="invalid-feedback">Username wajib diisi.</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                        <div class="invalid-feedback">Password wajib diisi.</div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-login">
                    <i class="fas fa-sign-in-alt"></i> Masuk
                </button>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
</body>
</html>