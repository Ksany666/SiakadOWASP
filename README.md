# SIAKAD Lite — OWASP Security Audit & Remediation

Aplikasi Sistem Informasi Akademik (SIAKAD Lite) berbasis **PHP Native** dan **MySQL** yang dibangun dalam dua versi terpisah (`vulnerable-app` dan `secure-app`) untuk simulasi audit keamanan OWASP Top 10.

## Struktur Project

```
SIAKAD-OWASP/
├── vulnerable-app/       # Versi rentan untuk simulasi audit
├── secure-app/           # Versi aman hasil remediasi
├── database/             # schema.sql, seeder_vuln.php, seeder_secure.php
├── security-testing/     # Skenario pengujian & re-testing (test_plan.md)
├── evidence/             # Folder penyimpanan screenshot bukti audit
├── documentation/        # Analisis kebutuhan, rancangan DB, template laporan
├── presentation/         # Materi slide & script live demo
└── README.md
```

## Cara Menjalankan di Laragon (Windows 11)

1. Pastikan folder berada di `C:\laragon\www\SIAKAD-OWASP`.
2. Jalankan **Apache** dan **MySQL** di Laragon.
3. Import database melalui **phpMyAdmin** (`http://localhost/phpmyadmin`) atau MySQL CLI menggunakan file `database/schema.sql`.
4. Jalankan seeder melalui browser atau terminal PHP:
   - `http://localhost/SIAKAD-OWASP/database/seeder_vuln.php`
   - `http://localhost/SIAKAD-OWASP/database/seeder_secure.php`
5. Akses aplikasi:
   - **Vulnerable App:** `http://localhost/SIAKAD-OWASP/vulnerable-app/public/login.php`
   - **Secure App:** `http://localhost/SIAKAD-OWASP/secure-app/public/login.php`

## Akun Default (Password: `password123`)

| Role | Username |
|---|---|
| Admin | `admin` |
| Dosen | `dosen01`, `dosen02` |
| Mahasiswa | `mhs001`, `mhs002`, `mhs003` |

## Dokumen Pendukung
- Analisis Kebutuhan: [01_analisis_kebutuhan.md](file:///C:/laragon/www/SIAKAD-OWASP/documentation/01_analisis_kebutuhan.md)
- Rancangan Database: [02_rancangan_database.md](file:///C:/laragon/www/SIAKAD-OWASP/documentation/02_rancangan_database.md)
- Template Laporan Audit: [03_template_laporan_audit.md](file:///C:/laragon/www/SIAKAD-OWASP/documentation/03_template_laporan_audit.md)
- Rencana Pengujian: [test_plan.md](file:///C:/laragon/www/SIAKAD-OWASP/security-testing/test_plan.md)
- Slide & Script Demo: [slide_deck.md](file:///C:/laragon/www/SIAKAD-OWASP/presentation/slide_deck.md)
