<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class KrsKhsService extends MY_Service {

    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'akademik/Mahasiswa_model',
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/Ketua_jurusan_model',
            'jurusan/program_studi/nama_jurusan_model',
            'akademik/Krs_model',
            'akademik/Khs_model',
            'akademik/Krs_detail_model',
            'jurusan/kurikulum/m_matakuliah',
            'jurusan/program_studi/jenjang_model'
        ));
        $this->load->service('AkademikCalculatorService');
    }

    public function status_krs($ta, $prodi, $angkatan, $status) {
        if (!$ta) {
            $ta = $this->m_tahun_akademik->get_aktif();
        }
        if (!$prodi) {
            $prodi = 1;
        }

        $this->db->select('mhs.nim, mhs.nama_mahasiswa, krs.kode_krs')
            ->from('status_perkuliahan as sp')
            ->join('mahasiswa as mhs', 'mhs.nim = sp.nim')
            ->join('krs', 'krs.nim = sp.nim AND krs.kode_tahun_akademik = ' . $this->db->escape($ta), 'left')
            ->where('sp.kode_tahun_akademik', $ta)
            ->where('mhs.program_studi_kode', $prodi)
            ->where('sp.pembayaran_spp', '1');
            
        if ($status != 1) {
            $this->db->where('krs.nim', null);
        } else {
            $this->db->where('krs.nim !=', null);
        }

        if ($angkatan != 'semua' && $angkatan) {
            $this->db->where('substr(sp.nim,1,2)', substr($angkatan, 2, 2));
        }
        
        return $this->db->get()->result_object();
    }

    public function get_krs_by_angkatan_jurusan_semester($nama_angkatan, $nama_jurusan, $semester, $limit, $offset) {
        $tahun_akademik = $this->m_tahun_akademik->get_aktif();
        $data_count = count($this->Krs_model->count_mahasiswa_by_angkatan_jurusan_semester($tahun_akademik, $nama_angkatan, $nama_jurusan, $semester));
        $query_jurusan = $this->nama_jurusan_model->get_all_byid($nama_jurusan);
        $data_mahasiswa = $this->Krs_model->get_mahasiswa_by_angkatan_jurusan_semester($tahun_akademik, $nama_angkatan, $nama_jurusan, $semester, $limit, $offset);

        return array(
            'count' => $data_count,
            'singkatan_program_studi' => $query_jurusan ? $query_jurusan->singkatan_program_studi : '',
            'data' => $data_mahasiswa
        );
    }

    public function maksimum_sks($nim, $semester, $kode_program_studi, $status_pendaftaran = '') {
        return $this->akademikcalculatorservice->hitungMaksimumSks($nim, $semester, $kode_program_studi, $status_pendaftaran);
    }

    public function getDosenSignature($nik) {
        return $this->db->select('signature')->from('dosen')->where('nik', $nik)->get()->row_object();
    }

    public function searchKrs($keyword) {
        return $this->db->select('krs.kode_krs, krs.nim, mah.nama_mahasiswa, semester')
            ->from('krs')
            ->join('mahasiswa as mah', 'krs.nim=mah.nim')
            ->join('krs_detail as kd', 'kd.kode_krs=krs.kode_krs')
            ->group_start()
                ->like('krs.nim', (string) $keyword)
                ->or_like('mah.nama_mahasiswa', (string) $keyword)
            ->group_end()
            ->where_not_in('krs.semester','K')
            ->order_by('krs.semester','DESC')
            ->where_not_in('kd.status','K')
            ->group_by('krs.kode_krs')
            ->limit(14)
            ->get()->result();
    }

    public function generate_khs_data($kode_krs, $nim) {
        $get_semester = $this->db->get_where('krs', array('kode_krs' => $kode_krs))->row_object();
        if (!$get_semester) return null;
        
        $semester = $get_semester->semester;
        $data_krs = $this->Khs_model->khs($kode_krs);
        $data_penilaian = data_penilaian($nim, $semester);
        $program_studi = get_kode_prodi($nim);

        $khs = array();
        $khs['nim'] = $nim;
        $mhs_row = $this->db->get_where('mahasiswa', array('nim' => $nim))->row_object();
        $khs['nama_mahasiswa'] = $mhs_row ? $mhs_row->nama_mahasiswa : '';
        $status_pendaftaran = $mhs_row ? ($mhs_row->status_pendaftaran ?? 'B') : 'B';
        $khs['tahun_akademik'] = $this->m_tahun_akademik->get_byid($get_semester->kode_tahun_akademik);
        $khs['semester'] = $semester;
        $khs['kurikulum'] = nama_kurikulum_nama($nim);
        $khs['data_nilai'] = array();
        
        $sksn_total = 0;
        $sks_total = 0;
        $i = 0;
        foreach ($data_krs as $row) {
            $khs['data_nilai'][$i]['kode_matakuliah'] = $row->kode_matakuliah;
            $khs['data_nilai'][$i]['nama_matakuliah'] = $row->nama_matakuliah;
            $khs['data_nilai'][$i]['sks'] = $row->sks;
            $khs['data_nilai'][$i]['tb'] = $row->tidak_berhak;

            $calc = $this->akademikcalculatorservice->hitungSksn($row->nilai_akhir, $row->sks, $data_penilaian, '', true);
            $grade = $calc['grade'];
            $sksn = $calc['sksn'];
            $khs['data_nilai'][$i]['grade'] = $grade;
            $khs['data_nilai'][$i]['sksn'] = $sksn;
            
            $sksn_total += $sksn;
            $sks_total += $row->sks;
            $i++;
        }
        $khs['sksn_total'] = $sksn_total;
        $khs['sks_total'] = $sks_total;
        if($program_studi) {
            $khs['kaprodi'] = $this->Ketua_jurusan_model->get_kaprodi($program_studi->kode_program_studi);
            $max_sks_data = $this->maksimum_sks($nim, (int) $get_semester->semester, $program_studi->kode_program_studi, $status_pendaftaran);
            $khs['maksimum_sks'] = $max_sks_data['beban_sks'];
        }
        $khs['prodi'] = $program_studi;

        return $khs;
    }

    public function get_rekapitulasi_matakuliah($id_matakuliah, $kode_tahun_akademik) {
        $query = $this->db->select('sp.kode_status_perkuliahan,krs.nim, mahasiswa.nama_mahasiswa')
            ->from('krs')
            ->join('krs_detail', 'krs_detail.kode_krs=krs.kode_krs')
            ->join('mahasiswa', 'krs.nim=mahasiswa.nim')
            ->join('status_perkuliahan as sp', "sp.nim=krs.nim and sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik)." and sp.pembayaran_sks !='0'")
            ->where(array('krs.kode_tahun_akademik' => $kode_tahun_akademik, 'krs_detail.id_matakuliah' => $id_matakuliah))
            ->where_in('krs_detail.status', array('B', 'U'))
            ->where_not_in('krs.semester', 'K')
            ->group_by('krs.nim')
            ->order_by('krs.kode_krs', 'ASC')
            ->get()->result();
        
        return $query;
    }
}
