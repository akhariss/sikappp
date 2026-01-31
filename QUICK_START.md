# 🚀 QUICK START GUIDE - IMPLEMENTASI REFACTORING

## 📋 PILIHAN IMPLEMENTASI

### Option A: Full Refactoring (25-30 jam) ⭐ RECOMMENDED

Implementasi complete clean architecture dengan semua best practices.

**Pros:**

- ✅ Architecture profesional
- ✅ Maintainable long-term
- ✅ Fully testable
- ✅ Best security practices

**Cons:**

- ⏰ Time consuming
- 📚 Learning curve

---

### Option B: Quick Improvements (8-10 jam)

Perbaikan targeted tanpa mengubah struktur drastis.

**Pros:**

- ⚡ Cepat implementasi
- ✅ Immediate improvements
- 📈 Incremental benefits

**Cons:**

- ⚠️ Technical debt masih ada
- ⚠️ Tidak scalable long-term

---

### Option C: Hybrid Approach (12-15 jam) ⭐ BALANCED

Build new architecture, migrate gradually.

**Pros:**

- ✅ Best of both worlds
- ✅ Less risky
- ✅ Can rollback easily

**Cons:**

- 🔄 Maintain two codebases temporarily

---

## 🎯 RECOMMENDED: OPTION C - HYBRID APPROACH

### Phase 1: Core Setup (3 hours)

#### 1.1 Backup Current System

```bash
# Backup database
mysqldump -u root sikd1879_sikap > backup_$(date +%Y%m%d).sql

# Backup files (PowerShell)
Copy-Item -Path "c:/xampp/htdocs/inf/sikap2" -Destination "c:/xampp/htdocs/inf/sikap2_backup_$(Get-Date -Format 'yyyyMMdd')" -Recurse
```

#### 1.2 Create New Directory Structure

```bash
cd c:/xampp/htdocs/inf/sikap2

# Create app directories
mkdir -p app/Config
mkdir -p app/Controllers
mkdir -p app/Models
mkdir -p app/Views/layouts/components
mkdir -p app/Views/auth
mkdir -p app/Views/dashboard
mkdir -p app/Views/dosen
mkdir -p app/Views/mahasiswa
mkdir -p app/Views/mitra
mkdir -p app/Views/kp
mkdir -p app/Services
mkdir -p app/Repositories
mkdir -p app/Core
mkdir -p app/Middleware
mkdir -p app/Helpers

# Create other directories
mkdir -p database/seeds
mkdir -p storage/logs
mkdir -p storage/cache
mkdir -p public_new/assets/css
mkdir -p public_new/assets/js
mkdir -p public_new/assets/images
mkdir -p public_new/uploads
```

#### 1.3 Setup Environment File

```bash
# Create .env
cat > .env << 'EOF'
# Application
APP_NAME="SIKAP2"
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/inf/sikap2

# Database
DB_HOST=localhost
DB_NAME=sikd1879_sikap
DB_USER=root
DB_PASS=

# Session
SESSION_LIFETIME=7200
SESSION_COOKIE_NAME=sikap2_session

# Security
CSRF_TOKEN_NAME=csrf_token
HASH_ALGO=bcrypt
HASH_COST=10

# Upload
UPLOAD_MAX_SIZE=5242880
UPLOAD_ALLOWED_EXT=pdf,doc,docx,jpg,png
EOF
```

---

### Phase 2: Core Framework (4 hours)

#### 2.1 Create Autoloader

```php
// app/Core/Autoloader.php
<?php
class Autoloader {
    private static $directories = [
        __DIR__ . '/../',
    ];

    public static function register() {
        spl_autoload_register([self::class, 'load']);
    }

    private static function load($className) {
        // Convert namespace to file path
        // App\Controllers\DosenController → app/Controllers/DosenController.php
        $className = str_replace('App\\', '', $className);
        $file = __DIR__ . '/../' . str_replace('\\', '/', $className) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return true;
        }
        return false;
    }
}
```

#### 2.2 Create Application Bootstrap

```php
// app/Core/Application.php
<?php
namespace App\Core;

class Application {
    private $router;
    private $request;
    private $config;

    public function __construct() {
        $this->loadEnvironment();
        $this->initializeSession();
        $this->router = new Router();
        $this->request = new Request();
        $this->loadRoutes();
    }

    private function loadEnvironment() {
        // Load .env file
        if (file_exists(__DIR__ . '/../../.env')) {
            $lines = file(__DIR__ . '/../../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) continue;
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
    }

    private function initializeSession() {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
            session_start();
        }
    }

    private function loadRoutes() {
        require_once __DIR__ . '/../../routes/web.php';
    }

    public function run() {
        $this->router->dispatch($this->request);
    }

    public static function env($key, $default = null) {
        return $_ENV[$key] ?? $default;
    }
}
```

#### 2.3 Create Router

```php
// app/Core/Router.php
<?php
namespace App\Core;

class Router {
    private $routes = [];
    private $currentPrefix = '';
    private $currentMiddleware = [];

    public function get($path, $handler, $middleware = []) {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post($path, $handler, $middleware = []) {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put($path, $handler, $middleware = []) {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete($path, $handler, $middleware = []) {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    private function addRoute($method, $path, $handler, $middleware) {
        $path = $this->currentPrefix . $path;
        $middleware = array_merge($this->currentMiddleware, $middleware);

        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middleware' => $middleware
        ];
    }

    public function group($options, $callback) {
        $previousPrefix = $this->currentPrefix;
        $previousMiddleware = $this->currentMiddleware;

        if (isset($options['prefix'])) {
            $this->currentPrefix .= $options['prefix'];
        }

        if (isset($options['middleware'])) {
            $this->currentMiddleware = array_merge(
                $this->currentMiddleware,
                (array)$options['middleware']
            );
        }

        $callback($this);

        $this->currentPrefix = $previousPrefix;
        $this->currentMiddleware = $previousMiddleware;
    }

    public function dispatch($request) {
        $method = $request->method();
        $uri = $request->uri();

        foreach ($this->routes as $route) {
            if ($this->matchRoute($route, $method, $uri, $params)) {
                // Run middleware
                foreach ($route['middleware'] as $middleware) {
                    $middlewareInstance = $this->resolveMiddleware($middleware);
                    $result = $middlewareInstance->handle($request);

                    if ($result !== true) {
                        return $result; // Middleware blocked request
                    }
                }

                // Execute handler
                return $this->executeHandler($route['handler'], $params);
            }
        }

        // 404
        http_response_code(404);
        echo "404 - Page Not Found";
    }

    private function matchRoute($route, $method, $uri, &$params) {
        if ($route['method'] !== $method) {
            return false;
        }

        // Convert route pattern to regex
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $route['path']);
        $pattern = '#^' . $pattern . '$#';

        if (preg_match($pattern, $uri, $matches)) {
            array_shift($matches); // Remove full match
            $params = $matches;
            return true;
        }

        return false;
    }

    private function executeHandler($handler, $params) {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            return call_user_func_array([$controller, $method], $params);
        }

        if (is_callable($handler)) {
            return call_user_func_array($handler, $params);
        }
    }

    private function resolveMiddleware($middleware) {
        // Parse middleware with parameters
        // e.g., "role:admin" -> RoleMiddleware with param 'admin'
        if (strpos($middleware, ':') !== false) {
            [$name, $param] = explode(':', $middleware, 2);
            $class = 'App\\Middleware\\' . ucfirst($name) . 'Middleware';
            return new $class($param);
        }

        $class = 'App\\Middleware\\' . ucfirst($middleware) . 'Middleware';
        return new $class();
    }
}
```

#### 2.4 Create Request Handler

```php
// app/Core/Request.php
<?php
namespace App\Core;

class Request {
    public function method() {
        return $_SERVER['REQUEST_METHOD'];
    }

    public function uri() {
        $uri = $_SERVER['REQUEST_URI'];

        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        // Remove base path
        $basePath = dirname($_SERVER['SCRIPT_NAME']);
        if ($basePath !== '/') {
            $uri = str_replace($basePath, '', $uri);
        }

        return $uri ?: '/';
    }

    public function get($key, $default = null) {
        return $_GET[$key] ?? $default;
    }

    public function post($key, $default = null) {
        return $_POST[$key] ?? $default;
    }

    public function all() {
        return array_merge($_GET, $_POST);
    }

    public function has($key) {
        return isset($_GET[$key]) || isset($_POST[$key]);
    }

    public function file($key) {
        return $_FILES[$key] ?? null;
    }

    public function isAjax() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
```

#### 2.5 Create Database Connection

```php
// app/Core/Database.php
<?php
namespace App\Core;

use mysqli;
use Exception;

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        $this->connection = new mysqli(
            Application::env('DB_HOST'),
            Application::env('DB_USER'),
            Application::env('DB_PASS'),
            Application::env('DB_NAME')
        );

        if ($this->connection->connect_error) {
            throw new Exception("Database connection failed: " . $this->connection->connect_error);
        }

        $this->connection->set_charset("utf8mb4");
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    public function prepare($sql) {
        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->connection->error);
        }
        return $stmt;
    }

    public function query($sql) {
        $result = $this->connection->query($sql);
        if (!$result) {
            throw new Exception("Query failed: " . $this->connection->error);
        }
        return $result;
    }

    public function beginTransaction() {
        $this->connection->begin_transaction();
    }

    public function commit() {
        $this->connection->commit();
    }

    public function rollback() {
        $this->connection->rollback();
    }

    public function lastInsertId() {
        return $this->connection->insert_id;
    }
}
```

---

### Phase 3: Authentication & Middleware (2 hours)

#### 3.1 Create Middleware Interface

```php
// app/Middleware/Middleware.php
<?php
namespace App\Middleware;

use App\Core\Request;

interface Middleware {
    public function handle(Request $request);
}
```

#### 3.2 Auth Middleware

```php
// app/Middleware/AuthMiddleware.php
<?php
namespace App\Middleware;

use App\Core\Request;

class AuthMiddleware implements Middleware {
    public function handle(Request $request) {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit();
        }
        return true;
    }
}
```

#### 3.3 Role Middleware

```php
// app/Middleware/RoleMiddleware.php
<?php
namespace App\Middleware;

use App\Core\Request;

class RoleMiddleware implements Middleware {
    private $role;

    public function __construct($role) {
        $this->role = $role;
    }

    public function handle(Request $request) {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== $this->role) {
            http_response_code(403);
            echo "403 - Unauthorized";
            exit();
        }
        return true;
    }
}
```

---

### Phase 4: Example Implementation - Auth Module (3 hours)

#### 4.1 Auth Controller

```php
// app/Controllers/AuthController.php
<?php
namespace App\Controllers;

use App\Core\Request;
use App\Services\AuthService;

class AuthController extends Controller {
    private $authService;

    public function __construct() {
        $this->authService = new AuthService();
    }

    public function showLogin() {
        // If already logged in, redirect to dashboard
        if (isset($_SESSION['user_id'])) {
            return $this->redirectToDashboard($_SESSION['role']);
        }

        return $this->view('auth/login', [
            'error' => $_SESSION['login_error'] ?? null
        ]);
    }

    public function login(Request $request) {
        $username = $request->post('username');
        $password = $request->post('password');

        try {
            $user = $this->authService->authenticate($username, $password);

            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            return $this->redirectToDashboard($user['role']);

        } catch (\Exception $e) {
            $_SESSION['login_error'] = $e->getMessage();
            return $this->redirect('/login');
        }
    }

    public function logout() {
        session_destroy();
        return $this->redirect('/login');
    }

    private function redirectToDashboard($role) {
        $routes = [
            'admin' => '/admin/dashboard',
            'dosen' => '/dosen/dashboard',
            'mahasiswa' => '/mahasiswa/dashboard',
            'mitra' => '/mitra/dashboard'
        ];

        return $this->redirect($routes[$role] ?? '/');
    }
}
```

#### 4.2 Auth Service

```php
// app/Services/AuthService.php
<?php
namespace App\Services;

use App\Repositories\UserRepository;
use Exception;

class AuthService {
    private $userRepository;

    public function __construct() {
        $this->userRepository = new UserRepository();
    }

    public function authenticate($username, $password) {
        if (empty($username) || empty($password)) {
            throw new Exception("Username dan password harus diisi");
        }

        $user = $this->userRepository->findByUsername($username);

        if (!$user) {
            throw new Exception("Username tidak ditemukan");
        }

        if (!password_verify($password, $user['password_hash'])) {
            throw new Exception("Password salah");
        }

        return $user;
    }
}
```

#### 4.3 User Repository

```php
// app/Repositories/UserRepository.php
<?php
namespace App\Repositories;

use App\Core\Database;

class UserRepository {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function findByUsername($username) {
        $stmt = $this->db->prepare(
            "SELECT id, username, password_hash, role FROM users WHERE username = ?"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return null;
        }

        return $result->fetch_assoc();
    }
}
```

#### 4.4 Base Controller

```php
// app/Core/Controller.php
<?php
namespace App\Core;

class Controller {
    protected function view($view, $data = []) {
        extract($data);

        // Determine layout
        $layout = 'main';
        if (strpos($view, 'auth/') === 0) {
            $layout = 'auth';
        }

        ob_start();
        require_once __DIR__ . "/../Views/$view.php";
        $content = ob_get_clean();

        require_once __DIR__ . "/../Views/layouts/$layout.php";
    }

    protected function redirect($url) {
        header("Location: $url");
        exit();
    }

    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
```

---

### Phase 5: Routes Setup (1 hour)

```php
// routes/web.php
<?php
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\DosenController;

$router = new Router();

// Auth routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Admin routes
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'role:admin']], function($router) {
    $router->get('/dashboard', [DashboardController::class, 'admin']);

    // Dosen CRUD
    $router->get('/dosen', [DosenController::class, 'index']);
    $router->get('/dosen/create', [DosenController::class, 'create']);
    $router->post('/dosen', [DosenController::class, 'store']);
    $router->get('/dosen/{id}', [DosenController::class, 'show']);
    $router->get('/dosen/{id}/edit', [DosenController::class, 'edit']);
    $router->post('/dosen/{id}/update', [DosenController::class, 'update']);
    $router->post('/dosen/{id}/delete', [DosenController::class, 'destroy']);
});

// Dosen routes
$router->group(['prefix' => '/dosen', 'middleware' => ['auth', 'role:dosen']], function($router) {
    $router->get('/dashboard', [DashboardController::class, 'dosen']);
    // ... other routes
});

return $router;
```

---

### Phase 6: Entry Point (0.5 hour)

```php
// public_new/index.php
<?php
require_once __DIR__ . '/../app/Core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Application;

// Register autoloader
Autoloader::register();

// Run application
$app = new Application();
$app->run();
```

```apache
# public_new/.htaccess
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

---

## 🧪 TESTING

### Test Authentication:

```bash
# Start XAMPP
# Navigate to: http://localhost/inf/sikap2/public_new/login

# Try login with:
Username: admin
Password: admin123

# Should redirect to /admin/dashboard
```

---

## 📊 MIGRATION CHECKLIST

- [ ] Phase 1: Core Setup (3h)
  - [ ] Backup database & files
  - [ ] Create directory structure
  - [ ] Setup .env file

- [ ] Phase 2: Core Framework (4h)
  - [ ] Autoloader
  - [ ] Application bootstrap
  - [ ] Router
  - [ ] Request handler
  - [ ] Database connection

- [ ] Phase 3: Auth & Middleware (2h)
  - [ ] Middleware interface
  - [ ] Auth middleware
  - [ ] Role middleware

- [ ] Phase 4: Auth Module (3h)
  - [ ] AuthController
  - [ ] AuthService
  - [ ] UserRepository
  - [ ] Login view

- [ ] Phase 5: Routes (1h)
  - [ ] Define all routes
  - [ ] Test routing

- [ ] Phase 6: Entry Point (0.5h)
  - [ ] Create public/index.php
  - [ ] Setup .htaccess

**Total: ~13.5 hours untuk foundation**

---

## ⚡ SELANJUTNYA

Setelah foundation siap, kita bisa:

1. **Migrate Dosen Module** (2-3h)
   - DosenController
   - DosenService
   - DosenRepository
   - Dosen views

2. **Migrate Other Modules** (6-8h)
   - Mahasiswa
   - Mitra
   - KP

3. **UI/UX Refinement** (3-4h)
   - Extract CSS
   - Separate JS
   - Create components

4. **Testing & Polish** (2-3h)
   - Test all features
   - Fix bugs
   - Performance tuning

**Grand Total: ~27-30 hours**

---

## 💡 TIPS

1. **Develop incrementally** - Jangan langsung refactor semua
2. **Test frequently** - Test setiap module setelah migration
3. **Keep old code** - Jangan delete sampai semua tested
4. **Document changes** - Catat semua perubahan yang dibuat
5. **Ask for help** - Jika stuck, jangan ragu bertanya

---

**Ready to start? Mau saya mulai implement Phase 1-2 dulu?** 🚀
