# Analisis Kebutuhan dan Perencanaan Arsitektur SIAKAD Lite

**Versi:** 1.0  
**Tanggal:** 2026-12-16  
**Tim:** Kelompok Keamanan Web  
**Mata Kuliah:** Keamanan Web - OWASP Security Audit  

---

## 1. Deskripsi Sistem

### 1.1 Latar Belakang
SIAKAD Lite (Sistem Informasi Akademik Lite) adalah aplikasi web sederhana yang mensimulasikan sistem informasi akademik di lingkungan perguruan tinggi. Aplikasi ini dibangun sebagai media pembelajaran untuk mata kuliah Keamanan Web dengan pendekatan **OWASP Security Audit**, di mana mahasiswa belajar mengidentifikasi, mengeksploitasi, dan memperbaiki kerentanan keamanan web.

### 1.2 Tujuan Sistem
1. **Fungsional:** Menyediakan platform akademik mini dengan fitur CRUD data mahasiswa, dosen, mata kuliah, kelas, dan nilai.
2. **Edukasi Keamanan:** Menyediakan dua versi aplikasi (rentan & aman) untuk demonstrasi nyata OWASP Top 10.
3. **Audit Trail:** Mendokumentasikan seluruh proses temuan, bukti, perbaikan, dan re-testing.

### 1.3 Ruang Lingkup
| In Scope | Out of Scope |
|----------|--------------|
| Autentikasi & Otorisasi (RBAC) | Integrasi dengan sistem pembayaran/keuangan |
| Manajemen Data Master (Mhs, Dosen, MK, Kelas) | Sistem KRS online real-time kompleks |
| Pengelolaan Nilai & Laporan | Mobile App / API untuk sistem lain |
| Profil Pengguna & Upload Foto | SSO / LDAP / OAuth2 |
| Audit Keamanan Manual & Otomatis (ZAP/Burp) | Production hardening (WAF, IDS, dll) |

### 1.4 Asumsi & Keterbatasan
- Hanya dijalankan **lokal** via Laragon (Windows 11).
- Tidak ada deployment ke server publik.
- Database MySQL terpisah per versi aplikasi (vuln_db, secure_db).
- Password default untuk seeding: `password123` (akan di-hash di secure-app).

---

## 2. Analisis Kebutuhan Fungsional

### 2.1 Use Case Diagram (Ringkas)

```
+------------------+     +------------------+     +------------------+
|      ADMIN       |     |      DOSEN       |     |    MAHASISWA     |
+------------------+     +------------------+     +------------------+
| - Login/Logout   |     | - Login/Logout   |     | - Login/Logout   |
| - Dashboard Stat |     | - Dashboard MK   |     | - Dashboard Nilai|
| - CRUD Mahasiswa |     | - Lihat MK Diampu|     | - Lihat Profil   |
| - CRUD Dosen     |     | - Lihat Kelas    |     | - Lihat MK & Jdwl|
| - CRUD Mata Kul  |     | - Input/Edit Nilai|    | - Lihat Nilai    |
| - CRUD Kelas     |     | - Cetak Rekap    |     | - Cetak KHS      |
| - CRUD Pengguna  |     +------------------+     +------------------+
| - Kelola Nilai   |
| - Audit Log      | (hanya secure-app)
+------------------+
```

### 2.2 Detail Kebutuhan Fungsional per Role

#### A. Autentikasi (Semua Role)
| ID | Fitur | Deskripsi |
|----|-------|-----------|
| F-01 | Login | Form username + password, validasi server-side, redirect ke dashboard per role |
| F-02 | Logout | Hapus session, redirect ke login, prevent back-button cache |
| F-03 | Ganti Password | (Opsional) Form ganti pass lama → baru, validasi kekuatan |
| F-04 | Remember Me | (Opsional, secure-app only) Token persistent cookie HttpOnly |

#### B. Admin
| ID | Fitur | Deskripsi |
|----|-------|-----------|
| FA-01 | Dashboard Admin | Statistik: total mhs, dosen, mk, kelas, user aktif; grafik sederhana |
| FA-02 | Manajemen Mahasiswa | CRUD + import CSV, foto profil, pencarian, pagination, export PDF |
| FA-03 | Manajemen Dosen | CRUD + foto, filter prodi, assign ke MK |
| FA-04 | Manajemen Mata Kuliah | CRUD, kode unik, SKS, semester, prodi |
| FA-05 | Manajemen Kelas | CRUD, relasi MK + Dosen + Jadwal + Ruangan + Kapasitas |
| FA-06 | Manajemen Pengguna | CRUD user (username, role, status aktif), reset password |
| FA-07 | Manajemen Nilai | Lihat semua nilai, edit (override dosen), rekap per kelas/prodi |
| FA-08 | Audit Log Viewer | (Secure-app) Tabel log: user, aksi, waktu, IP, status |

#### C. Dosen
| ID | Fitur | Deskripsi |
|----|-------|-----------|
| FD-01 | Dashboard Dosen | Ringkasan: MK diampu, jumlah kelas, total mahasiswa |
| FD-02 | Mata Kuliah Diampu | Daftar MK yang diajar, link ke kelas |
| FD-03 | Kelas & Mahasiswa | Daftar mahasiswa per kelas, detail profil singkat |
| FD-04 | Input Nilai | Form input: Tugas 1, Tugas 2, UTS, UAS → auto hitung nilai akhir & grade |
| FD-05 | Rekap Nilai | Tabel nilai per kelas, export Excel/PDF |
| FD-06 | Profil Dosen | Edit profil sendiri (nama, email, telepon, foto) |

#### D. Mahasiswa
| ID | Fitur | Deskripsi |
|----|-------|-----------|
| FM-01 | Dashboard Mahasiswa | Ringkasan: IPK, SKS tempuh, MK semester ini, jadwal hari ini |
| FM-02 | Profil Mahasiswa | Lihat & edit data diri (kecuali NIM), upload foto |
| FM-03 | Mata Kuliah & Jadwal | Daftar MK yang diambil, jadwal mingguan (grid Senin–Sabtu) |
| FM-04 | Nilai Akademik | KHS per semester, IP semester, IPK kumulatif, cetak PDF |
| FM-05 | Detail Nilai per MK | Breakdown: tugas, UTS, UAS, grade, status lulus/tidak |

---

## 3. Analisis Kebutuhan Non-Fungsional

| Kategori | Kebutuhan | Target / Standar |
|----------|-----------|------------------|
| **Keamanan** | OWASP Top 10 mitigation (secure-app) | Level 1: Semua critical/high fixed |
| | Password hashing | bcrypt/argon2 (cost ≥ 10) |
| | Session security | HttpOnly, Secure (HTTPS), SameSite=Lax, timeout 30 menit, regenerate ID |
| | CSRF Protection | Synchronizer token pattern per form |
| | Input Validation | Whitelist + server-side, client-side hanya UX |
| | Output Encoding | `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` di semua output |
| | File Upload | Validasi MIME, ekstensi, size ≤ 2MB, rename random, simpan di luar webroot |
| | Security Headers | CSP, HSTS (dev: off), X-Frame-Options, X-Content-Type-Options, Referrer-Policy |
| | Error Handling | Generic error page, log detail ke file, no stack trace ke user |
| | Logging | Audit log: login, logout, CRUD sensitif, akses gagal, perubahan role |
| **Performa** | Waktu respons halaman | < 2 detik (lokal) |
| | Query DB | Index pada FK & kolom pencarian, avoid N+1 |
| **Usabilitas** | UI Framework | Bootstrap 5.3 + custom CSS (navy/white/blue accent) |
| | Responsif | Mobile-first, breakpoint ≥ 576px |
| | Aksesibilitas | Semantic HTML, label form, kontras WCAG AA |
| | Feedback User | Toast/alert: success, danger, warning, info |
| **Keandalan** | Transaksi DB | Gunakan transaction untuk multi-table (nilai + log) |
| | Backup | `mysqldump` rutin (dokumentasikan di README) |
| **Pemeliharaan** | Modularitas | Separation: public/, src/, components/, config/ |
| | Coding Standard | PSR-12 (indent 4 spasi, naming konsisten) |
| | Dokumentasi | Inline comment + README per folder + docs/ markdown |
| **Lingkungan** | PHP | ≥ 8.2 (native functions: password_api, random_bytes, filter_var) |
| | MySQL | ≥ 8.0 (InnoDB, utf8mb4) |
| | Server | Apache 2.4 via Laragon (mod_rewrite aktif) |

---

## 4. Pembagian Hak Akses (Role-Based Access Control)

### 4.1 Matriks Hak Akses (CRUD + Khusus)

| Modul / Aksi | Admin | Dosen | Mahasiswa | Catatan |
|--------------|:-----:|:-----:|:---------:|---------|
| **Auth** | | | | |
| Login/Logout | ✅ | ✅ | ✅ | Semua role |
| Ganti Password | ✅ | ✅ | ✅ | Sendiri |
| **Dashboard** | | | | |
| View Dashboard | ✅ | ✅ | ✅ | Konten beda per role |
| **Mahasiswa** | | | | |
| Create | ✅ | ❌ | ❌ | |
| Read (All) | ✅ | ✅ (kelasnya) | ✅ (sendiri) | Dosen lihat yg di kelasnya |
| Update | ✅ | ❌ | ✅ (profil sendiri) | Foto, telepon, alamat |
| Delete | ✅ | ❌ | ❌ | Soft delete preferred |
| Import/Export | ✅ | ❌ | ❌ | |
| **Dosen** | | | | |
| Create | ✅ | ❌ | ❌ | |
| Read (All) | ✅ | ✅ (sendiri) | ❌ | |
| Update | ✅ | ✅ (profil sendiri) | ❌ | |
| Delete | ✅ | ❌ | ❌ | |
| **Mata Kuliah** | | | | |
| Create | ✅ | ❌ | ❌ | |
| Read | ✅ | ✅ (diampu) | ✅ (diambil) | |
| Update | ✅ | ❌ | ❌ | |
| Delete | ✅ | ❌ | ❌ | |
| **Kelas** | | | | |
| Create | ✅ | ❌ | ❌ | |
| Read | ✅ | ✅ (mengampu) | ✅ (terdaftar) | |
| Update | ✅ | ❌ | ❌ | |
| Delete | ✅ | ❌ | ❌ | |
| **Nilai** | | | | |
| Create (Input) | ✅ | ✅ (kelasnya) | ❌ | |
| Read (All) | ✅ | ✅ (kelasnya) | ✅ (sendiri) | |
| Update | ✅ | ✅ (kelasnya, sebelum lock) | ❌ | Admin override |
| Delete | ✅ | ❌ | ❌ | |
| Export Rekap | ✅ | ✅ (kelasnya) | ✅ (KHS sendiri) | |
| **Pengguna (User)** | | | | |
| CRUD User | ✅ | ❌ | ❌ | Admin only |
| Reset Password | ✅ | ❌ | ❌ | |
| **Audit Log** | | | | |
| View Log | ✅ (secure) | ❌ | ❌ | Secure-app only |

### 4.2 Implementasi RBAC (Secure-App)
- **Middleware** `requireRole($allowedRoles)` di setiap entry point (`public/*.php`).
- **Session** menyimpan: `user_id`, `username`, `role`, `last_activity`.
- **Helper** `can($permission)` untuk cek granular di view (misal: tombol edit hanya jika `can('mahasiswa.update')`).

---

## 5. Rekomendasi Vulnerability OWASP Top 10 (2021) yang Relevan

| # | Kategori OWASP | Vulnerability Spesifik | Lokasi Potensial di SIAKAD | Prioritas Demo |
|---|----------------|------------------------|----------------------------|----------------|
| **A01** | Broken Access Control | **IDOR (Insecure Direct Object Reference)** | `detail_mahasiswa.php?id=5` tanpa cek ownership | 🔴 Critical |
| | | **Missing Function Level Access Control** | Admin-only page accessible by Dosen/Mhs via URL | 🔴 Critical |
| | | **Path Traversal** | `download.php?file=../../etc/passwd` (upload/file serve) | 🟠 High |
| **A02** | Cryptographic Failures | **Plaintext / MD5 Password Storage** | `users.password` plaintext atau `md5()` | 🔴 Critical |
| | | **Missing HTTPS / Secure Cookie** | Session cookie tanpa `Secure` & `HttpOnly` | 🟠 High |
| | | **Sensitive Data in URL** | `reset.php?token=xxx` logged di history/server log | 🟡 Medium |
| **A03** | Injection | **SQL Injection (Login, Search, ID)** | `$sql = "SELECT * FROM users WHERE username='$u'"` | 🔴 Critical |
| | | **SQLi di Order By / Limit** | `mahasiswa.php?sort=nim DESC;--` | 🟠 High |
| | | **NoSQL Injection** | (Tidak pakai MongoDB, skip) | - |
| **A04** | Insecure Design | **Business Logic Flaw: Grade Manipulation** | Dosen bisa ubah nilai setelah lock/approval | 🟠 High |
| | | **Missing Rate Limiting Login** | Brute force login unlimited attempts | 🟠 High |
| | | **Weak Password Policy** | Tidak ada validasi panjang/kompleksitas | 🟡 Medium |
| **A05** | Security Misconfiguration | **Directory Listing Enabled** | `public/assets/` browsable | 🟡 Medium |
| | | **Default Credentials** | `admin / admin123` di seed | 🟡 Medium |
| | | **Verbose Error Messages** | `display_errors=On`, stack trace ke browser | 🟠 High |
| | | **Missing Security Headers** | No CSP, HSTS, X-Frame-Options | 🟠 High |
| **A06** | Vulnerable Components | **Outdated Bootstrap/jQuery** | CDN versi lama dengan CVE known | 🟡 Medium |
| | | **PHP Versi Lama** | (Laragon default mungkin 8.1, pastikan 8.2+) | 🟡 Medium |
| **A07** | Authentication Failures | **Session Fixation** | `session_id()` tidak digenerate ulang setelah login | 🟠 High |
| | | **Session Hijacking** | Cookie tidak HttpOnly/SameSite | 🟠 High |
| | | **Weak Password Reset** | Token guessable, tidak expire, reusable | 🟡 Medium |
| | | **Credential Stuffing** | Tidak ada CAPTCHA / rate limit / lockout | 🟡 Medium |
| **A08** | Software Supply Chain | **Unverified CDN** | Bootstrap/FontAwesome tanpa SRI (Subresource Integrity) | 🟢 Low |
| | | **Composer/Dependency** | (Tidak pakai Composer, skip) | - |
| **A09** | Logging & Monitoring Failures | **No Audit Trail** | Tidak ada log login gagal, akses admin, perubahan nilai | 🟠 High |
| | | **Log Injection** | User input langsung ke log file tanpa sanitasi | 🟡 Medium |
| | | **Alerting Absent** | Tidak ada notifikasi aktivitas mencurigakan | 🟢 Low |
| **A10** | Server-Side Request Forgery (SSRF) | **File Upload → RCE** | Upload `.php` shell, akses via `uploads/shell.php` | 🔴 Critical |
| | | **Dynamic Include/Require** | `include($_GET['page'] . '.php')` | 🔴 Critical |

> **Catatan:** Vulnerability dengan prioritas 🔴 **Critical** wajib dibuat di `vulnerable-app` dan diperbaiki di `secure-app`. 🟠 High sangat direkomendasikan. 🟡 Medium opsional untuk kelengkapan laporan.

---

## 6. Rancangan Arsitektur Aplikasi

### 6.1 Arsitektur Fisik (Deployment Lokal - Laragon)

```
┌─────────────────────────────────────────────────────────────┐
│                    LARAGON (Windows 11)                     │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │  Apache 2.4 │  │  MySQL 8.0  │  │   phpMyAdmin        │  │
│  │  :80 / :443 │  │  :3306      │  │   :8080             │  │
│  └──────┬──────┘  └──────┬──────┘  └─────────────────────┘  │
│         │                │                                    │
│         ▼                ▼                                    │
│  ┌─────────────────────────────────────────────────────┐     │
│  │              DOCUMENT ROOT                          │     │
│  │  C:\laragon\www\SIAKAD-OWASP\                       │     │
│  │  ├── vulnerable-app\public\    (http://sia-vuln.test)│     │
│  │  └── secure-app\public\      (http://sia-secure.test)│     │
│  └─────────────────────────────────────────────────────┘     │
└─────────────────────────────────────────────────────────────┘
```

- **Virtual Host** di Laragon: `sia-vuln.test` → `vulnerable-app/public`, `sia-secure.test` → `secure-app/public`.
- **Database terpisah**: `siakad_vuln` & `siakad_secure` (hindari cross-contamination).

### 6.2 Arsitektur Logika (Layered Architecture)

```
┌────────────────────────────────────────────────────────────────┐
│                      PRESENTATION LAYER                        │
│  public/ (index.php, login.php, dashboard.php, admin/*, ...)   │
│  components/ (navbar, sidebar, modal, flash, table, form)      │
│  assets/ (css, js, vendor)                                     │
└──────────────────────────┬─────────────────────────────────────┘
                           │ require_once '../src/bootstrap.php'
                           ▼
┌────────────────────────────────────────────────────────────────┐
│                      APPLICATION LAYER                         │
│  src/                                                          │
│  ├── config/      (database.php, app.php, csrf.php)            │
│  ├── auth/        (login.php, session.php, rbac.php)           │
│  ├── crud/        (Repository Classes / Procedural CRUD)       │
│  ├── services/    (AuthService, FileUpload, AuditLog)          │
│  └── utils/       (helpers, validator, sanitizer)              │
└──────────────────────────┬─────────────────────────────────────┘
                           │ PDO / mysqli
                           ▼
┌────────────────────────────────────────────────────────────────┐
│                        DATA LAYER                              │
│  MySQL: siakad_vuln / siakad_secure                            │
│  Tables: users, mahasiswa, dosen, mata_kuliah, kelas,          │
│          kelas_mahasiswa, nilai, audit_log                     │
└────────────────────────────────────────────────────────────────┘
```

### 6.3 Alur Request (Secure-App)

```
Browser (User)
    │
    ▼
public/index.php → redirect ke login.php (jika tidak authenticated)
    │
    ▼
POST login.php
    │
    ├─→ src/auth/login.php
    │     ├─ Validasi input (validator)
    │     ├─ Prepared Statement: SELECT * FROM users WHERE username=?
    │     ├─ password_verify()
    │     ├─ session_regenerate_id(true)
    │     ├─ Set session: user_id, role, last_activity
    │     ├─ CSRF token generate
    │     └─ AuditLog::log('LOGIN_SUCCESS', $user_id)
    │
    ▼
Dashboard (role-based)
    │
    ├─ requireRole('admin') → public/admin/index.php
    ├─ requireRole('dosen') → public/dosen/index.php
    └─ requireRole('mahasiswa') → public/mahasiswa/index.php
    │
    ▼
CRUD Operations (POST)
    │
    ├─ CSRF Token Validation
    ├─ Input Validation & Sanitization
    ├─ Repository/Service Layer (Prepared Statements)
    ├─ Transaction (jika multi-table)
    ├─ AuditLog::log('CREATE/UPDATE/DELETE', ...)
    └─ Redirect dengan Flash Message (PRG Pattern)
```

### 6.4 Perbedaan Arsitektur Vulnerable vs Secure

| Komponen | Vulnerable-App | Secure-App |
|----------|----------------|------------|
| **Bootstrap** | `require_once 'config/database.php'` (mysqli, root/no-pass) | `require_once 'config/bootstrap.php'` (PDO, env, exception) |
| **Auth** | `mysqli_query($conn, "SELECT * FROM users WHERE username='$u' AND password=md5('$p')")` | `prepare()->execute([$u])` + `password_verify()` |
| **Session** | `session_start()` saja | `session_start([...secure options...])` + `regenerate_id` + timeout check |
| **RBAC** | `if ($_SESSION['role'] !== 'admin') die()` di tiap file | `requireRole('admin')` middleware terpusat |
| **CSRF** | Tidak ada | `csrf_token()` di form + `validate_csrf()` di POST |
| **Output** | `echo $var` | `echo e($var)` (`htmlspecialchars`) |
| **Upload** | `move_uploaded_file($_FILES['f']['tmp_name'], "uploads/{$_FILES['f']['name']}")` | `FileUploadService::handle($file, ['image/jpeg','image/png'], 2*1024*1024)` |
| **Error** | `ini_set('display_errors', 1)` | `display_errors=0`, custom error handler → log file |
| **Headers** | Default | `header("Content-Security-Policy: ...")` di `bootstrap.php` |
| **Logging** | Tidak ada / `error_log()` sesekali | `AuditLogService` + Monolog-style ke `storage/logs/` |

---

## 7. Rekomendasi Struktur Database Awal

### 7.1 Entity Relationship Diagram (ERD) - Deskripsi Teks

```
[users] 1 ───< 1 [mahasiswa]          (user_id FK, UNIQUE)
[users] 1 ───< 1 [dosen]              (user_id FK, UNIQUE)

[mata_kuliah] 1 ───< M [kelas]        (mata_kuliah_id FK)
[dosen] 1 ───< M [kelas]              (dosen_id FK)

[kelas] 1 ───< M [kelas_mahasiswa]    (kelas_id FK)
[mahasiswa] 1 ───< M [kelas_mahasiswa] (mahasiswa_id FK)

[kelas_mahasiswa] 1 ───< 1 [nilai]    (kelas_mahasiswa_id FK, UNIQUE)

[users] 1 ───< M [audit_log]          (user_id FK, nullable)
```

### 7.2 DDL Lengkap (database/schema.sql)

```sql
-- ============================================================
-- DATABASE: siakad_vuln / siakad_secure
-- ============================================================
CREATE DATABASE IF NOT EXISTS `siakad_vuln` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS `siakad_secure` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `siakad_secure`; -- Contoh untuk secure, vuln sama struktur beda data

-- ------------------------------------------------------------
-- 1. USERS (Login terpusat)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'bcrypt/argon2',
  `role` ENUM('admin','dosen','mahasiswa') NOT NULL,
  `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
  `last_login` TIMESTAMP NULL DEFAULT NULL,
  `failed_login_attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  KEY `idx_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. MAHASISWA
-- ------------------------------------------------------------
CREATE TABLE `mahasiswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `nim` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `telepon` VARCHAR(20) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `angkatan` YEAR DEFAULT NULL,
  `prodi` VARCHAR(50) DEFAULT NULL,
  `foto` VARCHAR(255) NOT NULL DEFAULT 'default.png',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_id` (`user_id`),
  UNIQUE KEY `uq_nim` (`nim`),
  KEY `idx_nama` (`nama`),
  KEY `idx_prodi_angkatan` (`prodi`, `angkatan`),
  CONSTRAINT `fk_mahasiswa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. DOSEN
-- ------------------------------------------------------------
CREATE TABLE `dosen` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `nidn` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `telepon` VARCHAR(20) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `foto` VARCHAR(255) NOT NULL DEFAULT 'default.png',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_id` (`user_id`),
  UNIQUE KEY `uq_nidn` (`nidn`),
  KEY `idx_nama` (`nama`),
  CONSTRAINT `fk_dosen_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. MATA KULIAH
-- ------------------------------------------------------------
CREATE TABLE `mata_kuliah` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_mk` VARCHAR(15) NOT NULL,
  `nama_mk` VARCHAR(100) NOT NULL,
  `sks` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `semester` TINYINT UNSIGNED NOT NULL,
  `prodi` VARCHAR(50) DEFAULT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode_mk` (`kode_mk`),
  KEY `idx_prodi_semester` (`prodi`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. KELAS
-- ------------------------------------------------------------
CREATE TABLE `kelas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_kelas` VARCHAR(20) NOT NULL,
  `mata_kuliah_id` INT UNSIGNED NOT NULL,
  `dosen_id` INT UNSIGNED NOT NULL,
  `hari` ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `ruangan` VARCHAR(20) DEFAULT NULL,
  `kapasitas` SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  `is_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Nilai terkunci (tidak bisa diubah dosen)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode_kelas` (`kode_kelas`),
  KEY `idx_mk_dosen` (`mata_kuliah_id`, `dosen_id`),
  KEY `idx_jadwal` (`hari`, `jam_mulai`),
  CONSTRAINT `fk_kelas_mk` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_kelas_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. KELAS_MAHASISWA (Pivot: Mahasiswa ambil Kelas)
-- ------------------------------------------------------------
CREATE TABLE `kelas_mahasiswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `mahasiswa_id` INT UNSIGNED NOT NULL,
  `tanggal_daftar` DATE NOT NULL DEFAULT (CURRENT_DATE),
  `status` ENUM('aktif','drop','lulus') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kelas_mahasiswa` (`kelas_id`, `mahasiswa_id`),
  KEY `idx_mahasiswa_status` (`mahasiswa_id`, `status`),
  CONSTRAINT `fk_km_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_km_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. NILAI
-- ------------------------------------------------------------
CREATE TABLE `nilai` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_mahasiswa_id` INT UNSIGNED NOT NULL,
  `tugas_1` DECIMAL(5,2) UNSIGNED NOT NULL DEFAULT 0.00,
  `tugas_2` DECIMAL(5,2) UNSIGNED NOT NULL DEFAULT 0.00,
  `uts` DECIMAL(5,2) UNSIGNED NOT NULL DEFAULT 0.00,
  `uas` DECIMAL(5,2) UNSIGNED NOT NULL DEFAULT 0.00,
  `nilai_akhir` DECIMAL(5,2) UNSIGNED NOT NULL DEFAULT 0.00,
  `grade` CHAR(2) DEFAULT NULL,
  `is_finalized` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `updated_by` INT UNSIGNED DEFAULT NULL COMMENT 'user_id dosen/admin yg update terakhir',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kelas_mahasiswa` (`kelas_mahasiswa_id`),
  CONSTRAINT `fk_nilai_km` FOREIGN KEY (`kelas_mahasiswa_id`) REFERENCES `kelas_mahasiswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. AUDIT LOG (Hanya Secure-App)
-- ------------------------------------------------------------
CREATE TABLE `audit_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  `role` VARCHAR(20) DEFAULT NULL,
  `action` VARCHAR(50) NOT NULL COMMENT 'LOGIN, LOGOUT, CREATE_MHS, UPDATE_NILAI, dll',
  `description` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `status` ENUM('success','failed') NOT NULL DEFAULT 'success',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_id`, `action`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. VIEW UNTUK LAPORAN (Contoh)
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW `v_nilai_lengkap` AS
SELECT
  n.`id` AS nilai_id,
  km.`id` AS km_id,
  m.`nim`,
  m.`nama` AS nama_mahasiswa,
  mk.`kode_mk`,
  mk.`nama_mk`,
  mk.`sks`,
  k.`kode_kelas`,
  d.`nama` AS nama_dosen,
  n.`tugas_1`, n.`tugas_2`, n.`uts`, n.`uas`,
  n.`nilai_akhir`, n.`grade`, n.`is_finalized`
FROM `nilai` n
JOIN `kelas_mahasiswa` km ON n.`kelas_mahasiswa_id` = km.`id`
JOIN `mahasiswa` m ON km.`mahasiswa_id` = m.`id`
JOIN `kelas` k ON km.`kelas_id` = k.`id`
JOIN `mata_kuliah` mk ON k.`mata_kuliah_id` = mk.`id`
JOIN `dosen` d ON k.`dosen_id` = d.`id`;
```

### 7.3 Seed Data Minimal (database/seed.sql)

```sql
-- Password default: 'password123' → hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
-- (Ini hash bcrypt untuk string 'password' tapi kita akan generate ulang di seeder PHP)

-- Users
INSERT INTO `users` (`username`, `password_hash`, `role`, `is_active`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('dosen01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', 1),
('dosen02', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', 1),
('mhs001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 1),
('mhs002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 1),
('mhs003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 1);

-- Mahasiswa (user_id 4,5,6)
INSERT INTO `mahasiswa` (`user_id`, `nim`, `nama`, `email`, `angkatan`, `prodi`) VALUES
(4, '2023001', 'Ahmad Fauzi', 'ahmad@student.test', 2023, 'Informatika'),
(5, '2023002', 'Siti Rahayu', 'siti@student.test', 2023, 'Informatika'),
(6, '2023003', 'Budi Santoso', 'budi@student.test', 2023, 'Sistem Informasi');

-- Dosen (user_id 2,3)
INSERT INTO `dosen` (`user_id`, `nidn`, `nama`, `email`) VALUES
(2, '1234567890', 'Dr. Andi Wijaya, M.Kom', 'andi@lecturer.test'),
(3, '0987654321', 'Prof. Siti Aminah, Ph.D', 'siti@lecturer.test');

-- Mata Kuliah
INSERT INTO `mata_kuliah` (`kode_mk`, `nama_mk`, `sks`, `semester`, `prodi`) VALUES
('IF101', 'Pemrograman Web', 3, 3, 'Informatika'),
('IF102', 'Basis Data', 3, 3, 'Informatika'),
('SI201', 'Analisis Sistem', 3, 3, 'Sistem Informasi'),
('UM001', 'Pendidikan Kewarganegaraan', 2, 1, 'Umum');

-- Kelas
INSERT INTO `kelas` (`kode_kelas`, `mata_kuliah_id`, `dosen_id`, `hari`, `jam_mulai`, `jam_selesai`, `ruangan`, `kapasitas`) VALUES
('IF101-A', 1, 1, 'Senin', '08:00:00', '10:30:00', 'Lab. Kom 1', 30),
('IF102-A', 2, 1, 'Rabu', '10:00:00', '12:30:00', 'Lab. Kom 2', 30),
('SI201-A', 3, 2, 'Selasa', '08:00:00', '10:30:00', 'Ruang 301', 35),
('UM001-A', 4, 2, 'Kamis', '13:00:00', '14:30:00', 'Aula', 100);

-- Kelas Mahasiswa (Enrollment)
INSERT INTO `kelas_mahasiswa` (`kelas_id`, `mahasiswa_id`) VALUES
(1, 1), (1, 2), (1, 3),  -- IF101-A: semua mhs
(2, 1), (2, 2),          -- IF102-A: mhs 1,2
(3, 3),                  -- SI201-A: mhs 3
(4, 1), (4, 2), (4, 3);  -- UM001-A: semua mhs

-- Nilai (contoh untuk IF101-A)
INSERT INTO `nilai` (`kelas_mahasiswa_id`, `tugas_1`, `tugas_2`, `uts`, `uas`, `nilai_akhir`, `grade`, `is_finalized`) VALUES
(1, 85, 90, 80, 88, 86.00, 'A', 1),
(2, 70, 75, 65, 72, 70.50, 'B', 1),
(3, 55, 60, 50, 58, 55.75, 'C', 1);
```

> **Catatan:** Di `vulnerable-app`, password disimpan **plaintext** atau `md5()` tanpa salt. Di `secure-app`, gunakan `password_hash()` saat seeder dijalankan (buat script `database/seeder_secure.php`).

---

## 8. Rencana Tahapan Selanjutnya (Ringkasan)

| Tahap | Output Utama | Estimasi |
|-------|--------------|----------|
| **TAHAP 2** | `database/schema.sql` final, `seed.php` (vuln & secure), ERD (drawio/png) | 1-2 hari |
| **TAHAP 3** | Wireframe (Figma/draw.io), Style Guide (warna, tipografi, komponen), Struktur folder final | 1-2 hari |
| **TAHAP 4** | `vulnerable-app` full working (login, dashboard, CRUD per role, sengaja rentan) | 3-5 hari |
| **TAHAP 5** | OWASP ZAP scan, Burp manual, Source code review, `evidence/VULN-XXX/` per finding | 2-3 hari |
| **TAHAP 6** | `documentation/05_hasil_audit.md`, `06_daftar_vulnerability.md` lengkap | 1-2 hari |
| **TAHAP 7** | `secure-app` full working (refactor semua vuln, tambah fitur security) | 3-5 hari |
| **TAHAP 8** | Re-testing skenario sama, `documentation/08_retesting.md`, bukti fix | 1-2 hari |
| **TAHAP 9** | Kompilasi PDF (pandoc/LaTeX), Presentasi PPTX, Demo script | 2-3 hari |

---

## 9. Persetujuan

> **Tim, silakan review dokumen ini.**
> Jika **setuju**, balas dengan **"SETUJU"** atau minta revisi bagian tertentu (misal: "Tambah fitur import CSV di Admin", "Kurangi kolom nilai", "Ganti warna tema").
> Setelah persetujuan, saya lanjut ke **TAHAP 2: Rancangan Database Final & ERD**.

---

*Dokumen ini adalah *living document*. Setiap perubahan arsitektur signifikan harus di-update di sini dan dicatat di `migration_log.md`.*