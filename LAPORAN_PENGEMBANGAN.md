# Laporan Pengembangan Sistem Informasi Kerja Praktik (SIKAP)

**Nama Aplikasi**: Sistem Informasi Kerja Praktik (SIKAP)  
**Versi**: 1.0  
**Tanggal Dokumen**: Januari 2026

---

## 1. Pendahuluan

### 1.1. Latar Belakang

Manajemen Kerja Praktik seringkali menghadapi kendala dalam hal administrasi dokumen, pemantauan kehadiran, dan proses bimbingan yang tidak terpusat. SIKAP dikembangkan untuk mendigitalisasi seluruh proses tersebut, menghubungkan Kampus (Admin & Dosen), Mahasiswa, dan Industri (Mitra) dalam satu platform terintegrasi.

### 1.2. Tujuan

1.  Mempermudah administrasi pengajuan dan persetujuan Kerja Praktik.
2.  Menyediakan media monitoring bimbingan secara daring.
3.  Memfasilitasi pencatatan kehadiran dan penilaian objektif dari Mitra dan Dosen.
4.  Menyediakan rekapitulasi data yang akurat bagi Kaprodi/Admin.

---

## 2. Analisis Sistem

### 2.1. Aktor Sistem

Sistem ini melibatkan 4 aktor utama dengan peran spesifik:

- **Administrator**: _Superuser_ yang mengelola seluruh master data.
- **Dosen**: Pembimbing akademik yang memiliki fungsi monitoring dan evaluasi.
- **Mahasiswa**: Pengguna utama yang melakukan KP, mengisi logbook, dan melihat nilai.
- **Mitra**: Pembimbing lapangan yang mengelola absensi dan penilaian industri.

### 2.2. Kebutuhan Fungsional Utama

- **Autentikasi**: Login multi-role dengan keamanan sesi.
- **Manajemen Master Data**: CRUD untuk Dosen, Mahasiswa, Mitra (Admin permission).
- **Sirkulasi KP**: Pengajuan KP -> Verifikasi -> Pelaksanaan -> Penilaian.
- **Bimbingan**: Pencatatan riwayat bimbingan (Monitoring) yang dapat dipantau Dosen.
- **Absensi**: Pencatatan kehadiran harian oleh Mitra.

---

## 3. Perancangan Sistem

### 3.1. Arsitektur

Sistem dibangun menggunakan arsitektur **Web-based** sederhana namun efektif:

- **Backend**: PHP Native (Procedural/Functional).
- **Database**: MySQL/MariaDB.
- **Frontend**: HTML5, CSS3, Bootstrap 5.3 (untuk Responsivitas).

### 3.2. Struktur Database

Database `sikd1879_sikap` terdiri dari tabel-tabel berelasi (Relational Database).

- _Tabel Users & Profil_: `users`, `admin`, `dosen`, `mahasiswa`, `mitra`.
- _Tabel Transaksi_: `kp` (Kerja Praktik), `monitoring`, `monitoring_detail`, `kehadiran`, `kehadiran_detail`, `menilai_dosen`, `menilai_mitra`.

---

## 4. Implementasi

### 4.1. Teknologi yang Digunakan

- **Bahasa Pemrograman**: PHP 8.4.
- **Server Basis Data**: MariaDB 10.11.
- **Web Server**: Apache (XAMPP Environment).
- **Framework CSS**: Bootstrap 5.3.3.
- **Font Icon**: FontAwesome 6.5.2.

### 4.2. Fitur Unggulan

- **Dashboard Per Role**: Tampilan disesuaikan dengan kebutuhan tiap pengguna.
- **Validasi Input**: Validasi sisi klien dan server untuk integritas data.
- **Keamanan**: Hashing password dengan `bcrypt`, proteksi `mysqli` prepared statements, dan konfigurasi `.htaccess`.

---

## 5. Pengujian (Testing)

Pengujian dilakukan menggunakan metode **Black Box Testing** untuk memastikan setiap fitur berjalan sesuai fungsinya:

- **Tes Login**: Berhasil membedakan role user dan redirect ke halaman yang tepat.
- **Tes CRUD**: Admin berhasil menambah/edit/hapus data master.
- **Tes Alur KP**: Mahasiswa berhasil mengajukan KP dan muncul di dashboard Admin.
- **Tes Kehadiran**: Mitra berhasil input absen dan rekapitulasi tampil benar.

---

## 6. Kesimpulan

Sistem Informasi Kerja Praktik (SIKAP) telah berhasil dikembangkan dan memenuhi kebutuhan dasar manajemen magang/KP. Sistem ini siap untuk diimplementasikan dan dapat dikembangkan lebih lanjut (misalnya: notifikasi email, aplikasi mobile) di masa mendatang.
