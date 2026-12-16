# Rancangan Database & Relasi Tabel — SIAKAD Lite

## 1. Daftar Database
Aplikasi menggunakan dua database terpisah di MySQL (InnoDB, `utf8mb4_unicode_ci`) untuk mencegah kontaminasi data selama audit:
- `siakad_vuln` — digunakan oleh `vulnerable-app`
- `siakad_secure` — digunakan oleh `secure-app`

## 2. Entity Relationship Diagram (Relasi Antar Tabel)

```
users (1) ──────── (1) mahasiswa
users (1) ──────── (1) dosen
users (1) ──────── (M) audit_log   (khusus secure-app)

mata_kuliah (1) ── (M) kelas
dosen (1) ──────── (M) kelas

kelas (1) ──────── (M) kelas_mahasiswa
mahasiswa (1) ──── (M) kelas_mahasiswa

kelas_mahasiswa (1) ── (1) nilai
```

## 3. Ringkasan Tabel

| Tabel | Fungsi | Kolom Kunci & Catatan Keamanan |
|---|---|---|
| `users` | Autentikasi terpusat | `username` (UNIQUE), `password_hash` (MD5 di vuln vs bcrypt di secure), `role`, `failed_login_attempts`, `locked_until` |
| `mahasiswa` | Profil mahasiswa | `user_id` (FK → `users.id`), `nim` (UNIQUE), `nama`, `email`, `telepon`, `alamat`, `angkatan`, `prodi`, `foto` |
| `dosen` | Profil dosen | `user_id` (FK → `users.id`), `nidn` (UNIQUE), `nama`, `email`, `telepon`, `alamat`, `foto` |
| `mata_kuliah` | Master mata kuliah | `kode_mk` (UNIQUE), `nama_mk`, `sks`, `semester`, `prodi` |
| `kelas` | Jadwal & pengampu kelas | `kode_kelas` (UNIQUE), `mata_kuliah_id` (FK), `dosen_id` (FK), `hari`, `jam_mulai`, `jam_selesai`, `ruangan`, `is_locked` |
| `kelas_mahasiswa` | Enrollment mahasiswa ke kelas | `kelas_id` (FK), `mahasiswa_id` (FK), `status` (`aktif`, `drop`, `lulus`) |
| `nilai` | Komponen & hasil nilai | `kelas_mahasiswa_id` (FK UNIQUE), `tugas_1`, `tugas_2`, `uts`, `uas`, `nilai_akhir`, `grade`, `is_finalized` |
| `audit_log` | Pencatatan aktivitas keamanan | `user_id`, `username`, `role`, `action`, `description`, `ip_address`, `user_agent`, `status`, `created_at` |

Skema lengkap tersedia di [schema.sql](file:///C:/laragon/www/SIAKAD-OWASP/database/schema.sql), serta seeder di [seeder_vuln.php](file:///C:/laragon/www/SIAKAD-OWASP/database/seeder_vuln.php) dan [seeder_secure.php](file:///C:/laragon/www/SIAKAD-OWASP/database/seeder_secure.php).
