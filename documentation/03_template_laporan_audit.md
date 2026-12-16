# Laporan Audit Keamanan & Remediasi — SIAKAD Lite (OWASP Top 10)

> **Catatan:** Lengkapi bagian **[BUKTI AKTUAL / SCREENSHOT]** setelah Anda menjalankan pengujian langsung di Laragon menggunakan OWASP ZAP, Burp Suite, dan Browser DevTools.

---

## 1. Ringkasan Eksekutif
- **Objek Audit:** SIAKAD Lite (`vulnerable-app` vs `secure-app`), PHP Native + MySQL (Laragon lokal).
- **Metode Audit:** Source Code Review, Pengujian Manual, Browser DevTools, Burp Suite Community, dan OWASP ZAP.
- **Tujuan:** Mengidentifikasi kerentanan OWASP Top 10 pada `vulnerable-app`, melakukan remediasi pada `secure-app`, dan membuktikan efektivitas perbaikan melalui *re-testing* dengan skenario yang sama.

---

## 2. Daftar Temuan Vulnerability (`vulnerable-app`)

### VULN-01: SQL Injection pada Form Login
1. **ID Vulnerability:** `VULN-01`
2. **Nama Vulnerability:** SQL Injection (Authentication Bypass)
3. **Kategori OWASP:** A03:2021 — Injection
4. **Lokasi Kerentanan:** `vulnerable-app/src/auth/login.php`
5. **Penyebab:** Input `$username` digabungkan langsung ke string query SQL tanpa Prepared Statement.
6. **Tingkat Risiko:** Critical
7. **Skenario Pengujian:** Masukkan payload `' OR 1=1 -- ` pada field username dengan password sembarang.
8. **Bukti Aktual:** *[Tempel screenshot request/response Burp Suite atau tampilan berhasil login sebagai admin di sini]*
9. **Dampak:** Penyerang dapat masuk ke akun Admin atau akun pengguna mana pun tanpa mengetahui password.
10. **Rekomendasi Perbaikan:** Gunakan PDO Prepared Statements (`prepare()` + `execute([$username])`) dan verifikasi password dengan `password_verify()`.

### VULN-02: Cross-Site Scripting (Reflected & Stored XSS)
1. **ID Vulnerability:** `VULN-02`
2. **Nama Vulnerability:** Reflected & Stored XSS
3. **Kategori OWASP:** A03:2021 — Injection
4. **Lokasi Kerentanan:** `vulnerable-app/public/admin/mahasiswa.php`, `vulnerable-app/public/profil.php`
5. **Penyebab:** Output variabel langsung dicetak menggunakan `<?= $var ?>` tanpa escaping HTML.
6. **Tingkat Risiko:** High
7. **Skenario Pengujian:** Masukkan `<script>alert('XSS')</script>` pada kolom pencarian atau nama profil.
8. **Bukti Aktual:** *[Tempel screenshot pop-up alert XSS dan inspect element di Browser DevTools]*
9. **Dampak:** Pencurian cookie session (karena `HttpOnly=0`), defacement halaman, atau eksekusi aksi atas nama korban.
10. **Rekomendasi Perbaikan:** Escape seluruh output dengan `htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` melalui helper `e()` dan aktifkan `Content-Security-Policy` + `HttpOnly` cookie.

### VULN-03: Insecure Direct Object Reference (IDOR)
1. **ID Vulnerability:** `VULN-03`
2. **Nama Vulnerability:** IDOR pada Halaman KHS & Kelas Dosen
3. **Kategori OWASP:** A01:2021 — Broken Access Control
4. **Lokasi Kerentanan:** `vulnerable-app/public/mahasiswa/nilai.php`, `vulnerable-app/public/dosen/kelas.php`, `vulnerable-app/public/dosen/nilai.php`
5. **Penyebab:** Parameter `$_GET['mhs_id']` dan `$_GET['kelas_id']` / `$_POST['kelas_mahasiswa_id']` langsung dipakai tanpa validasi kepemilikan (*ownership check*).
6. **Tingkat Risiko:** High
7. **Skenario Pengujian:** Login sebagai `mhs001`, ubah URL ke `mahasiswa/nilai.php?mhs_id=2`.
8. **Bukti Aktual:** *[Tempel screenshot tampilan KHS mahasiswa lain & URL bar / Burp Repeater]*
9. **Dampak:** Kebocoran data nilai akademik mahasiswa lain dan potensi manipulasi nilai kelas dosen lain.
10. **Rekomendasi Perbaikan:** Selalu ambil `mahasiswa_id` atau `dosen_id` dari session pengguna yang login dan validasi kepemilikan di server.

### VULN-04: Unrestricted File Upload (Remote Code Execution Risk)
1. **ID Vulnerability:** `VULN-04`
2. **Nama Vulnerability:** Unrestricted File Upload
3. **Kategori OWASP:** A04:2021 — Insecure Design / A05:2021 — Security Misconfiguration
4. **Lokasi Kerentanan:** `vulnerable-app/public/profil.php`
5. **Penyebab:** File upload tidak memvalidasi MIME type/ekstensi, menggunakan nama file asli, dan menyimpannya di folder `public/uploads/` yang dapat diakses langsung oleh Apache.
6. **Tingkat Risiko:** Critical
7. **Skenario Pengujian:** Upload file `.php` sederhana melalui halaman Profil Saya lalu akses URL `/vulnerable-app/public/uploads/<nama_file>.php`.
8. **Bukti Aktual:** *[Tempel screenshot upload berhasil dan eksekusi file di browser]*
9. **Dampak:** Eksekusi kode PHP arbitrer di server (RCE) dan pengambilalihan sistem.
10. **Rekomendasi Perbaikan:** Validasi MIME type dengan `finfo`, batasi ekstensi (`jpg, png, gif, webp`), batasi ukuran (maks 2MB), rename file secara acak (`bin2hex(random_bytes(16))`), dan simpan di luar `public/` (`storage/uploads/`).

### VULN-05: Missing CSRF Protection & Insecure Design (Grade Lock Bypass)
1. **ID Vulnerability:** `VULN-05`
2. **Nama Vulnerability:** Missing CSRF Token & Business Logic Flaw
3. **Kategori OWASP:** A01:2021 / A04:2021
4. **Lokasi Kerentanan:** Seluruh form POST `vulnerable-app` & `vulnerable-app/public/dosen/nilai.php`
5. **Penyebab:** Tidak ada validasi token CSRF dan handler input nilai dosen tidak memeriksa kolom `kelas.is_locked`.
6. **Tingkat Risiko:** High
7. **Skenario Pengujian:** Kirim POST tanpa token CSRF atau ubah nilai saat kelas berstatus `Terkunci`.
8. **Bukti Aktual:** *[Tempel screenshot Burp Repeater / hasil perubahan nilai saat kelas terkunci]*
9. **Dampak:** Aksi sensitif dapat dipicu paksa dari situs eksternal; dosen dapat mengubah nilai yang sudah difinalisasi admin.
10. **Rekomendasi Perbaikan:** Terapkan `csrfField()` + `csrfVerifyOrFail()` di semua POST handler dan validasi `is_locked === 0` di server.

### VULN-06: Cryptographic, Session, Misconfiguration & Logging Failures
1. **ID Vulnerability:** `VULN-06`
2. **Nama Vulnerability:** Weak Password Hash (MD5), Insecure Session, Missing Security Headers, No Audit Log
3. **Kategori OWASP:** A02, A05, A07, A09
4. **Lokasi Kerentanan:** `vulnerable-app/src/config/app.php`, tabel `users`
5. **Penyebab:** Password memakai `md5()` tanpa salt, `display_errors=1`, cookie tanpa `HttpOnly`/`SameSite`, tidak ada header keamanan (`CSP`, `X-Frame-Options`), dan tidak ada `audit_log`.
6. **Tingkat Risiko:** High
7. **Skenario Pengujian:** Inspeksi tabel `users` di phpMyAdmin dan response header di Browser DevTools / OWASP ZAP.
8. **Bukti Aktual:** *[Tempel screenshot phpMyAdmin, DevTools Network Headers, dan hasil scan OWASP ZAP]*
9. **Dampak:** Hash password mudah dipecahkan, session rentan dicuri via XSS, aplikasi rentan clickjacking, dan insiden tidak dapat dilacak.
10. **Rekomendasi Perbaikan:** Gunakan `password_hash(..., PASSWORD_BCRYPT)`, `session_regenerate_id(true)`, `HttpOnly=1`, `SameSite=Lax`, security headers di `app.php`, dan `AuditLogService`.

---

## 3. Perbandingan `vulnerable-app` vs `secure-app`

| Aspek Keamanan | `vulnerable-app` | `secure-app` |
|---|---|---|
| **Query Database** | `mysqli->query()` dengan concatenating string | PDO Prepared Statements (`?`) |
| **Password Hashing** | `md5()` tanpa salt | `password_hash()` (bcrypt cost 12) + `password_verify()` |
| **Access Control** | Cek role dasar, rentan IDOR | Middleware `requireRole()`, `owns()`, & ownership check |
| **CSRF Protection** | Tidak ada | Synchronizer Token (`csrfField()` + `csrfVerifyOrFail()`) |
| **XSS Protection** | Output langsung (`<?= $var ?>`) | Escaping `e()` (`htmlspecialchars`) + CSP Header |
| **File Upload** | Bebas ekstensi, masuk `public/uploads/` | Whitelist MIME & ekstensi, rename acak, di `storage/uploads/` |
| **Session Security** | `HttpOnly=0`, tanpa regenerate ID | `HttpOnly=1`, `SameSite=Lax`, `use_strict_mode=1`, regenerate ID |
| **Error & Logging** | `display_errors=1`, tanpa audit log | `display_errors=0`, log error ke file, tabel `audit_log` + Viewer |

---

## 4. Hasil Re-Testing (`secure-app`)
*[Isi tabel di bawah dengan hasil eksekusi aktual setelah Anda menguji ulang seluruh skenario VULN-01 s/d VULN-06 pada `secure-app`]*

| ID | Skenario | Hasil di `vulnerable-app` | Hasil Re-Testing di `secure-app` | Bukti Screenshot |
|---|---|---|---|---|
| VULN-01 | SQLi Login | Rentan | *[Diisi setelah uji]* | `evidence/retest-01.png` |
| VULN-02 | XSS | Rentan | *[Diisi setelah uji]* | `evidence/retest-02.png` |
| VULN-03 | IDOR | Rentan | *[Diisi setelah uji]* | `evidence/retest-03.png` |
| VULN-04 | File Upload | Rentan | *[Diisi setelah uji]* | `evidence/retest-04.png` |
| VULN-05 | CSRF & Lock | Rentan | *[Diisi setelah uji]* | `evidence/retest-05.png` |
| VULN-06 | Crypto/Header/Log | Rentan | *[Diisi setelah uji]* | `evidence/retest-06.png` |

---

## 5. Kesimpulan & Rekomendasi
Seluruh fitur fungsional SIAKAD Lite (Admin, Dosen, Mahasiswa) tetap berjalan normal pada `secure-app` setelah penerapan kontrol keamanan berlapis. Untuk pengembangan lanjutan menuju produksi, disarankan mengaktifkan HTTPS (`session.cookie_secure = 1` dan HSTS), rotasi kredensial database, serta pemantauan berkala terhadap `audit_log`.
