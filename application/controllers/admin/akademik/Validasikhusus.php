<?php

class Validasikhusus extends Admin_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'jurusan/konsultasi_perwalian_model',
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/Nama_jurusan_model',
            'jurusan/universitas/Fakultas_model',
            'laporan/laporan_model',
            'akademik/Nilai_model',
        ));
        $this->load->service('ValidasiService');
        $this->load->library('pagination');
    }

    public function index() {

        $data['kode_fakultas'] = $this->validasiservice->get_all_fakultas();
        $kode_fkk = $this->validasiservice->get_fakultas_by_kode(1);

        $ta = $this->m_tahun_akademik->get();
        $prodi = is_array($kode_fkk) ? $this->Fakultas_model->getProdiFromDekan($kode_fkk['dekan']) : array();
        $kode_prodi = array_column($prodi, 'kode_program_studi');

        $kelas = !empty($kode_prodi) ? $this->validasiservice->get_kelas_by_prodi($kode_prodi) : array();

        $data['content'] = 'admin/akademik/nilai/V_validasi_khusus';
        $data['judul'] = 'Akademik';
        $data['tahun_akademik'] = $ta;
        $data['sub_judul'] = 'Nilai';
        $data['match_kode_fakultas'] = null;
        $data['kelas'] = $kelas;

        $this->load->view('admin/template/V_main', $data);
    }

    public function cari() {

        $ta = $this->m_tahun_akademik->get();
        $data['kode_fakultas'] = $this->validasiservice->get_all_fakultas();

        $kode_fakultas = $this->input->post("kd_fk");
        $kode_tahun_akademik = $this->input->post("kode_tahun_akademik");
        $data['match_kode_fakultas'] = $kode_fakultas;

        $prodi = $this->Fakultas_model->getProdiFromDekan($kode_fakultas);
        $kode_prodi = array_column($prodi, 'kode_program_studi');

        $kelas = !empty($kode_prodi) ? $this->validasiservice->get_kelas_by_prodi_and_ta($kode_prodi, $kode_tahun_akademik) : array();

        $data['content'] = 'admin/akademik/nilai/V_validasi_khusus';
        $data['judul'] = 'Akademik';
        $data['tahun_akademik'] = $ta;
        $data['sub_judul'] = 'Nilai';
        $data['kelas'] = $kelas;

        $this->load->view('admin/template/V_main', $data);
    }

    public function nilai_kelas($kelas_id) {
        $data['nilai'] = $this->validasiservice->get_nilai_revisi_by_kelas($kelas_id);
        $data['kelas'] = $this->validasiservice->get_kelas_row_by_id($kelas_id);

        $this->load->view('admin/akademik/nilai/V_validasi_khusus_nilai', $data);
    }

}
