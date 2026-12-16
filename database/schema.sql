-- ============================================================
-- SIAKAD Lite - Database Schema
-- Compatible with: MySQL 8.0+ / MariaDB 10.5+
-- Charset: utf8mb4, Collation: utf8mb4_unicode_ci
-- Engine: InnoDB
-- ============================================================

-- Create databases for both versions
CREATE DATABASE IF NOT EXISTS `siakad_vuln` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS `siakad_secure` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================
-- USE siakad_secure (structure identical, data differs)
-- ============================================================
USE `siakad_secure`;

-- ------------------------------------------------------------
-- 1. USERS - Central authentication table
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'bcrypt/argon2 hash',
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
-- 2. MAHASISWA - Student profile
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
-- 3. DOSEN - Lecturer profile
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
-- 4. MATA_KULIAH - Course master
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
-- 5. KELAS - Class (Course + Lecturer + Schedule)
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
  `is_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Grade locked (cannot be modified by lecturer)',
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
-- 6. KELAS_MAHASISWA - Enrollment (Many-to-Many)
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
-- 7. NILAI - Grades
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
  `updated_by` INT UNSIGNED DEFAULT NULL COMMENT 'user_id of lecturer/admin who last updated',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kelas_mahasiswa` (`kelas_mahasiswa_id`),
  CONSTRAINT `fk_nilai_km` FOREIGN KEY (`kelas_mahasiswa_id`) REFERENCES `kelas_mahasiswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. AUDIT_LOG - Security audit trail (secure-app only)
-- ------------------------------------------------------------
CREATE TABLE `audit_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  `role` VARCHAR(20) DEFAULT NULL,
  `action` VARCHAR(50) NOT NULL COMMENT 'LOGIN, LOGOUT, CREATE_MHS, UPDATE_NILAI, etc',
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
-- 9. VIEW: Complete grade report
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

-- ------------------------------------------------------------
-- 10. VIEW: Student schedule
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW `v_jadwal_mahasiswa` AS
SELECT
  m.`nim`,
  m.`nama` AS nama_mahasiswa,
  k.`hari`,
  k.`jam_mulai`,
  k.`jam_selesai`,
  k.`ruangan`,
  mk.`kode_mk`,
  mk.`nama_mk`,
  mk.`sks`,
  d.`nama` AS nama_dosen,
  k.`kode_kelas`
FROM `kelas_mahasiswa` km
JOIN `mahasiswa` m ON km.`mahasiswa_id` = m.`id`
JOIN `kelas` k ON km.`kelas_id` = k.`id`
JOIN `mata_kuliah` mk ON k.`mata_kuliah_id` = mk.`id`
JOIN `dosen` d ON k.`dosen_id` = d.`id`
WHERE km.`status` = 'aktif'
ORDER BY FIELD(k.`hari`, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.`jam_mulai`;

-- ------------------------------------------------------------
-- 11. VIEW: Lecturer schedule
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW `v_jadwal_dosen` AS
SELECT
  d.`nidn`,
  d.`nama` AS nama_dosen,
  k.`hari`,
  k.`jam_mulai`,
  k.`jam_selesai`,
  k.`ruangan`,
  mk.`kode_mk`,
  mk.`nama_mk`,
  mk.`sks`,
  k.`kode_kelas`,
  COUNT(km.`mahasiswa_id`) AS jumlah_mahasiswa
FROM `kelas` k
JOIN `mata_kuliah` mk ON k.`mata_kuliah_id` = mk.`id`
JOIN `dosen` d ON k.`dosen_id` = d.`id`
LEFT JOIN `kelas_mahasiswa` km ON k.`id` = km.`kelas_id` AND km.`status` = 'aktif'
GROUP BY k.`id`
ORDER BY FIELD(k.`hari`, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.`jam_mulai`;