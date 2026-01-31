# 🎨 VISUAL DIAGRAMS - SIKAP2 Refactoring

## 📊 Current vs New Architecture Flow

### Current Architecture (Monolithic Mixed)

```mermaid
graph TD
    A[User Request] --> B[index.php - Login]
    B --> C{Authentication?}
    C -->|Admin| D[public/admin/index.php]
    C -->|Dosen| E[public/dosen/index.php]
    C -->|Mahasiswa| F[public/mahasiswa/index.php]
    C -->|Mitra| G[public/mitra/index.php]

    D --> H[Switch Menu]
    E --> H
    F --> H
    G --> H

    H --> I[Include layout.php 537 lines]
    I --> J[Include content.php]
    J --> K[Mixed: HTML + PHP + SQL + JS]

    K --> L[Direct DB Queries]
    K --> M[Inline Business Logic]
    K --> N[Inline Presentation]

    style K fill:#ff6b6b
    style L fill:#ff6b6b
    style M fill:#ff6b6b
    style N fill:#ff6b6b
```

### New Architecture (Clean Layered MVC)

```mermaid
graph TD
    A[User Request] --> B[public/index.php]
    B --> C[Application Bootstrap]
    C --> D[Router]

    D --> E{Middleware Chain}
    E -->|Auth Check| F[AuthMiddleware]
    F -->|Role Check| G[RoleMiddleware]
    G -->|CSRF Check| H[CSRFMiddleware]

    H --> I[Controller]
    I --> J[Service Layer]
    J --> K[Repository Layer]
    K --> L[Database]

    I --> M[View Renderer]
    M --> N[Layout Template]
    N --> O[Component Include]
    O --> P[Pure HTML View]

    style I fill:#51cf66
    style J fill:#51cf66
    style K fill:#51cf66
    style P fill:#51cf66
```

---

## 🔄 Request Flow Diagram

### Current Flow (Complex & Mixed)

```mermaid
sequenceDiagram
    participant User
    participant Index as admin/index.php
    participant Layout as layout.php
    participant Content as dosen.php
    participant DB as Database

    User->>Index: GET ?menu=dosen
    Note over Index: session_start()
    Note over Index: Auth check inline
    Note over Index: Switch menu (187 lines)
    Index->>DB: Direct query for counts
    DB-->>Index: Return data
    Index->>Layout: Include layout.php
    Note over Layout: 537 lines!<br/>HTML + CSS + Navbar + Sidebar
    Layout->>Content: Include dosen.php
    Note over Content: More queries!
    Content->>DB: SELECT * FROM dosen
    DB-->>Content: Return rows
    Note over Content: Loop & render HTML
    Note over Content: Inline JavaScript
    Content-->>Layout: HTML output
    Layout-->>Index: Complete page
    Index-->>User: Final HTML

    Note over Index,DB: Everything mixed!<br/>No separation of concerns
```

### New Flow (Clean & Separated)

```mermaid
sequenceDiagram
    participant User
    participant Router
    participant Middleware
    participant Controller
    participant Service
    participant Repository
    participant DB
    participant View

    User->>Router: GET /admin/dosen
    Router->>Middleware: Check auth
    Middleware->>Middleware: Verify session
    Middleware->>Middleware: Verify role
    Middleware-->>Router: ✓ Authorized

    Router->>Controller: DosenController@index()
    Controller->>Service: DosenService->getAll()
    Service->>Repository: DosenRepository->findAll()
    Repository->>DB: SELECT * FROM dosen
    DB-->>Repository: Return rows
    Repository-->>Service: Return objects
    Service-->>Controller: Return data

    Controller->>View: Render dosen/index
    View->>View: Load layout
    View->>View: Inject content
    View-->>Controller: HTML
    Controller-->>User: Response

    Note over Router,View: Clean separation!<br/>Each layer has one job
```

---

## 🏗️ Layer Communication Diagram

### MVC + Service + Repository Pattern

```mermaid
graph LR
    A[Browser] -->|HTTP Request| B[Router]
    B -->|Route Match| C[Middleware]
    C -->|Authorized| D[Controller]

    D -->|Call| E[Service]
    E -->|Validate| E
    E -->|Business Logic| E
    E -->|Call| F[Repository]

    F -->|SQL Query| G[(Database)]
    G -->|Result| F
    F -->|Data| E
    E -->|Processed Data| D

    D -->|Data| H[View]
    H -->|HTML| D
    D -->|HTTP Response| A

    style D fill:#4dabf7
    style E fill:#51cf66
    style F fill:#ffd43b
    style H fill:#ff6b6b
```

---

## 📁 Directory Structure Diagram

### Current Structure (Flat & Duplicated)

```mermaid
graph TD
    A[sikap2/] --> B[index.php]
    A --> C[config.php]
    A --> D[public/]

    D --> E[admin/]
    D --> F[dosen/]
    D --> G[mahasiswa/]
    D --> H[mitra/]

    E --> E1[index.php 187L]
    E --> E2[layout.php 537L]
    E --> E3[18 files]

    F --> F1[index.php similar]
    F --> F2[layout.php DUPLICATE!]
    F --> F3[21 files]

    G --> G1[index.php similar]
    G --> G2[layout.php DUPLICATE!]
    G --> G3[15 files]

    H --> H1[index.php similar]
    H --> H2[layout.php DUPLICATE!]
    H --> H3[17 files]

    style E2 fill:#ff6b6b
    style F2 fill:#ff6b6b
    style G2 fill:#ff6b6b
    style H2 fill:#ff6b6b
```

### New Structure (Organized & Modular)

```mermaid
graph TD
    A[sikap2/] --> B[app/]
    A --> C[public/]
    A --> D[database/]
    A --> E[storage/]

    B --> B1[Controllers/]
    B --> B2[Services/]
    B --> B3[Repositories/]
    B --> B4[Models/]
    B --> B5[Views/]
    B --> B6[Core/]
    B --> B7[Middleware/]
    B --> B8[Helpers/]

    B5 --> V1[layouts/]
    B5 --> V2[auth/]
    B5 --> V3[dashboard/]
    B5 --> V4[dosen/]

    V1 --> V11[main.php SINGLE!]
    V1 --> V12[components/]

    C --> C1[index.php Entry Point]
    C --> C2[assets/]
    C --> C3[uploads/]

    C2 --> C21[css/]
    C2 --> C22[js/]

    style V11 fill:#51cf66
    style B1 fill:#4dabf7
    style B2 fill:#51cf66
    style B3 fill:#ffd43b
```

---

## 🔐 Authentication Flow

### Current (Scattered)

```mermaid
graph TD
    A[Login Form] -->|POST| B[index.php]
    B --> C{Manual Auth Check}
    C -->|Success| D[Set $_SESSION]
    D --> E{Switch Role}
    E -->|admin| F[Redirect: public/admin/index.php]
    E -->|dosen| G[Redirect: public/dosen/index.php]
    E -->|mahasiswa| H[Redirect: public/mahasiswa/index.php]

    F --> I[Auth check AGAIN in admin/index.php]
    G --> J[Auth check AGAIN in dosen/index.php]
    H --> K[Auth check AGAIN in mahasiswa/index.php]

    I --> L[Direct SQL Query]
    J --> M[Direct SQL Query]
    K --> N[Direct SQL Query]

    style I fill:#ff6b6b
    style J fill:#ff6b6b
    style K fill:#ff6b6b
    style L fill:#ff6b6b
```

### New (Centralized)

```mermaid
graph TD
    A[Login Form] -->|POST /login| B[Router]
    B --> C[AuthController]
    C --> D[AuthService]
    D --> E[UserRepository]
    E --> F[(Database)]

    F -->|User Data| E
    E -->|User Object| D
    D -->|Validate Password| D
    D -->|Success| C

    C --> G[Set Session]
    G --> H{Role-based Redirect}
    H -->|admin| I[/admin/dashboard]
    H -->|dosen| J[/dosen/dashboard]

    I --> K[Router]
    K --> L[AuthMiddleware ✓]
    L --> M[RoleMiddleware ✓]
    M --> N[DashboardController]

    style C fill:#4dabf7
    style D fill:#51cf66
    style E fill:#ffd43b
    style L fill:#51cf66
    style M fill:#51cf66
```

---

## 🗂️ CRUD Operation Flow

### Current (Mixed Concerns)

```mermaid
graph TD
    A[User clicks Edit] -->|?menu=edit_dosen&id=1| B[admin/index.php]
    B --> C{Switch case}
    C --> D[Include dosen_edit.php]

    D --> E[Session check inline]
    D --> F[Direct DB query]
    D --> G[HTML form]
    D --> H[Inline validation]
    D --> I[Inline CSS]
    D --> J[Inline JS]

    K[User submits] -->|POST| B
    B --> L[POST handling inline]
    L --> M[Validation inline]
    M --> N[Direct SQL UPDATE]
    N --> O[Redirect with session message]

    style D fill:#ff6b6b
    style E fill:#ff6b6b
    style F fill:#ff6b6b
    style N fill:#ff6b6b
```

### New (Separated Concerns)

```mermaid
graph TD
    A[User clicks Edit] -->|GET /admin/dosen/1/edit| B[Router]
    B --> C[Middleware: Auth, Role]
    C --> D[DosenController@edit]
    D --> E[DosenService->findById]
    E --> F[DosenRepository->findById]
    F --> G[(Database)]

    G -->|Data| F
    F -->|Object| E
    E -->|Object| D
    D --> H[View: dosen/edit.php]
    H -->|HTML| I[User sees form]

    I -->|POST /admin/dosen/1/update| J[Router]
    J --> K[Middleware: Auth, Role, CSRF]
    K --> L[DosenController@update]
    L --> M[DosenService->update]
    M --> N[Validate input]
    N --> O[DosenRepository->update]
    O --> P[(Database)]

    P -->|Success| O
    O -->|Affected rows| M
    M -->|Success| L
    L --> Q[Redirect with flash message]

    style D fill:#4dabf7
    style E fill:#51cf66
    style F fill:#ffd43b
    style H fill:#ff6b6b
```

---

## 📊 Code Metrics Visualization

### Code Duplication

```mermaid
pie title Code Duplication Comparison
    "Unique Code (Current)" : 60
    "Duplicated Code (Current)" : 40
```

```mermaid
pie title After Refactoring
    "Unique Code (New)" : 95
    "Duplicated Code (New)" : 5
```

### File Size Distribution

```mermaid
graph LR
    A[Current Files] --> B[layout.php: 537 lines]
    A --> C[index.php: 187 lines]
    A --> D[kp.php: 351 lines]

    E[New Files] --> F[Controller: ~100 lines]
    E --> G[Service: ~80 lines]
    E --> H[Repository: ~60 lines]
    E --> I[View: ~40 lines]

    style B fill:#ff6b6b
    style C fill:#ff6b6b
    style D fill:#ff6b6b
    style F fill:#51cf66
    style G fill:#51cf66
    style H fill:#51cf66
    style I fill:#51cf66
```

---

## 🔒 Security Improvements

### Current Security Layers

```mermaid
graph TD
    A[User Request] --> B{Session Check}
    B -->|No Session| C[Redirect Login]
    B -->|Has Session| D[Process Request]

    D --> E[Direct DB Query]
    E --> F[No CSRF Protection]
    F --> G[Basic XSS Prevention]
    G --> H[Response]

    style F fill:#ff6b6b
    style E fill:#ffd43b
```

### New Security Layers

```mermaid
graph TD
    A[User Request] --> B[AuthMiddleware]
    B -->|✓ Authenticated| C[RoleMiddleware]
    C -->|✓ Authorized| D[CSRFMiddleware]
    D -->|✓ Valid Token| E[Controller]

    E --> F[Service: Input Validation]
    F --> G[Service: Business Rules]
    G --> H[Repository: Prepared Statements]
    H --> I[(Database)]

    I --> J[Service: Data Sanitization]
    J --> K[Controller: Output Escaping]
    K --> L[Response]

    style B fill:#51cf66
    style C fill:#51cf66
    style D fill:#51cf66
    style F fill:#51cf66
    style H fill:#51cf66
    style K fill:#51cf66
```

---

## 📈 Development Speed Improvement

### Time to Add New Feature

```mermaid
gantt
    title Feature Development Time Comparison
    dateFormat  HH:mm

    section Current
    Planning           :done, 00:00, 2h
    Code Duplication   :done, 02:00, 8h
    Testing (Manual)   :done, 10:00, 4h
    Bug Fixes          :done, 14:00, 2h

    section New
    Planning           :done, 00:00, 1h
    Implementation     :done, 01:00, 3h
    Automated Tests    :done, 04:00, 1h
    Integration        :done, 05:00, 1h
```

**Before:** 16 hours  
**After:** 6 hours  
**Improvement:** 62.5% faster! 🚀

---

## 🎯 Migration Strategy

```mermaid
graph TD
    A[Start] --> B[Backup Everything]
    B --> C[Create New Structure]
    C --> D[Build Core Framework]

    D --> E{Choose Migration}
    E -->|Module 1| F[Auth Module]
    E -->|Module 2| G[Dosen Module]
    E -->|Module 3| H[Mahasiswa Module]

    F --> I[Test Auth]
    G --> J[Test CRUD]
    H --> K[Test Features]

    I --> L{All Tests Pass?}
    J --> L
    K --> L

    L -->|Yes| M[Continue Next Module]
    L -->|No| N[Fix Issues]
    N --> L

    M --> O{All Modules Done?}
    O -->|No| E
    O -->|Yes| P[Final Testing]
    P --> Q[Deploy]

    style D fill:#4dabf7
    style F fill:#51cf66
    style G fill:#51cf66
    style H fill:#51cf66
    style Q fill:#51cf66
```

---

## 🧪 Testing Strategy

```mermaid
graph TD
    A[Code] --> B[Unit Tests]
    A --> C[Integration Tests]
    A --> D[Feature Tests]

    B --> E{Repository Tests}
    B --> F{Service Tests}
    B --> G{Helper Tests}

    C --> H{Controller Tests}
    C --> I{Middleware Tests}

    D --> J{User Flow Tests}
    D --> K{CRUD Operation Tests}

    E --> L[70%+ Coverage]
    F --> L
    G --> L
    H --> L
    I --> L
    J --> L
    K --> L

    style L fill:#51cf66
```

---

## 📚 Learning Path

```mermaid
graph LR
    A[Start] --> B[Read Documentation]
    B --> C[Understand Current Issues]
    C --> D[Study New Architecture]
    D --> E[Review Code Examples]

    E --> F{Ready to Code?}
    F -->|Yes| G[Implement Phase 1]
    F -->|No| E

    G --> H[Test Phase 1]
    H --> I[Implement Phase 2]
    I --> J[Test Phase 2]

    J --> K{Confident?}
    K -->|Yes| L[Continue Full Migration]
    K -->|No| M[Review & Practice]
    M --> J

    L --> N[Complete!]

    style G fill:#4dabf7
    style I fill:#51cf66
    style L fill:#ffd43b
    style N fill:#51cf66
```

---

## 💡 Key Concepts

### Separation of Concerns

```mermaid
graph TD
    subgraph "Before: Everything Mixed"
    A1[Single File] --> B1[HTML]
    A1 --> C1[PHP Logic]
    A1 --> D1[SQL Queries]
    A1 --> E1[JavaScript]
    A1 --> F1[CSS]
    end

    subgraph "After: Clean Separation"
    A2[Request] --> B2[Controller]
    B2 --> C2[Service]
    C2 --> D2[Repository]
    D2 --> E2[(DB)]
    B2 --> F2[View]
    F2 --> G2[HTML]
    end

    style A1 fill:#ff6b6b
    style B2 fill:#4dabf7
    style C2 fill:#51cf66
    style D2 fill:#ffd43b
    style F2 fill:#ff6b6b
```

---

**Gunakan diagram-diagram ini untuk:**

- 📊 Presentasi ke stakeholder
- 📚 Training developer baru
- 🎓 Memahami flow aplikasi
- 🔍 Debugging & troubleshooting
- 📝 Dokumentasi teknis

**Mermaid diagrams** ini bisa di-render di:

- GitHub
- GitLab
- VS Code (dengan extension)
- Documentation sites
- Markdown viewers

Selamat belajar! 🚀
