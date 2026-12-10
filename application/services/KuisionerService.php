<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class KuisionerService extends MY_Service {

    public function __construct() {
        parent::__construct();
    }

    public function getSettingKuisioner($setting_id) {
        return $this->db->get_where('setting_kuisioner', array('setting_id' => $setting_id))->row_object();
    }

    public function getTahunAkademikOrdered() {
        return $this->db->order_by('kode_tahun_akademik', 'DESC')->get('tahun_akademik')->result_object();
    }

    public function getMatakuliahByProgramStudi($kode_program_studi, $tahun_akademik) {
        return $this->db->select('*')
            ->from('nama_kurikulum as nk')
            ->join('kurikulum as kur', 'nk.kode_nama_kurikulum=kur.kode_nama_kurikulum')
            ->join('krs_detail as kd', 'kd.id_matakuliah=kur.id_matakuliah')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kd.id_matakuliah')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->where('nk.kode_program_studi', $kode_program_studi)
            ->where('kode_tahun_akademik', $tahun_akademik)
            ->group_by('mak.kode_matakuliah')
            ->order_by('substr(mak.kode_matakuliah,-4,4) ASC')
            ->get()->result();
    }

    public function getAllDosen() {
        return $this->db->get('dosen')->result_object();
    }

    public function deleteKelas($kelas_id) {
        return $this->db->where('kelas_id', $kelas_id)->delete('kelas');
    }

    public function updateSettingKuisioner($setting_id, $data) {
        return $this->db->where('setting_id', $setting_id)->update('setting_kuisioner', $data);
    }

    public function getMatakuliahWithKelas($kode_program_studi, $tahun_akademik) {
        $rows = $this->db->select('mak.id_matakuliah, mak.kode_matakuliah, nama_matakuliah, kelas_id')
            ->from('nama_kurikulum as nk')
            ->join('kurikulum as kur', 'nk.kode_nama_kurikulum=kur.kode_nama_kurikulum')
            ->join('krs_detail as kd', 'kd.id_matakuliah=kur.id_matakuliah')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kd.id_matakuliah')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('kelas', 'kelas.id_matakuliah=mak.id_matakuliah AND kelas.kode_tahun_akademik=krs.kode_tahun_akademik', 'left')
            ->where('nk.kode_program_studi', $kode_program_studi)
            ->where('krs.kode_tahun_akademik', $tahun_akademik)
            ->where_not_in('kd.status', ['K'])
            ->group_by('mak.id_matakuliah')
            ->order_by('substr(mak.kode_matakuliah,-4,4) ASC')
            ->get()->result();

        if (empty($rows)) {
            return $rows;
        }

        $summary = $this->_computeMatakuliahSummary($rows, $tahun_akademik);
        foreach ($rows as $r) {
            $err_jml = isset($summary['error_map'][(string) $r->id_matakuliah]) ? $summary['error_map'][(string) $r->id_matakuliah] : 0;
            $un_jml = isset($summary['unassigned_map'][(string) $r->id_matakuliah]) ? $summary['unassigned_map'][(string) $r->id_matakuliah] : 0;
            $dup_jml = isset($summary['duplicate_map'][(string) $r->id_matakuliah]) ? $summary['duplicate_map'][(string) $r->id_matakuliah] : 0;
            $r->error_count = $err_jml;
            $r->unassigned_count = $un_jml;
            $r->duplicate_count = $dup_jml;
            $r->has_error = ($err_jml > 0);
            $r->has_unassigned = ($un_jml > 0);
            $r->has_duplicate = ($dup_jml > 0);
        }

        return $rows;
    }

    public function getMatakuliahSummary($kode_program_studi, $tahun_akademik) {
        $rows = $this->db->select('mak.id_matakuliah, kelas_id')
            ->from('nama_kurikulum as nk')
            ->join('kurikulum as kur', 'nk.kode_nama_kurikulum=kur.kode_nama_kurikulum')
            ->join('krs_detail as kd', 'kd.id_matakuliah=kur.id_matakuliah')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kd.id_matakuliah')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('kelas', 'kelas.id_matakuliah=mak.id_matakuliah AND kelas.kode_tahun_akademik=krs.kode_tahun_akademik', 'left')
            ->where('nk.kode_program_studi', $kode_program_studi)
            ->where('krs.kode_tahun_akademik', $tahun_akademik)
            ->where_not_in('kd.status', ['K'])
            ->group_by('mak.id_matakuliah')
            ->get()->result();

        return $this->_computeMatakuliahSummary($rows, $tahun_akademik);
    }

    private function _computeMatakuliahSummary($rows, $tahun_akademik) {
        $mk_ids = array();
        foreach ($rows as $r) {
            if (!empty($r->kelas_id)) {
                $mk_ids[] = (int) $r->id_matakuliah;
            }
        }
        $mk_ids = array_values(array_unique($mk_ids));
        $error_map = array();
        $unassigned_map = array();
        $duplicate_map = array();
        $error_mhs = 0;
        $error_mk = 0;
        $unassigned_mhs = 0;
        $unassigned_mk = 0;

        if (!empty($mk_ids)) {
            $mk_in = implode(',', $mk_ids);

            $err_sql = "SELECT k_err.id_matakuliah, COUNT(DISTINCT km.kelas_mahasiswa_id) AS jml
                FROM kelas k_err
                JOIN kelas_mahasiswa km ON km.kelas_id = k_err.kelas_id
                LEFT JOIN krs_detail kd_err ON kd_err.kode_krs_detail = km.kode_krs_detail
                LEFT JOIN krs krs_err ON krs_err.kode_krs = kd_err.kode_krs
                WHERE k_err.kode_tahun_akademik = ?
                  AND k_err.id_matakuliah IN ({$mk_in})
                  AND (
                      kd_err.kode_krs_detail IS NULL
                      OR kd_err.status = 'K'
                      OR krs_err.semester = 'K'
                      OR krs_err.kode_tahun_akademik <> k_err.kode_tahun_akademik
                      OR kd_err.id_matakuliah <> k_err.id_matakuliah
                  )
                GROUP BY k_err.id_matakuliah";
            $err_rows = $this->db->query($err_sql, array($tahun_akademik))->result();
            foreach ($err_rows as $er) {
                $jml = (int) $er->jml;
                if ($jml > 0) {
                    $error_map[(string) $er->id_matakuliah] = $jml;
                    $error_mk++;
                    $error_mhs += $jml;
                }
            }

            $un_sql = "SELECT kd.id_matakuliah, COUNT(DISTINCT krs.nim) AS jml
                FROM krs
                JOIN krs_detail kd ON kd.kode_krs = krs.kode_krs
                JOIN status_perkuliahan sp ON sp.nim = krs.nim AND sp.kode_tahun_akademik = krs.kode_tahun_akademik
                LEFT JOIN kelas_mahasiswa km ON km.kode_krs_detail = kd.kode_krs_detail
                WHERE krs.kode_tahun_akademik = ?
                  AND kd.status NOT IN ('K')
                  AND krs.semester NOT IN ('K')
                  AND km.kelas_mahasiswa_id IS NULL
                  AND kd.id_matakuliah IN ({$mk_in})
                  AND NOT EXISTS (
                      SELECT 1
                      FROM kelas k_ex
                      JOIN kelas_mahasiswa km_ex ON km_ex.kelas_id = k_ex.kelas_id
                      JOIN krs_detail kd_ex ON kd_ex.kode_krs_detail = km_ex.kode_krs_detail
                      JOIN krs krs_ex ON krs_ex.kode_krs = kd_ex.kode_krs
                      WHERE k_ex.kode_tahun_akademik = krs.kode_tahun_akademik
                        AND k_ex.id_matakuliah = kd.id_matakuliah
                        AND krs_ex.nim = krs.nim
                  )
                GROUP BY kd.id_matakuliah";
            $un_rows = $this->db->query($un_sql, array($tahun_akademik))->result();
            foreach ($un_rows as $ur) {
                $jml = (int) $ur->jml;
                if ($jml > 0) {
                    $unassigned_map[(string) $ur->id_matakuliah] = $jml;
                    $unassigned_mk++;
                    $unassigned_mhs += $jml;
                }
            }

            $dup_sql = "SELECT t.id_matakuliah, COUNT(*) AS jml
                FROM (
                    SELECT k_dup.id_matakuliah, krs_dup.nim
                    FROM kelas k_dup
                    JOIN kelas_mahasiswa km_dup ON km_dup.kelas_id = k_dup.kelas_id
                    JOIN krs_detail kd_dup ON kd_dup.kode_krs_detail = km_dup.kode_krs_detail
                    JOIN krs krs_dup ON krs_dup.kode_krs = kd_dup.kode_krs
                    WHERE k_dup.kode_tahun_akademik = ?
                      AND k_dup.id_matakuliah IN ({$mk_in})
                    GROUP BY k_dup.id_matakuliah, krs_dup.nim
                    HAVING COUNT(*) > 1
                ) t
                GROUP BY t.id_matakuliah";
            $dup_rows = $this->db->query($dup_sql, array($tahun_akademik))->result();
            foreach ($dup_rows as $dr) {
                $jml = (int) $dr->jml;
                if ($jml > 0) {
                    $duplicate_map[(string) $dr->id_matakuliah] = $jml;
                }
            }
        }

        return array(
            'error_mhs' => $error_mhs,
            'error_mk' => $error_mk,
            'unassigned_mhs' => $unassigned_mhs,
            'unassigned_mk' => $unassigned_mk,
            'error_map' => $error_map,
            'unassigned_map' => $unassigned_map,
            'duplicate_map' => $duplicate_map,
        );
    }

    public function getAllNamaKelas() {
        return $this->db->get('nama_kelas')->result_object();
    }

    public function getKrsDetailByMatakuliah($kode_tahun_akademik, $matakuliah_id) {
        return $this->db->select('km.kode_krs_detail')
            ->from('kelas')
            ->join('kelas_mahasiswa as km', 'kelas.kelas_id=km.kelas_id')
            ->where('kelas.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('kelas.id_matakuliah', $matakuliah_id)
            ->get()->result();
    }

    public function getMahasiswaWithoutKelas($kode_tahun_akademik, $matakuliah_id, $kode_krs_detail) {
        $ta_esc = $this->db->escape($kode_tahun_akademik);
        $mk_esc = $this->db->escape($matakuliah_id);

        $this->db->select('mah.nim, mah.nama_mahasiswa, MIN(kd.kode_krs_detail) AS kode_krs_detail', false)
            ->from('krs')
            ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'krs.nim=mah.nim')
            ->join('status_perkuliahan as sp', "sp.nim=krs.nim and sp.kode_tahun_akademik=" . $ta_esc)
            ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('kd.id_matakuliah', $matakuliah_id)
            ->where_not_in('kd.status', array('K'))
            ->where_not_in('krs.semester', array('K'))
            ->where("NOT EXISTS (
                SELECT 1
                FROM kelas k_ex
                JOIN kelas_mahasiswa km_ex ON km_ex.kelas_id = k_ex.kelas_id
                JOIN krs_detail kd_ex ON kd_ex.kode_krs_detail = km_ex.kode_krs_detail
                JOIN krs krs_ex ON krs_ex.kode_krs = kd_ex.kode_krs
                WHERE k_ex.kode_tahun_akademik = {$ta_esc}
                  AND k_ex.id_matakuliah = {$mk_esc}
                  AND krs_ex.nim = krs.nim
            )", null, false);

        if (!empty($kode_krs_detail)) {
            $this->db->where_not_in('kd.kode_krs_detail', $kode_krs_detail);
        }

        return $this->db->group_by('mah.nim')->get()->result();
    }

    /**
     * Cek apakah mahasiswa dari kode_krs_detail sudah terdaftar di kelas mana pun
     * pada matakuliah dan tahun akademik yang sama.
     */
    public function isMahasiswaInMatakuliahKelas($kode_krs_detail) {
        $target = $this->db->select('krs.nim, kd.id_matakuliah, krs.kode_tahun_akademik')
            ->from('krs_detail as kd')
            ->join('krs', 'krs.kode_krs = kd.kode_krs')
            ->where('kd.kode_krs_detail', $kode_krs_detail)
            ->get()->row();

        if (!$target) {
            return false;
        }

        $exists = $this->db->select('km.kelas_mahasiswa_id')
            ->from('kelas_mahasiswa as km')
            ->join('kelas', 'kelas.kelas_id = km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail = km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs = kd.kode_krs')
            ->where('krs.nim', $target->nim)
            ->where('kelas.id_matakuliah', $target->id_matakuliah)
            ->where('kelas.kode_tahun_akademik', $target->kode_tahun_akademik)
            ->limit(1)
            ->get()->row();

        return !empty($exists);
    }

    public function isKrsKpat($kode_krs_detail) {
        $row = $this->db->select('kd.kode_krs_detail, kd.status, krs.semester')
            ->from('krs_detail as kd')
            ->join('krs', 'krs.kode_krs = kd.kode_krs')
            ->where('kd.kode_krs_detail', $kode_krs_detail)
            ->get()->row();

        if (!$row) {
            return false;
        }
        return ($row->status === 'K' || $row->semester === 'K');
    }

    public function getErrorKelasMahasiswa($id_matakuliah, $kode_tahun_akademik) {
        $sql = "SELECT
                km.kelas_mahasiswa_id,
                km.kode_krs_detail,
                k.kelas_id,
                nk.nama_kelas,
                mak_kls.kode_matakuliah AS kode_mk_kelas,
                mak_kls.nama_matakuliah AS nama_mk_kelas,
                k.kode_tahun_akademik AS ta_kelas_kode,
                ta_kls.tahun_akademik AS ta_kelas_nama,
                ta_kls.semester AS ta_kelas_semester,
                kd.status AS kd_status,
                kd.id_matakuliah AS kd_id_matakuliah,
                mak_krs.kode_matakuliah AS kode_mk_krs,
                mak_krs.nama_matakuliah AS nama_mk_krs,
                krs.kode_krs,
                krs.nim,
                krs.semester AS krs_semester,
                krs.kode_tahun_akademik AS ta_krs_kode,
                ta_krs.tahun_akademik AS ta_krs_nama,
                ta_krs.semester AS ta_krs_semester,
                mah.nama_mahasiswa
            FROM kelas k
            JOIN nama_kelas nk ON nk.nama_kelas_id = k.nama_kelas_id
            JOIN matakuliah mak_kls ON mak_kls.id_matakuliah = k.id_matakuliah
            LEFT JOIN tahun_akademik ta_kls ON ta_kls.kode_tahun_akademik = k.kode_tahun_akademik
            JOIN kelas_mahasiswa km ON km.kelas_id = k.kelas_id
            LEFT JOIN krs_detail kd ON kd.kode_krs_detail = km.kode_krs_detail
            LEFT JOIN krs ON krs.kode_krs = kd.kode_krs
            LEFT JOIN matakuliah mak_krs ON mak_krs.id_matakuliah = kd.id_matakuliah
            LEFT JOIN tahun_akademik ta_krs ON ta_krs.kode_tahun_akademik = krs.kode_tahun_akademik
            LEFT JOIN mahasiswa mah ON mah.nim = krs.nim
            WHERE k.id_matakuliah = ?
              AND k.kode_tahun_akademik = ?
              AND (
                  kd.kode_krs_detail IS NULL
                  OR kd.status = 'K'
                  OR krs.semester = 'K'
                  OR krs.kode_tahun_akademik <> k.kode_tahun_akademik
                  OR kd.id_matakuliah <> k.id_matakuliah
              )
            ORDER BY nk.nama_kelas ASC, krs.nim ASC";

        return $this->db->query($sql, array($id_matakuliah, $kode_tahun_akademik))->result();
    }

    public function deleteErrorKelasMahasiswa($kelas_mahasiswa_id) {
        $this->db->where('kelas_mahasiswa_id', $kelas_mahasiswa_id)->delete('kuisioner');
        return $this->db->where('kelas_mahasiswa_id', $kelas_mahasiswa_id)->delete('kelas_mahasiswa');
    }

    public function getDuplicateKelasMahasiswa($id_matakuliah, $kode_tahun_akademik) {
        $sql = "SELECT
                km.kelas_mahasiswa_id,
                km.kode_krs_detail,
                k.kelas_id,
                nk.nama_kelas,
                krs.kode_krs,
                krs.nim,
                mah.nama_mahasiswa,
                kd.status AS kd_status,
                COUNT(kuis.kelas_mahasiswa_id) AS jml_kuisioner,
                COUNT(khd.kode_krs_detail) AS jml_nilai
            FROM kelas k
            JOIN nama_kelas nk ON nk.nama_kelas_id = k.nama_kelas_id
            JOIN kelas_mahasiswa km ON km.kelas_id = k.kelas_id
            JOIN krs_detail kd ON kd.kode_krs_detail = km.kode_krs_detail
            JOIN krs ON krs.kode_krs = kd.kode_krs
            LEFT JOIN mahasiswa mah ON mah.nim = krs.nim
            LEFT JOIN kuisioner kuis ON kuis.kelas_mahasiswa_id = km.kelas_mahasiswa_id
            LEFT JOIN khs_detail khd ON khd.kode_krs_detail = km.kode_krs_detail
            WHERE k.id_matakuliah = ?
              AND k.kode_tahun_akademik = ?
              AND krs.nim IN (
                  SELECT krs_sub.nim
                  FROM kelas k_sub
                  JOIN kelas_mahasiswa km_sub ON km_sub.kelas_id = k_sub.kelas_id
                  JOIN krs_detail kd_sub ON kd_sub.kode_krs_detail = km_sub.kode_krs_detail
                  JOIN krs krs_sub ON krs_sub.kode_krs = kd_sub.kode_krs
                  WHERE k_sub.id_matakuliah = ?
                    AND k_sub.kode_tahun_akademik = ?
                  GROUP BY krs_sub.nim
                  HAVING COUNT(*) > 1
              )
            GROUP BY km.kelas_mahasiswa_id
            ORDER BY krs.nim ASC, nk.nama_kelas ASC, km.kelas_mahasiswa_id ASC";

        return $this->db->query($sql, array($id_matakuliah, $kode_tahun_akademik, $id_matakuliah, $kode_tahun_akademik))->result();
    }

    public function deleteDuplicateKelasMahasiswa($kelas_mahasiswa_id) {
        $row = $this->db->select('krs.nim, k.id_matakuliah, k.kode_tahun_akademik')
            ->from('kelas_mahasiswa as km')
            ->join('kelas as k', 'k.kelas_id = km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail = km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs = kd.kode_krs')
            ->where('km.kelas_mahasiswa_id', $kelas_mahasiswa_id)
            ->get()->row();

        if (!$row) {
            return array('status' => false, 'message' => 'Data kelas mahasiswa tidak ditemukan');
        }

        $count_row = $this->db->select('COUNT(*) AS jml')
            ->from('kelas_mahasiswa as km')
            ->join('kelas as k', 'k.kelas_id = km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail = km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs = kd.kode_krs')
            ->where('krs.nim', $row->nim)
            ->where('k.id_matakuliah', $row->id_matakuliah)
            ->where('k.kode_tahun_akademik', $row->kode_tahun_akademik)
            ->get()->row();

        $total = $count_row ? (int) $count_row->jml : 0;
        if ($total <= 1) {
            return array(
                'status' => false,
                'message' => 'Tidak dapat dihapus: minimal harus tersisa 1 entri mahasiswa di kelas untuk matakuliah ini'
            );
        }

        $this->db->where('kelas_mahasiswa_id', $kelas_mahasiswa_id)->delete('kuisioner');
        $deleted = $this->db->where('kelas_mahasiswa_id', $kelas_mahasiswa_id)->delete('kelas_mahasiswa');

        if (!$deleted) {
            return array('status' => false, 'message' => 'Gagal mengeluarkan mahasiswa dari kelas');
        }

        return array(
            'status' => true,
            'nim' => $row->nim,
            'remaining' => $total - 1,
            'message' => 'Data duplikat berhasil dikeluarkan dari kelas'
        );
    }

    public function insertKelasMahasiswa($data) {
        return $this->db->insert('kelas_mahasiswa', $data);
    }

    public function getAktivasi($tahun_akademik) {
        return $this->db->select('*')->from('aktivasi')->where('kode_tahun_akademik', $tahun_akademik)->get()->row();
    }

    public function getAktivasiArray($tahun_akademik) {
        return $this->db->select('*')
            ->from('aktivasi')
            ->where('kode_tahun_akademik', $tahun_akademik)
            ->get()
            ->row_array();
    }

    public function insertAktivasi($data) {
        return $this->db->insert('aktivasi', $data);
    }

    public function updateAktivasi($tahun_akademik, $data) {
        return $this->db->where('kode_tahun_akademik', $tahun_akademik)->update('aktivasi', $data);
    }

    public function updateKelasByWhereIn($where_in_field, $where_in_values, $tahun_akademik, $data) {
        $this->db->where_in($where_in_field, $where_in_values);
        $this->db->where('kode_tahun_akademik', $tahun_akademik);
        return $this->db->update('kelas', $data);
    }

    public function getAngkatanTahunAkademik() {
        return $this->db->select('substr(tahun_akademik,3,2) as val,substr(tahun_akademik,1,4) as angkatan')
            ->group_by('tahun_akademik')
            ->get('tahun_akademik')->result();
    }

    public function getKuisionerLayananHeader() {
        return $this->db->select('*,  count(skp.id_bagian) as colspan')
            ->from('soal_kuisioner_pelayanan as skp')
            ->join('bagian', 'bagian.id_bagian=skp.id_bagian')
            ->order_by('skp.id_bagian ASC')
            ->group_by('skp.id_bagian')
            ->get()->result();
    }

    public function getMahasiswaKuisionerLayanan($kode_tahun_akademik, $kode_program_studi) {
        return $this->db->select('kl.*')
            ->from('kuisioner_layanan as kl')
            ->join('mahasiswa as mah', 'mah.nim=kl.nim')
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->where('program_studi_kode', $kode_program_studi)
            ->group_by('kl.nim')
            ->get()->result();
    }

    public function getKuisionerLayananByNim($nim, $kode_tahun_akademik) {
        return $this->db->select('*')
            ->from('kuisioner_layanan')
            ->where('nim', $nim)
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->get()->result();
    }

    public function getProgramStudiByKode($kode_program_studi) {
        return $this->db->where('kode_program_studi', $kode_program_studi)->get('program_studi')->row_object();
    }

    public function getTahunAkademikByKode($kode_tahun_akademik) {
        return $this->db->where('kode_tahun_akademik', $kode_tahun_akademik)->get('tahun_akademik')->row_object();
    }

    public function getKelasByTahunProdi($kode_tahun_akademik, $kode_program_studi) {
        return $this->db->select('kelas.kelas_id, kelas.id_matakuliah, mak.kode_matakuliah, mak.nama_matakuliah, nk.nama_kelas, kelas.kode_program_studi')
            ->from('kelas')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kelas.id_matakuliah')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas.nama_kelas_id')
            ->where('kelas.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('kelas.kode_program_studi', $kode_program_studi)
            ->order_by('mak.kode_matakuliah ASC, nk.nama_kelas ASC')
            ->get()->result_object();
    }

    public function getMahasiswaKuisionerLayananByKelas($kelas_id, $kode_tahun_akademik) {
        $sub = $this->db->select('krs.nim')
            ->from('kelas_mahasiswa as km')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->where('km.kelas_id', $kelas_id)
            ->get()->result();
        $data = [];
        foreach ($sub as $row) {
            $item = $this->db->select('*')
                ->from('kuisioner_layanan')
                ->where('nim', $row->nim)
                ->where('kode_tahun_akademik', $kode_tahun_akademik)
                ->get()->result();
            if (count($item) > 0) {
                $data[] = $item;
            }
        }
        return $data;
    }

    public function getCetakAllData($kode_tahun_akademik) {
        $this->load->model(array('kuisioner/kelas_model', 'kuisioner/kuisioner_model'));
        $tahun_akademik = $this->db->select('*, tahun_akademik as ta')
            ->from('tahun_akademik')
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->get()
            ->row_object();

        $matakuliah = $this->kelas_model->get_matakuliah_by_kode_tahun_akademik($kode_tahun_akademik);
        $items = array();
        foreach ($matakuliah as $mak) {
            $kelas_list = $this->kelas_model->get_kelas_by_kode_makul($mak->id_matakuliah, $kode_tahun_akademik);
            foreach ($kelas_list as $kel) {
                $kelas_obj = $this->kelas_model->get_nama_kelas_by_kelas_id($kel->kelas_id);
                $top = $this->kuisioner_model->get_matakuliah_dan_dosen($kode_tahun_akademik, $mak->id_matakuliah, $kel->kelas_id);
                $data = $this->kuisioner_model->get_hasil_kuisioner($kode_tahun_akademik, $mak->id_matakuliah, $kel->kelas_id);
                $items[] = array(
                    'nama_kelas'     => $kelas_obj ? $kelas_obj->nama_kelas : '',
                    'top'            => $top,
                    'data'           => $data,
                    'tahun_akademik' => $tahun_akademik,
                );
            }
        }
        return array(
            'tahun_akademik' => $tahun_akademik,
            'items'          => $items,
        );
    }

    public function getTahunAkademikByKelasId($kelas_id) {
        $row = $this->db->select('kode_tahun_akademik')->from('kelas')->where('kelas_id', $kelas_id)->get()->row_object();
        return $row ? $row->kode_tahun_akademik : null;
    }
}
