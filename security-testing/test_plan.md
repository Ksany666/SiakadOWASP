# Security Testing Plan & Re-Testing Guide — SIAKAD Lite

> **Aturan Penting:** Seluruh pengujian hanya dilakukan pada aplikasi lokal (`http://localhost/SIAKAD-OWASP/vulnerable-app/public` dan `http://localhost/SIAKAD-OWASP/secure-app/public`). Jangan memalsukan bukti; simpan screenshot asli hasil pengujian di folder `evidence/VULN-XXX/`.

---

## Daftar Skenario Pengujian (Audit & Re-Testing)

| ID | Kerentanan | Kategori OWASP | Lokasi di `vulnerable-app` | Skenario Uji (Payload / Langkah) | Ekspektasi di `vulnerable-app` | Ekspektasi Re-Testing di `secure-app` |
|---|---|---|---|---|---|---|
| **VULN-01** | SQL Injection (Login Bypass) | A03: Injection | `vulnerable-app/src/auth/login.php` | Masukkan username `' OR 1=1 -- ` dengan password sembarang | Berhasil login sebagai user pertama (Admin) tanpa password valid | Login ditolak (Prepared Statement), percobaan dicatat di `audit_log` |
| **VULN-02** | SQL Injection (Search Mahasiswa) | A03: Injection | `vulnerable-app/public/admin/mahasiswa.php` | Cari dengan keyword `' UNION SELECT ...` atau `' OR '1'='1` | Menampilkan seluruh data atau error SQL mentah | Query aman dengan `LIKE ?`, hanya mencari literal string |
| **VULN-03** | Reflected & Stored XSS | A03: Injection | `mahasiswa.php` (search), `profil.php` (nama/alamat) | Input `<script>alert('XSS')</script>` di kolom search atau nama profil | Pop-up alert muncul di browser | Script tampil sebagai teks biasa karena `e()` / `htmlspecialchars()` |
| **VULN-04** | IDOR (Akses Nilai Mahasiswa Lain) | A01: Broken Access Control | `vulnerable-app/public/mahasiswa/nilai.php` | Login sebagai `mhs001`, ubah URL menjadi `?mhs_id=2` | Menampilkan KHS milik mahasiswa lain (`mhs002`) | Tetap menampilkan KHS milik `mhs001` & mencatat `ACCESS_DENIED` di `audit_log` |
| **VULN-05** | Missing Function Level Access Control / IDOR Kelas Dosen | A01: Broken Access Control | `vulnerable-app/public/dosen/kelas.php`, `dosen/nilai.php` | Login sebagai `dosen01`, ubah `?kelas_id=3` (milik `dosen02`) | Dosen bisa melihat/mengubah nilai kelas dosen lain | Ditolak dengan pesan error & tercatat di `audit_log` |
| **VULN-06** | Business Logic Flaw (Edit Nilai Terkunci) | A04: Insecure Design | `vulnerable-app/public/dosen/nilai.php` | Admin mengunci kelas (`is_locked=1`), lalu dosen POST ubah nilai | Nilai tetap berubah meski kelas terkunci | Ditolak server-side (`Nilai untuk kelas ini sudah dikunci oleh Admin`) |
| **VULN-07** | Cross-Site Request Forgery (CSRF) | A01 / A04 | Semua form POST di `vulnerable-app` | Kirim form POST dari origin eksternal tanpa token CSRF | Aksi (mis. hapus/edit data, ganti password) berhasil dieksekusi | Ditolak dengan HTTP `419 CSRF_FAILED` |
| **VULN-08** | Cryptographic Failures (MD5 Tanpa Salt) | A02: Cryptographic Failures | `users.password_hash` di `siakad_vuln` | Cek tabel `users` via phpMyAdmin | Password tersimpan dalam hash MD5 32 karakter (mudah di-crack) | Password menggunakan `bcrypt` (`$2y$12$...`) via `password_hash()` |
| **VULN-09** | Unrestricted File Upload (RCE Risk) | A04 / A05 | `vulnerable-app/public/profil.php` | Upload file `.php` (mis. `info.php` berisi `<?php phpinfo(); ?>`) lalu akses `/uploads/info.php` | File `.php` tersimpan di `public/uploads/` dan dapat dieksekusi | Upload ditolak (validasi MIME `finfo`, ekstensi whitelist, rename acak, disimpan di `storage/uploads/` di luar webroot) |
| **VULN-10** | Authentication & Session Failures | A07: Auth Failures | `vulnerable-app/src/config/app.php`, `login.php` | Cek cookie `PHPSESSID` di DevTools (HttpOnly/SameSite) & brute force login | Cookie `HttpOnly=false`, Session ID tidak berubah setelah login, tidak ada lockout | Cookie `HttpOnly=1`, `SameSite=Lax`, `session_regenerate_id(true)`, lockout setelah gagal login |
| **VULN-11** | Security Misconfiguration & Verbose Error | A05: Security Misconfiguration | Response HTTP Header & error SQL | Cek header respons di DevTools / Burp Suite; picu error SQL | Tidak ada `CSP`, `X-Frame-Options`, `X-Content-Type-Options`; stack trace tampil | Header keamanan lengkap aktif, `display_errors=0`, error log ke file |
| **VULN-12** | Security Logging & Monitoring Failures | A09: Logging Failures | Seluruh aktivitas sensitif | Lakukan login gagal berulang & percobaan akses ilegal | Tidak ada catatan di database maupun log audit | Seluruh event tercatat di tabel `audit_log` & dapat dipantau di `/admin/audit.php` |

---

## Panduan Pengujian dengan Tools
1. **OWASP ZAP:** Jalankan Automated Scan ke `http://localhost/SIAKAD-OWASP/vulnerable-app/public/` lalu bandingkan alert-nya dengan scan ke `secure-app/public/`.
2. **Burp Suite Community:** Gunakan Intercept & Repeater untuk menguji `VULN-01`, `VULN-04`, `VULN-06`, `VULN-07`, dan `VULN-09`.
3. **Browser DevTools:** Cek tab *Network* (HTTP Security Headers), *Application → Cookies* (`HttpOnly`, `SameSite`), dan *Console* (XSS).
