<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Nilai_model extends CI_Model {

    function __construct() {
        parent::__construct();
    }

    function get_all_matakuliah_by_tahun_akademik_and_jurusan($kode_tahun_akademik, $kode_program_studi) {

        $query = $this->db->select('kd.id_matakuliah, mak.kode_matakuliah, nama_matakuliah, substr(mak.kode_matakuliah,6,1) as semester')
            ->from('krs')
            ->join('mahasiswa as mah','krs.nim=mah.nim')
            ->join('krs_detail as kd','krs.kode_krs=kd.kode_krs')
            ->join('matakuliah as mak','kd.id_matakuliah=mak.id_matakuliah')
            ->where('mah.program_studi_kode',$kode_program_studi)
            ->where('kode_tahun_akademik',$kode_tahun_akademik)
            ->where_not_in('kd.status','K')
            ->where_not_in('krs.semester','K')
            ->group_by('mak.id_matakuliah')
            ->get()->result();

        return $query;
    }

    function get_all_nilai_matakuliah($kode_tahun_akademik, $kode_program_studi, $id_matakuliah, $limit, $offset) {

        $query = $this->db->select('*')
            ->from('krs')
            ->join('krs_detail as kd','krs.kode_krs=kd.kode_krs')
            ->join('khs_detail as khd','kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('mahasiswa as mah','krs.nim=mah.nim')
            ->where('mah.program_studi_kode',$kode_program_studi)
            ->where('krs.kode_tahun_akademik',$kode_tahun_akademik)
            ->where('kd.id_matakuliah', $id_matakuliah)
            ->where_not_in('kd.status', 'K')
            ->limit($limit)
            ->offset($offset)
            ->get()->result();

        return $query;
    }

    function count_all_results_nilai_matakuliah($kode_tahun_akademik, $kode_program_studi, $id_matakuliah) {

        $query = $this->db->select('*')
            ->from('krs')
            ->join('krs_detail as kd','krs.kode_krs=kd.kode_krs')
            ->join('khs_detail as khd','kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('mahasiswa as mah','krs.nim=mah.nim')
            ->where('mah.program_studi_kode',$kode_program_studi)
            ->where('krs.kode_tahun_akademik',$kode_tahun_akademik)
            ->where('kd.id_matakuliah', $id_matakuliah)
            ->where_not_in('kd.status', 'K')
            ->get()->result();

        return $query;

    }

//

//

  // baru 18/4/2022
  function get_nilai_per_matakuliah_for_update($kode_tahun_akademik, $kode_program_studi, $id_matakuliah, $kelas_id = 0, $limit = 500, $offset = 0)
    {
        if ($kelas_id == 0) {
//            digunakan jika kelas tidak dibagi atau menampilkan semua data
            $query1 = $this->db->select('krs.nim, krs.kode_krs, kode_khs_detail, nama_mahasiswa, kd.status, khd.nilai_harian, khd.nilai_uts, khd.nilai_uas, khd.nilai_akhir, khd.tidak_berhak')
                ->from('krs')
                ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
                ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
                ->join('mahasiswa as mah', 'krs.nim=mah.nim')
                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('kd.id_matakuliah', $id_matakuliah)
                ->where_not_in('kd.status', 'K')
                ->where_not_in('krs.semester', 'K')
                ->get_compiled_select();
        } else {
//            filter dari id kelas yang dipilih saat filter awal / filter pada halaman
            $query1 = $this->db->select('krs.nim, krs.kode_krs, kode_khs_detail, nama_mahasiswa, kd.status, khd.nilai_harian, khd.nilai_uts, khd.nilai_uas, khd.nilai_akhir, khd.tidak_berhak')
                ->from('krs')
                ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
                ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
                ->join('mahasiswa as mah', 'krs.nim=mah.nim')
                ->join('kelas_mahasiswa as km', 'km.kode_krs_detail=kd.kode_krs_detail')
                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('kd.id_matakuliah', $id_matakuliah)
                ->where('km.kelas_id', $kelas_id)
                ->where_not_in('kd.status', 'K')
                ->where_not_in('krs.semester', 'K')
                ->get_compiled_select();
        }

        return $this->db->query($query1 . " ORDER BY substr(mah.nim,1,2) ASC, substr(mah.nim,-4,4) ASC LIMIT ? OFFSET ?", array((int)$limit, (int)$offset))->result();
    }

// get list kelas dari matakuliah di semester berjalan
    function get_kelas_matakuliah($kode_tahun_akademik, $kode_program_studi, $id_matakuliah)
    {
        $query = $this->db->select('* ,count(kode_krs_detail) as jml,kelas.kelas_id')
            ->from('kelas')
            ->join('nama_kelas as nk', 'kelas.nama_kelas_id=nk.nama_kelas_id')
            ->join('kelas_mahasiswa as km', 'kelas.kelas_id=km.kelas_id', 'left')
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->where('kode_program_studi', $kode_program_studi)
            ->where('id_matakuliah', $id_matakuliah)
            ->group_by('kelas.nama_kelas_id')
            ->order_by('kelas.nama_kelas_id ASC')
            ->get()->result();
        return $query;
    }

    function get_nilai_per_mahasiswa_for_update($kode_tahun_akademik, $kode_program_studi, $id_matakuliah, $nim) {

        $query1 = $this->db->select('*')
            ->from('krs')
            ->join('krs_detail as kd','krs.kode_krs=kd.kode_krs')
            ->join('khs_detail as khd','kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('mahasiswa as mah','krs.nim=mah.nim')
            ->where('mah.program_studi_kode',$kode_program_studi)
            ->where('krs.kode_tahun_akademik',$kode_tahun_akademik)
            ->where('kd.id_matakuliah', $id_matakuliah)
            ->where('krs.nim', $nim)
            ->where_not_in('kd.status', 'K')
            ->get()->result();

        return $query1;

    }

    function count_nilai_per_matakuliah_for_update($kode_tahun_akademik, $kode_program_studi, $id_matakuliah) {

        $query = $this->db->select('*')
            ->from('krs')
            ->join('krs_detail as kd','krs.kode_krs=kd.kode_krs')
            ->join('khs_detail as khd','kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('mahasiswa as mah','krs.nim=mah.nim')
            ->where('mah.program_studi_kode', $kode_program_studi)
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->where('id_matakuliah',$id_matakuliah)
            ->where_not_in('kd.status','K')
            ->where_not_in('krs.semester','K')
            ->get()->result();

        return $query;
    }

    function update($arr_nilai_matakuliah) {
        $this->db->trans_start();
        foreach ($arr_nilai_matakuliah as $sql) {
            $this->db->query($sql);
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === TRUE) {
            return TRUE;
        } else {
            return FALSE;
        }
    }

    public function validasi_dekan($kode_khs_detail, $data_nilai)
    {
        $row = $this->db->where('kode_khs_detail', $kode_khs_detail)->get('khs_detail')->row();
        $this->db->where('kode_khs_detail', $kode_khs_detail);
        $this->db->update('khs_detail', $data_nilai);
        if ($row) {
            $lama = array();
            $baru = array();
            foreach (array('nilai_harian', 'nilai_uts', 'nilai_uas', 'nilai_akhir') as $field) {
                if (array_key_exists($field, $data_nilai)) {
                    $l = isset($row->$field) ? $row->$field : null;
                    if ($l != $data_nilai[$field]) {
                        $lama[$field] = $l;
                        $baru[$field] = $data_nilai[$field];
                    }
                }
            }
            if (!empty($lama)) {
                log_aktivitas_nilai('update', array_keys($lama), $lama, $baru, 'validasi_dekan', $kode_khs_detail);
            }
        }
        return true;
    }

    /**
     * Validasi dekan secara batch: 2 query preload + update_batch + 1 insert_batch log.
     *
     * @param array $items Map [kode_khs_detail => ['nilai_harian' => ..., ...]]
     * @return bool
     */
    public function validasi_dekan_batch(array $items)
    {
        if (empty($items)) {
            return true;
        }
        $ids = array_keys($items);

        $existing = array();
        $meta = array();
        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = $this->db->select('khd.*, kd.id_matakuliah, krs.nim, krs.kode_tahun_akademik')
                ->from('khs_detail as khd')
                ->join('krs_detail as kd', 'kd.kode_krs_detail=khd.kode_krs_detail', 'left')
                ->join('krs', 'krs.kode_krs=kd.kode_krs', 'left')
                ->where_in('khd.kode_khs_detail', $chunk)
                ->get()->result();
            foreach ($rows as $r) {
                $existing[$r->kode_khs_detail] = $r;
                $meta[$r->kode_khs_detail] = $r;
            }
        }

        $updates = array();
        $logs = array();
        $id_user = $this->session->userdata('id');
        $nama_login = $this->session->userdata('nama_login');

        foreach ($items as $kode_khs_detail => $data_nilai) {
            $u = $data_nilai;
            $u['kode_khs_detail'] = $kode_khs_detail;
            $updates[] = $u;

            if (isset($existing[$kode_khs_detail])) {
                $row = $existing[$kode_khs_detail];
                $lama = array();
                $baru = array();
                foreach (array('nilai_harian', 'nilai_uts', 'nilai_uas', 'nilai_akhir') as $field) {
                    if (array_key_exists($field, $data_nilai)) {
                        $l = isset($row->$field) ? $row->$field : null;
                        if ($l != $data_nilai[$field]) {
                            $lama[$field] = $l;
                            $baru[$field] = $data_nilai[$field];
                        }
                    }
                }
                if (!empty($lama)) {
                    $m = $meta[$kode_khs_detail];
                    $logs[] = array(
                        'kode_khs_detail'     => $kode_khs_detail,
                        'kode_krs_detail'     => $m->kode_krs_detail,
                        'nim'                 => $m->nim,
                        'id_matakuliah'       => $m->id_matakuliah,
                        'kode_tahun_akademik' => $m->kode_tahun_akademik,
                        'aksi'                => 'update',
                        'kolom'               => implode(',', array_keys($lama)),
                        'nilai_lama'          => json_encode($lama),
                        'nilai_baru'          => json_encode($baru),
                        'sumber'              => 'validasi_dekan',
                        'id_user'             => $id_user,
                        'nama_login'          => $nama_login,
                    );
                }
            }
        }

        foreach (array_chunk($updates, 500) as $chunk) {
            $this->db->update_batch('khs_detail', $chunk, 'kode_khs_detail');
        }
        if (!empty($logs)) {
            foreach (array_chunk($logs, 500) as $chunk) {
                $this->db->insert_batch('log_aktivitas_nilai', $chunk);
            }
        }
        return true;
    }

}
