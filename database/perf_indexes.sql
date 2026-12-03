-- SISKA: index performa (aman dijalankan ulang tidak: gunakan sekali, cek dulu dengan SHOW INDEX).
-- Hanya menambah index; tidak mengubah data/skema kolom.
-- Dibuktikan pada salinan database (lihat laporan audit). Jalankan di jam sepi:
-- pada MySQL 8 (InnoDB) pembuatan index bersifat online (ALGORITHM=INPLACE, LOCK=NONE).
--
-- Rollback: DROP INDEX <nama_index> ON <tabel>;

ALTER TABLE `krs`
    ADD INDEX `idx_krs_nim_ta` (`nim`, `kode_tahun_akademik`),
    ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE `mahasiswa`
    ADD INDEX `idx_mhs_prodi` (`program_studi_kode`),
    ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE `kelas_validasi`
    ADD INDEX `idx_kv_kelas` (`kelas_id`),
    ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE `dummy_update_nilai`
    ADD INDEX `idx_dun_khs_level` (`kode_khs_detail`, `level`),
    ADD INDEX `idx_dun_kelas_level` (`kelas_id`, `level`),
    ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE `dummy_nilai`
    ADD INDEX `idx_dn_khs` (`kode_khs_detail`),
    ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE `dummy_update_kelas`
    ADD INDEX `idx_duk_kelas` (`id_kelas`, `level`),
    ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE `konsultasi_perwalian`
    ADD INDEX `idx_kp_nim_ta` (`nim`, `kode_tahun_akademik`),
    ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE `krs_detail`
    ADD INDEX `idx_kd_krs_mk_status` (`kode_krs`, `id_matakuliah`, `status`),
    ALGORITHM=INPLACE, LOCK=NONE;
