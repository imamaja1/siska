<?php

class Mbkm extends Kaprodi_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
            'jurusan/m_tahun_akademik',
        ));
        $this->load->service('MbkmService');
    }

    public function index()
    {
        $semester = $this->m_tahun_akademik->get_semester();
        $data['content'] = 'dosen/kaprodi/mbkm/v_index';
        $data['judul'] = 'MBKM';
        $data['sub_judul'] = 'Halaman Mahasiswa';
        $data['semester'] = $semester;
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();
        $data['kode_tahun_akademik'] = $semester ? $semester->kode_tahun_akademik : null;
        $this->load->view('dosen/template/V_main', $data);
    }

    public function get_mahasiswa($ta = null)
    {
        if (!$ta) {
            $ta = ta_kode();
        }
        $data['mahasiswa'] = $this->mbkmservice->getKaprodiMahasiswaMbkm($this->session->userdata('kode_dosen'), $ta);
        $this->load->view('dosen/kaprodi/mbkm/v_data_mhs_mbkm', $data);
    }

    public function search_mahasiswa($nim, $ta)
    {
        $data = $this->mbkmservice->searchKaprodiMahasiswaForMbkm($this->session->userdata('kode_dosen'), $nim, $ta);
        if (!$data) {
            show_error('Kaprodi tidak ditemukan.', 500);
            return;
        }
        $this->load->view('dosen/kaprodi/mbkm/v_search_mhs', $data);
    }

    public function tambah_mhs_mbkm($nim, $ta)
    {
        if (!$this->requirePost(null, true)) {
            return;
        }
        $res = $this->mbkmservice->tambahKaprodiMbkm($this->session->userdata('kode_dosen'), $nim, $ta);
        $this->jsonResponse($res['payload'], $res['http_code']);
    }

    public function hapus_mhs_mbkm($id)
    {
        if (!$this->requirePost(null, true)) {
            return;
        }
        $res = $this->mbkmservice->hapusKaprodiMbkm($this->session->userdata('kode_dosen'), $id);
        $this->jsonResponse($res['payload'], $res['http_code']);
    }
}