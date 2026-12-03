<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class CekPembayaran extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->service('MahasiswaService');
    }

    public function search(){
        if (strtoupper($this->input->method()) !== 'POST') {
            show_404();
            return;
        }
        $ta = tahun_akademik();
        $kode_tahun_akademik = $ta ? $ta->kode_tahun_akademik : null;
        $nim = trim((string) $this->input->post('nim', true));
        $data['nim'] = $nim;
        $data['ta'] = $ta;
        if (!preg_match('/^[A-Za-z0-9]{5,20}$/', $nim) || !$kode_tahun_akademik) {
            $data['mahasiswa'] = null;
            $data['data'] = null;
        } else {
            $data['mahasiswa'] = $this->mahasiswaservice->getMahasiswaRowByNim($nim);
            $data['data'] = $this->mahasiswaservice->getStatusPerkuliahan($nim, $kode_tahun_akademik);
        }
        $this->load->view('extra/v_result_cek_pembayaran', $data);
    }
}