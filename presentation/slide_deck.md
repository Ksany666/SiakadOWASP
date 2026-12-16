# Materi Presentasi & Script Demo — SIAKAD Lite (OWASP Security Audit)

---

## Slide 1: Judul
- **Judul:** Audit Keamanan & Remediasi Aplikasi Web SIAKAD Lite Berbasis OWASP Top 10
- **Mata Kuliah:** Keamanan Web
- **Teknologi:** PHP Native 8.x, MySQL, Bootstrap 5, Laragon, OWASP ZAP, Burp Suite

## Slide 2: Latar Belakang & Tujuan
- Sistem informasi akademik menyimpan data sensitif (identitas mahasiswa/dosen, nilai, kredensial).
- Tujuan proyek:
  1. Membangun aplikasi SIAKAD fungsional (Admin, Dosen, Mahasiswa).
  2. Mensimulasikan kerentanan OWASP Top 10 pada `vulnerable-app`.
  3. Mengaudit dengan ZAP, Burp Suite, DevTools, dan Source Code Review.
  4. Memperbaiki seluruh kerentanan pada `secure-app` dan membuktikan lewat *re-testing*.

## Slide 3: Arsitektur & Fitur Aplikasi
- **3 Role:** Admin (CRUD master data, pengguna, nilai, audit log), Dosen (kelas diampu, input nilai), Mahasiswa (jadwal, mata kuliah, KHS, profil).
- **2 Versi Terpisah:** `vulnerable-app` (`siakad_vuln`) vs `secure-app` (`siakad_secure`).

## Slide 4: Metodologi Audit
- **Automated Scan:** OWASP ZAP
- **Manual Interception:** Burp Suite Community (Repeater / Intercept)
- **Inspection:** Browser DevTools (Cookies, Headers, Console)
- **White-box:** Source Code Review

## Slide 5: Temuan Utama pada `vulnerable-app`
1. **A03 Injection:** SQL Injection (Login & Search) + Reflected/Stored XSS.
2. **A01 Broken Access Control:** IDOR pada KHS Mahasiswa (`?mhs_id=`) & Kelas Dosen (`?kelas_id=`), serta tidak ada proteksi CSRF.
3. **A04 Insecure Design:** Dosen dapat mengubah nilai meski kelas sudah dikunci (`is_locked=1`).
4. **A02/A05/A07/A09:** MD5 tanpa salt, Unrestricted File Upload, `HttpOnly=0`, tidak ada Security Headers, dan tidak ada Audit Log.

## Slide 6: Remediasi pada `secure-app`
- PDO Prepared Statements & `password_hash()` (bcrypt).
- Middleware RBAC (`requireRole()`, ownership check, lock check).
- CSRF Synchronizer Token (`csrfField()` + `csrfVerifyOrFail()`).
- Output escaping `e()` + Security Headers (CSP, X-Frame-Options, nosniff).
- `FileUploadService` (validasi MIME `finfo`, whitelist ekstensi, simpan di luar webroot).
- `AuditLogService` + halaman `/admin/audit.php`.

## Slide 7: Perbandingan & Kesimpulan
- Tampilkan tabel perbandingan `vulnerable-app` vs `secure-app` dan hasil *re-testing*.

---

## Script Live Demo (Urutan Demonstrasi 5-7 Menit)
1. **Login Bypass (SQLi):**
   - Buka `vulnerable-app/public/login.php`, masukkan `' OR 1=1 -- ` → berhasil masuk sebagai Admin.
   - Ulangi di `secure-app/public/login.php` → ditolak + tercatat di Audit Log.
2. **IDOR KHS Mahasiswa:**
   - Login sebagai `mhs001` di `vulnerable-app`, buka `mahasiswa/nilai.php?mhs_id=2` → nilai `mhs002` tampil.
   - Ulangi di `secure-app` → tetap menampilkan nilai `mhs001` dan mencatat `ACCESS_DENIED`.
3. **XSS & Security Headers:**
   - Uji search `<script>alert(1)</script>` di `admin/mahasiswa.php` pada kedua versi.
4. **Tunjukkan Audit Log Viewer:**
   - Login sebagai Admin di `secure-app`, buka menu **Audit Log** untuk memperlihatkan seluruh jejak percobaan serangan tadi terekam real-time.
