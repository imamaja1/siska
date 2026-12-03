<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Petikan_nilai_model extends CI_Model {

    const MAX_SEMESTER_KURIKULUM = 8;

    public function __construct() {
        parent::__construct();
        $this->load->service('AkademikCalculatorService');
    }

    public function filter($angkatan, $kode_program_studi, $limit, $offset) {

        $query = $this->db->select('krs.kode_krs, krs.nim, mah.nama_mahasiswa, semester')
                        ->from('krs')
                        ->join('mahasiswa as mah', 'krs.nim=mah.nim')
                        ->where('mah.program_studi_kode', $kode_program_studi)
                        ->where('substring(krs.nim,1,2)', $angkatan)
                        ->limit($limit, $offset)
                        ->group_by('krs.nim')
                        ->order_by('krs.nim ASC')
                        ->get()->result();

        return $query;
    }

    public function count_data_filter($angkatan, $kode_program_studi) {
        $row = $this->db->select('COUNT(DISTINCT krs.nim) AS total', false)
                        ->from('krs')
                        ->join('mahasiswa as mah', 'krs.nim=mah.nim')
                        ->where('substring(krs.nim,1,2)', $angkatan)
                        ->where('mah.program_studi_kode', $kode_program_studi)
                        ->get()->row();

        return (int) $row->total;
    }

    public function cari($keyword, $limit, $offset) {
        $query = $this->db->select('krs.kode_krs, krs.nim, mah.nama_mahasiswa, semester')
                        ->from('krs')
                        ->join('mahasiswa as mah', 'krs.nim=mah.nim')
                        ->like('nama_mahasiswa', $keyword, 'both')
                        ->or_like('mah.nim', $keyword, 'both')
                        ->limit($limit, $offset)
                        ->group_by('krs.nim')
                        ->order_by('krs.nim ASC')
                        ->get()->result();

        return $query;
    }

    public function count_cari($keyword) {
        $row = $this->db->select('COUNT(DISTINCT krs.nim) AS total', false)
                        ->from('krs')
                        ->join('mahasiswa as mah', 'krs.nim=mah.nim')
                        ->like('nama_mahasiswa', $keyword, 'both')
                        ->or_like('mah.nim', $keyword, 'both')
                        ->get()->row();

        return (int) $row->total;
    }

    public function get_by_nim($nim, $angkatan = null) {
        $this->db->select('mah.*')
                ->from('mahasiswa as mah')
                ->where('mah.nim', $nim);

        if ($angkatan !== null && $angkatan !== '') {
            $this->db->where('substring(mah.nim,1,2)', $angkatan);
        }

        return $this->db->get()->row_object();
    }

    public function petikan_nilai($nim, $kode_nama_kurikulum) {
        $kurikulum = $this->db->select('kur.*, mak.*')
                        ->from('kurikulum as kur')
                        ->join('matakuliah as mak', 'kur.id_matakuliah=mak.id_matakuliah')
                        ->where('kode_nama_kurikulum', $kode_nama_kurikulum)
                        ->where('semester >=', 1)
                        ->where('semester <=', self::MAX_SEMESTER_KURIKULUM)
                        ->order_by('semester ASC, substr(mak.kode_matakuliah,-4,4) ASC, kur.kode_kurikulum ASC', '', false)
                        ->get()->result();

        return $this->susunPetikan($nim, $kurikulum, $this->riwayatNilaiPerMatakuliah($nim));
    }
    //Fungsi Pendukung
    public function get_kode_krs($nim) {
        $query = $this->db->where('nim', $nim)->get('krs')->result();

        $data = array();
        foreach ($query as $row) {
            $data[] = $this->get_kode_krs_detail($row->kode_krs);
        }

        return $data;
    }

    public function get_kode_krs_detail($kode_krs) {

        $query = $this->db->query("SELECT *, krs.semester FROM krs, krs_detail, khs_detail, matakuliah WHERE krs_detail.kode_krs=krs.kode_krs and krs_detail.kode_krs_detail=khs_detail.kode_krs_detail and krs_detail.id_matakuliah=matakuliah.id_matakuliah and krs_detail.kode_krs=?", array($kode_krs))->result();
        return $query;
    }

    public function sistem_penilaian($nim) {
        $angkatan = substr($nim, 0, 2);
        $kode_jurusan = substr($nim, 2, 2);
        $kode_jenjang = substr($nim, 4, 1);

        $kode_program_studi = $this->get_kode_prodi($kode_jurusan, $kode_jenjang);

        $penilaian = $this->db->query("SELECT * FROM (SELECT distinct kode_sistem_penilaian_detail, mid(angkatan,-2) as angkatan, nama_kurikulum.kode_nama_kurikulum, nilai_minimum, nilai_maksimum, grade, bobot_nilai, kategori, keterangan, nama_kurikulum, kode_program_studi FROM nama_kurikulum, kurikulum, sistem_penilaian, sistem_penilaian_detail WHERE nama_kurikulum.kode_nama_kurikulum=kurikulum.kode_nama_kurikulum and nama_kurikulum.kode_nama_kurikulum=sistem_penilaian.kode_nama_kurikulum and sistem_penilaian.kode_sistem_penilaian=sistem_penilaian_detail.kode_sistem_penilaian) as mhs WHERE angkatan=? and kode_program_studi=?", array($angkatan, $kode_program_studi))->result_array();

        return $penilaian;
    }

    public function get_kode_prodi($kode_jurusan, $kode_jenjang) {
        $query = $this->db->query("SELECT kode_program_studi FROM program_studi, jurusan, jenjang WHERE program_studi.id_jenjang=jenjang.id_jenjang and program_studi.id_jurusan=jurusan.id_jurusan and kode_jenjang=? and kode_jurusan=?", array($kode_jenjang, $kode_jurusan))->row_object();
        return $query ? $query->kode_program_studi : null;
    }

    public function petikan_nilai_new($nim, $kode_nama_kurikulum, $mhs_semester = null, $kode_tahun_akademik = null) {
        $kurikulum = $this->db->select('kur.semester, mak.kode_matakuliah, mak.nama_matakuliah, mak.sks_teori, mak.sks_praktek, mak.sks_praktikum, mak.param1, mk.id_matakuliah as kompetensi, mk.kode_kompetensi')
                        ->from('kurikulum as kur')
                        ->join('matakuliah as mak', 'kur.id_matakuliah=mak.id_matakuliah')
                        ->join('matakuliah_kompetensi as mk', 'mk.id_matakuliah=mak.id_matakuliah', 'left')
                        ->where('kode_nama_kurikulum', $kode_nama_kurikulum)
                        ->where('semester >=', 1)
                        ->where('semester <=', self::MAX_SEMESTER_KURIKULUM)
                        ->group_by('kur.semester, mak.id_matakuliah')
                        ->order_by('kur.semester ASC, substr(mak.kode_matakuliah,-4,4) ASC, MIN(kur.kode_kurikulum) ASC', '', false)
                        ->get()->result();

        return $this->susunPetikan($nim, $kurikulum, $this->riwayatNilaiPerMatakuliah($nim, $mhs_semester, $kode_tahun_akademik, true));
    }

    /**
     * Satu query untuk seluruh riwayat KRS/KHS mahasiswa, dikelompokkan per kode matakuliah.
     * Menggantikan 1-2 query per matakuliah pada implementasi lama.
     */
    private function riwayatNilaiPerMatakuliah($nim, $mhs_semester = null, $kode_tahun_akademik = null, $filter_periode = false) {
        $this->db->select('m.kode_matakuliah, k.semester, hd.kode_krs_detail, hd.nilai_harian, hd.nilai_uts, hd.nilai_uas, hd.nilai_akhir')
                        ->from('krs as k')
                        ->join('krs_detail as kd', 'k.kode_krs=kd.kode_krs')
                        ->join('khs_detail as hd', 'kd.kode_krs_detail=hd.kode_krs_detail', 'left')
                        ->join('matakuliah as m', 'kd.id_matakuliah=m.id_matakuliah')
                        ->where('k.nim', $nim)
                        ->where_not_in('kd.status', 'K');
        if ($filter_periode) {
            if ($kode_tahun_akademik !== null && $kode_tahun_akademik !== '') {
                $this->db->where('k.kode_tahun_akademik <=', $kode_tahun_akademik);
            } else {
                $this->db->where('k.semester < ', $mhs_semester);
            }
        }
        $rows = $this->db->order_by('k.semester', 'ASC')->order_by('kd.kode_krs_detail', 'ASC')->get()->result_object();

        $peta = array();
        foreach ($rows as $row) {
            $peta[strtoupper(rtrim((string) $row->kode_matakuliah))][] = $row;
        }
        return $peta;
    }

    private function susunPetikan($nim, array $kurikulum, array $riwayat) {
        $per_semester = array();
        foreach ($kurikulum as $row) {
            $per_semester[(int) $row->semester][] = $row;
        }

        $data = array();
        $n = 0;
        $t_sks = 0;
        $t_sksn = 0;
        for ($j = 1; $j <= self::MAX_SEMESTER_KURIKULUM; $j++) {
            if (empty($per_semester[$j])) {
                break;
            }
            $data[$n]['semester'] = $j;
            $i = 0;
            foreach ($per_semester[$j] as $row) {
                $attempts_rows = isset($riwayat[strtoupper(rtrim((string) $row->kode_matakuliah))]) ? $riwayat[strtoupper(rtrim((string) $row->kode_matakuliah))] : array();
                $jumlah = count($attempts_rows);
                // Query lama memakai count() tanpa GROUP BY (baris representatif tidak terdefinisi,
                // praktiknya baris dengan kode_krs_detail terkecil). Dibuat eksplisit di sini.
                $cek = null;
                foreach ($attempts_rows as $cand) {
                    if ($cek === null || $cand->kode_krs_detail < $cek->kode_krs_detail) {
                        $cek = $cand;
                    }
                }
                $item = array();
                if (isset($row->kode_kompetensi) && $row->kode_kompetensi) {
                    $item['mk_pilihan'] = true;
                }
                $sks = $row->sks_teori + $row->sks_praktek + $row->sks_praktikum;
                if ($jumlah > 0) {
                    $item['jumlah_data'] = (string) $jumlah; // MySQL count() mengembalikan string; dipertahankan agar identik
                    $item['kode_krs'] = $cek->kode_krs_detail;
                    $item['semester'] = $cek->semester;
                    $item['nilai_harian'] = $cek->nilai_harian;
                    $item['nilai_uts'] = $cek->nilai_uts;
                    $item['nilai_uas'] = $cek->nilai_uas;
                    $item['nilai_akhir'] = $cek->nilai_akhir;
                    $item['kode_matakuliah'] = $row->kode_matakuliah;
                    $item['nama_matakuliah'] = $row->nama_matakuliah;
                    $item['param1'] = $row->param1;
                    $item['sks_teori'] = $row->sks_teori;
                    $item['sks_praktek'] = $row->sks_praktek;
                    $item['sks_praktikum'] = $row->sks_praktikum;
                    if ($jumlah == 1) {
                        if ($cek->nilai_akhir !== null && $cek->nilai_akhir !== '') {
                            $calc = $this->akademikcalculatorservice->hitungSksn($cek->nilai_akhir, $sks, (array) data_penilaian($nim, $cek->semester), 'E', false);
                            $item['sks'] = $sks;
                            $item['grade'] = $calc['grade'];
                            $item['sksn'] = $calc['sksn'];
                        } else {
                            $item['grade'] = 'E';
                            $item['sksn'] = 0;
                            $item['sks'] = $sks;
                        }
                    } else {
                        $attempts = array();
                        $max_nilai = 0;
                        $max_grade = '-';
                        $max_sksn = 0;
                        $max_semester = null;
                        $has_graded = false;
                        foreach ($attempts_rows as $s) {
                            $grade = 'E';
                            $sksn = 0;
                            $na = null;
                            if ($s->nilai_akhir !== null && $s->nilai_akhir !== '') {
                                $na = $s->nilai_akhir * 1;
                                $calc = $this->akademikcalculatorservice->hitungSksn($na, $sks, (array) data_penilaian($nim, $s->semester), 'E', false);
                                $grade = $calc['grade'];
                                $sksn = $calc['sksn'];
                                if (!$has_graded || $na > $max_nilai) {
                                    $max_nilai = $na;
                                    $max_grade = $grade;
                                    $max_sksn = $sksn;
                                    $max_semester = $s->semester;
                                    $has_graded = true;
                                }
                            }
                            $attempts[] = array(
                                'semester' => $s->semester,
                                'nilai_akhir' => $na,
                                'grade' => $grade,
                                'sksn' => $sksn,
                            );
                        }
                        $item['attempts'] = $attempts;
                        $item['semester'] = $has_graded ? $max_semester : (!empty($attempts) ? end($attempts)['semester'] : $j);
                        if ($has_graded) {
                            $item['nilai_akhir'] = $max_nilai;
                            $item['grade'] = $max_grade;
                            $item['sksn'] = $max_sksn;
                            $item['sks'] = $sks;
                        } else {
                            $item['nilai_akhir'] = null;
                            $item['grade'] = 'E';
                            $item['sksn'] = 0;
                            $item['sks'] = $sks;
                        }
                    }
                } else {
                    $item['kode_matakuliah'] = $row->kode_matakuliah;
                    $item['nama_matakuliah'] = $row->nama_matakuliah;
                    $item['param1'] = $row->param1;
                    $item['sks_teori'] = $row->sks_teori;
                    $item['sks_praktek'] = $row->sks_praktek;
                    $item['sks_praktikum'] = $row->sks_praktikum;
                    $item['jumlah_data'] = 0;
                    $item['semester'] = $j;
                    $item['grade'] = '-';
                    $item['sksn'] = 0;
                    $item['sks'] = 0;
                }
                $data[$n]['data_nilai'][$i] = $item;
                $t_sks = $t_sks + $item['sks'];
                $t_sksn = $t_sksn + $item['sksn'];
                $i++;
            }
            $data[$n]['sks'] = $t_sks;
            $data[$n]['sksn'] = $t_sksn;
            $n++;
        }
        return $data;
    }
}

/* End of file Petikan_nilai_model.php */
/* Location: ./application/models/Petikan_nilai_model.php */
?>