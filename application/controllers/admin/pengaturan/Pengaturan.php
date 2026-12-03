<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengaturan extends Admin_Controller
{
    protected $config_file;
    protected $smtp_file;

    public function __construct()
    {
        parent::__construct();
        $this->config_file = APPPATH . 'config/config.php';
        $this->smtp_file   = APPPATH . 'config/smtp_settings.php';
        $this->load->service('PengaturanService');
    }

    public function index()
    {
        $this->load->view('admin/template/V_main', [
            'content'    => 'admin/pengaturan/V_smtp',
            'judul'      => 'Pengaturan',
            'sub_judul'  => 'Konfigurasi SMTP Email',
            'title_h1'   => 'Pengaturan SMTP Email',
            'smtp'       => $this->get_smtp_config(),
        ]);
    }

    public function krs_kpat()
    {
        $this->load->model(array(
            'akademik/Krs_kpat_model',
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/Nama_jurusan_model',
        ));

        $tahun_akademik = $this->input->post('tahun_akademik');
        $semester = $this->input->post('semester');
        $kode_program_studi = $this->input->post('prodi');

        $kode_tahun_akademik = null;
        $data_krs = null;

        if ($this->input->post('proses') !== null) {
            if ($tahun_akademik !== null && $tahun_akademik !== '' && $semester !== null && $semester !== '') {
                $kode_tahun_akademik = $this->m_tahun_akademik->get_kode_by_tahun_semester($tahun_akademik, $semester);
            }

            if ($kode_tahun_akademik) {
                $data_krs = $this->Krs_kpat_model->filter($kode_tahun_akademik, null, $kode_program_studi);
            } else {
                $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-warning"><h6>Tahun Akademik dan Semester yang dipilih tidak ditemukan.</h6></div>');
            }
        }

        $this->load->view('admin/template/V_main', [
            'content'    => 'admin/pengaturan/V_krs_kpat',
            'judul'      => 'Pengaturan',
            'sub_judul'  => 'KRS KPAT',
            'title_h1'   => '<i class="fa fa-list-alt"></i> <li>Pengaturan</li>',
            'title_h2'   => '<li>KRS KPAT</li>',
            'tahun'      => $this->m_tahun_akademik->get_tahun(),
            'tahun_akademik_list' => $this->m_tahun_akademik->get(),
            'nama_jurusan' => $this->Nama_jurusan_model->get(),
            'data'       => $data_krs,
            'kode_tahun_akademik' => $kode_tahun_akademik,
            'filter'     => [
                'tahun_akademik' => $tahun_akademik,
                'semester'       => $semester,
                'prodi'          => $kode_program_studi,
            ],
        ]);
    }

    public function konversi()
    {
        $this->load->model(array(
            'akademik/Krs_model',
            'jurusan/m_tahun_akademik',
        ));

        $kode_tahun_akademik = $this->input->post('kode_tahun_akademik');

        $data_konversi = null;
        if ($this->input->post('proses') !== null) {
            $data_konversi = $this->Krs_model->get_konversi_list($kode_tahun_akademik);
        }

        $this->load->view('admin/template/V_main', [
            'content'    => 'admin/pengaturan/V_konversi',
            'judul'      => 'Pengaturan',
            'sub_judul'  => 'Konversi',
            'title_h1'   => '<i class="fa fa-exchange"></i> <li>Pengaturan</li>',
            'title_h2'   => '<li>Konversi</li>',
            'tahun_akademik_list' => $this->m_tahun_akademik->get(),
            'data'       => $data_konversi,
            'filter'     => ['kode_tahun_akademik' => $kode_tahun_akademik],
        ]);
    }

    public function status_mahasiswa()
    {
        $nim = trim($this->input->post('nim') ?? $this->input->get('nim') ?? '');
        $data_mhs = null;

        if ($this->input->post('simpan') !== null) {
            $status_pendaftaran = $this->input->post('status_pendaftaran');
            if (in_array($status_pendaftaran, ['B', 'T', 'L'])) {
                $this->pengaturanservice->updateStatusPendaftaran($nim, $status_pendaftaran);
                $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-success"><h6>Status pendaftaran berhasil disimpan.</h6></div>');
            } else {
                $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>Status pendaftaran tidak valid.</h6></div>');
            }
        }

        if ($nim !== '') {
            $data_mhs = $this->pengaturanservice->getMahasiswaWithProdiSummary($nim);

            if (!$data_mhs && $this->input->post('simpan') === null) {
                $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-warning"><h6>Mahasiswa dengan NIM ' . e($nim) . ' tidak ditemukan.</h6></div>');
            }
        }

        $this->load->view('admin/template/V_main', [
            'content'   => 'admin/pengaturan/V_status_mahasiswa',
            'judul'     => 'Pengaturan',
            'sub_judul' => 'Status Mahasiswa',
            'title_h1'  => '<i class="fa fa-user"></i> <li>Pengaturan</li>',
            'title_h2'  => '<li>Status Mahasiswa</li>',
            'nim'       => $nim,
            'data'      => $data_mhs,
        ]);
    }

    public function hapus_krs()
    {
        $nim = trim($this->input->post('nim') ?? $this->input->get('nim') ?? '');
        $data_mhs = null;
        $data_krs = [];

        if ($nim !== '') {
            $data_mhs = $this->pengaturanservice->getMahasiswaWithProdiSummary($nim);

            if (!$data_mhs) {
                $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-warning"><h6>Mahasiswa dengan NIM ' . e($nim) . ' tidak ditemukan.</h6></div>');
            } else {
                $data_krs = $this->pengaturanservice->getKrsSummaryByNim($nim);
            }
        }

        $this->load->view('admin/template/V_main', [
            'content'   => 'admin/pengaturan/V_hapus_krs',
            'judul'     => 'Pengaturan',
            'sub_judul' => 'Penghapusan KRS',
            'title_h1'  => '<i class="fa fa-trash"></i> <li>Pengaturan</li>',
            'title_h2'  => '<li>Penghapusan KRS</li>',
            'nim'       => $nim,
            'data_mhs'  => $data_mhs,
            'data_krs'  => $data_krs,
        ]);
    }

    public function detail_krs_ajax($kode_krs)
    {
        $details = $this->pengaturanservice->getDetailKrsByKode($kode_krs);

        echo json_encode(['status' => true, 'data' => $details]);
    }

    public function proses_hapus_krs()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(site_url('admin/pengaturan/pengaturan/hapus_krs'));
            return;
        }
        $kode_krs = $this->input->post('kode_krs');
        $nim = trim($this->input->post('nim') ?? '');

        if (!$kode_krs) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>Data KRS tidak valid.</h6></div>');
            redirect(site_url('admin/pengaturan/pengaturan/hapus_krs' . ($nim ? '?nim=' . urlencode($nim) : '')));
            return;
        }

        $result = $this->pengaturanservice->hapusKrsCascade($kode_krs);
        if (!$result['found']) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>Data KRS tidak ditemukan.</h6></div>');
            redirect(site_url('admin/pengaturan/pengaturan/hapus_krs' . ($nim ? '?nim=' . urlencode($nim) : '')));
            return;
        }

        $nim = $result['nim'];
        $ta_label = $result['ta_label'];

        if (!$result['success']) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>Gagal menghapus KRS ' . e($ta_label) . '.</h6></div>');
        } else {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-success"><h6>KRS ' . e($ta_label) . ' untuk NIM ' . e($nim) . ' berhasil dihapus.</h6></div>');
        }

        redirect(site_url('admin/pengaturan/pengaturan/hapus_krs?nim=' . urlencode($nim)));
    }

    public function pindah_tahun_akademik()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            echo json_encode(['status' => false, 'message' => 'Metode tidak valid.']);
            return;
        }

        $kode_krs = $this->input->post('kode_krs');
        $kode_tahun_akademik = $this->input->post('kode_tahun_akademik');

        if (!$kode_krs || !$kode_tahun_akademik) {
            echo json_encode(['status' => false, 'message' => 'Data tidak lengkap.']);
            return;
        }

        $result = $this->pengaturanservice->pindahTahunAkademikKrs($kode_krs, $kode_tahun_akademik);
        echo json_encode($result);
    }

    public function simpan()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(site_url('admin/pengaturan/pengaturan'));
            return;
        }
        $this->form_validation->set_rules('smtp_host', 'SMTP Host', 'trim|required|callback_valid_smtp_host');
        $this->form_validation->set_rules('smtp_port', 'SMTP Port', 'trim|required|integer|greater_than[0]|less_than_equal_to[65535]');
        $this->form_validation->set_rules('smtp_user', 'SMTP User', 'trim|required|valid_email');
        $this->form_validation->set_rules('smtp_timeout', 'SMTP Timeout', 'trim|required|integer|greater_than[0]|less_than_equal_to[300]');

        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>' . validation_errors() . '</h6></div>');
            redirect(site_url('admin/pengaturan/pengaturan'), 'refresh');
            return;
        }

        $data = [
            'smtp_host'    => trim((string) $this->input->post('smtp_host')),
            'smtp_port'    => (string) (int) $this->input->post('smtp_port'),
            'smtp_user'    => trim((string) $this->input->post('smtp_user')),
            'smtp_timeout' => (string) (int) $this->input->post('smtp_timeout'),
        ];

        $pass = $this->input->post('smtp_pass');
        if ($pass !== null && $pass !== '') {
            $data['smtp_pass'] = str_replace(array("\r", "\n", "\0"), '', (string) $pass);
        } else {
            $current = $this->get_smtp_config();
            $data['smtp_pass'] = $current['smtp_pass'];
        }

        if ($this->write_smtp_config($data)) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-success"><h6>Konfigurasi SMTP berhasil disimpan.</h6></div>');
        } else {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>Gagal menyimpan konfigurasi SMTP. Periksa permission direktori config.</h6></div>');
        }

        redirect(site_url('admin/pengaturan/pengaturan'), 'refresh');
    }

    public function valid_smtp_host($host)
    {
        $host = trim((string) $host);
        if (!preg_match('/^(ssl:\/\/|tls:\/\/)?[a-zA-Z0-9.-]+$/', $host)) {
            $this->form_validation->set_message('valid_smtp_host', 'Format %s tidak valid.');
            return false;
        }
        return true;
    }

    public function test_email()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(site_url('admin/pengaturan/pengaturan'));
            return;
        }
        $smtp = $this->get_smtp_config();

        $to = $this->input->post('test_email_to');
        if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>Alamat email tujuan test tidak valid.</h6></div>');
            redirect(site_url('admin/pengaturan/pengaturan'), 'refresh');
        }

        $this->load->library('email');
        $config = [
            'charset'      => 'utf-8',
            'useragent'    => 'Codeigniter',
            'protocol'     => 'smtp',
            'mailtype'     => 'html',
            'smtp_host'    => $smtp['smtp_host'],
            'smtp_port'    => $smtp['smtp_port'],
            'smtp_timeout' => $smtp['smtp_timeout'],
            'smtp_user'    => $smtp['smtp_user'],
            'smtp_pass'    => $smtp['smtp_pass'],
            'crlf'         => "\r\n",
            'newline'      => "\r\n",
        ];

        $this->email->initialize($config);
        $this->email->from($smtp['smtp_user'], 'SIAKAD UBG');
        $this->email->to($to);
        $this->email->subject('Test Email Konfigurasi SMTP');
        $this->email->message('<p>Test email berhasil dikirim. Konfigurasi SMTP Anda berfungsi dengan baik.</p>');

        if ($this->email->send()) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-success"><h6>Test email berhasil dikirim.</h6></div>');
        } else {
            log_message('error', 'SMTP test email gagal: ' . $this->email->print_debugger());
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>Gagal mengirim test email. Periksa konfigurasi SMTP.</h6></div>');
        }

        redirect(site_url('admin/pengaturan/pengaturan'), 'refresh');
    }

    private function get_smtp_config()
    {
        $keys = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_timeout'];
        $result = [];
        foreach ($keys as $key) {
            $val = $this->config->item($key);
            $result[$key] = ($val !== null) ? (string) $val : '';
        }
        return $result;
    }

    private function write_smtp_config($data)
    {
        $allowed = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_timeout'];
        $safe = [];
        foreach ($allowed as $key) {
            $safe[$key] = isset($data[$key]) ? (string) $data[$key] : '';
        }

        $php_code = "<?php\ndefined('BASEPATH') OR exit('No direct script access allowed');\nreturn " . var_export($safe, true) . ";\n";
        return file_put_contents($this->smtp_file, $php_code, LOCK_EX) !== false;
    }

    public function pembuatan_nim_baru()
    {
        $this->load->service('MahasiswaService', 'mahasiswaservice');

        $prodi = $this->mahasiswaservice->getProgramStudiLengkap();
        $provinsi = $this->mahasiswaservice->getProvinsiLengkap();

        $current_year = (int) date('Y');
        $angkatan_list = [];
        for ($y = $current_year + 1; $y >= $current_year - 4; $y--) {
            $angkatan_list[] = [
                'val'   => substr((string) $y, -2),
                'label' => $y . ' (Angkatan ' . substr((string) $y, -2) . ')'
            ];
        }

        $data = [
            'content'          => 'admin/pengaturan/V_pembuatan_nim_baru',
            'judul'            => 'Pengaturan',
            'judul_sub_judul'  => 'Mahasiswa Baru',
            'sub_judul'        => 'NIM Baru',
            'title_h1'         => '<i class="fa fa-user-plus"></i> <li>Pengaturan</li>',
            'title_h2'         => '<li>Mahasiswa Baru</li>',
            'title_h3'         => '<li>NIM Baru</li>',
            'prodi'            => $prodi,
            'provinsi'         => $provinsi,
            'angkatan_list'    => $angkatan_list,
            'default_angkatan' => substr((string) $current_year, -2)
        ];

        $this->load->view('admin/template/V_main', $data);
    }

    public function pembuatan_nim_transfer()
    {
        $this->load->service('MahasiswaService', 'mahasiswaservice');

        $prodi = $this->mahasiswaservice->getProgramStudiLengkap();
        $provinsi = $this->mahasiswaservice->getProvinsiLengkap();

        $current_year = (int) date('Y');
        $angkatan_list = [];
        for ($y = $current_year + 1; $y >= $current_year - 4; $y--) {
            $angkatan_list[] = [
                'val'   => substr((string) $y, -2),
                'label' => $y . ' (Angkatan ' . substr((string) $y, -2) . ')'
            ];
        }

        $data = [
            'content'          => 'admin/pengaturan/V_pembuatan_nim_transfer',
            'judul'            => 'Pengaturan',
            'judul_sub_judul'  => 'Mahasiswa Baru',
            'sub_judul'        => 'NIM Transfer',
            'title_h1'         => '<i class="fa fa-exchange"></i> <li>Pengaturan</li>',
            'title_h2'         => '<li>Mahasiswa Baru</li>',
            'title_h3'         => '<li>NIM Transfer</li>',
            'prodi'            => $prodi,
            'provinsi'         => $provinsi,
            'angkatan_list'    => $angkatan_list,
            'default_angkatan' => substr((string) $current_year, -2)
        ];

        $this->load->view('admin/template/V_main', $data);
    }

    public function generate_nim_ajax()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Metode tidak valid.']));
        }
        $prodi_kode = (int) $this->input->post('program_studi_kode');
        $angkatan   = trim($this->input->post('angkatan') ?? '');

        if (!$prodi_kode || !preg_match('/^\d{2,4}$/', $angkatan)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Prodi dan Angkatan wajib dipilih/diisi dengan benar.']));
        }

        $generated = $this->pengaturanservice->generateNimBaru($prodi_kode, $angkatan);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($generated));
    }

    public function cari_mahasiswa_transfer_ajax()
    {
        $nim = trim($this->input->post('nim') ?? '');

        if (empty($nim)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'NIM mahasiswa asal harus diisi.']));
        }

        $mhs = $this->pengaturanservice->getMahasiswaTransferByNim($nim);

        if (!$mhs) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Mahasiswa dengan NIM ' . $nim . ' tidak ditemukan di database Bumigora.']));
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'data'   => [
                    'nim_asal'           => $mhs->nim,
                    'nama_mahasiswa'     => $mhs->nama_mahasiswa,
                    'nama_prodi_asal'    => $mhs->nama_prodi_asal ?? '-',
                    'nik'                => $mhs->nik,
                    'npm'                => $mhs->npm,
                    'tempat_lahir'       => $mhs->tempat_lahir,
                    'tanggal_lahir'      => $mhs->tanggal_lahir,
                    'alamat_lengkap'     => $mhs->alamat,
                    'kota'               => $mhs->kota,
                    'propinsi'           => $mhs->propinsi,
                    'telepon'            => $mhs->telepon,
                    'jenis_kelamin'      => $mhs->jenis_kelamin,
                    'agama'              => $mhs->agama,
                    'golongan_darah'     => $mhs->golongan_darah,
                    'kewarganegaraan'    => $mhs->kewarganegaraan,
                    'nama_instansi'      => $mhs->nama_instansi,
                    'nama_ayah'          => $mhs->nama_ayah,
                    'agama_ayah'         => $mhs->agama_ayah,
                    'pekerjaan_ayah'     => $mhs->pekerjaan_ayah,
                    'nama_ibu'           => $mhs->nama_ibu,
                    'agama_ibu'          => $mhs->agama_ibu,
                    'pekerjaan_ibu'      => $mhs->pekerjaan_ibu,
                    'alamat_orangtua'    => $mhs->alamat_orangtua,
                    'kota_orangtua'      => $mhs->kota_orangtua,
                    'propinsi_orangtua'  => $mhs->propinsi_orangtua,
                    'telepon_orangtua'   => $mhs->telepon_orangtua,
                ]
            ]));
    }

    public function simpan_nim_baru()
    {
        $this->load->library('form_validation');
        $this->load->service('MahasiswaService', 'mahasiswaservice');

        $this->form_validation->set_rules('program_studi_kode', 'Program Studi', 'required');
        $this->form_validation->set_rules('nim', 'NIM', 'required|numeric');
        $this->form_validation->set_rules('nama_mahasiswa', 'Nama Mahasiswa', 'required');
        $this->form_validation->set_rules('nik', 'NIK', 'required');
        $this->form_validation->set_rules('status', 'Status Kuliah', 'required');

        $is_transfer = ($this->input->post('is_transfer') == '1');
        $redirect_url = $is_transfer ? 'admin/pengaturan/pembuatan_nim_transfer' : 'admin/pengaturan/pembuatan_nim_baru';

        if ($this->form_validation->run() === false) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>' . validation_errors(' ', ' ') . '</h6></div>');
            redirect($redirect_url);
            return;
        }

        $post = $this->input->post();

        if ($is_transfer) {
            $post['status_pendaftaran'] = 'T';
        } else {
            // Murni baru: hanya boleh opsi selain T, atau valid enum B/L
            if (!in_array($post['status_pendaftaran'] ?? '', ['B', 'L'])) {
                $post['status_pendaftaran'] = 'B';
            }
        }

        // Cek duplikasi NIM
        if ($this->pengaturanservice->isNimExists($post['nim'])) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>NIM ' . e($post['nim']) . ' sudah digunakan. Silakan generate NIM baru.</h6></div>');
            redirect($redirect_url);
            return;
        }

        // Default password jika kosong atau kurang dari 8 karakter
        if (empty($post['password'])) {
            $post['password'] = !empty($post['tanggal_lahir']) ? date('dmY', strtotime($post['tanggal_lahir'])) : '12345678';
        }
        if (strlen($post['password']) < 8) {
            $post['password'] = str_pad($post['password'], 8, '0', STR_PAD_RIGHT);
        }

        // Set default value jika field opsional tidak diisi
        $post['npm']                     = $post['npm'] ?? '';
        $post['no_pendaftaran']          = !empty($post['no_pendaftaran']) ? $post['no_pendaftaran'] : 'REG' . substr($post['nim'], 0, 2) . substr($post['nim'], -4);
        $post['no_pendaftaran_ulang']    = !empty($post['no_pendaftaran_ulang']) ? $post['no_pendaftaran_ulang'] : $post['no_pendaftaran'];
        $post['tempat_lahir']            = $post['tempat_lahir'] ?? '';
        $post['tanggal_lahir']           = !empty($post['tanggal_lahir']) ? $post['tanggal_lahir'] : date('Y-m-d');
        $post['alamat_lengkap']          = $post['alamat_lengkap'] ?? '';
        $post['kota']                    = $post['kota'] ?? '';
        $post['propinsi']                = $post['propinsi'] ?? '';
        $post['telepon']                 = $post['telepon'] ?? '';
        $post['jenis_kelamin']           = $post['jenis_kelamin'] ?? 'L';
        $post['agama']                   = $post['agama'] ?? 'Islam';
        $post['golongan_darah']          = $post['golongan_darah'] ?? '-';
        $post['kewarganegaraan']         = $post['kewarganegaraan'] ?? 'WNI';
        $post['nama_instansi']           = $post['nama_instansi'] ?? '';
        $post['nama_ayah']               = $post['nama_ayah'] ?? '';
        $post['agama_ayah']              = $post['agama_ayah'] ?? 'Islam';
        $post['pekerjaan_ayah']          = $post['pekerjaan_ayah'] ?? '-';
        $post['nama_ibu']                = $post['nama_ibu'] ?? '';
        $post['agama_ibu']               = $post['agama_ibu'] ?? 'Islam';
        $post['pekerjaan_ibu']           = $post['pekerjaan_ibu'] ?? '-';
        $post['alamat_orangtua']         = $post['alamat_orangtua'] ?? '';
        $post['kota_orangtua']           = $post['kota_orangtua'] ?? '';
        $post['propinsi_orangtua']       = $post['propinsi_orangtua'] ?? '';
        $post['telepon_orangtua']        = $post['telepon_orangtua'] ?? '';

        $res = $this->mahasiswaservice->simpanMahasiswa($post);

        if ($res['status']) {
            // Catat ke tabel riwayat_pembuatan_nim
            $admin_username = $this->session->userdata('nama_login') ?? $this->session->userdata('username') ?? 'admin';
            $this->pengaturanservice->catatRiwayatPembuatanNim([
                'nim'                => $post['nim'],
                'nama_mahasiswa'     => $post['nama_mahasiswa'],
                'program_studi_kode' => (int) $post['program_studi_kode'],
                'tahun_angkatan'     => substr($post['nim'], 0, 2),
                'jenis'              => $is_transfer ? 'transfer' : 'baru',
                'nim_asal'           => $is_transfer ? ($post['nim_asal'] ?? null) : null,
                'status_pendaftaran' => $post['status_pendaftaran'],
                'created_by'         => $admin_username,
                'created_at'         => date('Y-m-d H:i:s')
            ]);

            $msg = 'Berhasil membuat mahasiswa baru dengan NIM: <strong>' . e($post['nim']) . '</strong> - ' . e($post['nama_mahasiswa']);
            if ($is_transfer) {
                $msg .= ' (Status: Transfer Mahasiswa Bumigora)';
            }
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-success"><h6>' . $msg . '</h6></div>');
        } else {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>' . e($res['msg']) . '</h6></div>');
        }

        redirect($redirect_url);
    }

    public function riwayat_pembuatan_nim()
    {
        $this->load->service('MahasiswaService', 'mahasiswaservice');

        $prodi_filter = (int) ($this->input->get('prodi') ?? 0);
        $jenis_filter = trim($this->input->get('jenis') ?? '');
        $riwayat = $this->pengaturanservice->getRiwayatPembuatanNim($prodi_filter, $jenis_filter);

        $data = [
            'content'         => 'admin/pengaturan/V_riwayat_pembuatan_nim',
            'judul'           => 'Pengaturan',
            'judul_sub_judul' => 'Mahasiswa Baru',
            'sub_judul'       => 'Riwayat',
            'title_h1'        => '<i class="fa fa-history"></i> <li>Pengaturan</li>',
            'title_h2'        => '<li>Mahasiswa Baru</li>',
            'title_h3'        => '<li>Riwayat</li>',
            'riwayat'         => $riwayat,
            'prodi'           => $this->mahasiswaservice->getProgramStudiLengkap(),
            'filter_prodi'    => $prodi_filter,
            'filter_jenis'    => $jenis_filter
        ];

        $this->load->view('admin/template/V_main', $data);
    }

    public function semester_masuk()
    {
        $this->load->model('jurusan/program_studi/Nama_jurusan_model');

        $search          = trim($this->input->get('search') ?? '');
        $filter_prodi    = (int) ($this->input->get('prodi') ?? 0);
        $filter_angkatan = trim($this->input->get('angkatan') ?? '');
        $filter_status   = strtoupper(trim($this->input->get('semester_masuk') ?? ''));

        if (!in_array($filter_status, ['GANJIL', 'GENAP'], true)) {
            $filter_status = '';
        }

        if ($search === '' && $filter_prodi === 0 && $filter_angkatan === '' && $filter_status === '') {
            $filter_status = 'GENAP';
        }

        $page     = max(1, (int) ($this->input->get('page') ?? 1));
        $per_page = 50;

        $result         = $this->pengaturanservice->getSemesterMasukPaginated($search, $filter_prodi, $filter_angkatan, $filter_status, $page, $per_page);
        $total          = $result['total'];
        $data_mahasiswa = $result['data'];

        $this->load->view('admin/template/V_main', [
            'content'      => 'admin/pengaturan/V_semester_masuk',
            'judul'        => 'Pengaturan',
            'sub_judul'    => 'Semester Masuk',
            'title_h1'     => '<i class="fa fa-calendar-check-o"></i> <li>Pengaturan</li>',
            'title_h2'     => '<li>Semester Masuk Mahasiswa</li>',
            'data'         => $data_mahasiswa,
            'prodi'        => $this->Nama_jurusan_model->get(),
            'total'        => $total,
            'page'         => $page,
            'per_page'     => $per_page,
            'filter'       => [
                'search'         => $search,
                'prodi'          => $filter_prodi,
                'angkatan'       => $filter_angkatan,
                'semester_masuk' => $filter_status,
            ],
        ]);
    }

    public function simpan_semester_masuk()
    {
        $nim        = trim($this->input->post('nim') ?? '');
        $semester   = strtoupper(trim($this->input->post('semester_masuk') ?? ''));
        $keterangan = trim($this->input->post('keterangan') ?? '');
        $redirect   = 'admin/pengaturan/pengaturan/semester_masuk';

        if ($nim === '' || !in_array($semester, ['GANJIL', 'GENAP'], true)) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-danger"><h6>NIM dan semester masuk wajib diisi dengan benar.</h6></div>');
            redirect($redirect);
            return;
        }

        $res = $this->pengaturanservice->simpanSemesterMasuk($nim, $semester, $keterangan, $this->session->userdata('nama_login'));
        if (!$res['found']) {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-warning"><h6>Mahasiswa dengan NIM ' . e($nim) . ' tidak ditemukan.</h6></div>');
            redirect($redirect);
            return;
        }

        if ($res['mode'] === 'GANJIL') {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-success"><h6>NIM ' . e($nim) . ' dikembalikan ke semester masuk GANJIL (default).</h6></div>');
        } else {
            $this->session->set_flashdata('pesan', '<div class="alert animated fadeInUp alert-success"><h6>NIM ' . e($nim) . ' ditandai masuk semester GENAP.</h6></div>');
        }

        redirect($redirect . '?search=' . urlencode($nim));
    }
}
