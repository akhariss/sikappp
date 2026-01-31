# Dokumentasi Teknis Sistem Informasi Kerja Praktik (SIKAP)

Dokumen ini berisi rincian teknis lengkap mengenai arsitektur, basis data, konfigurasi, dan alur kerja Sistem Informasi Kerja Praktik (SIKAP). Dokumentasi ini disusun berdasarkan kode sumber aktual sistem.

---

## 1. Ikhtisar Sistem

Sistem ini dirancang untuk memfasilitasi pengelolaan Kerja Praktik (KP) yang melibatkan empat aktor utama:

1. **Admin**: Pengelola sistem utama.
2. **Dosen**: Pembimbing akademik mahasiswa.
3. **Mahasiswa**: Peserta kerja praktik.
4. **Mitra**: Pihak instansi/perusahaan tempat kerja praktik.

Sistem menggunakan **PHP Native** untuk logika backend dan **MySQL/MariaDB** sebagai basis data.

---

## 2. Struktur Direktori & File Penting

Berikut adalah struktur file utama dalam root direktori aplikasi:

```
/ (Root Directory)
├── .htaccess             # Konfigurasi keamanan server (Apache)
├── config.php            # Konfigurasi koneksi database & fungsi helper
├── session_config.php    # Konfigurasi keamanan session PHP
├── index.php             # Halaman login utama & routing awal
├── sikd1879_sikap.sql    # Skema basis data lengkap
├── animation/            # Direktori aset gambar/animasi frontend
│   ├── logo.png
│   ├── uinssc3.png
│   └── ... (aset lainnya)
└── public/               # Direktori akses pengguna berdasarkan role
    ├── admin/            # Dashboard & fitur Admin
    ├── dosen/            # Dashboard & fitur Dosen
    ├── mahasiswa/        # Dashboard & fitur Mahasiswa
    ├── mitra/            # Dashboard & fitur Mitra
    ├── upload/           # Direktori penyimpanan file upload
    └── view_file.php     # Script utility untuk melihat file
```

---

## 3. Konfigurasi Sistem

### 3.1. Koneksi Database (`config.php`)

Sistem menggunakan `mysqli` object-oriented untuk koneksi database.

- **Host**: `localhost`
- **Database**: `sikd1879_sikap`
- **User**: `root`
- **Password**: (Kosong/Default)

**Fungsi Utility:**

- `getDBConnection()`: Mengembalikan objek koneksi baru (mencegah isu _closed connection_).
- `redirect($url)`: Helper untuk pengalihan halaman via header HTTP.
- `sanitize($data)`: Keamanan dasar input (`htmlspecialchars`, `strip_tags`, `trim`).

### 3.2. Konfigurasi Sesi (`session_config.php`)

Pengaturan keamanan sesi diterapkan secara global:

- `session.cookie_httponly = 1`: Mencegah akses cookie via JavaScript (anti-XSS).
- `session.use_only_cookies = 1`: Memaksa penggunaan cookie untuk ID sesi.
- `session.cookie_secure = 0`: Diset ke `0` untuk localhost (ubah ke `1` jika menggunakan HTTPS).

### 3.3. Keamanan Server (`.htaccess`)

File `.htaccess` dikonfigurasi untuk mencegah _directory listing_:

```apache
Options -Indexes
```

Ini mencegah pengguna melihat daftar file dalam direktori jika tidak ada file `index.php`.

---

## 4. Arsitektur Basis Data

Basis data bernama `sikd1879_sikap` terdiri dari tabel-tabel berikut yang saling berelasi.

### 4.1. Tabel Utama: `users`

Menyimpan kredensial login untuk semua jenis pengguna.

- **Kolom**: `id`, `username`, `password_hash`, `role` (enum: 'admin', 'mahasiswa', 'dosen', 'mitra'), `created_at`.
- **Keamanan**: Password disimpan menggunakan hash `bcrypt` (via `password_hash()` PHP).

### 4.2. Tabel Profil Pengguna

Setiap role memiliki tabel profil yang terhubung ke tabel `users` melalui `user_id` (One-to-One):

1.  **`mahasiswa`**

    - Detail: `nim` (Unik), `nama_mhs`, `jurusan`, `fakultas`, `ipk`, `file_khs`, `file_krs`.
    - Relasi: `user_id` -> `users(id)`.

2.  **`dosen`**

    - Detail: `nip` (Unik), `nama_dosen`, `kontak_dosen`, `jurusan`.
    - Relasi: `user_id` -> `users(id)`.

3.  **`mitra`**

    - Detail: `id_mitra` (Unik), `nama_mitra`, `bidang`, `alamat`, `pemilik`, `pj` (Penanggung Jawab).
    - Relasi: `user_id` -> `users(id)`.

4.  **`admin`**
    - Detail: `nama`, `nip`.
    - Relasi: `user_id` -> `users(id)`.

### 4.3. Tabel Operasional KP

1.  **`kp` (Data Kerja Praktik)**

    - Menyimpan pengajuan dan status KP mahasiswa.
    - Relasi: `nim` -> `mahasiswa`, `nip` -> `dosen` (pembimbing), `id_mitra` -> `mitra`.
    - Status: `'pengajuan'`, `'berjalan'`, `'selesai'`, `'ditolak'`, `'diterima'`.

2.  **`monitoring` & `monitoring_detail`**

    - **`monitoring`**: Header kegiatan bimbingan (`nim`, `nip`, `judul`, `status_akhir`).
    - **`monitoring_detail`**: Log harian/mingguan bimbingan (`pertemuan_ke`, `catatan`, `status`, `file_monitoring`).

3.  **`kehadiran` & `kehadiran_detail`**

    - Mencatat absensi mahasiswa di mitra.
    - **`kehadiran`**: Header absen per tanggal/mitra.
    - **`kehadiran_detail`**: Detail status kehadiran per mahasiswa (`hadir`, `izin`, `sakit`, `alpha`).

4.  **`absen`**

    - Tabel alternatif/rekap untuk pencatatan absen sederhana per mahasiswa.

5.  **`menilai_dosen` & `menilai_mitra`**
    - Tabel untuk menyimpan nilai akhir mahasiswa dari masing-masing pembimbing.

---

## 5. Alur Autentikasi (`index.php`)

File `index.php` adalah gerbang utama aplikasi.

### Proses Login:

1.  **Inisialisasi**: Memuat konfigurasi sesi dan database.
2.  **Validasi POST**: Menerima `username` dan `password`.
3.  **Query User**: Mencari user berdasarkan username di tabel `users`.
4.  **Verifikasi Password**: Menggunakan `password_verify()` membandingkan input dengan `password_hash` di DB.
5.  **Setup Sesi**: Jika valid, menyimpan `user_id`, `role`, dan `username` ke variabel `$_SESSION`.
6.  **Redirection (Routing)**:
    Pengguna diarahkan ke folder `public/` sesuai role masing-masing:
    - **Admin** -> `header("Location: public/admin/index.php");`
    - **Dosen** -> `header("Location: public/dosen/index.php");`
    - **Mahasiswa** -> `header("Location: public/mahasiswa/index.php");`
    - **Mitra** -> `header("Location: public/mitra/index.php");`

### Antarmuka Login (Frontend):

- Menggunakan **Bootstrap 5.3.3** untuk styling responsif.
- Font: **Poppins** (Google Fonts).
- Desain _card-based_ modern dengan gradien background.
- Validasi form sisi klien (HTML5 & Bootstrap validation).
- Menampilkan pesan error (alert) jika login gagal.

---

## 6. Aset & Media (`animation/`)

Direktori ini menyimpan aset statis visual untuk antarmuka pengguna:

- **Logo & Identitas**: `logo.png`, `uinssc2.png`, `uinssc3.png`.
- **Ilustrasi Status**: `success.png`, `404.png`, `welcome.png`.
- Digunakan pada halaman login dan dashboard untuk visualisasi yang menarik.

---

## 7. Catatan Pengembangan & Maintenance

1.  **Menambah User Baru**:
    User baru harus ditambahkan ke tabel `users` terlebih dahulu dengan password yang sudah di-hash (`password_hash()`), kemudian data detailnya dimasukkan ke tabel profil yang sesuai (`mahasiswa`, `dosen`, dll).

2.  **Struktur Folder Public**:
    Setiap sub-folder di `public/` (`admin/`, `dosen/`, dll) diasumsikan memiliki `index.php` sendiri sebagai dashboard masing-masing role, menjaga isolasi hak akses antar pengguna.

3.  **Upload File**:
    File yang diunggah sistem (seperti Laporan KP, Bukti Monitoring) disimpan di direktori `public/upload/`. Pastikan direktori ini memiliki permission _write_ yang sesuai di server produksi.
