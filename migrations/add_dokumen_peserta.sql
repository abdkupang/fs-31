-- ================================================================
-- Migration: Tambah tabel dokumen_peserta
-- Tanggal: 2026-02-15
-- Deskripsi: Tabel untuk upload dokumen sertifikat dan raport
--            peserta didik. Dokumen dapat dilihat oleh wali terkait
--            melalui relasi peserta_didik.id_wali
-- ================================================================

CREATE TABLE IF NOT EXISTS `dokumen_peserta` (
  `id_dokumen` int NOT NULL AUTO_INCREMENT,
  `id_peserta` int NOT NULL,
  `jenis_dokumen` enum('sertifikat','raport') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `nama_file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `path_file` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_file` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ukuran_file` int DEFAULT NULL,
  `periode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Contoh: Semester 1 2025/2026',
  `tanggal_terbit` date DEFAULT NULL,
  `uploaded_by` int DEFAULT NULL,
  `status` enum('aktif','arsip') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_dokumen`),
  KEY `id_peserta` (`id_peserta`),
  KEY `uploaded_by` (`uploaded_by`),
  KEY `jenis_dokumen` (`jenis_dokumen`),
  CONSTRAINT `dokumen_peserta_ibfk_1` FOREIGN KEY (`id_peserta`) REFERENCES `peserta_didik` (`id_peserta`) ON DELETE CASCADE,
  CONSTRAINT `dokumen_peserta_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `user` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- QUERY untuk wali melihat dokumen peserta didiknya:
--
-- SELECT d.* FROM dokumen_peserta d
-- JOIN peserta_didik p ON d.id_peserta = p.id_peserta
-- WHERE p.id_wali = :id_wali AND d.status = 'aktif'
-- ORDER BY d.created_at DESC;
-- ================================================================
