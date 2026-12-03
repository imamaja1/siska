<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class NilaiService extends MY_Service {

    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'akademik/Petikan_nilai_model',
            'akademik/Mahasiswa_model',
            'jurusan/m_tahun_akademik'
        ));
        $this->load->service('AkademikCalculatorService');
    }

    /**
     * Get Petikan Nilai Data
     * 
     * @param string $nim
     * @param string $type  'all', 'ganjil', 'genap'
     * @return array
     */
    public function get_petikan_nilai_data($nim, $type = 'all', $kode_tahun_akademik = null) {
        $kode_nama_kurikulum = kode_nama_kurikulum($nim);
        $tahun_akademik_aktif = tahun_akademik();

        $mahasiswa = $this->Mahasiswa_model->get($nim);
        $prodi = get_kode_prodi($nim);

        $ta_terpilih = null;
        if ($kode_tahun_akademik !== null && $kode_tahun_akademik !== '') {
            $ta_terpilih = $this->db->select('*, tahun_akademik as ta')
                ->from('tahun_akademik')
                ->where('kode_tahun_akademik', $kode_tahun_akademik)
                ->get()->row_object();
        }

        $data_petikan = null;
        $semester_target = null;
        $semester_total = null;
        $semester_jalan = null;

        if ($ta_terpilih) {
            // Snapshot per Tahun Akademik: KRS dengan kode_tahun_akademik <= TA terpilih
            $semester_target = null;
            $semester_jalan = null;

            $data_petikan = $this->Petikan_nilai_model->petikan_nilai_new($nim, $kode_nama_kurikulum, null, $ta_terpilih->kode_tahun_akademik);

            $ta_data = $ta_terpilih;
            $type = 'snapshot';
        } else {
            $tahun_akademik_id = $tahun_akademik_aktif->kode_tahun_akademik - 1;
            $ta_data = $this->db->select('*, tahun_akademik as ta')
                ->from('tahun_akademik')
                ->where('kode_tahun_akademik', $tahun_akademik_id)
                ->get()->row_object();

            if ($type === 'all') {
                $data_petikan = $this->Petikan_nilai_model->petikan_nilai($nim, $kode_nama_kurikulum);
            } else {
                // Logic for ganjil/genap
                $semester_record = $this->db->select('semester')
                    ->from('krs')
                    ->where('nim', $nim)
                    ->order_by('kode_krs', 'desc')
                    ->limit(1)
                    ->get()->row();

                $semester = $semester_record ? $semester_record->semester : 1;

                // Calculate running semester (semester jalan)
                $angkatan = substr($nim, 0, 2);
                $tahun_akademik_year = substr($tahun_akademik_aktif->tahun_akademik, -2);
                $semester_jalan_awal = $tahun_akademik_year - $angkatan;

                if ($tahun_akademik_aktif->semester == 1) {
                    $semester_jalan = ($semester_jalan_awal - 1) * 2 + 1;
                } else {
                    $semester_jalan = ($semester_jalan_awal - 1) * 2 + 2;
                }

                if ($semester < $semester_jalan) {
                    $semester = $semester_jalan;
                } else {
                    if ($type === 'ganjil') {
                        if ($semester % 2 === 0) {
                            $semester = $semester - 1;
                        }
                    } else if ($type === 'genap') {
                        if ($semester % 2 != 0) {
                            $semester = $semester - 1;
                        }
                    }
                }

                $semester_target = $semester + 1;
                $semester_total = $semester;
                $data_petikan = $this->Petikan_nilai_model->petikan_nilai_new($nim, $kode_nama_kurikulum, $semester_target);

                // fix_ta logic
                if ($type === 'ganjil') {
                    if ($tahun_akademik_aktif->kode_tahun_akademik % 2 == 1) {
                        $fix_ta = $tahun_akademik_aktif->kode_tahun_akademik;
                    } else {
                        $fix_ta = $tahun_akademik_aktif->kode_tahun_akademik - 1;
                    }
                    $ta_data = $this->db->select('*, tahun_akademik as ta')->from('tahun_akademik')->where('kode_tahun_akademik', $fix_ta)->get()->row_object();
                } else if ($type === 'genap') {
                    if ($tahun_akademik_aktif->kode_tahun_akademik % 2 == 0) {
                        $fix_ta = $tahun_akademik_aktif->kode_tahun_akademik;
                    } else {
                        $fix_ta = $tahun_akademik_aktif->kode_tahun_akademik - 1;
                    }
                    $ta_data = $this->db->select('*, tahun_akademik as ta')->from('tahun_akademik')->where('kode_tahun_akademik', $fix_ta)->get()->row_object();
                }
            }
        }

        // Dekan & Signature (TTD)
        $dekan = null;
        if ($prodi && !empty($prodi->dekan)) {
            $dekan = $this->db->select('kode_dosen, nama_dosen, nik, signature')
                ->from('dosen')
                ->where('kode_dosen', $prodi->dekan)
                ->get()->row_object();
        }

        $nama_dekan = $dekan ? $dekan->nama_dosen : '';
        $nik_dekan  = $dekan ? $dekan->nik : '';

        $ttd = '';
        if ($dekan && !empty($dekan->signature) && file_exists(FCPATH . 'assets/signature-dosen/' . $dekan->signature)) {
            $ttd = $dekan->signature;
        } elseif (!empty($nik_dekan)) {
            $dosen = $this->db->select('signature')->from('dosen')->where('nik', $nik_dekan)->get()->row_object();
            $ttd = $dosen ? $dosen->signature : '';
        }

        $total = $this->hitung_total_petikan($data_petikan, $type, $semester_total);

        // Kop surat prodi / fakultas
        $kop_file = '';
        if ($prodi && !empty($prodi->kode_program_studi)) {
            $prodi_kop = glob(FCPATH . 'assets/gambar/kop/prodi_' . $prodi->kode_program_studi . '.*');
            if (!empty($prodi_kop)) {
                $kop_file = basename($prodi_kop[0]);
            }
        }
        if (empty($kop_file) && function_exists('bodo_kop')) {
            $kop_file = bodo_kop($nim)['kop'] ?? '';
        }

        return array(
            'sub_judul' => $nim,
            'data' => $data_petikan,
            'mahasiswa' => $mahasiswa,
            'tahun_akademik' => $ta_data,
            'prodi' => $prodi,
            'semester' => $semester_target,
            'semester_jalan' => isset($semester_jalan) ? $semester_jalan : 0,
            'ttd' => $ttd,
            'nama_dekan' => $nama_dekan,
            'nik_dekan' => $nik_dekan,
            'dekan' => $dekan,
            'kop_file' => $kop_file,
            'total_sks' => $total['total_sks'],
            'total_sksn' => $total['total_sksn'],
            'ipk' => $total['ipk'],
        );
    }

    /**
     * Hitung total SKS, SKSN, dan IPK transkrip (single source of truth).
     *
     * @param array  $data_petikan
     * @param string $type     'all', 'ganjil', 'genap'
     * @param int    $semester semester target (untuk ganjil/genap)
     * @return array
     */
    public function hitung_total_petikan($data_petikan, $type = 'all', $semester = null) {
        $total_sks = 0;
        $total_sksn = 0;

        if (is_array($data_petikan)) {
            foreach ($data_petikan as $key) {
                if (!isset($key['data_nilai'])) {
                    continue;
                }
                foreach ($key['data_nilai'] as $row) {
                    $is_taken = (isset($row['jumlah_data']) && $row['jumlah_data'] > 0);
                    if (!$is_taken) {
                        continue;
                    }
                    if ($type === 'all' || $type === 'snapshot') {
                        $total_sks = $total_sks + $row['sks'];
                        $total_sksn = $total_sksn + $row['sksn'];
                    } else {
                        if ((isset($row['semester']) && $row['semester'] <= $semester) || (isset($row['semester']) && $row['semester'] === 'K')) {
                            $total_sks = $total_sks + ($row['sks_teori'] + $row['sks_praktek'] + $row['sks_praktikum']);
                            $total_sksn = $total_sksn + $row['sksn'];
                        }
                    }
                }
            }
        }

        return array(
            'total_sks' => $total_sks,
            'total_sksn' => $total_sksn,
            'ipk' => $total_sks != 0 ? $total_sksn / $total_sks : 0,
        );
    }

    public function validasi_kelas_nilai($kelas_id, $tipe) {
        $nilai = $this->db->select('dn.*')
            ->from('kelas_mahasiswa as km')
            ->join('dummy_nilai as dn', 'dn.kode_krs_detail=km.kode_krs_detail')
            ->where('kelas_id', $kelas_id)
            ->get()->result();

        $this->load->model('akademik/nilai_model');
        $batch = array();
        foreach ($nilai as $row) {
            $batch[$row->dummy_id] = array(
                'nilai_harian' => $row->dummy_harian,
                'nilai_uts' => $row->dummy_uts,
                'nilai_uas' => $row->dummy_uas,
                'nilai_akhir' => $row->dummy_na,
            );
        }
        $this->nilai_model->validasi_dekan_batch($batch);

        if ($tipe == 'uts') {
            $this->db->where('kelas_id', $kelas_id)->update('kelas', array('status_nilai_uts' => 'T', 'validasi_nilai_uts' => 'T', 'validasi_dekan_uts' => 'T', 'valid_uts' => '2'));
            $this->db->insert('kelas_validasi', ['kelas_id' => $kelas_id, 'isian_uts' => 'T', 'validasi_prodi_uts' => 'T', 'validasi_dekan_uts' => 'T']);
        } else {
            $this->db->where('kelas_id', $kelas_id)->update('kelas', array('status_nilai' => 'T', 'validasi_nilai' => 'T', 'validasi_dekan' => 'T', 'param_uas' => '', 'status_revisi_uas' => ''));
            $this->db->insert('kelas_validasi', ['kelas_id' => $kelas_id, 'isian' => 'T', 'validasi_prodi' => 'T', 'validasi_dekan' => 'T']);
        }
        return true;
    }

    public function get_grade($nim, $semester, $nilai_akhir) {
        $data_penilaian = data_penilaian($nim, $semester);
        $resolved = $this->akademikcalculatorservice->resolveGradeFromArray($nilai_akhir, (array) $data_penilaian, '', true);
        return array('grade' => $resolved['grade'], 'keterangan' => $resolved['keterangan']);
    }

    public function get_persentase_penginputan_prodi($kode_program_studi, $kode_tahun_akademik) {
        $this->load->model('akademik/nilai_model');
        $matakuliah = $this->nilai_model->get_all_matakuliah_by_tahun_akademik_and_jurusan($kode_tahun_akademik, $kode_program_studi);
        if (empty($matakuliah)) {
            return [];
        }

        $ids = [];
        foreach ($matakuliah as $row) {
            $ids[] = $row->id_matakuliah;
        }

        // Satu query agregat untuk seluruh matakuliah (sebelumnya 2 query per matakuliah).
        $agregat = [];
        foreach (array_chunk(array_values(array_unique($ids)), 500) as $chunk) {
            $rows = $this->db->select('kd.id_matakuliah, COUNT(*) AS semua, SUM(khd.nilai_akhir IS NOT NULL) AS terisi', false)
                ->from('krs_detail as kd')
                ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
                ->join('matakuliah as mak', 'mak.id_matakuliah=kd.id_matakuliah')
                ->join('krs', 'krs.kode_krs=kd.kode_krs')
                ->where('krs.kode_tahun_akademik', $kode_tahun_akademik)
                ->where_not_in('kd.status', ['K'])
                ->where_in('kd.id_matakuliah', $chunk)
                ->group_by('kd.id_matakuliah')
                ->get()->result();
            foreach ($rows as $r) {
                $agregat[$r->id_matakuliah] = $r;
            }
        }

        $hasil = [];
        $i = 0;
        foreach ($matakuliah as $row) {
            $total = isset($agregat[$row->id_matakuliah]) ? (int) $agregat[$row->id_matakuliah]->semua : 0;
            $terisi = isset($agregat[$row->id_matakuliah]) ? (int) $agregat[$row->id_matakuliah]->terisi : 0;

            $hasil[$i]['semua'] = $total;
            $hasil[$i]['terisi'] = $terisi;
            $hasil[$i]['nama_matakuliah'] = $row->nama_matakuliah;
            $hasil[$i]['kode_matakuliah'] = $row->kode_matakuliah;
            $hasil[$i]['id_matakuliah'] = $row->id_matakuliah;
            $hasil[$i]['persen'] = $total > 0 ? number_format($terisi / $total * 100, 2) : 0;
            $hasil[$i]['status'] = $total == $terisi ? true : false;
            $i++;
        }
        return $hasil;
    }
    public function get_persentase_penginputan_semua($kode_tahun_akademik) {
        $this->load->model('jurusan/program_studi/nama_jurusan_model');
        $prodi = $this->nama_jurusan_model->get();
        $persen = [];
        $j = 0;
        foreach ($prodi as $item) {
            $persen[$j]['kode_program_studi'] = $item->kode_program_studi;
            $persen[$j]['nama_program_studi'] = $item->nama_program_studi;
            
            $hasil = $this->get_persentase_penginputan_prodi($item->kode_program_studi, $kode_tahun_akademik);
            
            $persen_semua = count($hasil);
            $persen_terisi = 0;
            $persen_makul = 0;
            foreach ($hasil as $h) {
                if ($h['status']) $persen_terisi++;
                $persen_makul += $h['persen'];
            }

            $persen[$j]['semua'] = $persen_semua;
            $persen[$j]['terisi'] = $persen_terisi;
            $persen[$j]['persen'] = $persen_semua > 0 ? $persen_makul / $persen_semua : 0;
            $persen[$j]['status'] = $persen_semua == $persen_terisi && $persen_semua != 0 ? true : false;
            $j++;
        }
        return $persen;
    }

    public function get_distribusi_nilai($kode_tahun_akademik, $kode_program_studi) {
        $data_kelas = $this->db->select('kelas.kelas_id, mak.kode_matakuliah, nama_matakuliah, nama_kelas, semester, group_concat(nama_dosen) as nama_dosen')
            ->from('kelas')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kelas.id_matakuliah')
            ->join('nama_kelas', 'nama_kelas.nama_kelas_id=kelas.nama_kelas_id')
            ->join('mengajar', 'mengajar.kelas_id=kelas.kelas_id', 'left')
            ->join('dosen', 'mengajar.kode_dosen=dosen.kode_dosen', 'left')
            ->where('kelas.kode_tahun_akademik', $kode_tahun_akademik)
            ->where('kelas.kode_program_studi', $kode_program_studi)
            ->order_by('mak.nama_matakuliah')
            ->group_by('kelas.kelas_id')
            ->get()->result_object();

        $valid_kelas = array_filter($data_kelas, function($row) {
            return !empty($row->nama_dosen);
        });

        if (empty($valid_kelas)) {
            return array();
        }

        $sistem_penilaian = $this->db->where('kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->order_by('kode_sistem_penilaian_detail', 'ASC')
            ->get('sistem_penilaian_detail')
            ->result();

        $kelas_ids = array_column($valid_kelas, 'kelas_id');

        $nilai_records = $this->db->select('km.kelas_id, khd.nilai_akhir')
            ->from('kelas_mahasiswa as km')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail', 'left')
            ->join('khs_detail as khd', 'khd.kode_krs_detail=kd.kode_krs_detail', 'left')
            ->where_in('km.kelas_id', $kelas_ids)
            ->get()->result();

        $grouped_nilai = array();
        foreach ($nilai_records as $nr) {
            $grouped_nilai[$nr->kelas_id][] = $nr->nilai_akhir;
        }

        $data = array();
        $i = 0;
        foreach ($valid_kelas as $row) {
            $data[$i]['kode_matakuliah'] = $row->kode_matakuliah;
            $data[$i]['nama_kelas'] = $row->nama_kelas;
            $data[$i]['nama_matakuliah'] = $row->nama_matakuliah;
            $data[$i]['semester'] = $row->semester;
            $data[$i]['nama_dosen'] = $row->nama_dosen;

            $class_nilai = isset($grouped_nilai[$row->kelas_id]) ? $grouped_nilai[$row->kelas_id] : array();
            $total = count($class_nilai);
            $data[$i]['total'] = $total;

            $data[$i]['data'] = array();
            foreach ($sistem_penilaian as $grade) {
                $jumlah = 0;
                foreach ($class_nilai as $na) {
                    if ($na !== null && $na !== '' && (float)$na >= (float)$grade->nilai_minimum && (float)$na <= (float)$grade->nilai_maksimum) {
                        $jumlah++;
                    }
                }
                $persen = $total > 0 ? ($jumlah / $total) * 100 : 0;
                $data[$i]['data'][] = (object) array(
                    'grade' => $grade->grade,
                    'jumlah' => $jumlah,
                    'persen' => $persen
                );
            }
            $i++;
        }
        return $data;
    }

    public function get_cetak_nilai_data($kelas_id) {
        $data['query1'] = $this->db->select('*,kl.semester as kls, ta.semester as tas, mt.kode_matakuliah as mtkm')
            ->from('kelas as kl')
            ->join('tahun_akademik as ta', 'ta.kode_tahun_akademik=kl.kode_tahun_akademik')
            ->join('matakuliah as mt', 'mt.id_matakuliah=kl.id_matakuliah')
            ->join('program_studi as ps', 'ps.kode_program_studi=kl.kode_program_studi')
            ->join('fakultas as pt', 'pt.kode_fakultas=ps.kode_fakultas')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kl.nama_kelas_id')
            ->join('mengajar as mj', 'mj.kelas_id=kl.kelas_id')
            ->join('dosen as ds', 'ds.kode_dosen=mj.kode_dosen')
            ->join('kelas_mahasiswa as km', 'km.kelas_id=kl.kelas_id')
            ->join('krs_detail as kde', 'kde.kode_krs_detail=km.kode_krs_detail')
            ->join('krs as rs', 'rs.kode_krs=kde.kode_krs')
            ->join('persentasi_nilai_dosen as pnd', 'pnd.kelas_id=kl.kelas_id')
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->row();

        $data['query2'] = $this->db->select('mah.nim, nama_mahasiswa, nilai_harian, nilai_uts, nilai_uas, nilai_akhir,block.id as block_id,mbkm.id as mbkm_id')
            ->from('kelas_mahasiswa as km, sistem_penilaian_detail as spd')
            ->join('kelas', 'kelas.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'krs.nim=mah.nim')
            ->join('block','block.nim = mah.nim','left')
            ->join('mbkm','mbkm.nim = mah.nim','left')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->where('kelas.kelas_id', $kelas_id)
            ->where('spd.kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->group_by('nama_mahasiswa')
            ->order_by('substr(mah.nim,1,2) asc')
            ->order_by('substr(mah.nim,6,1) asc')
            ->order_by('substr(mah.nim,-4,4) asc')
            ->get()->result();

        $data['query3'] = $this->db->select('ds.nama_dosen as dosen_fakultas, ds.nik as nik_dosen_fakultas')
            ->from('kelas as kl')
            ->join('program_studi as ps', 'ps.kode_program_studi=kl.kode_program_studi')
            ->join('fakultas as pt', 'pt.kode_fakultas=ps.kode_fakultas')
            ->join('dosen as ds', 'ds.kode_dosen=pt.dekan')
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->row();

        $data['query4'] = $this->db->select('*')
            ->from('sistem_penilaian_detail')
            ->where('kode_sistem_penilaian=', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->order_by('bobot_nilai', 'desc')
            ->get()->result();
      
        $data['nama_dosen'] = $this->db->select('ps.singkatan_program_studi,status_nilai, validasi_nilai, validasi_dekan, nama_kelas, nama_matakuliah,kelas.kelas_id, mengajar_id, GROUP_CONCAT(nama_dosen SEPARATOR "/") as nama_dosen, GROUP_CONCAT(nik SEPARATOR "/") as nik, mak.kode_matakuliah')
            ->from('kelas')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas.nama_kelas_id')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kelas.id_matakuliah')
            ->join('mengajar as meng', 'meng.kelas_id=kelas.kelas_id', 'left')
            ->join('dosen', 'meng.kode_dosen=dosen.kode_dosen', 'left')
            ->join('program_studi as ps', 'ps.kode_program_studi=kelas.kode_program_studi')
            ->where('kelas.kelas_id', $kelas_id)
            ->get()->row();
        
        return $data;
    }

    public function cari_mak_mahasiswa($nim) {
        $hasil = $this->db->select('*,kd.kode_krs_detail, mak.kode_matakuliah, max(nilai_akhir)')
            ->from('krs')
            ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('matakuliah as mak', 'kd.id_matakuliah=mak.id_matakuliah')
            ->where('nim', $nim)
            ->group_by('mak.kode_matakuliah')
            ->order_by('mak.kode_matakuliah','ASC')
            ->order_by('nilai_akhir','DESC')
            ->get()->result();
        $mahasiswa = $this->db->where('nim', $nim)->get('mahasiswa')->row_object();
        
        return array('hasil' => $hasil, 'mahasiswa' => $mahasiswa);
    }

    public function hapus_mak($nim, $kode_matakuliah, $kode_krs_detail) {
        $total_sks = $this->db->select('*,kd.kode_krs_detail, mak.kode_matakuliah, max(nilai_akhir)')
            ->from('krs')
            ->join('krs_detail as kd', 'krs.kode_krs=kd.kode_krs')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('matakuliah as mak', 'kd.id_matakuliah=mak.id_matakuliah')
            ->where('nim', $nim)
            ->group_by('mak.kode_matakuliah')
            ->order_by('mak.kode_matakuliah','ASC')
            ->order_by('nilai_akhir','DESC')
            ->get()->result();

        $cek_mak_pilihan = array('13','16','17','19','14','15');
        $his_pilihan = substr($kode_matakuliah,6,2);
        $sksn = 0;
        $sks_batal = substr($kode_matakuliah,4,1);
        foreach ($total_sks as $row) {
            $sksn = $sksn + substr($row->kode_matakuliah,4,1);
        }

        $hasil = $sksn - $sks_batal;
        if (in_array($his_pilihan, $cek_mak_pilihan)) {
            if ($hasil < 144) {
                return array('status' => false, 'message' => 'Tidak bisa melakukan penghapusan, SKSN akan menjadi kurang dari 144');
            } else {
                $this->catat_hapus_khs($kode_krs_detail, 'perubahan');
                $del = $this->db->where('kode_krs_detail', $kode_krs_detail)->delete('krs_detail');
                if ($del) {
                    return array('status' => true, 'message' => 'Matakuliah berhasil di hapus');
                } else {
                    return array('status' => false, 'message' => 'Matakuilah gagal di hapus');
                }
            }
        } else {
            return array('status' => false, 'message' => 'Tidak bisa melakukan penghapusan, Karena merupakan matakuliah wajib');
        }
    }

    public function get_all_tahun_akademik() {
        return $this->db->order_by('kode_tahun_akademik', 'DESC')->get('tahun_akademik')->result_object();
    }

    public function get_tahun_akademik_by_kode($kode) {
        return $this->db->where('kode_tahun_akademik', $kode)->get('tahun_akademik')->row_object();
    }

    public function get_program_studi_by_kode($kode) {
        return $this->db->where('kode_program_studi', $kode)->get('program_studi')->row_object();
    }

    public function update_khs_detail_field($kode_khs_detail, $field, $value) {
        $row = $this->db->where('kode_khs_detail', $kode_khs_detail)->get('khs_detail')->row();
        $lama = $row && isset($row->$field) ? $row->$field : null;
        $this->db->where('kode_khs_detail', $kode_khs_detail)->update('khs_detail', array($field => $value));
        if ($lama != $value) {
            log_aktivitas_nilai('update', $field, $lama, $value, 'perubahan', $kode_khs_detail);
        }
        return true;
    }

    public function set_tidak_berhak_status($kode_khs_detail, $status) {
        $row = $this->db->where('kode_khs_detail', $kode_khs_detail)->get('khs_detail')->row();
        $data = ($status == 2) ? array('tidak_berhak' => 'A', 'nilai_uas' => '0') : array('tidak_berhak' => 'N');
        $this->db->where('kode_khs_detail', $kode_khs_detail)->update('khs_detail', $data);
        $this->catat_diff_khs($row, $data, 'perubahan', $kode_khs_detail);
    }

    public function delete_khs_detail($kode_khs_detail) {
        $row = $this->db->where('kode_khs_detail', $kode_khs_detail)->get('khs_detail')->row();
        $this->db->where('kode_khs_detail', $kode_khs_detail)->update('khs_detail', array('deleted' => 1));
        if ($row) {
            log_aktivitas_nilai('soft_delete', 'nilai_harian,nilai_uts,nilai_uas,nilai_akhir', $this->nilai_json($row), null, 'perubahan', $kode_khs_detail);
        }
        return true;
    }

    public function restore_khs_detail($kode_khs_detail) {
        $this->db->where('kode_khs_detail', $kode_khs_detail)->update('khs_detail', array('deleted' => 0));
        log_aktivitas_nilai('restore', 'deleted', '1', '0', 'perubahan', $kode_khs_detail);
        return true;
    }

    public function get_id_matakuliah_by_kode_kurikulum($kode_matakuliah, $kode_nama_kurikulum) {
        $result = $this->db->select('mak.id_matakuliah')
            ->from('kurikulum as kur')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kur.id_matakuliah')
            ->where('kur.kode_nama_kurikulum', $kode_nama_kurikulum)
            ->where('mak.kode_matakuliah', $kode_matakuliah)
            ->get()->row_object();
        return $result ? $result->id_matakuliah : null;
    }

    public function get_khs_detail_by_nim_matakuliah($nim, $id_matakuliah) {
        return $this->db->select('kode_khs_detail')
            ->from('krs')
            ->join('krs_detail as krd', 'krs.kode_krs=krd.kode_krs')
            ->join('khs_detail as khd', 'khd.kode_krs_detail=krd.kode_krs_detail')
            ->where('krs.nim', $nim)
            ->where('krd.id_matakuliah', $id_matakuliah)
            ->get()->row();
    }

    public function update_khs_detail($kode_khs_detail, $data) {
        $row = $this->db->where('kode_khs_detail', $kode_khs_detail)->get('khs_detail')->row();
        $this->db->where('kode_khs_detail', $kode_khs_detail)->update('khs_detail', $data);
        $this->catat_diff_khs($row, $data, 'perubahan', $kode_khs_detail);
        return true;
    }

    public function get_krs_by_nim_ta($nim, $kode_tahun_akademik) {
        return $this->db->where(array('nim' => $nim, 'kode_tahun_akademik' => $kode_tahun_akademik))->get('krs')->row_object();
    }

    public function edit_khs_detail_full($kode_krs_detail, $nilai_harian, $nilai_uts, $nilai_uas, $nilai_akhir, $tidak_berhak) {
        $row = $this->db->where('kode_krs_detail', $kode_krs_detail)->get('khs_detail')->row();
        if (!$row) {
            // Baris khs_detail belum ada (yaim): buat dulu agar UPDATE tidak mengenai 0 baris
            $this->db->insert('khs_detail', array('kode_krs_detail' => $kode_krs_detail));
            $row = (object) array(
                'nilai_harian' => null,
                'nilai_uts' => null,
                'nilai_uas' => null,
                'nilai_akhir' => null,
            );
        }
        $data = array(
            'nilai_harian' => $nilai_harian,
            'nilai_uts' => $nilai_uts,
            'nilai_uas' => $nilai_uas,
            'nilai_akhir' => $nilai_akhir,
            'tidak_berhak' => $tidak_berhak
        );
        $this->db->where('kode_krs_detail', $kode_krs_detail)->update('khs_detail', $data);
        $this->catat_diff_khs($row, $data, 'perubahan', null, $kode_krs_detail);
        return true;
    }

    public function delete_krs_detail_cascade($kode_krs_detail) {
        $this->catat_hapus_khs($kode_krs_detail, 'perubahan');
        $this->db->where('kode_krs_detail', $kode_krs_detail)->delete('krs_detail');
        $this->db->where('kode_krs_detail', $kode_krs_detail)->delete('khs_detail');
    }

    private function nilai_json($row) {
        return array(
            'nilai_harian' => isset($row->nilai_harian) ? $row->nilai_harian : null,
            'nilai_uts' => isset($row->nilai_uts) ? $row->nilai_uts : null,
            'nilai_uas' => isset($row->nilai_uas) ? $row->nilai_uas : null,
            'nilai_akhir' => isset($row->nilai_akhir) ? $row->nilai_akhir : null,
        );
    }

    private function catat_diff_khs($row, $data, $sumber, $kode_khs_detail = null, $kode_krs_detail = null) {
        if (!$row) return;
        $lama = array();
        $baru = array();
        foreach (array('nilai_harian', 'nilai_uts', 'nilai_uas', 'nilai_akhir') as $field) {
            if (array_key_exists($field, $data)) {
                $l = isset($row->$field) ? $row->$field : null;
                if ($l != $data[$field]) {
                    $lama[$field] = $l;
                    $baru[$field] = $data[$field];
                }
            }
        }
        if (!empty($lama)) {
            log_aktivitas_nilai('update', array_keys($lama), $lama, $baru, $sumber, $kode_khs_detail, $kode_krs_detail);
        }
    }

    private function catat_hapus_khs($kode_krs_detail, $sumber) {
        $row = $this->db->where('kode_krs_detail', $kode_krs_detail)->get('khs_detail')->row();
        if (!$row) return;
        log_aktivitas_nilai('delete', 'nilai_harian,nilai_uts,nilai_uas,nilai_akhir', $this->nilai_json($row), null, $sumber, null, $kode_krs_detail);
    }

    public function get_user_by_username($username) {
        return $this->db->where('username', $username)->get('users')->row_object();
    }

    public function getAllMatakuliahByTahunAkademikAndJurusan($kode_tahun_akademik, $kode_jurusan_jenjang) {
        $sql = "SELECT DISTINCT matakuliah.id_matakuliah,matakuliah.kode_matakuliah, matakuliah.nama_matakuliah, substr(matakuliah.kode_matakuliah,6,1) as semester FROM krs ";
        $sql .= " INNER JOIN matakuliah ON krs.id_matakuliah=matakuliah.id_matakuliah";
        $sql .= " WHERE krs.kode_tahun_akademik=? AND substr(krs.nim,3,3)=? ";
        $sql .= " ORDER BY substr(matakuliah.kode_matakuliah,6,1), right(matakuliah.kode_matakuliah,4), matakuliah.nama_matakuliah ";
        return $this->db->query($sql, array($kode_tahun_akademik, $kode_jurusan_jenjang))->result();
    }

    public function getLogAktivitasByNim($nim) {
        return $this->db->select('l.*, mak.nama_matakuliah, mak.kode_matakuliah')
            ->from('log_aktivitas_nilai as l')
            ->join('matakuliah as mak', 'mak.id_matakuliah=l.id_matakuliah', 'left')
            ->where('l.nim', $nim)
            ->order_by('l.id', 'DESC')
            ->get()->result();
    }

    public function getMahasiswaWithProdiByNim($nim) {
        return $this->db->select('mhs.*, ps.nama_program_studi')
            ->from('mahasiswa as mhs')
            ->join('program_studi as ps', 'ps.kode_program_studi=mhs.program_studi_kode', 'left')
            ->where('mhs.nim', $nim)
            ->get()->row_object();
    }

    public function getTidakBerhakByKrsDetail($kode_krs_detail) {
        $row = $this->db->where('kode_krs_detail', $kode_krs_detail)->get('khs_detail')->row();
        return $row ? $row->tidak_berhak : 'N';
    }

    public function getNimSemesterByKrsDetail($kode_krs_detail) {
        return $this->db->select('krs.nim, krs.semester')
            ->from('krs_detail as kd')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->where('kd.kode_krs_detail', $kode_krs_detail)
            ->get()->row_object();
    }
}
?>
