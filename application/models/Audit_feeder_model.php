<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Audit_feeder_model extends CI_Model {

    public function getNilaiSiskaByNim($nim, $kode_tahun_akademik)
    {
        $sql = "SELECT k.nim, m.nama_mahasiswa, mk.kode_matakuliah, mk.nama_matakuliah,
                       (mk.sks_teori + mk.sks_praktek + mk.sks_praktikum) AS sks,
                       (SELECT nk.nama_kelas
                          FROM kelas_mahasiswa km
                          JOIN kelas kl ON kl.kelas_id = km.kelas_id
                          JOIN nama_kelas nk ON nk.nama_kelas_id = kl.nama_kelas_id
                         WHERE km.kode_krs_detail = krd.kode_krs_detail
                         LIMIT 1) AS nama_kelas,
                       k.semester, MAX(kd.nilai_akhir) AS nilai_akhir
                  FROM krs k
                  JOIN krs_detail krd ON krd.kode_krs = k.kode_krs
                  LEFT JOIN khs_detail kd ON kd.kode_krs_detail = krd.kode_krs_detail
                  LEFT JOIN mahasiswa m ON m.nim = k.nim
                  JOIN matakuliah mk ON mk.id_matakuliah = krd.id_matakuliah
                 WHERE k.nim = ? AND k.kode_tahun_akademik = ?
                 GROUP BY krd.id_matakuliah
                 ORDER BY mk.nama_matakuliah";

        return $this->db->query($sql, [$nim, $kode_tahun_akademik])->result_object();
    }

    /**
     * Ambil SELURUH nilai SISKA milik seorang NIM (semua tahun akademik,
     * termasuk KRS konversi dengan semester = 'K') lengkap dengan nilai
     * harian/uts/uas/akhir, huruf, kelas, dan penanda konversi.
     */
    public function getNilaiSiskaAllByNim($nim)
    {
        $sql = "SELECT k.nim, m.nama_mahasiswa,
                       k.kode_tahun_akademik, ta.tahun_akademik, k.semester,
                       k.kode_krs, krd.kode_krs_detail, krd.id_matakuliah,
                       mk.kode_matakuliah, mk.nama_matakuliah,
                       (mk.sks_teori + mk.sks_praktek + mk.sks_praktikum) AS sks,
                       (SELECT nk.nama_kelas
                          FROM kelas_mahasiswa km
                          JOIN kelas kl ON kl.kelas_id = km.kelas_id
                          JOIN nama_kelas nk ON nk.nama_kelas_id = kl.nama_kelas_id
                         WHERE km.kode_krs_detail = krd.kode_krs_detail
                         LIMIT 1) AS nama_kelas,
                       kd.nilai_harian, kd.nilai_uts, kd.nilai_uas,
                       kd.nilai_akhir, kd.tidak_berhak,
                       spd.grade AS nilai_huruf
                  FROM krs k
                  JOIN krs_detail krd ON krd.kode_krs = k.kode_krs
                  LEFT JOIN khs_detail kd ON kd.kode_krs_detail = krd.kode_krs_detail
                  LEFT JOIN tahun_akademik ta ON ta.kode_tahun_akademik = k.kode_tahun_akademik
                  LEFT JOIN mahasiswa m ON m.nim = k.nim
                  JOIN matakuliah mk ON mk.id_matakuliah = krd.id_matakuliah
                  LEFT JOIN sistem_penilaian_detail spd
                         ON kd.nilai_akhir BETWEEN spd.nilai_minimum AND spd.nilai_maksimum
                        AND spd.kode_sistem_penilaian = " . (int) KODE_SISTEM_PENILAIAN_AKTIF . "
                 WHERE k.nim = ?
                 ORDER BY k.kode_tahun_akademik, k.semester, mk.nama_matakuliah";

        return $this->db->query($sql, [$nim])->result_array();
    }

    public function getNilaiSiskaByKelas($kode_tahun_akademik, $kode_program_studi, $id_matakuliah, $nama_kelas_id = NULL)
    {
        $sql = "SELECT m.nim, m.nama_mahasiswa, mk.kode_matakuliah, mk.nama_matakuliah,
                       (mk.sks_teori + mk.sks_praktek + mk.sks_praktikum) AS sks,
                       (SELECT nk.nama_kelas
                          FROM kelas_mahasiswa km
                          JOIN kelas kl2 ON kl2.kelas_id = km.kelas_id
                          JOIN nama_kelas nk ON nk.nama_kelas_id = kl2.nama_kelas_id
                         WHERE km.kode_krs_detail = krd.kode_krs_detail
                         LIMIT 1) AS nama_kelas,
                       k.semester, MAX(kd.nilai_akhir) AS nilai_akhir
                  FROM krs k
                  JOIN krs_detail krd ON krd.kode_krs = k.kode_krs
                  JOIN mahasiswa m ON m.nim = k.nim
                  JOIN matakuliah mk ON mk.id_matakuliah = krd.id_matakuliah
                  LEFT JOIN khs_detail kd ON kd.kode_krs_detail = krd.kode_krs_detail
                 WHERE k.kode_tahun_akademik = ?
                   AND m.program_studi_kode = ?
                   AND krd.id_matakuliah = ?
                   AND (krd.status IS NULL OR krd.status != 'K')
                   AND NOT EXISTS (
                       SELECT 1
                         FROM kelas_mahasiswa_kpat kmk
                        WHERE kmk.kode_krs_detail = krd.kode_krs_detail
                   )";

        $params = [$kode_tahun_akademik, $kode_program_studi, $id_matakuliah];

        if ($nama_kelas_id !== NULL && $nama_kelas_id !== '') {
            $sql .= " AND EXISTS (
                        SELECT 1
                          FROM kelas_mahasiswa km2
                          JOIN kelas kl3 ON kl3.kelas_id = km2.kelas_id
                         WHERE km2.kode_krs_detail = krd.kode_krs_detail
                           AND kl3.nama_kelas_id = ?
                      )";
            $params[] = $nama_kelas_id;
        }

        $sql .= " GROUP BY m.nim, krd.id_matakuliah";
        $sql .= " ORDER BY m.nim";

        return $this->db->query($sql, $params)->result_object();
    }

    public function getMatakuliahByProdiTa($kode_tahun_akademik, $kode_program_studi)
    {
        return $this->db->distinct()
            ->select('mk.id_matakuliah, mk.kode_matakuliah, mk.nama_matakuliah')
            ->from('krs k')
            ->join('krs_detail krd', 'krd.kode_krs = k.kode_krs')
            ->join('mahasiswa m', 'm.nim = k.nim')
            ->join('matakuliah mk', 'mk.id_matakuliah = krd.id_matakuliah')
            ->where('k.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('m.program_studi_kode', $kode_program_studi)
            ->where("(krd.status IS NULL OR krd.status != 'K')")
            ->order_by('mk.nama_matakuliah', 'ASC')
            ->get()->result_object();
    }

    public function getMatakuliahById($id_matakuliah)
    {
        return $this->db->select('id_matakuliah, kode_matakuliah, nama_matakuliah')
            ->from('matakuliah')
            ->where('id_matakuliah', $id_matakuliah)
            ->get()->row_object();
    }

    public function getNamaKelasById($nama_kelas_id)
    {
        $row = $this->db->select('nama_kelas')
            ->from('nama_kelas')
            ->where('nama_kelas_id', $nama_kelas_id)
            ->get()->row_object();

        return $row ? $row->nama_kelas : '';
    }

    public function getProdiNameByKode($kode_program_studi)
    {
        $row = $this->db->select('nama_program_studi')
            ->from('program_studi')
            ->where('kode_program_studi', $kode_program_studi)
            ->get()->row_object();

        return $row ? $row->nama_program_studi : '';
    }

    public function getKelasByMatakuliah($kode_tahun_akademik, $kode_program_studi, $id_matakuliah)
    {
        return $this->db->select('kl.kelas_id, kl.nama_kelas_id, nk.nama_kelas')
            ->from('kelas kl')
            ->join('nama_kelas nk', 'nk.nama_kelas_id = kl.nama_kelas_id')
            ->where('kl.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('kl.kode_program_studi', $kode_program_studi)
            ->where('kl.id_matakuliah', $id_matakuliah)
            ->order_by('nk.nama_kelas', 'ASC')
            ->get()->result_object();
    }

    public function getDistinctTahunAkademik()
    {
        return $this->db->select('DISTINCT(tahun_akademik) AS tahun_akademik')
            ->from('tahun_akademik')
            ->order_by('tahun_akademik', 'DESC')
            ->get()->result_object();
    }

    public function getMatakuliahKpatByProdiTa($tahun_akademik, $kode_program_studi)
    {
        $sql = "SELECT DISTINCT mk.id_matakuliah, mk.kode_matakuliah, mk.nama_matakuliah
                  FROM krs k
                  JOIN tahun_akademik ta ON ta.kode_tahun_akademik = k.kode_tahun_akademik
                  JOIN krs_detail krd ON krd.kode_krs = k.kode_krs
                  JOIN mahasiswa m ON m.nim = k.nim
                  JOIN matakuliah mk ON mk.id_matakuliah = krd.id_matakuliah
                 WHERE (ta.tahun_akademik = ? OR k.kode_tahun_akademik = ?)
                   AND m.program_studi_kode = ?
                   AND (krd.status = 'K' OR EXISTS (
                       SELECT 1 FROM kelas_mahasiswa_kpat kmk WHERE kmk.kode_krs_detail = krd.kode_krs_detail
                   ))
                 ORDER BY mk.nama_matakuliah ASC";

        return $this->db->query($sql, [$tahun_akademik, $tahun_akademik, $kode_program_studi])->result_object();
    }

    public function getKelasKpatByMatakuliah($tahun_akademik, $kode_program_studi, $id_matakuliah)
    {
        return $this->db->select('kp.kelas_id, kp.nama_kelas_id, nk.nama_kelas')
            ->from('kelas_kpat kp')
            ->join('tahun_akademik ta', 'ta.kode_tahun_akademik = kp.kode_tahun_akademik', 'left')
            ->join('nama_kelas nk', 'nk.nama_kelas_id = kp.nama_kelas_id')
            ->where('(ta.tahun_akademik = ' . $this->db->escape($tahun_akademik) . ' OR kp.kode_tahun_akademik = ' . $this->db->escape($tahun_akademik) . ')')
            ->where('kp.kode_program_studi', $kode_program_studi)
            ->where('kp.id_matakuliah', $id_matakuliah)
            ->order_by('nk.nama_kelas', 'ASC')
            ->get()->result_object();
    }

    public function getNilaiSiskaByKpat($tahun_akademik, $kode_program_studi, $id_matakuliah, $nama_kelas_id = NULL)
    {
        $sql = "SELECT m.nim, m.nama_mahasiswa, mk.kode_matakuliah, mk.nama_matakuliah,
                       (mk.sks_teori + mk.sks_praktek + mk.sks_praktikum) AS sks,
                       (SELECT nk.nama_kelas
                          FROM kelas_mahasiswa_kpat kmk
                          JOIN kelas_kpat klk ON klk.kelas_id = kmk.kelas_id
                          JOIN nama_kelas nk ON nk.nama_kelas_id = klk.nama_kelas_id
                         WHERE kmk.kode_krs_detail = krd.kode_krs_detail
                         LIMIT 1) AS nama_kelas,
                       (SELECT klk.semester
                          FROM kelas_mahasiswa_kpat kmk
                          JOIN kelas_kpat klk ON klk.kelas_id = kmk.kelas_id
                         WHERE kmk.kode_krs_detail = krd.kode_krs_detail
                         LIMIT 1) AS semester_kpat,
                       ta.semester AS semester_ta, ta.tahun_akademik,
                       k.semester, MAX(kd.nilai_akhir) AS nilai_akhir
                  FROM krs k
                  JOIN tahun_akademik ta ON ta.kode_tahun_akademik = k.kode_tahun_akademik
                  JOIN krs_detail krd ON krd.kode_krs = k.kode_krs
                  JOIN mahasiswa m ON m.nim = k.nim
                  JOIN matakuliah mk ON mk.id_matakuliah = krd.id_matakuliah
                  LEFT JOIN khs_detail kd ON kd.kode_krs_detail = krd.kode_krs_detail
                 WHERE (ta.tahun_akademik = ? OR k.kode_tahun_akademik = ?)
                   AND m.program_studi_kode = ?
                   AND krd.id_matakuliah = ?
                   AND (krd.status = 'K' OR EXISTS (
                       SELECT 1 FROM kelas_mahasiswa_kpat kmk WHERE kmk.kode_krs_detail = krd.kode_krs_detail
                   ))";

        $params = [$tahun_akademik, $tahun_akademik, $kode_program_studi, $id_matakuliah];

        if ($nama_kelas_id !== NULL && $nama_kelas_id !== '') {
            $sql .= " AND EXISTS (
                        SELECT 1
                          FROM kelas_mahasiswa_kpat kmk2
                          JOIN kelas_kpat klk2 ON klk2.kelas_id = kmk2.kelas_id
                         WHERE kmk2.kode_krs_detail = krd.kode_krs_detail
                           AND klk2.nama_kelas_id = ?
                      )";
            $params[] = $nama_kelas_id;
        }

        $sql .= " GROUP BY m.nim, krd.id_matakuliah";
        $sql .= " ORDER BY m.nim";

        return $this->db->query($sql, $params)->result_object();
    }

    public function getTahunAkademikFrom($start_tahun_akademik)
    {
        return $this->db->select('kode_tahun_akademik, tahun_akademik, semester')
            ->from('tahun_akademik')
            ->where('tahun_akademik >=', $start_tahun_akademik)
            ->order_by('kode_tahun_akademik', 'ASC')
            ->get()->result_object();
    }

    public function getKhsDanDummyByNimMatakuliah($nim, $kode_tahun_akademik, $kode_matakuliah)
    {
        $khs = $this->db->select('khd.kode_khs_detail, k.semester, khd.nilai_harian, khd.nilai_uts, khd.nilai_uas, khd.nilai_akhir, spd.grade AS nilai_huruf')
            ->from('krs k')
            ->join('krs_detail kd', 'kd.kode_krs = k.kode_krs')
            ->join('matakuliah mk', 'mk.id_matakuliah = kd.id_matakuliah')
            ->join('khs_detail khd', 'khd.kode_krs_detail = kd.kode_krs_detail')
            ->join('sistem_penilaian_detail spd', 'khd.nilai_akhir BETWEEN spd.nilai_minimum AND spd.nilai_maksimum AND spd.kode_sistem_penilaian = ' . (int) KODE_SISTEM_PENILAIAN_AKTIF, 'left')
            ->where('k.nim', $nim)
            ->where('k.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('mk.kode_matakuliah', $kode_matakuliah)
            ->order_by('khd.kode_khs_detail', 'ASC')
            ->get()->result_object();

        $dummy = [];
        $dummy_nilai = [];

        foreach ($khs as $row) {
            $rows = $this->db->select('dun.level, dun.harian, dun.uts, dun.uas, dun.na, dun.ket, spd.grade AS nilai_huruf')
                ->from('dummy_update_nilai as dun')
                ->join('sistem_penilaian_detail spd', 'dun.na BETWEEN spd.nilai_minimum AND spd.nilai_maksimum AND spd.kode_sistem_penilaian = ' . (int) KODE_SISTEM_PENILAIAN_AKTIF, 'left')
                ->where('dun.kode_khs_detail', $row->kode_khs_detail)
                ->order_by('dun.level', 'ASC')
                ->get()->result_object();

            foreach ($rows as $d) {
                $dummy[] = $d;
            }

            $rows2 = $this->db->select('dn.dummy_harian, dn.dummy_uts, dn.dummy_uas, dn.dummy_na, spd.grade AS nilai_huruf')
                ->from('dummy_nilai as dn')
                ->join('sistem_penilaian_detail spd', 'dn.dummy_na BETWEEN spd.nilai_minimum AND spd.nilai_maksimum AND spd.kode_sistem_penilaian = ' . (int) KODE_SISTEM_PENILAIAN_AKTIF, 'left')
                ->where('dn.kode_khs_detail', $row->kode_khs_detail)
                ->get()->result_object();

            foreach ($rows2 as $d2) {
                $dummy_nilai[] = $d2;
            }
        }

        return ['khs' => $khs, 'dummy' => $dummy, 'dummy_nilai' => $dummy_nilai, 'hanya_khs' => false];
    }

    public function getMahasiswaSiskaByAngkatanProdi($angkatan, $kode_program_studi = NULL)
    {
        $prefix = strlen((string) $angkatan) === 4 ? substr((string) $angkatan, 2, 2) : (string) $angkatan;

        $this->db->select('m.nim, m.nama_mahasiswa, m.status, m.jenis_kelamin, m.tempat_lahir, m.tanggal_lahir,
                           m.nik, m.nisn, m.telepon, m.email, m.nama_ibu, m.nama_ayah, m.agama,
                           ps.kode_program_studi, ps.nama_program_studi')
            ->from('mahasiswa m')
            ->join('program_studi ps', 'ps.kode_program_studi = m.program_studi_kode', 'left');

        if ($prefix !== '') {
            $this->db->where('SUBSTRING(m.nim, 1, 2) =', $prefix);
        }

        if (!empty($kode_program_studi)) {
            $this->db->where('m.program_studi_kode', $kode_program_studi);
        }

        return $this->db->order_by('m.nim', 'ASC')->get()->result_object();
    }

    public function getBiodataMahasiswaSiska($nim)
    {
        return $this->db->select('m.*, ps.nama_program_studi, ps.singkatan_program_studi')
            ->from('mahasiswa m')
            ->join('program_studi ps', 'ps.kode_program_studi = m.program_studi_kode', 'left')
            ->where('m.nim', $nim)
            ->get()->row_object();
    }

    public function updateBiodataMahasiswaFromFeeder($nim, array $data)
    {
        if (empty($data)) {
            return FALSE;
        }
        return $this->db->where('nim', (string) $nim)->update('mahasiswa', $data);
    }
}
