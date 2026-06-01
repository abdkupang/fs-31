-- Migrasi: Tambah kolom sub-skor per kategori di tabel penilaian_kemampuan
-- Teknik sub-scores
ALTER TABLE `penilaian_kemampuan`
  ADD COLUMN `nilai_kontrol_bola` decimal(5,2) DEFAULT NULL AFTER `skor_shooting`,
  ADD COLUMN `nilai_melewati_lawan` decimal(5,2) DEFAULT NULL AFTER `nilai_kontrol_bola`,
  ADD COLUMN `nilai_kelincahan_bola` decimal(5,2) DEFAULT NULL AFTER `nilai_melewati_lawan`,
  ADD COLUMN `nilai_umpan_pendek` decimal(5,2) DEFAULT NULL AFTER `nilai_kelincahan_bola`,
  ADD COLUMN `nilai_umpan_panjang` decimal(5,2) DEFAULT NULL AFTER `nilai_umpan_pendek`,
  ADD COLUMN `nilai_timing` decimal(5,2) DEFAULT NULL AFTER `nilai_umpan_panjang`,
  ADD COLUMN `nilai_akurasi_tembakan` decimal(5,2) DEFAULT NULL AFTER `nilai_timing`,
  ADD COLUMN `nilai_power` decimal(5,2) DEFAULT NULL AFTER `nilai_akurasi_tembakan`,
  ADD COLUMN `nilai_penyelesaian` decimal(5,2) DEFAULT NULL AFTER `nilai_power`,
  -- Fisik sub-scores
  ADD COLUMN `nilai_daya_tahan` decimal(5,2) DEFAULT NULL AFTER `skor_kelincahan`,
  ADD COLUMN `nilai_pemulihan` decimal(5,2) DEFAULT NULL AFTER `nilai_daya_tahan`,
  ADD COLUMN `nilai_konsistensi` decimal(5,2) DEFAULT NULL AFTER `nilai_pemulihan`,
  ADD COLUMN `nilai_sprint` decimal(5,2) DEFAULT NULL AFTER `nilai_konsistensi`,
  ADD COLUMN `nilai_akselerasi` decimal(5,2) DEFAULT NULL AFTER `nilai_sprint`,
  ADD COLUMN `nilai_kecepatan_bola` decimal(5,2) DEFAULT NULL AFTER `nilai_akselerasi`,
  ADD COLUMN `nilai_perubahan_arah` decimal(5,2) DEFAULT NULL AFTER `nilai_kecepatan_bola`,
  ADD COLUMN `nilai_balance` decimal(5,2) DEFAULT NULL AFTER `nilai_perubahan_arah`,
  ADD COLUMN `nilai_reaksi` decimal(5,2) DEFAULT NULL AFTER `nilai_balance`;
