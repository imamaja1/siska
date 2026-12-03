-- SISKA: Skema database modul Dukungan / Tiket Bantuan & Komplain
-- Referensi menu: Meja Kerja Tiket, Kategori & Form Dinamis, Tiket Bantuan Saya, Buat Tiket Baru
-- Aman dijalankan ulang (menggunakan CREATE TABLE IF NOT EXISTS dan INSERT IGNORE).

SET NAMES utf8mb4;

-- 1. Master kategori tiket & konfigurasi Form Builder Dinamis
CREATE TABLE IF NOT EXISTS `tiket_kategori` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_kategori` VARCHAR(150) NOT NULL,
    `kode_prefix` VARCHAR(10) NOT NULL,
    `tipe_alur` ENUM('incident', 'feature') NOT NULL DEFAULT 'incident',
    `deskripsi` TEXT NULL,
    `form_fields` LONGTEXT NULL COMMENT 'JSON konfigurasi field dinamis',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tiket_kategori_prefix` (`kode_prefix`),
    KEY `idx_tiket_kategori_active` (`is_active`, `nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Data utama tiket
CREATE TABLE IF NOT EXISTS `tiket` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nomor_tiket` VARCHAR(30) NOT NULL,
    `kategori_id` INT UNSIGNED NOT NULL,
    `judul` VARCHAR(255) NOT NULL,
    `urgensi` ENUM('rendah', 'sedang', 'tinggi', 'mendesak') NOT NULL DEFAULT 'sedang',
    `status` VARCHAR(30) NOT NULL DEFAULT 'OPEN',
    `user_type` ENUM('admin', 'dosen', 'mahasiswa') NOT NULL,
    `user_id` VARCHAR(50) NOT NULL COMMENT 'NIM / kode_dosen / kode_pengguna atau id admin',
    `user_nama` VARCHAR(150) NOT NULL,
    `user_email` VARCHAR(150) NULL DEFAULT NULL,
    `deskripsi` TEXT NOT NULL,
    `lampiran` VARCHAR(255) NULL DEFAULT NULL,
    `custom_fields_data` LONGTEXT NULL COMMENT 'JSON nilai field dinamis dari pelapor',
    `catatan_internal` TEXT NULL,
    `alasan_penolakan` TEXT NULL,
    `solved_at` DATETIME NULL DEFAULT NULL,
    `closed_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tiket_nomor` (`nomor_tiket`),
    KEY `idx_tiket_kategori` (`kategori_id`),
    KEY `idx_tiket_status` (`status`),
    KEY `idx_tiket_urgensi` (`urgensi`),
    KEY `idx_tiket_user` (`user_type`, `user_id`),
    CONSTRAINT `fk_tiket_kategori`
        FOREIGN KEY (`kategori_id`) REFERENCES `tiket_kategori` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Thread pesan / diskusi tiket
CREATE TABLE IF NOT EXISTS `tiket_pesan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tiket_id` INT UNSIGNED NOT NULL,
    `pengirim_type` ENUM('admin', 'dosen', 'mahasiswa') NOT NULL,
    `pengirim_id` VARCHAR(50) NOT NULL,
    `pengirim_nama` VARCHAR(150) NOT NULL,
    `pesan` TEXT NOT NULL,
    `lampiran` VARCHAR(255) NULL DEFAULT NULL,
    `is_internal` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_tiket_pesan_tiket_internal` (`tiket_id`, `is_internal`, `created_at`),
    CONSTRAINT `fk_tiket_pesan_tiket`
        FOREIGN KEY (`tiket_id`) REFERENCES `tiket` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Riwayat perubahan status tiket
CREATE TABLE IF NOT EXISTS `tiket_riwayat_status` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tiket_id` INT UNSIGNED NOT NULL,
    `status_lama` VARCHAR(30) NULL DEFAULT NULL,
    `status_baru` VARCHAR(30) NOT NULL,
    `diubah_oleh_id` VARCHAR(50) NOT NULL,
    `diubah_oleh_nama` VARCHAR(150) NOT NULL,
    `keterangan` TEXT NULL,
    `created_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_tiket_riwayat_tiket` (`tiket_id`, `created_at`),
    CONSTRAINT `fk_tiket_riwayat_tiket`
        FOREIGN KEY (`tiket_id`) REFERENCES `tiket` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed kategori awal (aman dijalankan ulang karena kode_prefix UNIQUE)
INSERT IGNORE INTO `tiket_kategori`
    (`nama_kategori`, `kode_prefix`, `tipe_alur`, `deskripsi`, `form_fields`, `is_active`, `created_at`, `updated_at`)
VALUES
    (
        'Kendala Sistem / Bug',
        'BUG',
        'incident',
        'Laporan error, bug tampilan, atau fitur yang tidak berfungsi semestinya.',
        '[{"name":"url_menu","label":"Halaman / Menu Terkait","type":"text","required":true,"placeholder":"Contoh: KRS / Input Nilai"},{"name":"langkah_reproduksi","label":"Langkah Kejadian Error","type":"textarea","required":false,"placeholder":"Jelaskan urutan klik hingga error muncul"}]',
        1,
        NOW(),
        NOW()
    ),
    (
        'Bantuan Operasional & Akun',
        'SUP',
        'incident',
        'Pertanyaan penggunaan sistem, reset akses, atau kendala administrasi data.',
        '[]',
        1,
        NOW(),
        NOW()
    ),
    (
        'Usulan Fitur Baru',
        'REQ',
        'feature',
        'Permintaan pengembangan fitur atau penyempurnaan alur kerja SISKA.',
        '[{"name":"manfaat_fitur","label":"Tujuan & Manfaat Fitur","type":"textarea","required":true,"placeholder":"Jelaskan kebutuhan dan dampak yang diharapkan"}]',
        1,
        NOW(),
        NOW()
    );
