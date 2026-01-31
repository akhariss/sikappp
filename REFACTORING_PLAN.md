# 📋 RENCANA REFACTORING - SIKAP2

## 🔍 ANALISIS STRUKTUR SAAT INI

### Struktur Direktori Current:

```
sikap2/
├── index.php                    # Login page (mixed PHP + HTML)
├── config.php                   # Database config
├── session_config.php           # Session config
├── logout.php                   # Logout handler
├── .htaccess                    # Apache config
├── public/
│   ├── admin/                   # 18 files
│   ├── dosen/                   # 21 files
│   ├── mahasiswa/               # 15 files
│   ├── mitra/                   # 17 files
│   ├── upload/                  # User uploads
│   └── view_file.php
├── animation/                   # Assets
└── sikd1879_sikap.sql          # Database schema
```

### ⚠️ MASALAH YANG DITEMUKAN:

#### 1. **Code Duplication**

- Setiap role (admin/dosen/mahasiswa/mitra) memiliki file terpisah dengan kode yang hampir identik
- Layout.php di-duplikasi di setiap folder role
- Logic CRUD diduplikasi untuk setiap entitas (dosen, mahasiswa, mitra, kp)

#### 2. **Tidak Ada Separation of Concerns**

- Business logic tercampur dengan presentation layer
- Database queries langsung di dalam view files
- HTML, PHP, dan JavaScript tercampur dalam satu file

#### 3. **Security Issues**

- Session management tidak terpusat
- Input validation tidak konsisten
- Tidak ada CSRF protection
- File upload tanpa proper validation

#### 4. **No Proper Architecture**

- Tidak ada struktur MVC atau similar pattern
- Tidak ada routing system
- Tidak ada dependency injection
- Tidak ada service layer

#### 5. **Database Access**

- Direct mysqli queries di berbagai tempat
- Tidak ada abstraction layer
- SQL injection risks di beberapa tempat
- Connection management tidak optimal

#### 6. **Code Organization**

- File naming tidak konsisten
- Tidak ada namespace
- Tidak ada autoloading
- Fungsi-fungsi utility tersebar

---

## 🎯 RENCANA REFACTORING - ARSITEKTUR BARU

### 📁 Struktur Direktori Baru (Clean Architecture + MVC):

```
sikap2/
├── public/                           # Public web root
│   ├── index.php                     # Single entry point
│   ├── assets/
│   │   ├── css/
│   │   │   ├── base.css             # Base styles
│   │   │   ├── components.css       # Component styles
│   │   │   └── themes.css           # Theme variables
│   │   ├── js/
│   │   │   ├── app.js               # Main app JS
│   │   │   ├── components/          # JS components
│   │   │   └── utils/               # JS utilities
│   │   └── images/
│   └── uploads/                      # User uploads (outside assets)
│
├── app/                              # Application code
│   ├── Config/
│   │   ├── Database.php             # DB configuration
│   │   ├── App.php                  # App configuration
│   │   └── Session.php              # Session configuration
│   │
│   ├── Controllers/
│   │   ├── AuthController.php       # Authentication
│   │   ├── DashboardController.php  # Dashboard
│   │   ├── DosenController.php      # Dosen CRUD
│   │   ├── MahasiswaController.php  # Mahasiswa CRUD
│   │   ├── MitraController.php      # Mitra CRUD
│   │   └── KPController.php         # KP CRUD
│   │
│   ├── Models/
│   │   ├── User.php                 # User model
│   │   ├── Dosen.php                # Dosen model
│   │   ├── Mahasiswa.php            # Mahasiswa model
│   │   ├── Mitra.php                # Mitra model
│   │   └── KP.php                   # KP model
│   │
│   ├── Views/
│   │   ├── layouts/
│   │   │   ├── main.php             # Main layout template
│   │   │   ├── auth.php             # Auth layout
│   │   │   └── components/
│   │   │       ├── navbar.php
│   │   │       ├── sidebar.php
│   │   │       └── footer.php
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   └── logout.php
│   │   ├── dashboard/
│   │   │   ├── admin.php
│   │   │   ├── dosen.php
│   │   │   ├── mahasiswa.php
│   │   │   └── mitra.php
│   │   ├── dosen/
│   │   │   ├── index.php
│   │   │   ├── create.php
│   │   │   ├── edit.php
│   │   │   └── show.php
│   │   └── (similar for mahasiswa, mitra, kp)
│   │
│   ├── Services/                     # Business Logic
│   │   ├── AuthService.php
│   │   ├── UserService.php
│   │   ├── DosenService.php
│   │   ├── MahasiswaService.php
│   │   ├── MitraService.php
│   │   └── KPService.php
│   │
│   ├── Repositories/                 # Data Access Layer
│   │   ├── UserRepository.php
│   │   ├── DosenRepository.php
│   │   ├── MahasiswaRepository.php
│   │   ├── MitraRepository.php
│   │   └── KPRepository.php
│   │
│   ├── Core/                         # Core framework
│   │   ├── Application.php          # Application bootstrap
│   │   ├── Router.php               # Router
│   │   ├── Request.php              # HTTP Request
│   │   ├── Response.php             # HTTP Response
│   │   ├── Controller.php           # Base controller
│   │   ├── Model.php                # Base model
│   │   ├── View.php                 # View renderer
│   │   └── Database.php             # Database connection
│   │
│   ├── Middleware/
│   │   ├── AuthMiddleware.php       # Authentication check
│   │   ├── RoleMiddleware.php       # Role-based access
│   │   └── CSRFMiddleware.php       # CSRF protection
│   │
│   └── Helpers/
│       ├── ValidationHelper.php     # Input validation
│       ├── SecurityHelper.php       # Security utilities
│       ├── FileHelper.php           # File operations
│       └── FormHelper.php           # Form utilities
│
├── database/
│   ├── schema.sql                   # Database schema
│   ├── seeds/                       # Seed data
│   │   ├── users_seed.sql
│   │   └── test_data_seed.sql
│   └── migrations/                  # Future migrations
│
├── storage/
│   ├── logs/                        # Application logs
│   └── cache/                       # Cache files
│
├── tests/                           # Unit tests (future)
│
├── vendor/                          # Composer dependencies (future)
│
├── .env                             # Environment variables
├── .htaccess                        # Apache config
├── composer.json                    # Composer config (future)
└── README.md                        # Documentation
```

---

## 🔧 IMPLEMENTASI DETAIL

### Phase 1: Core Framework & Infrastructure

#### 1.1 Autoloader & Bootstrap

```php
// app/Core/Application.php
class Application {
    private $router;
    private $request;

    public function __construct() {
        $this->loadEnv();
        $this->registerAutoloader();
        $this->initializeSession();
        $this->router = new Router();
        $this->request = new Request();
    }

    public function run() {
        $this->router->dispatch($this->request);
    }
}
```

#### 1.2 Router System

```php
// app/Core/Router.php
class Router {
    private $routes = [];
    private $middleware = [];

    public function get($path, $handler, $middleware = []) {...}
    public function post($path, $handler, $middleware = []) {...}
    public function dispatch(Request $request) {...}
}
```

#### 1.3 Database Layer

```php
// app/Core/Database.php
class Database {
    private static $instance = null;
    private $connection;

    public static function getInstance() {...}
    public function query($sql, $params = []) {...}
    public function prepare($sql) {...}
}
```

### Phase 2: Models & Repositories

#### 2.1 Base Model

```php
// app/Core/Model.php
abstract class Model {
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];

    public function find($id) {...}
    public function all() {...}
    public function create($data) {...}
    public function update($id, $data) {...}
    public function delete($id) {...}
}
```

#### 2.2 Repository Pattern

```php
// app/Repositories/DosenRepository.php
class DosenRepository {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function findAll() {...}
    public function findById($id) {...}
    public function create($data) {...}
    public function update($id, $data) {...}
    public function delete($id) {...}
}
```

### Phase 3: Services & Business Logic

```php
// app/Services/DosenService.php
class DosenService {
    private $repository;
    private $validator;

    public function __construct() {
        $this->repository = new DosenRepository();
        $this->validator = new ValidationHelper();
    }

    public function getAll() {
        return $this->repository->findAll();
    }

    public function create($data) {
        // Validate
        $errors = $this->validator->validate($data, [
            'nama' => 'required|min:3',
            'email' => 'required|email|unique:dosen',
            'nip' => 'required|unique:dosen'
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        // Business logic
        return $this->repository->create($data);
    }
}
```

### Phase 4: Controllers

```php
// app/Controllers/DosenController.php
class DosenController extends Controller {
    private $service;

    public function __construct() {
        $this->service = new DosenService();
    }

    public function index() {
        $dosens = $this->service->getAll();
        return $this->view('dosen/index', ['dosens' => $dosens]);
    }

    public function create() {
        return $this->view('dosen/create');
    }

    public function store(Request $request) {
        try {
            $this->service->create($request->all());
            return $this->redirect('/dosen')->with('success', 'Dosen berhasil ditambahkan');
        } catch (ValidationException $e) {
            return $this->back()->withErrors($e->getErrors())->withInput();
        }
    }
}
```

### Phase 5: Middleware & Security

```php
// app/Middleware/AuthMiddleware.php
class AuthMiddleware {
    public function handle(Request $request, Closure $next) {
        if (!isset($_SESSION['user_id'])) {
            return redirect('/login');
        }
        return $next($request);
    }
}

// app/Middleware/RoleMiddleware.php
class RoleMiddleware {
    public function handle(Request $request, Closure $next, $role) {
        if ($_SESSION['role'] !== $role) {
            return redirect('/unauthorized');
        }
        return $next($request);
    }
}
```

### Phase 6: View Layer

```php
// app/Views/layouts/main.php
<!DOCTYPE html>
<html>
<head>
    <title><?= $title ?? 'SIKAP2' ?></title>
    <?php include 'components/head.php'; ?>
</head>
<body>
    <?php include 'components/navbar.php'; ?>
    <?php include 'components/sidebar.php'; ?>

    <main class="content">
        <?php include $content; ?>
    </main>

    <?php include 'components/footer.php'; ?>
</body>
</html>
```

---

## 📊 ROUTING STRUCTURE

```php
// routes/web.php
Router::get('/', [DashboardController::class, 'index'], ['auth']);
Router::get('/login', [AuthController::class, 'showLogin']);
Router::post('/login', [AuthController::class, 'login']);
Router::post('/logout', [AuthController::class, 'logout']);

// Admin routes
Router::group(['prefix' => '/admin', 'middleware' => ['auth', 'role:admin']], function() {
    Router::get('/dashboard', [DashboardController::class, 'admin']);

    // Dosen
    Router::get('/dosen', [DosenController::class, 'index']);
    Router::get('/dosen/create', [DosenController::class, 'create']);
    Router::post('/dosen', [DosenController::class, 'store']);
    Router::get('/dosen/{id}', [DosenController::class, 'show']);
    Router::get('/dosen/{id}/edit', [DosenController::class, 'edit']);
    Router::put('/dosen/{id}', [DosenController::class, 'update']);
    Router::delete('/dosen/{id}', [DosenController::class, 'destroy']);

    // Similar for mahasiswa, mitra, kp
});

// Dosen routes
Router::group(['prefix' => '/dosen', 'middleware' => ['auth', 'role:dosen']], function() {
    // Dosen-specific routes
});

// Similar for mahasiswa and mitra
```

---

## ✅ BENEFITS SETELAH REFACTORING

### 1. **Clean Code**

- ✅ Separation of concerns
- ✅ Single Responsibility Principle
- ✅ DRY (Don't Repeat Yourself)
- ✅ Readable and maintainable

### 2. **Modular**

- ✅ Reusable components
- ✅ Easy to test
- ✅ Easy to extend
- ✅ Clear dependencies

### 3. **Secure**

- ✅ Centralized authentication
- ✅ Role-based access control
- ✅ CSRF protection
- ✅ Input validation
- ✅ SQL injection prevention

### 4. **Scalable**

- ✅ Easy to add new features
- ✅ Easy to maintain
- ✅ Clear structure
- ✅ Professional architecture

### 5. **Performance**

- ✅ Database connection pooling
- ✅ Query optimization
- ✅ Cache support
- ✅ Efficient routing

---

## 🚀 TAHAPAN IMPLEMENTASI

### Step 1: Backup & Preparation (1 hour)

- Backup seluruh kode existing
- Setup git repository
- Create development branch

### Step 2: Core Framework (3-4 hours)

- Build Application bootstrap
- Implement Router
- Create Request/Response handlers
- Setup Database layer

### Step 3: Authentication & Middleware (2-3 hours)

- Refactor authentication
- Create middleware system
- Implement RBAC

### Step 4: Models & Repositories (3-4 hours)

- Create base Model
- Implement repositories for all entities
- Migration data access layer

### Step 5: Services (2-3 hours)

- Create service layer
- Move business logic
- Implement validation

### Step 6: Controllers (3-4 hours)

- Create all controllers
- Implement CRUD operations
- Setup routing

### Step 7: Views (4-5 hours)

- Refactor layouts
- Create view components
- Separate CSS/JS

### Step 8: Testing & Debugging (3-4 hours)

- Test all functionalities
- Fix bugs
- Performance optimization

### Step 9: Documentation (1-2 hours)

- Update README
- Create API documentation
- Code comments

**Total Estimated Time: 22-30 hours**

---

## 📝 MIGRATION STRATEGY

### Option A: Big Bang (Not Recommended)

Refactor semuanya sekaligus - Risky!

### Option B: Incremental (Recommended)

1. Setup new structure parallel
2. Migrate one module at a time
3. Test each module before moving to next
4. Keep old code as fallback
5. Remove old code after all tested

### Option C: Hybrid

1. Build core framework first
2. Migrate critical modules (Auth, Dashboard)
3. Migrate other modules gradually
4. Run both old and new in parallel

**Recommended: Option C (Hybrid)**

---

## 🎓 TEKNOLOGI & BEST PRACTICES

### Coding Standards

- PSR-12: Coding Style
- PSR-4: Autoloading
- SOLID Principles
- Clean Code Principles

### Security

- Prepared statements (PDO/mysqli)
- CSRF Token
- Input validation & sanitization
- Password hashing (bcrypt)
- Session security
- XSS prevention

### Performance

- Database indexing
- Query optimization
- Lazy loading
- Caching strategy

### Documentation

- Inline comments
- PHPDoc blocks
- Architecture documentation
- API documentation

---

## 📚 NEXT STEPS

Apakah Anda ingin saya mulai implementasi refactoring ini?

**Pilih Pendekatan:**

1. **Full Refactoring** - Implementasi lengkap sesuai rencana di atas
2. **Step by Step** - Implementasi bertahap, dimulai dari core
3. **Quick Improvements** - Perbaikan cepat tanpa mengubah struktur drastis

**Atau ingin saya:**

- Buat prototype untuk modul tertentu dulu?
- Fokus ke improvement area tertentu?
- Buat dokumentasi teknis lebih detail?

Silakan pilih approach yang Anda inginkan! 🚀
