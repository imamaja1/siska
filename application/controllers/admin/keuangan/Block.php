<?php

class Block extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->service('KeuanganService');
    }

    public function index(){
        $data['content'] = 'admin/keuangan/block/V_lists';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Block Mahasiswa";
        $data['judul_sub_judul'] = '';
        $data['mahasiswa'] = $this->keuanganservice->getMahasiswaAktif();
		$data['ta'] = $this->keuanganservice->getTahunAkademikList();

        $this->load->view('admin/template/V_main', $data);
    }

    public function get_data(){
        $data['data'] = $this->keuanganservice->getBlockData();
        $this->load->view('admin/keuangan/block/V_data', $data);
    }

    public function get_mahasiswa(){
        $keyword = $this->input->post('keyword');
        $data = $this->keuanganservice->getMahasiswaByKeyword($keyword);
        echo json_encode($data);
    }

    public function store(){
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        $data = array(
            'nim' => trim((string) $this->input->post('nim')),
            'kode_tahun_akademik' => (int) $this->input->post('kode_tahun_akademik'),
        );
        if ($data['nim'] !== '' && $data['kode_tahun_akademik'] > 0) {
            $this->keuanganservice->insertBlock($data);
        }
    }

    public function delete($id){
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false, 'msg' => 'Method not allowed'));
            return;
        }
        $this->keuanganservice->deleteBlock($id);
    }
}
