<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Log_nilai extends Admin_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->service('NilaiService');
    }

    public function index() {
        $data['judul'] = "Akademik";
        $data['sub_judul'] = "Log Aktivitas Nilai";
        $data['judul_sub_judul'] = "Perubahan";
        $data['content'] = "admin/akademik/perubahan/log_nilai/V_index";

        $this->load->view('admin/template/V_main', $data);
    }

    public function hasil($nim) {
        $data['nim'] = $nim;
        $data['data'] = $this->nilaiservice->getLogAktivitasByNim($nim);
        $data['mahasiswa'] = $this->nilaiservice->getMahasiswaWithProdiByNim($nim);
        $this->load->view('admin/akademik/perubahan/log_nilai/V_hasil', $data);
    }

}