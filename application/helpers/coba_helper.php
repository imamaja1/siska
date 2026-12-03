<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

if (!function_exists('_helper_service')) {
    function _helper_service() {
        $CI = get_instance();
        if (!isset($CI->helperservice)) {
            $CI->load->service('HelperService');
        }
        return $CI->helperservice;
    }
}

function kirim_ke_telegram($telegram_id, $message_text){
    if (empty($telegram_id)) {
        return false;
    }
    $token = getenv('TELEGRAM_BOT_TOKEN') ?: '5764172748:AAH2CxbnErR25yJebFdGaxFzrpIaiKh2OgA';
    $url = "https://api.telegram.org/bot" . $token . "/sendMessage?chat_id=" . urlencode((string) $telegram_id) . "&text=" . urlencode((string) $message_text);
    $ch = curl_init();
    $optArray = array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
    );
    curl_setopt_array($ch, $optArray);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result !== false;
}

if (!function_exists('trunc')) {
    function trunc($angka, $desimal = 0) {
        if (!is_numeric($angka)) return 0;
        $str = sprintf('%.8f', (float)$angka);
        $parts = explode('.', $str);
        if ($desimal <= 0) {
            return (float)$parts[0];
        }
        $dec = isset($parts[1]) ? substr($parts[1], 0, $desimal) : '0';
        return (float)($parts[0] . '.' . $dec);
    }
}

if (!function_exists('format_dua_desimal_ganjil')) {
    /**
     * Pembulatan 2 desimal dengan aturan half-to-odd.
     * - Digit ke-3 6 ke atas  -> selalu naik (3.846 -> 3.85, 3.856 -> 3.86).
     * - Digit ke-3 4 ke bawah -> selalu turun (3.854 -> 3.85).
     * - Digit ke-3 tepat 5    -> dibulatkan ke digit ke-2 ganjil terdekat
     *   (3.855 -> 3.85, 3.845 -> 3.85).
     *
     * Diproses sebagai string desimal agar kasus "tepat 5" tidak meleset
     * akibat representasi float (mis. 3.855 * 100 = 385.4999...).
     */
    function format_dua_desimal_ganjil($angka) {
        if (!is_numeric($angka)) {
            return '0.00';
        }

        $angka = (float) $angka;
        if ($angka == 0.0) {
            return '0.00';
        }

        $negatif = $angka < 0;
        $str = sprintf('%.10f', abs($angka));
        list($bulat, $desimal) = explode('.', $str);

        $dua_digit = (int) substr($desimal, 0, 2);
        $digit_ketiga = (int) $desimal[2];
        $sisa = substr($desimal, 3);

        $tepat_lima = ($digit_ketiga === 5) && (trim($sisa, '0') === '');

        if ($tepat_lima) {
            if ($dua_digit % 2 === 0) {
                $dua_digit++;
            }
        } elseif ($digit_ketiga >= 5) {
            $dua_digit++;
        }

        if ($dua_digit >= 100) {
            $bulat = (string) ((int) $bulat + 1);
            $dua_digit = 0;
        }

        $hasil = $bulat . '.' . str_pad((string) $dua_digit, 2, '0', STR_PAD_LEFT);

        return ($negatif ? '-' : '') . $hasil;
    }
}

if (!function_exists('format_ipk')) {
    /**
     * Format IPK / IPS memakai aturan pembulatan half-to-odd
     * (lihat format_dua_desimal_ganjil).
     */
    function format_ipk($angka) {
        if (!is_numeric($angka) || (float)$angka == 0.0) {
            return '0.00';
        }
        return format_dua_desimal_ganjil($angka);
    }
}

function tgl_indo($tanggal)
{
    $tanggal = date('Y-m-d', strtotime($tanggal));
    $bulan = array(
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    );
    $pecahkan = explode('-', $tanggal);
    return $pecahkan[2] . ' ' . $bulan[(int)$pecahkan[1]] . ' ' . $pecahkan[0];
}

if (!function_exists('mk_hidden')) {
    function mk_hidden() { return _helper_service()->mkHidden(); }
}

if (!function_exists('rbac_cek')) {
    function rbac_cek($con, $id) { return _helper_service()->rbacCek($con, $id); }
}

if (!function_exists('rbac_list')) {
    function rbac_list($id) { return _helper_service()->rbacList($id); }
}

if (!function_exists('stup_grade')) {
    function stup_grade($kode_kurikulum_angkatan, $semester = null) { return _helper_service()->stupGrade($kode_kurikulum_angkatan, $semester); }
}

if (!function_exists('tahun_akademik')) {
    function tahun_akademik() { return _helper_service()->tahunAkademik(); }
}

if (!function_exists('semester')) {
    function semester() { return _helper_service()->semester(); }
}

function get_kode_prodi($nim) { return _helper_service()->getKodeProdi($nim); }
function warm_kode_prodi(array $nims) { _helper_service()->warmKodeProdi($nims); }

function available_kompetensi($nim) { return _helper_service()->availableKompetensi($nim); }

function available_extensi($nim) { return _helper_service()->availableExtensi($nim); }

if (!function_exists('semester_masuk_genap')) {
    function semester_masuk_genap($nim) { return _helper_service()->isSemesterMasukGenap($nim); }
}

function get_kode_nama_kurikulum_by_prodi_angkatan($kode_program_studi, $angkatan) { return _helper_service()->getKodeNamaKurikulumByProdiAngkatan($kode_program_studi, $angkatan); }

function get_makul_kkp_by_kode_nama_kurikulum($kode_nama_kurikulum) { return _helper_service()->getMakulKkpByKodeNamaKurikulum($kode_nama_kurikulum); }

function get_kode_matakuliah_kkp() { return _helper_service()->getKodeMatakuliahKkp(); }
function get_kode_matakuliah_kkp_skripsi() { return _helper_service()->getKodeMatakuliahKkpSkripsi(); }
function get_kode_matakuliah_skripsi() { return _helper_service()->getKodeMatakuliahSkripsi(); }

if (!function_exists('kode_nama_kurikulum')) {
    function kode_nama_kurikulum($nim) { return _helper_service()->kodeNamaKurikulum($nim); }
}

function nama_kurikulum($nim) { return _helper_service()->namaKurikulum($nim); }

if (!function_exists('nama_kurikulum_nama')) {
    function nama_kurikulum_nama($nim) { return _helper_service()->namaKurikulumNama($nim); }
}

if (!function_exists('sistem_penilaian')) {
    function sistem_penilaian($nim) { return _helper_service()->sistemPenilaian($nim); }
}

function data_penilaian($nim, $semester = null) { return _helper_service()->dataPenilaian($nim, $semester); }

function get_matakuliah($id_matakuliah) { return _helper_service()->getMatakuliah($id_matakuliah); }

function day_left($tgl_end)
{
    $startTimeStamp = strtotime(date('Y-m-d'));
    $endTimeStamp = strtotime($tgl_end);
    $timeDiff = abs($endTimeStamp - $startTimeStamp);
    $numberDays = $timeDiff / 86400;
    $numberDays = intval($numberDays);
    if ($startTimeStamp > $endTimeStamp) {
        return "<span class='badge bg-red'>Waktu Habis</span>";
    } else {
        if ($numberDays == 0) {
            return "<span class='badge bg-orange'>Hari Ini</span>";
        } else {
            return "<span class='badge bg-green'>" . $numberDays . " Hari Lagi</span>";
        }
    }
}

function scanDirectories($rootDir, $allData = array())
{
    $invisibleFileNames = array(".", "..", ".htaccess", ".htpasswd", ".html");
    $dirContent = scandir($rootDir);
    foreach ($dirContent as $key => $content) {
        $path = $rootDir . '/' . $content;
        if (!in_array($content, $invisibleFileNames)) {
            if (is_file($path) && is_readable($path)) {
                $allData[] = $path;
            } elseif (is_dir($path) && is_readable($path)) {
                $allData = scanDirectories($path, $allData);
            }
        }
    }
    return $allData;
}

function isKaprodi($kode_dosen) { return _helper_service()->isKaprodi($kode_dosen); }

function isDekan($kode_dosen) { return _helper_service()->isDekan($kode_dosen); }

function signatur_nik($nik) { return _helper_service()->signaturNik($nik); }

function get_mac_addres()
{
    $MAC = exec('getmac');
    $MAC = strtok($MAC, ' ');
    return $MAC;
}

function bodo_kop($nim) { return _helper_service()->bodoKop($nim); }

function pembayaran_mahasiswa($nim) { return _helper_service()->pembayaranMahasiswa($nim); }

function prodi_aktif_krs($kode_program_studi) { return _helper_service()->prodiAktifKrs($kode_program_studi); }

function block($nim) { return _helper_service()->block($nim); }

if (!function_exists('nilai_validasi')) {
    function nilai_validasi($status, $kelas_id = null)
    {
        if ($status == 'F' || $status === null || $status === '' || $status === '0') {
            return '<span class="label label-danger">Belum</span>';
        } else if ($status == 'R') {
            return '<span class="label label-warning">Revisi</span>';
        }
        return '<span class="label label-success">Sudah</span>';
    }

    function nilai_validasi_telat($status)
    {
        if ($status == 'T') {
            return '<span class="label label-success">Sudah</span>';
        } else if ($status == 'R') {
            return '<span class="label label-warning">Revisi Telat</span>';
        }
        return '<span class="label label-default">Telat</span>';
    }

    function nilai_validasi_dosen_uas($status, $kelas_id = null, $time = null)
    {
        if ($status == 'T') return '<span class="label label-success">Sudah</span>';
        $CI = get_instance();
        $data = $CI->db->select('updated_at')->where('kelas_id', $kelas_id)
            ->where('isian', 'T')
            ->where('validasi_prodi !=', 'T')
            ->where('validasi_dekan !=', 'T')
            ->order_by('updated_at', 'desc')
            ->get('kelas_validasi')->row_object();
        if ($data && strtotime($data->updated_at) <= strtotime('+2 days', strtotime((string) $time))) {
            if ($status == 'F' || $status === null || $status === '') return '<span class="label label-danger">Belum</span>';
            else if ($status == 'R') return '<span class="label label-warning">Revisi</span>';
            return '<span class="label label-success">Sudah</span>';
        } else {
            if ($status == 'F' || $status === null || $status === '') return '<span class="label label-default">Telat</span>';
            else if ($status == 'R') return '<span class="label label-warning">Revisi Telat</span>';
            return '<span class="label label-success">Sudah</span>';
        }
    }

    function nilai_validasi_prodi_uas($status, $kelas_id = null, $time = null)
    {
        if ($status == 'T') return '<span class="label label-success">Sudah</span>';
        $CI = get_instance();
        $data = $CI->db->select('updated_at')->where('kelas_id', $kelas_id)
            ->where('isian', 'T')
            ->where('validasi_prodi', 'T')
            ->where('validasi_dekan !=', 'T')
            ->order_by('updated_at', 'desc')
            ->get('kelas_validasi')->row_object();
        if ($data && strtotime($data->updated_at) <= strtotime('+2 days', strtotime((string) $time))) {
            if ($status == 'F' || $status === null || $status === '') return '<span class="label label-danger">Belum</span>';
            else if ($status == 'R') return '<span class="label label-warning">Revisi</span>';
            return '<span class="label label-success">Sudah</span>';
        } else {
            if ($status == 'F' || $status === null || $status === '') return '<span class="label label-default">Telat</span>';
            else if ($status == 'R') return '<span class="label label-warning">Revisi Telat</span>';
            return '<span class="label label-success">Telat</span>';
        }
    }

    function nilai_validasi_dekan_uas($status, $kelas_id = null, $time = null)
    {
        if ($status == 'T') return '<span class="label label-success">Sudah</span>';
        $CI = get_instance();
        $data = $CI->db->select('updated_at')->where('kelas_id', $kelas_id)
            ->where('isian', 'T')
            ->where('validasi_prodi', 'T')
            ->where('validasi_dekan', 'T')
            ->order_by('updated_at', 'desc')
            ->get('kelas_validasi')->row_object();
        if ($data && strtotime($data->updated_at) <= strtotime('+2 days', strtotime((string) $time))) {
            if ($status == 'F' || $status === null || $status === '') return '<span class="label label-danger">Belum</span>';
            else if ($status == 'R') return '<span class="label label-warning">Revisi</span>';
            return '<span class="label label-success">Sudah</span>';
        } else {
            if ($status == 'F' || $status === null || $status === '') return '<span class="label label-default">Telat</span>';
            else if ($status == 'R') return '<span class="label label-warning">Revisi Telat</span>';
            return '<span class="label label-success">Telat</span>';
        }
    }
}

if (!function_exists('cek_komentar_revisi')) {
    function cek_komentar_revisi($kelas_id) { return _helper_service()->cekKomentarRevisi($kelas_id); }
}

if (!function_exists('isian_nilai')) {
    function isian_nilai($status)
    {
        if ($status == 'F') return '<span class="label label-danger">Belum</span>';
        return '<span class="label label-success">Sudah</span>';
    }
}

if (!function_exists('validasi_nilai')) {
    function validasi_nilai($status)
    {
        if ($status == 'F') return '<span class="label label-danger">Belum</span>';
        return '<span class="label label-success">Sudah</span>';
    }
}

if (!function_exists('e')) {
    function e($str)
    {
        if ($str === null) {
            return '';
        }
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ta_kode')) {
    /**
     * Kode tahun akademik aktif, null bila tidak ada (null-safe).
     */
    function ta_kode()
    {
        $ta = tahun_akademik();
        return $ta ? $ta->kode_tahun_akademik : null;
    }
}

if (!function_exists('safe_referer')) {
    /**
     * Kembalikan HTTP_REFERER hanya jika berasal dari host yang sama,
     * selain itu gunakan URL fallback (mencegah open redirect).
     */
    function safe_referer($fallback = null)
    {
        $CI = get_instance();
        $ref = $CI->input->server('HTTP_REFERER');
        if ($fallback === null) {
            $fallback = site_url();
        }
        if (!empty($ref)) {
            $ref_host = parse_url($ref, PHP_URL_HOST);
            $base_host = parse_url(base_url(), PHP_URL_HOST);
            if ($ref_host !== null && $ref_host === $base_host) {
                return $ref;
            }
        }
        return $fallback;
    }
}

if (!function_exists('log_aktivitas_nilai')) {
    function log_aktivitas_nilai($aksi, $kolom = null, $nilai_lama = null, $nilai_baru = null, $sumber = 'perubahan', $kode_khs_detail = null, $kode_krs_detail = null, $kode_krs = null, $nim_override = null, $kode_ta_override = null)
    {
        $CI = get_instance();
        $nim = null;
        $id_matakuliah = null;
        $kode_tahun_akademik = null;

        if ($kode_krs_detail) {
            $row = $CI->db->select('krs.nim, kd.id_matakuliah, krs.kode_tahun_akademik')
                ->from('krs_detail as kd')
                ->join('krs', 'krs.kode_krs=kd.kode_krs')
                ->where('kd.kode_krs_detail', $kode_krs_detail)
                ->get()->row();
            if ($row) {
                $nim = $row->nim;
                $id_matakuliah = $row->id_matakuliah;
                $kode_tahun_akademik = $row->kode_tahun_akademik;
            }
            if (!$kode_khs_detail) {
                $khs = $CI->db->where('kode_krs_detail', $kode_krs_detail)->get('khs_detail')->row();
                if ($khs) {
                    $kode_khs_detail = $khs->kode_khs_detail;
                }
            }
        } elseif ($kode_khs_detail) {
            $row = $CI->db->select('krs.nim, kd.id_matakuliah, krs.kode_tahun_akademik, khd.kode_krs_detail')
                ->from('khs_detail as khd')
                ->join('krs_detail as kd', 'kd.kode_krs_detail=khd.kode_krs_detail')
                ->join('krs', 'krs.kode_krs=kd.kode_krs')
                ->where('khd.kode_khs_detail', $kode_khs_detail)
                ->get()->row();
            if ($row) {
                $nim = $row->nim;
                $id_matakuliah = $row->id_matakuliah;
                $kode_tahun_akademik = $row->kode_tahun_akademik;
                if (!$kode_krs_detail) {
                    $kode_krs_detail = $row->kode_krs_detail;
                }
            }
        } elseif ($kode_krs) {
            $row = $CI->db->select('nim, kode_tahun_akademik')
                ->where('kode_krs', $kode_krs)
                ->get('krs')->row();
            if ($row) {
                $nim = $row->nim;
                $kode_tahun_akademik = $row->kode_tahun_akademik;
            }
        }

        if ($nim === null && $nim_override !== null) {
            $nim = $nim_override;
        }
        if ($kode_tahun_akademik === null && $kode_ta_override !== null) {
            $kode_tahun_akademik = $kode_ta_override;
        }

        if (is_array($kolom)) {
            $kolom = implode(',', $kolom);
        }
        if (is_array($nilai_lama)) {
            $nilai_lama = json_encode($nilai_lama);
        }
        if (is_array($nilai_baru)) {
            $nilai_baru = json_encode($nilai_baru);
        }

        return $CI->db->insert('log_aktivitas_nilai', array(
            'kode_khs_detail' => $kode_khs_detail,
            'kode_krs_detail' => $kode_krs_detail,
            'nim' => $nim,
            'id_matakuliah' => $id_matakuliah,
            'kode_tahun_akademik' => $kode_tahun_akademik,
            'aksi' => $aksi,
            'kolom' => $kolom,
            'nilai_lama' => $nilai_lama,
            'nilai_baru' => $nilai_baru,
            'sumber' => $sumber,
            'id_user' => $CI->session->userdata('id'),
            'nama_login' => $CI->session->userdata('nama_login'),
        ));
    }
}

if (!function_exists('app_logo')) {
    /**
     * URL logo aplikasi yang diambil dari logo Institusi (menu Jurusan > Institusi).
     * Fallback ke logo kampus bawaan bila belum ada logo institusi.
     */
    function app_logo()
    {
        static $logo = null;
        if ($logo !== null) {
            return $logo;
        }

        $logo = base_url('assets/siska/img/logo_kampus.png');

        $CI = get_instance();
        if (!isset($CI->institusi_model)) {
            $CI->load->model('jurusan/institusi_model');
        }

        foreach ($CI->institusi_model->get() as $row) {
            if (!empty($row->logo) && is_file(FCPATH . 'assets/institusi/' . $row->logo)) {
                $logo = base_url('assets/institusi/' . $row->logo);
                break;
            }
        }

        return $logo;
    }
}

if (!function_exists('app_favicon')) {
    /**
     * URL favicon aplikasi, memakai logo institusi bila tersedia.
     */
    function app_favicon()
    {
        return app_logo();
    }
}

if (!function_exists('status_perkuliahan_label')) {
    function status_perkuliahan_label($kode)
    {
        $CI = get_instance();
        if (!isset($CI->akademikcalculatorservice)) {
            $CI->load->service('AkademikCalculatorService');
        }
        return $CI->akademikcalculatorservice->formatStatusPerkuliahan($kode);
    }
}
