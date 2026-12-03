<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class AkademikCalculatorService extends MY_Service
{
    public const KODE_SISTEM_PENILAIAN_AKTIF = 1;

    private const BATAS_BEBAN_SKS = array(
        array('min_ips' => 3.50, 'sks' => 24),
        array('min_ips' => 3.25, 'sks' => 23),
        array('min_ips' => 3.00, 'sks' => 22),
        array('min_ips' => 2.75, 'sks' => 21),
        array('min_ips' => 2.50, 'sks' => 20),
        array('min_ips' => 2.25, 'sks' => 19),
        array('min_ips' => 2.00, 'sks' => 18),
        array('min_ips' => 1.75, 'sks' => 16),
        array('min_ips' => 1.50, 'sks' => 14),
    );

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
            'jurusan/m_tahun_akademik',
            'akademik/Krs_model',
            'akademik/Khs_model',
        ));
    }

    /**
     * Hitung semester aktif mahasiswa berdasarkan NIM & tahun akademik.
     * Jika $kode_tahun_akademik null, memakai tahun akademik aktif.
     */
    public function hitungSemesterAktif($nim, $kode_tahun_akademik = null)
    {
        $tahun_angkatan = (int) substr((string) $nim, 0, 2);

        if ($kode_tahun_akademik !== null && $kode_tahun_akademik !== '') {
            $tahun = $this->m_tahun_akademik->get_all_byid($kode_tahun_akademik);
            if (!$tahun) {
                return 1;
            }
            $sem = (int) $tahun->semester;
            $ta_2digit = (int) (isset($tahun->tahun) ? $tahun->tahun : substr((string) $tahun->tahun_akademik, 2, 2));
        } else {
            $tahun = $this->m_tahun_akademik->get_semester();
            if (!$tahun) {
                return 1;
            }
            $sem = (int) $tahun->semester;
            $ta_2digit = (int) $tahun->tahun_akademik;
        }

        $semester = ($sem === 0)
            ? ($ta_2digit - $tahun_angkatan) * 2 + 2
            : ($ta_2digit - $tahun_angkatan) * 2 + 1;

        if (semester_masuk_genap($nim)) {
            $semester--;
        }

        return $semester;
    }

    /**
     * Cek apakah mahasiswa tergolong mahasiswa baru semester 1 tahun berjalan.
     */
    public function isMahasiswaBaru($nim)
    {
        $tahun = $this->m_tahun_akademik->get_semester();
        if (!$tahun) {
            return false;
        }
        $angkatan_nim = substr((string) $nim, 0, 2);
        $semester = $this->hitungSemesterAktif($nim);
        return ($angkatan_nim == $tahun->tahun_akademik && $semester == 1);
    }

    /**
     * Menentukan maksimum SKS yang boleh diambil berdasarkan IPS semester lalu.
     */
    public function getBebanSksDariIps($ips)
    {
        $ips = (float) $ips;
        foreach (self::BATAS_BEBAN_SKS as $rule) {
            if ($ips >= $rule['min_ips']) {
                return $rule['sks'];
            }
        }
        return 12;
    }

    public function buildBebanSksResult($ips)
    {
        $ips = (float) $ips;
        return array(
            'ip_semester_lalu' => $ips,
            'beban_sks'        => $this->getBebanSksDariIps($ips),
        );
    }

    /**
     * Resolve grade, bobot_nilai, dan keterangan dari array aturan penilaian.
     */
    public function resolveGradeFromArray($nilai_akhir, array $data_penilaian, $default_grade = '-', $treat_empty_as_zero = false)
    {
        if ($nilai_akhir === null || $nilai_akhir === '') {
            if (!$treat_empty_as_zero) {
                return array(
                    'grade'       => $default_grade,
                    'bobot_nilai' => 0.0,
                    'keterangan'  => '',
                );
            }
            $na = 0.0;
        } else {
            $na = (float) $nilai_akhir;
        }

        foreach ($data_penilaian as $key) {
            if (($key['nilai_minimum'] <= $na) && ($na <= $key['nilai_maksimum'])) {
                return array(
                    'grade'       => isset($key['grade']) ? $key['grade'] : $default_grade,
                    'bobot_nilai' => isset($key['bobot_nilai']) ? (float) $key['bobot_nilai'] : 0.0,
                    'keterangan'  => isset($key['keterangan']) ? $key['keterangan'] : '',
                );
            }
        }

        return array(
            'grade'       => $default_grade,
            'bobot_nilai' => 0.0,
            'keterangan'  => '',
        );
    }

    /**
     * Resolve grade dari array of object sistem_penilaian_detail.
     */
    public function resolveGradeFromObjects($nilai_akhir, array $sistem_nilai, $use_ceil = false, $default_grade = '-')
    {
        if ($nilai_akhir === null || $nilai_akhir === '' || empty($sistem_nilai)) {
            return $default_grade;
        }
        $tmp = $use_ceil ? ceil((float) $nilai_akhir) : (float) $nilai_akhir;
        foreach ($sistem_nilai as $obj) {
            if ($obj->nilai_minimum <= $tmp && $obj->nilai_maksimum >= $tmp) {
                return $obj->grade;
            }
        }
        return $default_grade;
    }

    /**
     * Hitung grade + bobot + SKSN (bobot * SKS) dari nilai akhir.
     */
    public function hitungSksn($nilai_akhir, $sks, array $data_penilaian, $default_grade = '-', $treat_empty_as_zero = false)
    {
        $resolved = $this->resolveGradeFromArray($nilai_akhir, $data_penilaian, $default_grade, $treat_empty_as_zero);
        $resolved['sksn'] = $resolved['bobot_nilai'] * (float) $sks;
        return $resolved;
    }

    /**
     * Hitung IPS dari kumpulan record nilai ($this->Khs_model->khs($kode_krs)).
     */
    public function hitungIpsDariDataKrs(array $data_krs, array $data_penilaian, $treat_empty_as_zero = true)
    {
        $sksn = 0.0;
        $sks = 0.0;
        foreach ($data_krs as $row) {
            $row_sks = isset($row->sks)
                ? (float) $row->sks
                : ((float) ($row->sks_teori ?? 0) + (float) ($row->sks_praktek ?? 0) + (float) ($row->sks_praktikum ?? 0));
            $calc = $this->hitungSksn($row->nilai_akhir ?? null, $row_sks, $data_penilaian, '-', $treat_empty_as_zero);
            $sksn += $calc['sksn'];
            $sks += $row_sks;
        }
        return $sks > 0 ? ($sksn / $sks) : 0.0;
    }

    /**
     * Hitung nilai akhir dari komponen harian, UTS, UAS sesuai bobot persentase.
     */
    public function hitungNilaiAkhir($harian, $uts, $uas, $persentase, $round_precision = 1, $use_ceil = false)
    {
        if (!$persentase) {
            return 0.0;
        }
        $raw = ((float) $harian * (float) $persentase->nilai_harian / 100)
             + ((float) $uts * (float) $persentase->nilai_uts / 100)
             + ((float) $uas * (float) $persentase->nilai_uas / 100);

        if ($use_ceil) {
            return ceil($raw);
        }
        if ($round_precision === null) {
            return $raw;
        }
        return round($raw, (int) $round_precision);
    }

    /**
     * Konversi kode status perkuliahan (A/C/T/B/P) ke label teks.
     */
    public function formatStatusPerkuliahan($kode)
    {
        switch ($kode) {
            case 'A':
                return 'AKTIF';
            case 'C':
                return 'CUTI';
            case 'T':
                return 'TANPA KETERANGAN';
            case 'B':
                return 'BERHENTI';
            case 'P':
                return 'PINDAH/TRANSFER';
            default:
                return '-';
        }
    }

    /**
     * Hitung maksimum SKS untuk admin/KHS (menggantikan KrsKhsService::maksimum_sks).
     */
    public function hitungMaksimumSks($nim, $semester, $kode_program_studi, $status_pendaftaran = '')
    {
        $data_penilaian = data_penilaian($nim, $semester - 1);
        if (!is_array($data_penilaian)) {
            $data_penilaian = array();
        }

        if ($semester !== 1) {
            if ($semester >= 2 && $status_pendaftaran !== 'B') {
                $tahun_akademik = $this->m_tahun_akademik->get_kode_tahun_akademik_by_semester($semester, $nim) - 1;
                $kode_kr = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
                $kode_krs = ($kode_kr == 0)
                    ? $this->Krs_model->get_krs_konversi($nim)
                    : $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
                $data_krs = $this->Khs_model->khs($kode_krs);
                $ipk_semester_lalu = $this->hitungIpsDariDataKrs((array) $data_krs, $data_penilaian, true);
            } else {
                $tahun_akademik = $this->m_tahun_akademik->get_kode_tahun_akademik_by_semester($semester, $nim) - 1;
                $kode_krs = 0;
                for ($x = 0; $x <= 3; $x++) {
                    $kode_krs = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
                    if ($kode_krs > 0) {
                        break;
                    }
                    $tahun_akademik--;
                }
                $data_krs = $this->Khs_model->khs($kode_krs);
                $ipk_semester_lalu = $this->hitungIpsDariDataKrs((array) $data_krs, $data_penilaian, true);
            }
        } elseif ($semester == 1 && $status_pendaftaran !== 'B') {
            $tahun_akademik = $this->m_tahun_akademik->get_aktif();
            $kode_krs = $this->Krs_model->get_kode_krs_konversi($nim, $tahun_akademik);
            $data_krs = $this->Khs_model->khs($kode_krs);
            $ipk_semester_lalu = $this->hitungIpsDariDataKrs((array) $data_krs, $data_penilaian, true);
        } else {
            $ipk_semester_lalu = 0.0;
        }

        return $this->buildBebanSksResult($ipk_semester_lalu);
    }

    /**
     * Hitung maksimum SKS untuk portal Mahasiswa (KRS berjalan maupun KRS lalu).
     */
    public function hitungMaksimumSksMahasiswa($nim, $semester, $status_pendaftaran, $tahun_akademik = null)
    {
        if ($semester === 'K') {
            return array('ip_semester_lalu' => 0, 'beban_sks' => 0);
        }

        $is_lalu = ($tahun_akademik !== null);
        if ($is_lalu) {
            $data_penilaian = data_penilaian($nim, $semester > 1 ? $semester - 1 : 1);
        } else {
            $ta = $this->m_tahun_akademik->get_aktif();
            $khs_lama = $this->getKhsLamaMaksimumSks($nim, $ta);
            $data_penilaian = $khs_lama ? data_penilaian($nim, $khs_lama['semester']) : data_penilaian($nim, 1);
        }
        if (empty($data_penilaian)) {
            $data_penilaian = data_penilaian($nim);
        }
        if (!is_array($data_penilaian)) {
            $data_penilaian = array();
        }

        if ($semester !== 1) {
            if ($is_lalu) {
                if ($semester >= 2 && $status_pendaftaran !== 'B') {
                    $ta_prev = $tahun_akademik - 1;
                    $kode_kr = $this->Krs_model->get_kode_krs($nim, $ta_prev);
                    $kode_krs = ($kode_kr == 0)
                        ? $this->Krs_model->get_krs_konversi($nim)
                        : $this->Krs_model->get_kode_krs($nim, $ta_prev);
                    $data_krs = $this->Khs_model->khs($kode_krs);
                } else {
                    $ta_prev = $tahun_akademik - 1;
                    $kode_krs = 0;
                    for ($x = 0; $x <= 3; $x++) {
                        $kode_krs = $this->Krs_model->get_kode_krs($nim, $ta_prev);
                        if ($kode_krs > 0) {
                            break;
                        }
                        $ta_prev--;
                    }
                    $data_krs = $this->Khs_model->khs($kode_krs);
                }
            } else {
                $data_krs = ($khs_lama && !empty($khs_lama['kode_krs']))
                    ? $this->Khs_model->khs($khs_lama['kode_krs'])
                    : array();
            }

            $ips = $this->hitungIpsDariDataKrs((array) $data_krs, $data_penilaian, true);
            return $this->buildBebanSksResult($ips);
        }

        if ($semester == 1 && $status_pendaftaran !== 'B') {
            $ta_aktif = $this->m_tahun_akademik->get_aktif();
            $kode_krs = $this->Krs_model->get_kode_krs_konversi($nim, $ta_aktif);
            $data_krs = $this->Khs_model->khs($kode_krs);
            $ips = $this->hitungIpsDariDataKrs((array) $data_krs, $data_penilaian, true);
            return $this->buildBebanSksResult($ips);
        }

        // Mahasiswa baru semester 1 status 'B' memakai paket SKS (fallback tampilan 24)
        return array('ip_semester_lalu' => 0, 'beban_sks' => 24);
    }

    /**
     * Hitung maksimum SKS untuk modul Konsultasi Perwalian Dosen.
     */
    public function hitungMaksimumSksPerwalian($nim, $semester, $kode_program_studi, $status_pendaftaran)
    {
        $angkatan = substr((string) $nim, 0, 2);
        $krs_sebelumnya = $this->db->select('max(krs.semester) as semester, max(krs.kode_tahun_akademik) as tahun_akademik')
            ->from('krs')
            ->join('krs_detail as kd', 'kd.kode_krs = krs.kode_krs')
            ->where('kd.status != ', 'K')
            ->where('nim', $nim)
            ->where('krs.semester <', $semester)
            ->group_by('nim')
            ->get()->row_object();

        $data_penilaian = ($krs_sebelumnya && !empty($krs_sebelumnya->semester))
            ? data_penilaian($nim, $krs_sebelumnya->semester)
            : data_penilaian($nim, $semester);

        if ($semester !== 1) {
            $data_penilaian = $this->Khs_model->kurikulum_penilaian($angkatan, $kode_program_studi);
            if ($semester == 2 && $status_pendaftaran !== 'B') {
                $ta_prev = $this->m_tahun_akademik->get_aktif() - 1;
                $kode_kr = $this->Krs_model->get_kode_krs($nim, $ta_prev);
                $kode_krs = ($kode_kr == 0)
                    ? $this->Krs_model->get_krs_konversi($nim)
                    : $this->Krs_model->get_kode_krs($nim, $ta_prev);
            } else {
                $kode_krs = $krs_sebelumnya ? $this->Krs_model->get_kode_krs($nim, $krs_sebelumnya->tahun_akademik) : 0;
            }
            $data_krs = $this->Khs_model->khs($kode_krs);
            $ips = $this->hitungIpsDariDataKrs((array) $data_krs, (array) $data_penilaian, true);
            return $this->buildBebanSksResult($ips);
        }

        if ($semester == 1 && $status_pendaftaran !== 'B') {
            $ta_aktif = $this->m_tahun_akademik->get_aktif();
            $kode_krs = $this->Krs_model->get_kode_krs_konversi($nim, $ta_aktif);
            $data_krs = $this->Khs_model->khs($kode_krs);
            $ips = $this->hitungIpsDariDataKrs((array) $data_krs, (array) $data_penilaian, true);
            return $this->buildBebanSksResult($ips);
        }

        return null;
    }

    public function getKhsLamaMaksimumSks($nim, $kode_tahun_akademik)
    {
        return $this->db->select('krs.kode_krs, krs.semester, krs.kode_tahun_akademik')
            ->from('krs')
            ->join('krs_detail as kd', 'kd.kode_krs=krs.kode_krs')
            ->where('krs.nim', $nim)
            ->where('krs.kode_tahun_akademik <', $kode_tahun_akademik)
            ->where_not_in('krs.semester', 'K')
            ->where_not_in('kd.status', 'K')
            ->order_by('krs.kode_tahun_akademik', 'DESC')
            ->limit(1)
            ->get()->row_array();
    }
}
