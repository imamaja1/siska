<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Laporan_model extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
            'akademik/Krs_model',
            'akademik/Khs_model',
            'jurusan/m_tahun_akademik',
        ));
        $this->load->service('AkademikCalculatorService');
    }

    public function aktif_perkuliahan($kode_tahun_akademik, $angkatan, $kode_program_studi)
    {

            $query = $this->db->select('krs.nim, mah.nama_mahasiswa,sum(SUBSTR(mak.kode_matakuliah,5,1)) as jumlah_sks')
                ->from('krs')
                ->join('krs_detail as krd', 'krs.kode_krs=krd.kode_krs')
                ->join('mahasiswa as mah', 'krs.nim=mah.nim')
                ->join('matakuliah as mak', 'krd.id_matakuliah=mak.id_matakuliah')
                ->join('konsultasi_perwalian as kp', 'kp.nim=krs.nim and kp.kode_tahun_akademik=krs.kode_tahun_akademik')
                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where('substr(krs.nim,1,2)', $angkatan)
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('kp.status_cetak', 'A')
                ->group_by('krs.nim')
                ->get()->result_object();

        return $query;
    }

  	public function aktif_perkuliahan_kprodi($kode_tahun_akademik, $angkatan, $kode_program_studi)
    {
        $query = $this->db->select('krs.nim, mah.nama_mahasiswa, mah.telepon, kp.status_cetak, d.nama_dosen')
            ->from('krs')
            ->join('krs_detail as krd', 'krs.kode_krs=krd.kode_krs')
            ->join('mahasiswa as mah', 'krs.nim=mah.nim')
            ->join('matakuliah as mak', 'krd.id_matakuliah=mak.id_matakuliah')
            ->join('konsultasi_perwalian as kp', 'kp.nim=krs.nim and kp.kode_tahun_akademik=krs.kode_tahun_akademik', 'LEFT')
          	->join('perwalian as p', 'mah.nim=p.nim', 'LEFT')
            ->join('dosen as d', 'p.kode_dosen=d.kode_dosen', 'LEFT')
            ->where('mah.program_studi_kode', $kode_program_studi)
            ->where('substr(krs.nim,1,2)', $angkatan)
            ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)

            ->group_by('krs.nim')
            ->get();

        return $query;
    }

    public function tidak_aktif_perangkatan_perprodi($angkatan, $kode_program_studi, $nim_aktif)
    {
        $this->db->select('mah.nim, nama_mahasiswa, telepon, d.nama_dosen')
            ->from('mahasiswa as mah')
            ->join('perwalian as p', 'mah.nim=p.nim', 'LEFT')
            ->join('dosen as d', 'p.kode_dosen=d.kode_dosen', 'LEFT')
            ->where('mah.program_studi_kode', $kode_program_studi)
            ->where('substr(mah.nim,1,2)', $angkatan);
        if (!empty($nim_aktif)) {
            $this->db->where_not_in('mah.nim', $nim_aktif);
        }
        return $this->db->get();
    }

    public function rekap_ipk_count($kode_tahun_akademik, $angkatan, $kode_program_studi)
    {
        $mahasiswa = $this->db->select('mah.nim, nama_mahasiswa, status_pendaftaran')
            ->from('mahasiswa as mah')
            ->where('mah.program_studi_kode', $kode_program_studi)
            ->where('substr(mah.nim,1,2)', $angkatan)

            //cek kuliah aktif mahasiswa pada semester berlangsung
            ->join('status_perkuliahan', 'status_perkuliahan.nim=mah.nim')
            ->where('status_perkuliahan.status_perkuliahan', 'A')
            ->where('status_perkuliahan.kode_tahun_akademik', $kode_tahun_akademik)

            ->join('krs', 'krs.nim=mah.nim')
            ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
          	//end cek kuliah aktif

          // agar tidak double di nim
          	->group_by('krs.nim')

            ->get()->result_object();

        return count($mahasiswa);
    }

    public function rekap_ipk($kode_tahun_akademik, $angkatan, $kode_program_studi)
    {
        $mahasiswa = $this->db->select('mah.nim, nama_mahasiswa, status_pendaftaran')
            ->from('mahasiswa as mah')
            //                keoerluan data lulusan

//                end keperluan

            //cek kuliah aktif mahasiswa pada semester berlangsung
            ->join('status_perkuliahan', 'status_perkuliahan.nim=mah.nim')
            ->where('status_perkuliahan.status_perkuliahan', 'A')
            ->where('status_perkuliahan.kode_tahun_akademik', $kode_tahun_akademik)

            ->join('krs', 'krs.nim=mah.nim')
            ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
          	//end cek kuliah aktif

            ->where('mah.program_studi_kode', $kode_program_studi)
            ->where('substr(mah.nim,1,2)', $angkatan)
          // agar tidak double nim untuk mhs transfer lanjut
            ->group_by('krs.nim')

            ->get()->result_object();

        $data = [];
        $i = 0;
        foreach ($mahasiswa as $mah) {
            $kode_nama_kurikulum = kode_nama_kurikulum($mah->nim);

            $ipk = $this->ipok($mah->nim, $kode_nama_kurikulum, $kode_tahun_akademik);
            $semester = $this->semester_saat_ini($mah->nim, $kode_tahun_akademik);
            $ip = $this->ip($mah->nim, $semester, $mah->status_pendaftaran);
            $data[$i]['nama_mahasiswa'] = $mah->nama_mahasiswa;
            $data[$i]['nim'] = $mah->nim;
            $data[$i]['ipk'] = $ipk['ipk'];
            $data[$i]['total_sks'] = $ipk['total_sks'];
            $data[$i]['ip'] = $ip['ip'];
            $data[$i]['sks'] = $ip['sks'];
            $i++;
        }

        return $data;
    }

    public function rekap_all_ipk($kode_tahun_akademik, $angkatan, $kode_program_studi)
    {
        $mahasiswa = $this->db->select('mah.nim, nama_mahasiswa, status_pendaftaran')
            ->from('mahasiswa as mah')
            //                keoerluan data lulusan

//                end keperluan

            //cek kuliah aktif mahasiswa pada semester berlangsung
            ->join('status_perkuliahan', 'status_perkuliahan.nim=mah.nim')
            ->where('status_perkuliahan.status_perkuliahan', 'A')
            ->where('status_perkuliahan.kode_tahun_akademik', $kode_tahun_akademik)

            ->join('krs', 'krs.nim=mah.nim')
            ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
          	//end cek kuliah aktif

            ->where('mah.program_studi_kode', $kode_program_studi)
            ->where('substr(mah.nim,1,2)', $angkatan)
                    // agar tidak double nim untuk mhs transfer lanjut
            ->group_by('krs.nim')
            ->get()->result_object();

        $data = [];
        $i = 0;
        foreach ($mahasiswa as $mah) {
            $kode_nama_kurikulum = kode_nama_kurikulum($mah->nim);

            $ipk = $this->ipok($mah->nim, $kode_nama_kurikulum, $kode_tahun_akademik);
            $semester = $this->semester_saat_ini($mah->nim, $kode_tahun_akademik);
            $ip = $this->ip($mah->nim, $semester, $mah->status_pendaftaran);
            $data[$i]['nama_mahasiswa'] = $mah->nama_mahasiswa;
            $data[$i]['nim'] = $mah->nim;
            $data[$i]['ipk'] = $ipk['ipk'];
            $data[$i]['total_sks'] = $ipk['total_sks'];
            $data[$i]['ip'] = $ip['ip'];
            $data[$i]['sks'] = $ip['sks'];
            $i++;
        }

        return $data;
    }

    public function ipk_rata_count($kode_tahun_akademik, $angkatan, $kode_program_studi)
    {
        $mk_skripsi = get_kode_matakuliah_skripsi();
        $mk_kkp = get_kode_matakuliah_kkp();
        $normal = $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, (sum(sks_teori) + sum(sks_praktek) + sum(sks_praktikum)) as total_sks, sum(sks_praktikum) as praktikum, "" as skripsi, "" as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->group_by('mah.nim')
                ->get_compiled_select();

        $skripsi =  $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, "" as total_sks, "" as praktikum, (sum(sks_teori) + sum(sks_praktek)) as skripsi, "" as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->where_in('mak.kode_matakuliah', $mk_skripsi)
                ->group_by('mah.nim')
                ->get_compiled_select();
        $kkp =  $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, "" as total_sks, "" as praktikum, "" as skripsi, (sum(sks_teori) + sum(sks_praktek)) as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->where_in('mak.kode_matakuliah', $mk_kkp)
                ->group_by('mah.nim')
                ->get_compiled_select();

        $sql = $this->db->query("SELECT nim, MAX(status_pendaftaran) as status_pendaftaran, MAX(nama_mahasiswa) as nama_mahasiswa, MAX(jenis_kelamin) as jenis_kelamin, SUM(total_sks) as total_sks, SUM(praktikum) as praktikum, SUM(skripsi) as skripsi, SUM(kkp) as kkp FROM ($normal UNION $skripsi UNION $kkp) as m GROUP BY nim")->result();

        return count($sql);
    }

    public function ipk_rata($kode_tahun_akademik, $angkatan, $kode_program_studi, $limit, $offset)
    {
        $mk_skripsi = get_kode_matakuliah_skripsi();
        $mk_kkp = get_kode_matakuliah_kkp();
        $normal = $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, (sum(sks_teori) + sum(sks_praktek) + sum(sks_praktikum)) as total_sks, sum(sks_praktikum) as praktikum, "" as skripsi, "" as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->group_by('mah.nim')
                ->get_compiled_select();

        $skripsi =  $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, "" as total_sks, "" as praktikum, (sum(sks_teori) + sum(sks_praktek)) as skripsi, "" as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->where_in('mak.kode_matakuliah', $mk_skripsi)
                ->group_by('mah.nim')
                ->get_compiled_select();
        $kkp =  $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, "" as total_sks, "" as praktikum, "" as skripsi, (sum(sks_teori) + sum(sks_praktek)) as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->where_in('mak.kode_matakuliah', $mk_kkp)
                ->group_by('mah.nim')
                ->get_compiled_select();

        $sql = $this->db->query("SELECT nim, MAX(status_pendaftaran) as status_pendaftaran, MAX(nama_mahasiswa) as nama_mahasiswa, MAX(jenis_kelamin) as jenis_kelamin, SUM(praktikum) as praktikum, SUM(skripsi) as skripsi, SUM(kkp) as kkp FROM ($normal UNION $skripsi UNION $kkp) as m GROUP BY nim limit ".(int)$limit." offset ".(int)$offset)->result();
        $data = array();
        $i = 0;
        foreach ($sql as $mah) {
            $kode_nama_kurikulum = kode_nama_kurikulum($mah->nim);

            $ipk = $this->ipok($mah->nim, $kode_nama_kurikulum, $kode_tahun_akademik);
            $semester = $this->semester_saat_ini($mah->nim, $kode_tahun_akademik);
            $ip = $this->ip($mah->nim, $semester, $mah->status_pendaftaran);
            $data[$i]['nama_mahasiswa'] = $mah->nama_mahasiswa;
            $data[$i]['nim'] = $mah->nim;
            $data[$i]['jenis_kelamin'] = $mah->jenis_kelamin;
            $data[$i]['praktikum'] = $mah->praktikum;
            $data[$i]['skripsi'] = $mah->skripsi;
            $data[$i]['kkp'] = $mah->kkp;
            $data[$i]['ipk'] = $ipk['ipk'];
            $data[$i]['total_sks'] = $ipk['total_sks'];
            $data[$i]['ip'] = $ip['ip'];
            $i++;
        }

        return $data;
    }

    public function all_ipk_rata($kode_tahun_akademik, $angkatan, $kode_program_studi)
    {
        $mk_skripsi = get_kode_matakuliah_skripsi();
        $mk_kkp = get_kode_matakuliah_kkp();
        $normal = $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, (sum(sks_teori) + sum(sks_praktek) + sum(sks_praktikum)) as total_sks, sum(sks_praktikum) as praktikum, "" as skripsi, "" as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->group_by('mah.nim')
                ->get_compiled_select();

        $skripsi =  $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, "" as total_sks, "" as praktikum, (sum(sks_teori) + sum(sks_praktek)) as skripsi, "" as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->where_in('mak.kode_matakuliah', $mk_skripsi)
                ->group_by('mah.nim')
                ->get_compiled_select();
        $kkp =  $this->db->select('mah.status_pendaftaran,mah.nim, nama_mahasiswa, jenis_kelamin, "" as total_sks, "" as praktikum, "" as skripsi, (sum(sks_teori) + sum(sks_praktek)) as kkp')
                ->from('krs')
                ->join('krs_detail as kd','kd.kode_krs=krs.kode_krs')
                ->join('mahasiswa as mah','krs.nim=mah.nim')
                ->join('matakuliah as mak','mak.id_matakuliah=kd.id_matakuliah')
                ->join('status_perkuliahan as sp',"krs.nim=sp.nim AND sp.kode_tahun_akademik=".$this->db->escape($kode_tahun_akademik))
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where('mid(mah.nim,1,2)', $angkatan)

                ->where('mah.program_studi_kode', $kode_program_studi)
                ->where_not_in('kd.status', ['K'])
                ->where_in('mak.kode_matakuliah', $mk_kkp)
                ->group_by('mah.nim')
                ->get_compiled_select();

        $sql = $this->db->query("SELECT nim, MAX(status_pendaftaran) as status_pendaftaran, MAX(nama_mahasiswa) as nama_mahasiswa, MAX(jenis_kelamin) as jenis_kelamin, SUM(praktikum) as praktikum, SUM(skripsi) as skripsi, SUM(kkp) as kkp FROM ($normal UNION $skripsi UNION $kkp) as m GROUP BY nim")->result();
        $data = array();
        $i = 0;
        foreach ($sql as $mah) {
            $kode_nama_kurikulum = kode_nama_kurikulum($mah->nim);

            $ipk = $this->ipok($mah->nim, $kode_nama_kurikulum, $kode_tahun_akademik);
            $semester = $this->semester_saat_ini($mah->nim, $kode_tahun_akademik);
            $ip = $this->ip($mah->nim, $semester, $mah->status_pendaftaran);
            $data[$i]['nama_mahasiswa'] = $mah->nama_mahasiswa;
            $data[$i]['nim'] = $mah->nim;
            $data[$i]['jenis_kelamin'] = $mah->jenis_kelamin;
            $data[$i]['praktikum'] = $mah->praktikum;
            $data[$i]['skripsi'] = $mah->skripsi;
            $data[$i]['kkp'] = $mah->kkp;
            $data[$i]['ipk'] = $ipk['ipk'];
            $data[$i]['total_sks'] = $ipk['total_sks'];
            $data[$i]['ip'] = $ip['ip'];
            $i++;
        }

        return $data;
    }

//    FUNGSI PENDUKUNG
    public function ipok($nim, $kode_nama_kurikulum, $kode_tahun_akademik)
    {
        $rows = $this->db->select('krs.semester, kd.id_matakuliah, khd.nilai_akhir, (mak.sks_teori + mak.sks_praktek + mak.sks_praktikum) as sks')
            ->from('krs')
            ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kd.id_matakuliah')
            ->where('krs.nim', $nim)
            ->where('krs.kode_tahun_akademik <=', $kode_tahun_akademik)
            ->where('khd.nilai_akhir IS NOT NULL')
            ->where_not_in('kd.status', ['K'])
            ->order_by('khd.nilai_akhir', 'DESC')
            ->get()->result();

        $best_by_mk = array();
        foreach ($rows as $r) {
            if (!isset($best_by_mk[$r->id_matakuliah])) {
                $best_by_mk[$r->id_matakuliah] = $r;
            }
        }

        $sksn = 0;
        $total_sks = 0;
        foreach ($best_by_mk as $row) {
            $data_penilaian = data_penilaian($nim, $row->semester);
            $total_sks = $total_sks + $row->sks;
            $calc = $this->akademikcalculatorservice->hitungSksn($row->nilai_akhir, $row->sks, (array) $data_penilaian, '-', false);
            $sksn += $calc['sksn'];
        }
        if ($total_sks == 0) {
            $res['total_sks'] = $total_sks;
            $res['ipk'] = 0;
        } else {
            $res['total_sks'] = $total_sks;
            $res['ipk'] = number_format($sksn / $total_sks, 2);
        }

        return $res;
    }

    public function ipk($nim, $kode_nama_kurikulum)
    {
        $j = 1;
        $n = 0;
        $t_sks = 0;
        $t_sksn = 0;
        for ($j = 1; $j <= 8; $j++) {
            $data_kurikulum = $this->db->select('*')
                ->from('kurikulum as kur')
                ->join('matakuliah as mak', 'kur.id_matakuliah=mak.id_matakuliah')
                ->where('kode_nama_kurikulum', $kode_nama_kurikulum)
                ->where('semester', $j)
                ->order_by('substr(mak.kode_matakuliah,-4,4) ASC')
                ->get()->result();
            if (count($data_kurikulum) <= 0) {
                break;
            }
            $kode_krs = $this->db->get_where('krs', array('nim' => $nim))->result();
            $data[$n]['semester'] = $j;
            $i = 0;
            foreach ($data_kurikulum as $row) {
                $cek = $this->db->select('*,count(kd.kode_krs_detail) as jumlah')
                    ->from('krs as k')
                    ->join('krs_detail as kd', 'k.kode_krs=kd.kode_krs')
                    ->join('khs_detail as hd', 'kd.kode_krs_detail=hd.kode_krs_detail')
                    ->join('matakuliah as m', 'kd.id_matakuliah=m.id_matakuliah')
                    ->where('hd.nilai_akhir IS NOT NULL')
                    ->where('m.kode_matakuliah', $row->kode_matakuliah)
                    ->where('k.nim', $nim)
                    ->get()->row_object();
                $data[$n]['data_nilai'][$i]['jumlah_data'] = $cek->jumlah;
                $data[$n]['data_nilai'][$i]['kode_matakuliah'] = $row->kode_matakuliah;
                $data[$n]['data_nilai'][$i]['nama_matakuliah'] = $row->nama_matakuliah;

                $sks = $row->sks_teori + $row->sks_praktek + $row->sks_praktikum;
                $data[$n]['data_nilai'][$i]['grade'] = '-';
                $data[$n]['data_nilai'][$i]['sksn'] = 0;
                if ($cek && $cek->jumlah == 1) {
                    $data_penilaian = stup_grade($kode_nama_kurikulum, $cek->semester) ?: sistem_penilaian($nim);
                    $data[$n]['data_nilai'][$i]['sks'] = $sks;
                    $calc = $this->akademikcalculatorservice->hitungSksn($cek->nilai_akhir, $sks, (array) $data_penilaian, '-', false);
                    $data[$n]['data_nilai'][$i]['grade'] = $calc['grade'];
                    $data[$n]['data_nilai'][$i]['sksn'] = $calc['sksn'];
                } elseif ($cek && $cek->jumlah > 1) {
                    $lebih = $this->db->select('*')
                        ->from('krs')
                        ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
                        ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
                        ->join('matakuliah as mak', 'kd.id_matakuliah=mak.id_matakuliah')
                        ->where('nim', $nim)
                        ->where('mak.kode_matakuliah', $row->kode_matakuliah)
                        ->where('khd.nilai_akhir IS NOT NULL')
                        ->order_by('nilai_akhir', 'DESC')
                        ->limit(1)
                        ->get()->row_object();
                    if ($lebih) {
                        $data_penilaian = stup_grade($kode_nama_kurikulum, $lebih->semester) ?: sistem_penilaian($nim);
                        $data[$n]['data_nilai'][$i]['sks'] = $sks;
                        $calc = $this->akademikcalculatorservice->hitungSksn($lebih->nilai_akhir, $sks, (array) $data_penilaian, '-', false);
                        $data[$n]['data_nilai'][$i]['grade'] = $calc['grade'];
                        $data[$n]['data_nilai'][$i]['sksn'] = $calc['sksn'];
                    } else {
                        $data[$n]['data_nilai'][$i]['sks'] = 0;
                    }
                } else {
                    $data[$n]['data_nilai'][$i]['kode_matakuliah'] = $row->kode_matakuliah;
                    $data[$n]['data_nilai'][$i]['nama_matakuliah'] = $row->nama_matakuliah;

                    $data[$n]['data_nilai'][$i]['grade'] = '-';
                    $data[$n]['data_nilai'][$i]['sksn'] = 0;
                    $data[$n]['data_nilai'][$i]['sks'] = 0;
                }
                $t_sks = $t_sks + $data[$n]['data_nilai'][$i]['sks'];
                $t_sksn = $t_sksn + $data[$n]['data_nilai'][$i]['sksn'];
                $i++;
            }
            $data[$n]['sks'] = $t_sks;
            $data[$n]['sksn'] = $t_sksn;
            $n++;
        }
        if ($t_sks == 0) {
            $res['total_sks'] = $t_sks;
            $res['ipk'] = 0;
        } else {
            $res['total_sks'] = $t_sks;
            $res['ipk'] = number_format($t_sksn / $t_sks, 2);
        }

        return $res;
    }

    private function _hitungIpDariKodeKrs($kode_krs, array $data_penilaian)
    {
        $data_krs = $this->Khs_model->khs($kode_krs);
        $sksn = 0;
        $sks = 0;
        foreach ((array) $data_krs as $row) {
            if ($row->nilai_akhir !== null && $row->nilai_akhir !== '') {
                $calc = $this->akademikcalculatorservice->hitungSksn($row->nilai_akhir, $row->sks, $data_penilaian, '-', false);
                $sksn += $calc['sksn'];
                $sks += $row->sks;
            }
        }
        return array(
            'ip'  => $sks == 0 ? 0 : format_ipk($sksn / $sks),
            'sks' => $sks,
        );
    }

    public function ip($nim, $semester, $status_pendaftaran)
    {
        $data_penilaian = (array) data_penilaian($nim, $semester);

        if ($semester !== 1) {
            $tahun_akademik = $this->m_tahun_akademik->get_kode_tahun_akademik_by_semester($semester, $nim);
            if ($semester >= 2 && $status_pendaftaran !== 'B') {
                $kode_krs = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
                return $this->_hitungIpDariKodeKrs($kode_krs, $data_penilaian);
            }
            if ($tahun_akademik) {
                $kode_krs = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
                return $this->_hitungIpDariKodeKrs($kode_krs, $data_penilaian);
            }
            return array('ip' => 0, 'sks' => 0);
        }

        if ($semester == 1 && $status_pendaftaran !== 'B') {
            $tahun_akademik = $this->m_tahun_akademik->get_aktif();
            $kode_krs = $this->Krs_model->get_kode_krs_konversi($nim, $tahun_akademik);
            return $this->_hitungIpDariKodeKrs($kode_krs, $data_penilaian);
        }

        return array('ip' => 0, 'sks' => 0);
    }

    public function semester_saat_ini($nim, $kode_tahun_akademik)
    {
        return $this->akademikcalculatorservice->hitungSemesterAktif($nim, $kode_tahun_akademik);
    }

    private function _fetchRekapIpkData($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, $limit = null, $offset = null, $include_sks_ip = false)
    {
        $mk_skripsi = get_kode_matakuliah_skripsi();
        $mk_kkp = get_kode_matakuliah_kkp();

        $this->db->select('mah.nama_mahasiswa,mah.nim,mah.jenis_kelamin,mah.status_pendaftaran')
            ->from('krs')
            ->join('mahasiswa as mah', 'krs.nim=mah.nim')
            ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('mid(mah.nim,1,2)', $tahun_angkatan)
            ->where('mah.program_studi_kode', $kode_program_studi)
            ->where('mah.status !=', 'K')
            ->order_by('krs.nim')
            ->group_by('krs.nim');

        if ($limit !== null) {
            $this->db->limit($limit, (int) $offset);
        }

        $data_new = $this->db->get()->result_object();
        foreach ($data_new as $key => $value) {
            $tmp = $this->db->select('mak.sks_teori,mak.sks_praktek,mak.sks_praktikum,mak.id_matakuliah, max(khd.nilai_akhir) as nilai_akhir,mak.kode_matakuliah')
                ->from('krs')
                ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
                ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
                ->join('matakuliah as mak', 'kd.id_matakuliah=mak.id_matakuliah')
                ->where('krs.kode_tahun_akademik <= ', $kode_tahun_akademik)
                ->where('nim', $value->nim)
                ->order_by('mak.id_matakuliah')
                ->group_by('mak.id_matakuliah')
                ->get()->result_object();

            $total_sks = 0;
            $praktikum = 0;
            $kkp = 0;
            $skripsi = 0;
            $bobot = 0;
            $data_penilaian = (array) data_penilaian($value->nim);

            foreach ($tmp as $val) {
                $kkp += (in_array($val->kode_matakuliah, $mk_kkp, true) ? 1 : 0);
                $skripsi += (in_array($val->kode_matakuliah, $mk_skripsi, true) ? 1 : 0);
                if ($val->nilai_akhir === null || $val->nilai_akhir === '') {
                    continue;
                }
                $mk_sks = $val->sks_teori + $val->sks_praktek + $val->sks_praktikum;
                $total_sks += $mk_sks;
                $praktikum += $val->sks_praktikum;
                $calc = $this->akademikcalculatorservice->hitungSksn($val->nilai_akhir, $mk_sks, $data_penilaian, '-', false);
                $bobot += $calc['sksn'];
            }

            $semester = $this->semester_saat_ini($value->nim, $kode_tahun_akademik);
            $ip = $this->ip($value->nim, $semester, $value->status_pendaftaran ?? 'B');
            $data_new[$key]->praktikum = $praktikum;
            $data_new[$key]->skripsi = $skripsi;
            $data_new[$key]->kkp = $kkp;
            $data_new[$key]->ipk = $total_sks > 0 ? round($bobot / $total_sks, 2, PHP_ROUND_HALF_EVEN) : 0;
            $data_new[$key]->total_sks = $total_sks;
            $data_new[$key]->ip = $ip['ip'];
            if ($include_sks_ip) {
                $data_new[$key]->sks = $ip['sks'];
            }
        }
        return $data_new;
    }

    public function ipk_rata_new($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, $limit, $offset)
    {
        return $this->_fetchRekapIpkData($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, $limit, $offset, false);
    }

    public function all_ipk_rata_new($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi)
    {
        return $this->_fetchRekapIpkData($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, null, null, false);
    }

    public function rekap_ipk_new($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, $limit, $offset)
    {
        return $this->_fetchRekapIpkData($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, $limit, $offset, true);
    }

    public function cetak_rekap_ipk_new($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, $limit, $offset)
    {
        return $this->_fetchRekapIpkData($kode_tahun_akademik, $tahun_angkatan, $kode_program_studi, null, null, true);
    }

    public function mahasiswa_kelulusan($kode_tahun_akademik = null, $kode_program_studi = null, $angkatan = null)
    {
        $this->db->select('mah.nim, mah.nama_mahasiswa, ps.nama_program_studi, ps.singkatan_program_studi, ta.tahun_akademik as tahun_lulus, ta.semester as semester_lulus, substr(mah.nim, 1, 2) as angkatan')
            ->from('mahasiswa as mah')
            ->join('program_studi as ps', 'ps.kode_program_studi = mah.program_studi_kode', 'left')
            ->join('tahun_akademik as ta', 'ta.kode_tahun_akademik = mah.ta_lulus', 'left')
            ->where('mah.ta_lulus IS NOT NULL', null, false)
            ->where('mah.ta_lulus !=', '');

        if (!empty($kode_tahun_akademik) && $kode_tahun_akademik !== 'all') {
            $this->db->where('mah.ta_lulus', $kode_tahun_akademik);
        }
        if (!empty($kode_program_studi) && $kode_program_studi !== 'all') {
            $this->db->where('mah.program_studi_kode', $kode_program_studi);
        }
        if (!empty($angkatan) && $angkatan !== 'all') {
            $this->db->where('substr(mah.nim, 1, 2)', $angkatan);
        }

        $this->db->order_by('mah.nim', 'ASC');
        return $this->db->get()->result_object();
    }

    public function tambah_kelulusan($nim, $kode_tahun_akademik)
    {
        return $this->db->where('nim', $nim)
            ->update('mahasiswa', [
                'ta_lulus' => $kode_tahun_akademik,
                'status' => 'N',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
    }

    public function batal_kelulusan($nim)
    {
        return $this->db->where('nim', $nim)
            ->update('mahasiswa', [
                'ta_lulus' => null,
                'status' => 'A',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
    }

    public function cari_mahasiswa($keyword, $limit = 15)
    {
        return $this->db->select('mah.nim, mah.nama_mahasiswa, ps.nama_program_studi, ps.singkatan_program_studi, mah.ta_lulus, mah.status, ta.tahun_akademik as tahun_lulus, ta.semester as semester_lulus')
            ->from('mahasiswa as mah')
            ->join('program_studi as ps', 'ps.kode_program_studi = mah.program_studi_kode', 'left')
            ->join('tahun_akademik as ta', 'ta.kode_tahun_akademik = mah.ta_lulus', 'left')
            ->group_start()
                ->like('mah.nim', $keyword)
                ->or_like('mah.nama_mahasiswa', $keyword)
            ->group_end()
            ->limit($limit)
            ->get()->result_object();
    }

    public function get_mahasiswa_by_nim($nim)
    {
        return $this->db->select('mah.nim, mah.nama_mahasiswa, ps.nama_program_studi, ps.singkatan_program_studi, mah.ta_lulus, mah.status, ta.tahun_akademik as tahun_lulus, ta.semester as semester_lulus')
            ->from('mahasiswa as mah')
            ->join('program_studi as ps', 'ps.kode_program_studi = mah.program_studi_kode', 'left')
            ->join('tahun_akademik as ta', 'ta.kode_tahun_akademik = mah.ta_lulus', 'left')
            ->where('mah.nim', $nim)
            ->get()->row_object();
    }
}