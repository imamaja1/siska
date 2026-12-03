<?php

class Kop_prodi extends Admin_Controller
{
    protected $rbac_controllers = 'Nama_jurusan';

    public function __construct()
    {
        parent::__construct();
        $this->load->service('KopProdiService');
    }

    public function index()
    {
        $prodi = $this->kopprodiservice->getProdiList();

        $kop = array();
        foreach ($prodi as $row) {
            $kop[$row->kode_program_studi] = $this->kopprodiservice->getKopFile($row->kode_program_studi);
        }

        $data['content'] = 'admin/akademik/kop_prodi/V_index';
        $data['judul'] = 'Akademik';
        $data['sub_judul'] = 'Kop Prodi';
        $data['judul_sub_judul'] = '';
        $data['prodi'] = $prodi;
        $data['kop'] = $kop;

        $this->load->view('admin/template/V_main', $data);
    }

    public function upload($kode_program_studi)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false, 'msg' => 'Metode tidak valid.'));
            return;
        }
        $res = $this->kopprodiservice->uploadKop($kode_program_studi);
        echo json_encode($res);
    }

    public function reset($kode_program_studi)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false, 'msg' => 'Metode tidak valid.'));
            return;
        }
        $res = $this->kopprodiservice->resetKop($kode_program_studi);
        echo json_encode($res);
    }
}
