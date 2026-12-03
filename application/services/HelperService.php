<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class HelperService extends MY_Service
{
    private const KOP_FILE_BY_FAKULTAS = array(
        '01' => 'FT.png',
        '02' => 'FIB.png',
        '03' => 'FK.png',
        '04' => 'FEB.png',
        '05' => 'FSD.png',
        '06' => 'FH.png',
        '07' => 'FP.png',
        '08' => 'PAS.png',
        '09' => 'FKD.png',
    );

    /** Cache per request. Data referensi (prodi, TA aktif, skala nilai) tidak berubah dalam satu request. */
    private static $cache = array();

    private static function memo($bucket, $key, callable $loader)
    {
        if (!isset(self::$cache[$bucket]) || !array_key_exists($key, self::$cache[$bucket])) {
            self::$cache[$bucket][$key] = $loader();
        }
        return self::$cache[$bucket][$key];
    }

    public static function flushCache()
    {
        self::$cache = array();
    }

    public function getKodeProdi($nim)
    {
        return self::memo('prodi', (string) $nim, function () use ($nim) {
            $mah = $this->db->select('program_studi_kode')->from('mahasiswa')->where('nim', $nim)->get()->row_object();
            if (!$mah) return null;
            return $this->db->select('*, fk.kode_fakultas')
                ->from('program_studi as ps')
                ->join('fakultas fk', 'ps.kode_fakultas=fk.kode_fakultas')
                ->where('ps.kode_program_studi', $mah->program_studi_kode)
                ->get()->row_object();
        });
    }

    /**
     * Isi cache getKodeProdi untuk banyak NIM sekaligus (2 query, bukan 2 per NIM).
     * Objek yang disimpan identik dengan hasil getKodeProdi().
     */
    public function warmKodeProdi(array $nims)
    {
        $nims = array_values(array_unique(array_filter(array_map('strval', $nims), 'strlen')));
        $todo = array();
        foreach ($nims as $nim) {
            if (!isset(self::$cache['prodi']) || !array_key_exists($nim, self::$cache['prodi'])) {
                $todo[] = $nim;
            }
        }
        if (empty($todo)) {
            return;
        }

        $nim_prodi = array();
        foreach (array_chunk($todo, 1000) as $chunk) {
            $rows = $this->db->select('nim, program_studi_kode')->where_in('nim', $chunk)->get('mahasiswa')->result();
            foreach ($rows as $r) {
                $nim_prodi[(string) $r->nim] = $r->program_studi_kode;
            }
        }

        $kode_list = array_values(array_unique(array_values($nim_prodi)));
        $prodi_by_kode = array();
        if (!empty($kode_list)) {
            $rows = $this->db->select('*, fk.kode_fakultas')
                ->from('program_studi as ps')
                ->join('fakultas fk', 'ps.kode_fakultas=fk.kode_fakultas')
                ->where_in('ps.kode_program_studi', $kode_list)
                ->get()->result();
            foreach ($rows as $r) {
                $prodi_by_kode[(string) $r->kode_program_studi] = $r;
            }
        }

        foreach ($todo as $nim) {
            $kode = isset($nim_prodi[$nim]) ? (string) $nim_prodi[$nim] : null;
            self::$cache['prodi'][$nim] = ($kode !== null && isset($prodi_by_kode[$kode])) ? $prodi_by_kode[$kode] : null;
        }
    }

    public function availableKompetensi($nim)
    {
        $prodi = $this->getKodeProdi($nim);
        return ($prodi && $prodi->kompetensi == 'Y');
    }


    public function availableExtensi($nim)
    {
        $angkatan = substr($nim, 0, 2);
        $old_kompetensi = substr($nim, 5, 1);
        $new_kompetensi = substr($nim, 6, 1);

        if ($angkatan < 19) {
            return ($old_kompetensi == '5');
        } elseif ($angkatan < 24) {
            return ($new_kompetensi == '1');
        }
        return false;
    }

    public function isSemesterMasukGenap($nim)
    {
        static $genap = null;
        if ($genap === null) {
            $genap = array();
            if ($this->db->table_exists('mahasiswa_semester_masuk')) {
                $rows = $this->db->select('nim')
                    ->where('semester_masuk', 'GENAP')
                    ->get('mahasiswa_semester_masuk')
                    ->result();
                foreach ($rows as $row) {
                    $genap[trim($row->nim)] = true;
                }
            }
        }

        return isset($genap[trim((string) $nim)]);
    }

    public function kodeNamaKurikulum($nim)
    {
        return self::memo('kk', (string) $nim, function () use ($nim) {
            return $this->kodeNamaKurikulumUncached($nim);
        });
    }

    private function kodeNamaKurikulumUncached($nim)
    {
        $ex = substr($nim, 6, 1);
        $gelombang = substr($nim, 5, 1);
        $angkatan = substr($nim, 0, 2);
        $prodi = $this->getKodeProdi($nim);
        if (!$prodi) return null;

        if ($angkatan < 19) {
            if ($gelombang == '5') {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'Y')
                    ->get()->row_object();
            } else {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'N')
                    ->get()->row_object();
            }
        } elseif ($angkatan < 24) {
            if ($ex == '1') {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'Y')
                    ->get()->row_object();
            } else {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'N')
                    ->get()->row_object();
            }
        } else {
            $query = $this->db->select('*,nk.kode_nama_kurikulum')
                ->from('nama_kurikulum as nk')
                ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                ->where('substr(angkatan,3,2)', $angkatan)
                ->where('kode_program_studi', $prodi->kode_program_studi)
                ->get()->row_object();
        }
        return $query ? $query->kode_nama_kurikulum : null;
    }

    public function namaKurikulum($nim)
    {
        $gelombang = substr($nim, 5, 1);
        $ex = substr($nim, 6, 1);
        $angkatan = substr($nim, 0, 2);
        $prodi = $this->getKodeProdi($nim);
        if (!$prodi) return null;

        if ($angkatan < 19) {
            if ($gelombang == '5') {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'Y')
                    ->get()->row_object();
            } else {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'N')
                    ->get()->row_object();
            }
        } else {
            if ($ex == '1') {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'Y')
                    ->get()->row_object();
            } else {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'N')
                    ->get()->row_object();
            }
            if (!$query) {
                $query = $this->db->select('*,nk.kode_nama_kurikulum')
                    ->from('nama_kurikulum as nk')
                    ->join('kurikulum_angkatan ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
                    ->where('substr(angkatan,3,2)', $angkatan)
                    ->where('kode_program_studi', $prodi->kode_program_studi)
                    ->where('ekstensi', 'N')
                    ->get()->row_object();
            }
        }
        return $query;
    }

    public function namaKurikulumNama($nim)
    {
        $k = $this->namaKurikulum($nim);
        return $k ? $k->nama_kurikulum : '';
    }

    public function tahunAkademik()
    {
        return self::memo('ta', 'aktif', function () {
            return $this->db->select('*')->from('tahun_akademik')->where('status', 'A')->get()->row_object();
        });
    }

    public function semester()
    {
        $ta = $this->tahunAkademik();
        return $ta ? $ta->semester : null;
    }

    public function dataPenilaian($nim, $semester = null)
    {
        $tahun = substr($nim, 0, 2);
        $tahun_perubahan = self::memo('dp_perubahan', (string) $nim, function () use ($nim) {
            return $this->db->from('krs')
                ->where('nim', $nim)
                ->where('kode_tahun_akademik >', 25)
                ->count_all_results();
        });
        if ($tahun >= 22 || $tahun_perubahan > 0) {
            return self::memo('dp_skala', 'aktif', function () {
                return $this->db->select('*')
                    ->from('sistem_penilaian_detail')
                    ->where('kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
                    ->get()->result_array();
            });
        }
        return self::memo('dp_skala', 'stup14', function () {
            return $this->db->select('*')
                ->from('stup_grade')
                ->where('kode_nama_kurikulum', 14)
                ->get()->result_array();
        });
    }

    public function sistemPenilaian($nim)
    {
        $kode_nama_kurikulum = $this->kodeNamaKurikulum($nim);
        if (!$kode_nama_kurikulum) return [];
        $penilaian = $this->db->select('*')
            ->from('sistem_penilaian as sp')
            ->join('nama_kurikulum as nk', 'nk.kode_nama_kurikulum=sp.kode_nama_kurikulum')
            ->join('sistem_penilaian_detail as spd', 'sp.kode_sistem_penilaian=spd.kode_sistem_penilaian')
            ->where('nk.kode_nama_kurikulum', $kode_nama_kurikulum)
            ->get()->result_array();
        return $penilaian;
    }

    public function stupGrade($kode_kurikulum_angkatan, $semester = null)
    {
        if ($semester === null) return false;
        $stup = $this->db->select('*')
            ->from('nama_kurikulum as nk')
            ->join('stup_grade as sg', 'nk.kode_nama_kurikulum=sg.kode_nama_kurikulum')
            ->join('kurikulum_angkatan as ka', 'ka.kode_nama_kurikulum=nk.kode_nama_kurikulum')
            ->where('kode_kurikulum_angkatan', $kode_kurikulum_angkatan)
            ->where('ka.semester_stup_grade <= ', $semester)
            ->get()->result_array();
        return count($stup) > 0 ? $stup : false;
    }

    public function rbacCek($con, $id)
    {
        $id_role = (int) $this->session->userdata('id_role');
        if ($id_role === 1) {
            return true;
        }
        return self::memo('rbac', $id_role . '|' . $con . '|' . $id, function () use ($con, $id) {
            $this->load->model('rbac_model');
            $data = $this->rbac_model->get_rbac($con, $id);
            return count($data) > 0;
        });
    }

    public function rbacList($id)
    {
        $this->load->model('rbac_model');
        return $this->rbac_model->get_rbac_role($id);
    }

    public function getKodeMatakuliahKkp()
    {
        $query = $this->db->select('mak.kode_matakuliah')
            ->from('kurikulum as kur')
            ->join('matakuliah as mak', 'kur.id_matakuliah=mak.id_matakuliah')
            ->where('(nama_matakuliah like "%kuliah kerja profesi%" or nama_matakuliah like "%magang%" or nama_matakuliah like "%KKP%" or nama_matakuliah like "%KKN%" or nama_matakuliah like "%Seminar Proposal%" or nama_matakuliah like "%KERJA PRAKTIK%" or nama_matakuliah like "%Thesis%")')
            ->group_by('mak.kode_matakuliah')
            ->get()->result_object();
        $data = [];
        foreach ($query as $row) {
            $data[] = $row->kode_matakuliah;
        }
        return $data;
    }

    public function getKodeMatakuliahKkpSkripsi()
    {
        $query = $this->db->select('mak.kode_matakuliah')
            ->from('kurikulum as kur')
            ->join('matakuliah as mak', 'kur.id_matakuliah=mak.id_matakuliah')
            ->where('(nama_matakuliah like "%kuliah kerja profesi%" or nama_matakuliah like "%Proposal%" or nama_matakuliah like "%magang%" or nama_matakuliah like "%skripsi%" or nama_matakuliah like "%tugas akhir%" or nama_matakuliah like "%KKP%" or nama_matakuliah like "%proyek akhir%" or nama_matakuliah like "%Thesis%")')
            ->group_by('mak.kode_matakuliah')
            ->get()->result_object();
        $data = [];
        foreach ($query as $row) {
            $data[] = $row->kode_matakuliah;
        }
        return $data;
    }

    public function getKodeMatakuliahSkripsi()
    {
        $query = $this->db->select('mak.kode_matakuliah,mak.nama_matakuliah')
            ->from('kurikulum as kur')
            ->join('matakuliah as mak', 'kur.id_matakuliah=mak.id_matakuliah')
            ->where('(nama_matakuliah like "%skripsi%" or nama_matakuliah like "%Proposal%" or nama_matakuliah like "%tugas akhir%" or nama_matakuliah like "%tugas akir%" or nama_matakuliah like "%proyek akhir%" or nama_matakuliah like "%Final Assignment%" or nama_matakuliah like "%Skripsi%" or nama_matakuliah like "%Thesis%")')
            ->group_by('mak.kode_matakuliah')
            ->get()->result_object();
        $data = [];
        foreach ($query as $row) {
            $data[] = $row->kode_matakuliah;
        }
        return $data;
    }

    public function getKodeNamaKurikulumByProdiAngkatan($kode_program_studi, $angkatan)
    {
        $query = $this->db->select('nk.kode_nama_kurikulum')
            ->from('nama_kurikulum as nk')
            ->join('kurikulum_angkatan as ka', 'nk.kode_nama_kurikulum=ka.kode_nama_kurikulum')
            ->where('mid(angkatan,3,2)', $angkatan)
            ->where('kode_program_studi', $kode_program_studi)
            ->where('ekstensi', 'N')
            ->get()->row_object();
        return $query ? $query->kode_nama_kurikulum : null;
    }

    public function getMakulKkpByKodeNamaKurikulum($kode_nama_kurikulum)
    {
        return $this->db->select('mak.id_matakuliah, nama_matakuliah, mak.kode_matakuliah')
            ->from('kurikulum as kur')
            ->join('matakuliah as mak', 'kur.id_matakuliah=mak.id_matakuliah')
            ->where('kur.kode_nama_kurikulum', $kode_nama_kurikulum)
            ->where('(nama_matakuliah like "%kuliah kerja profesi%" or nama_matakuliah like "%magang%" or nama_matakuliah like "%KKP%")')
            ->get()->row_object();
    }

    public function getMatakuliah($id_matakuliah)
    {
        return $this->db->select('*')->from('matakuliah')->where('id_matakuliah', $id_matakuliah)->get()->row_object();
    }

    public function isKaprodi($kode_dosen)
    {
        $cek = $this->db->select('kode_program_studi')
            ->from('kaprodi')
            ->where('kode_dosen', $kode_dosen)
            ->get()->row_object();
        return !empty($cek);
    }

    public function isDekan($kode_dosen)
    {
        $cek = $this->db->select('kode_fakultas')
            ->from('fakultas')
            ->where('dekan', $kode_dosen)
            ->get()->row_object();
        return !empty($cek);
    }

    public function signaturNik($nik)
    {
        $cek = $this->db->select('signature')
            ->from('dosen')
            ->where('nik', $nik)
            ->get()->row_object();
        return $cek ? $cek->signature : null;
    }

    public function bodoKop($nim)
    {
        static $dekan_cache = array();

        $prodi = $this->getKodeProdi($nim);
        if (!$prodi) {
            return array('kop' => '', 'nama_fakultas' => '', 'dekan' => '', 'nik' => '');
        }

        $kode_fak = (string) ($prodi->kode_fakultas ?? '');
        $nama_fakultas = (string) ($prodi->nama_fakultas ?? '');
        if ((substr($nim, 2, 4) == '0108' || substr($nim, 2, 4) == '0402') && $kode_fak === '08') {
            $nama_fakultas = 'Program Pascasarjana';
        }

        $kop = isset(self::KOP_FILE_BY_FAKULTAS[$kode_fak]) ? self::KOP_FILE_BY_FAKULTAS[$kode_fak] : '';
        $prodi_kop = glob(FCPATH . 'assets/gambar/kop/prodi_' . $prodi->kode_program_studi . '.*');
        if (!empty($prodi_kop)) {
            $kop = basename($prodi_kop[0]);
        }

        $dekan_nama = '';
        $dekan_nik = '';
        $kode_dekan = isset($prodi->dekan) ? (string) $prodi->dekan : '';
        if ($kode_dekan !== '') {
            if (!array_key_exists($kode_dekan, $dekan_cache)) {
                $dekan_cache[$kode_dekan] = $this->db->select('nama_dosen, nik')
                    ->from('dosen')
                    ->where('kode_dosen', $kode_dekan)
                    ->limit(1)
                    ->get()->row_object();
            }
            $dekan_row = $dekan_cache[$kode_dekan];
            if ($dekan_row) {
                $dekan_nama = (string) ($dekan_row->nama_dosen ?? '');
                $dekan_nik = (string) ($dekan_row->nik ?? '');
            }
        }

        return array(
            'kop'           => $kop,
            'nama_fakultas' => $nama_fakultas,
            'dekan'         => $dekan_nama,
            'nik'           => $dekan_nik,
        );
    }

    public function pembayaranMahasiswa($nim)
    {
        $kode_tahun_akademik = $this->tahunAkademik();
        if (!$kode_tahun_akademik) return null;
        return $this->db->select('*')
            ->from('status_perkuliahan')
            ->where('nim', $nim)
            ->where('kode_tahun_akademik', $kode_tahun_akademik->kode_tahun_akademik)
            ->get()->row_object();
    }

    public function block($nim)
    {
        $block = $this->db->where('nim', $nim)->get('block')->row_object();
        return $block ? true : false;
    }

    public function cekKomentarRevisi($kelas_id)
    {
        $komentar = $this->db->where('kelas_id', $kelas_id)->where('isian', 'R')->get('kelas_validasi')->row_object();
        return $komentar ? true : false;
    }

    public function mkHidden()
    {
        return $this->db->select('id_matakuliah')
            ->from('matakuliah')
            ->like('nama_matakuliah', 'Data Science')
            ->get()->result_array();
    }

    public function prodiAktifKrs($kode_program_studi)
    {
        $ta = $this->tahunAkademik();
        if (!$ta) return null;
        if ($kode_program_studi == '2') {
            return $ta->kode_tahun_akademik + 1;
        }
        return $ta->kode_tahun_akademik;
    }
}
