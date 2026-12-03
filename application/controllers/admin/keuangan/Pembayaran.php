<?php

class Pembayaran extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
                'jurusan/m_tahun_akademik',
                'jurusan/program_studi/Nama_jurusan_model',
                'jurusan/program_studi/Jenjang_model',
                'jurusan/program_studi/Kode_jurusan_model',
                'jurusan/Perwalian_model',
                'keuangan/Status_perkuliahan_model',
                'akademik/Mahasiswa_model',
        ));
        $this->load->service('KeuanganService');
    }

    public function index()
    {
        $data['content'] = 'admin/keuangan/rekap_pembayaran/V_index';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Rekap Pembyaran";
        $data['judul_sub_judul'] = '';
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();

        $data['program_studi'] = $this->Nama_jurusan_model->get();

        $this->load->view('admin/template/V_main', $data);
    }

    public function rekap(){
        $kode_tahun_akademik = tahun_akademik();
        if (empty($kode_tahun_akademik)) {
            echo '<p class="alert alert-warning">Tahun akademik aktif tidak ditemukan.</p>';
            return;
        }
        $kode_tahun_akademik = $kode_tahun_akademik->kode_tahun_akademik;
        $kkp_skripsi = get_kode_matakuliah_skripsi();
        $kode_program_studi = $this->input->post('kode_program_studi');
        $data['kode_program_studi'] = $kode_program_studi;
        $data['data'] = $this->keuanganservice->getRekapPembayaran($kode_tahun_akademik, $kode_program_studi);
        return $this->load->view('admin/keuangan/rekap_pembayaran/V_hasil_rekap_sks', $data);
    }

    public function excel($kode_program_studi){
        $tahun_akademik = tahun_akademik();
        if (empty($tahun_akademik)) {
            show_error('Tahun akademik aktif tidak ditemukan.');
        }
        $kode_tahun_akademik = $tahun_akademik->kode_tahun_akademik;
        $program_studi = $this->keuanganservice->getProgramStudiRow($kode_program_studi);
        if (empty($program_studi)) {
            show_error('Program studi tidak ditemukan.');
        }
        $data['program_studi'] = $program_studi;
        $data['filename'] = "Rekap Pembayaran Prodi ".$program_studi->nama_program_studi;
        $data['data'] = $this->keuanganservice->getRekapPembayaran($kode_tahun_akademik, $kode_program_studi);
        return $this->load->view('admin/keuangan/rekap_pembayaran/Excel', $data);
    }

    public function add(){
        $data['content'] = 'admin/keuangan/pembayaran/V_add';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Add Pembayaran";
        $data['judul_sub_judul'] = '';
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();
        $data['jenis_pembayaran'] = $this->keuanganservice->getJenisPembayaranAktif();
        $data['mahasiswa'] = $this->keuanganservice->getMahasiswaStatusA();
        $data['rekening'] = $this->keuanganservice->getRekening();

        $this->load->view('admin/template/V_main', $data);
    }

    public function store(){
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        $jenis_bayar = (string) $this->input->post('jenis_pembayaran_id');
        $input = array(
            'nim'                 => trim((string) $this->input->post('nim')),
            'jenis_pembayaran_id' => $jenis_bayar,
            'nominal_pembayaran'  => str_replace('.', '', (string) $this->input->post('nominal_pembayaran')),
            'rekening_id'         => $this->input->post('rekening_id'),
            'tgl_pembayaran'      => $this->input->post('tgl_pembayaran'),
            'kode_tahun_akademik' => $this->input->post('kode_tahun_akademik'),
            'semester'            => $this->input->post('semester'),
            'keterangan'          => $this->input->post('keterangan'),
        );
        if ($jenis_bayar === '4' || $jenis_bayar === '21' || $jenis_bayar === '22') {
            $input['jml_sks'] = $this->input->post('jml_sks');
        }
        $this->keuanganservice->insertPembayaran($input);
    }

    public function last_pembayaran(){
        $pembayaran = $this->keuanganservice->getLastPembayaran();
        $data['pembayaran'] = $pembayaran;
        $this->load->view('admin/keuangan/pembayaran/last_pembayaran', $data);
    }

    public function delete($id){
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        $this->keuanganservice->deletePembayaran($id);
    }

    public function index_pembayaran(){
        $data['content'] = 'admin/keuangan/pembayaran/V_index';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Add Pembayaran";
        $data['judul_sub_judul'] = '';
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();
        $data['jenis_pembayaran'] = $this->keuanganservice->getJenisPembayaranAktif();
        $data['mahasiswa'] = $this->keuanganservice->getMahasiswaStatusA();
        $data['rekening'] = $this->keuanganservice->getRekening();

        $this->load->view('admin/template/V_main', $data);
    }

    public function autocomplete() {
        $keyword = $this->input->post('keyword');
        $result = $this->keuanganservice->autocompleteMahasiswa($keyword);
        if ($keyword !== "") {
            if (!empty($result)) {
                echo '<ul id="nim-list" class="list-group">';
                foreach ($result as $nim) {
                    echo '<li onClick="selectNim(' . e(json_encode($nim->nim)) . ',' . e(json_encode($nim->nama_mahasiswa)) . ')" class="list-group-item">' . e($nim->nim) . '-' . e($nim->nama_mahasiswa) . '</li>';
                }
                echo '</ul>';
            } else {
                echo "Data tidak ditemukan";
            }
        }
    }

    public function autocomplate() {
        $this->autocomplete();
    }

    public function history_pembayaran(){
        $nim = $this->input->post('nim');
        $pembayaran = $this->keuanganservice->getHistoryPembayaran($nim);
        $data = array(
                'data' => $pembayaran
        );
        $this->load->view('admin/keuangan/pembayaran/V_history', $data);
    }
}
