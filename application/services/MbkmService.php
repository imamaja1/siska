<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MbkmService extends MY_Service {

    public function __construct() {
        parent::__construct();
    }

    public function getMahasiswaMbkm($ta, $kode_program_studi = null) {
        $this->db->select('mahasiswa.nim,mahasiswa.nama_mahasiswa,nama_program_studi,tahun_akademik.semester,mbkm.id as id_fix')
            ->from('mbkm')
            ->join('mahasiswa','mahasiswa.nim = mbkm.nim', 'LEFT')
            ->join('tahun_akademik','tahun_akademik.kode_tahun_akademik = mbkm.kode_ta', 'LEFT')
            ->join('program_studi','program_studi.kode_program_studi = mahasiswa.program_studi_kode', 'LEFT')
            ->where('mbkm.kode_ta', $ta);
        
        if ($kode_program_studi) {
            $this->db->where('program_studi.kode_program_studi', $kode_program_studi);
        }
        
        return $this->db->order_by('mbkm.id','DESC')
            ->get()->result_object();
    }

    public function searchMahasiswaMbkm($nim, $ta) {
        return $this->db->select('mahasiswa.*,program_studi.*,mbkm.id as id_mbkm,mbkm.kode_ta as ta_now')
            ->from('mahasiswa')
            ->join('mbkm','mahasiswa.nim = mbkm.nim', 'LEFT')
            ->join('program_studi','program_studi.kode_program_studi = mahasiswa.program_studi_kode', 'LEFT')
            ->where('mahasiswa.nim', $nim)->where('mbkm.kode_ta', $ta)
            ->get()->result_object();
    }

    public function searchMahasiswaOnly($nim) {
        return $this->db->select('mahasiswa.*,program_studi.*')
            ->from('mahasiswa')
            ->join('program_studi','program_studi.kode_program_studi = mahasiswa.program_studi_kode', 'LEFT')
            ->where('mahasiswa.nim', $nim)
            ->get()->result_object();
    }

    public function cekMbkm($nim, $ta) {
        return $this->db->select('*')->from('mbkm')->where('mbkm.nim', $nim)->where('mbkm.kode_ta', $ta)->get()->row_object();
    }

    public function tambahMbkm($data) {
        $insert = $this->db->insert('mbkm', $data);
        if ($insert) {
            $insert_id = $this->db->insert_id();
            $nim = isset($data['nim']) ? $data['nim'] : null;
            $kode_ta = isset($data['kode_ta']) ? $data['kode_ta'] : null;
            $kode_krs = null;
            if ($nim && $kode_ta) {
                $krs = $this->db->select('kode_krs')
                    ->where('nim', $nim)
                    ->where('kode_tahun_akademik', $kode_ta)
                    ->get('krs')->row_object();
                if ($krs) {
                    $kode_krs = $krs->kode_krs;
                }
            }
            log_aktivitas_nilai('insert', 'mbkm', null, $insert_id ?: $nim, 'mbkm', null, null, $kode_krs, $nim, $kode_ta);
        }
        return $insert;
    }

    public function hapusMbkm($id) {
        $mbkm = $this->db->where('id', $id)->get('mbkm')->row_object();
        if (!$mbkm) {
            return false;
        }
        $kode_krs = null;
        $krs = $this->db->select('kode_krs')
            ->where('nim', $mbkm->nim)
            ->where('kode_tahun_akademik', $mbkm->kode_ta)
            ->get('krs')->row_object();
        if ($krs) {
            $kode_krs = $krs->kode_krs;
        }
        $deleted = $this->db->where('id', $id)->delete('mbkm');
        if ($deleted) {
            log_aktivitas_nilai('delete', 'mbkm', $id, null, 'mbkm', null, null, $kode_krs, $mbkm->nim, $mbkm->kode_ta);
        }
        return $deleted;
    }

    public function getNilaiMahasiswa($id, $ta) {
        return $this->db->select('*')
            ->from('mbkm')
            ->join('mahasiswa as mhs','mhs.nim = mbkm.nim')
            ->join('program_studi as ps','ps.kode_program_studi = mhs.program_studi_kode')
            ->join('fakultas','fakultas.kode_fakultas = ps.kode_fakultas')
            ->join('krs','mhs.nim = krs.nim')
            ->where('mbkm.id', $id)
            ->where('mbkm.kode_ta', $ta)
            ->where('krs.kode_tahun_akademik', $ta)
            ->get()->row_object();
    }

    public function getKurikulum($kode_kurikulum) {
        return $this->db->select('*')
            ->from('nama_kurikulum')
            ->where('kode_nama_kurikulum', $kode_kurikulum)
            ->get()->row_object();
    }

    public function getDataNilai($id, $ta) {
        return $this->db->select('*,mm.status as status_mbkm,mm.id as id_mk_mbkm,khd.kode_krs_detail')
            ->from('mbkm')
            ->join('mahasiswa as mhs','mhs.nim = mbkm.nim')
            ->join('krs','mhs.nim = krs.nim')
            ->join('krs_detail as krd','krd.kode_krs = krs.kode_krs')
            ->join('matakuliah','matakuliah.id_matakuliah = krd.id_matakuliah')
            ->join('khs_detail as khd','khd.kode_krs_detail = krd.kode_krs_detail')
            ->join('mk_mbkm as mm','krd.kode_krs_detail = mm.kode_krs_detail','left')
            ->where('mbkm.id', $id)
            ->where('mbkm.kode_ta', $ta)
            ->where('krd.status !=','K')
            ->where('krs.kode_tahun_akademik', $ta)
            ->order_by('matakuliah.id_matakuliah')
            ->get()->result_object();
    }

    public function updateNilaiMhs($kode_khs_detail, $nilai) {
        $data = array(
            'nilai_harian' => $nilai,
            'nilai_uas' => $nilai,
            'nilai_uts' => $nilai,
            'nilai_akhir' => $nilai,
        );
        $row = $this->db->where('kode_khs_detail', $kode_khs_detail)->get('khs_detail')->row();
        $this->db->where('kode_khs_detail', $kode_khs_detail)->update('khs_detail', $data);
        if ($row) {
            $lama = array();
            $baru = array();
            foreach ($data as $field => $b) {
                $l = isset($row->$field) ? $row->$field : null;
                if ($l != $b) {
                    $lama[$field] = $l;
                    $baru[$field] = $b;
                }
            }
            if (!empty($lama)) {
                log_aktivitas_nilai('update', array_keys($lama), $lama, $baru, 'mbkm', $kode_khs_detail);
            }
        }
        return true;
    }

    public function getStatusMbkm($kode_krs_detail) {
        return $this->db->select('mm.status as status_mbkm,mm.id as id_mk_mbkm,krd.kode_krs_detail')
            ->from('mbkm')
            ->join('mahasiswa as mhs','mhs.nim = mbkm.nim')
            ->join('krs','mhs.nim = krs.nim')
            ->join('krs_detail as krd','krd.kode_krs = krs.kode_krs')
            ->join('matakuliah','matakuliah.id_matakuliah = krd.id_matakuliah')
            ->join('khs_detail as khd','khd.kode_krs_detail = krd.kode_krs_detail')
            ->join('mk_mbkm as mm','krd.kode_krs_detail = mm.kode_krs_detail','left')
            ->where('krd.kode_krs_detail', $kode_krs_detail)
            ->get()->row_object();
    }

    public function updateStatusMbkm($kode_krs_detail, $status) {
        $row = $this->db->select('status')->where('kode_krs_detail', $kode_krs_detail)->get('mk_mbkm')->row_object();
        $lama = $row && isset($row->status) ? $row->status : null;
        $this->db->where('kode_krs_detail', $kode_krs_detail)->update('mk_mbkm', array('status' => $status));
        if ($lama != $status) {
            log_aktivitas_nilai('update', 'status_mbkm', array('status_mbkm' => $lama), array('status_mbkm' => $status), 'mbkm', null, $kode_krs_detail);
        }
    }

    public function insertStatusMbkm($data) {
        $this->db->insert('mk_mbkm', $data);
        $kode_krs_detail = isset($data['kode_krs_detail']) ? $data['kode_krs_detail'] : null;
        if ($kode_krs_detail) {
            log_aktivitas_nilai('update', 'status_mbkm', array('status_mbkm' => null), array('status_mbkm' => '1'), 'mbkm', null, $kode_krs_detail);
        }
    }

    public function getTahunAkademik($kode_ta) {
        return $this->db->get_where('tahun_akademik', array('kode_tahun_akademik' => $kode_ta))->row_object();
    }

    public function getKrs($nim, $kode_ta) {
        return $this->db->get_where('krs', array('nim' => $nim, 'kode_tahun_akademik' => $kode_ta))->row_object();
    }

    public function getNamaMahasiswa($nim) {
        $row = $this->db->get_where('mahasiswa', array('nim' => $nim))->row_object();
        return $row ? $row->nama_mahasiswa : null;
    }

    public function getMbkmLog() {
        return $this->db->select('l.*, mak.nama_matakuliah, mak.kode_matakuliah, mhs.nama_mahasiswa, ta.tahun_akademik as nama_tahun_akademik, ta.semester as semester_ta')
            ->from('log_aktivitas_nilai as l')
            ->join('matakuliah as mak', 'mak.id_matakuliah=l.id_matakuliah', 'left')
            ->join('mahasiswa as mhs', 'mhs.nim=l.nim', 'left')
            ->join('tahun_akademik as ta', 'ta.kode_tahun_akademik=l.kode_tahun_akademik', 'left')
            ->where('l.sumber', 'mbkm')
            ->order_by('l.id', 'DESC')
            ->get()->result();
    }

    public function getNimByKodeKhsDetail($kode_khs_detail) {
        return $this->db->select('mhs.nim')
            ->from('khs_detail as khd')
            ->join('krs_detail as krd', 'krd.kode_krs_detail = khd.kode_krs_detail')
            ->join('krs', 'krs.kode_krs = krd.kode_krs')
            ->join('mahasiswa as mhs', 'mhs.nim = krs.nim')
            ->where('khd.kode_khs_detail', $kode_khs_detail)
            ->get()->row_object();
    }

    public function getKaprodiProdiCodes($kode_dosen) {
        $rows = $this->db->select('kode_program_studi')
            ->from('kaprodi')
            ->where('kode_dosen', $kode_dosen)
            ->get()->result_array();
        return array_column($rows, 'kode_program_studi');
    }

    public function getKaprodiMahasiswaMbkm($kode_dosen, $ta) {
        $prodi_codes = $this->getKaprodiProdiCodes($kode_dosen);
        $primary = !empty($prodi_codes) ? $prodi_codes[0] : '';
        return $this->getMahasiswaMbkm($ta, $primary);
    }

    public function searchKaprodiMahasiswaForMbkm($kode_dosen, $nim, $ta) {
        $prodi_codes = $this->getKaprodiProdiCodes($kode_dosen);
        $primary = !empty($prodi_codes) ? $prodi_codes[0] : null;
        if (!$primary) {
            return null;
        }
        $prodi_row = $this->db->select('nama_program_studi')
            ->from('program_studi')
            ->where('kode_program_studi', $primary)
            ->get()->row_array();

        $cek_mahasiswa = $this->db->select('mahasiswa.*,program_studi.*,mbkm.id as id_mbkm,mbkm.kode_ta as ta_now')
            ->from('mahasiswa')
            ->join('program_studi', 'program_studi.kode_program_studi = mahasiswa.program_studi_kode')
            ->join('mbkm', 'mahasiswa.nim = mbkm.nim')
            ->where('mahasiswa.nim ', $nim)
            ->where('mbkm.kode_ta', $ta)
            ->get()->row_object();

        $this->load->model('jurusan/m_tahun_akademik');
        $result = array(
            'ta' => $this->m_tahun_akademik->get_tahun_akademik_by_kode_one($ta),
        );

        if ($cek_mahasiswa) {
            if (!in_array($cek_mahasiswa->program_studi_kode, $prodi_codes)) {
                $result['cek'] = 2;
                $result['prodi'] = $prodi_row;
            } else {
                $result['mahasiswa'] = array($cek_mahasiswa);
                $result['cek'] = 1;
            }
        } else {
            $mahasiswa_data = $this->db->select('mahasiswa.*,program_studi.*')
                ->from('mahasiswa')
                ->join('program_studi', 'program_studi.kode_program_studi = mahasiswa.program_studi_kode')
                ->where('program_studi_kode', $primary)
                ->where('mahasiswa.nim ', $nim)
                ->get()->result_object();
            if ($mahasiswa_data) {
                $result['mahasiswa'] = $mahasiswa_data;
                $result['cek'] = 0;
            } else {
                $result['prodi'] = $prodi_row;
                $result['cek'] = 2;
            }
        }

        return $result;
    }

    public function tambahKaprodiMbkm($kode_dosen, $nim, $ta) {
        $prodi_codes = $this->getKaprodiProdiCodes($kode_dosen);
        $mhs = $this->db->select('program_studi_kode')->where('nim', $nim)->limit(1)->get('mahasiswa')->row();
        if (empty($prodi_codes) || !$mhs || !in_array($mhs->program_studi_kode, $prodi_codes)) {
            return array('http_code' => 403, 'payload' => array('status' => 0, 'msg' => 'Akses ditolak'));
        }
        $cek = $this->cekMbkm($nim, $ta);
        if (!$cek) {
            $insert = $this->tambahMbkm(array('nim' => $nim, 'kode_ta' => $ta));
            return array('http_code' => 200, 'payload' => array('status' => $insert ? 1 : 0));
        }
        return array('http_code' => 200, 'payload' => array('status' => 2));
    }

    public function hapusKaprodiMbkm($kode_dosen, $id) {
        $prodi_codes = $this->getKaprodiProdiCodes($kode_dosen);
        $row = $this->db->select('m.program_studi_kode')
            ->from('mbkm')
            ->join('mahasiswa as m', 'm.nim = mbkm.nim')
            ->where('mbkm.id', $id)
            ->limit(1)
            ->get()->row();
        if (empty($prodi_codes) || !$row || !in_array($row->program_studi_kode, $prodi_codes)) {
            return array('http_code' => 403, 'payload' => array('status' => 0, 'msg' => 'Akses ditolak'));
        }
        $hapus = $this->hapusMbkm($id);
        return array('http_code' => 200, 'payload' => array('status' => $hapus ? 1 : 0));
    }
}
