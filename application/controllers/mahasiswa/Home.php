<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends Mahasiswa_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->service('MahasiswaService');
    }

    public function index() {
        $nim = $this->session->userdata('nim');
        $data['content'] = "mahasiswa/V_dashbord";
        $data['judul'] = "Dashboard";
        $data['hide_page_header'] = true;
        $data['prodi'] = get_kode_prodi($nim);
        $data['tahun_akademik'] = tahun_akademik();
        $data['angkatan'] = '20' . substr($nim, 0, 2);
        $data['pembayaran'] = pembayaran_mahasiswa($nim);

        // Data Akademik untuk Ringkasan Dashboard
        $this->load->model('jurusan/Perwalian_model');
        $dosen_wali = $this->Perwalian_model->get_perwalian_by_nim($nim);
        $data['dosen_wali'] = !empty($dosen_wali->nama_dosen) ? $dosen_wali->nama_dosen : '-';

        $this->load->model('akademik/Petikan_nilai_model');
        $kode_nama_kurikulum = $this->session->userdata('kode_nama_kurikulum') ?: kode_nama_kurikulum($nim);
        $petikan = $this->Petikan_nilai_model->petikan_nilai($nim, $kode_nama_kurikulum);
        $sks_lulus = 0;
        $sksn_lulus = 0;
        if (!empty($petikan) && is_array($petikan)) {
            foreach ($petikan as $row) {
                if (!empty($row['nilai_akhir']) && $row['nilai_akhir'] != 'E' && $row['nilai_akhir'] != 'T') {
                    $sks_lulus += (float) ($row['sks'] ?? 0);
                    $sksn_lulus += (float) ($row['sksn'] ?? 0);
                }
            }
        }
        $data['total_sks_lulus'] = $sks_lulus;
        $data['ipk_kumulatif'] = $sks_lulus > 0 ? number_format($sksn_lulus / $sks_lulus, 2) : '0.00';

        // SKS KRS semester berjalan
        $ta = $data['tahun_akademik'];
        $data['sks_krs'] = $ta ? $this->mahasiswaservice->getTotalSksKrsBerjalan($nim, $ta->kode_tahun_akademik) : 0;

        $this->load->view('mahasiswa/template/V_main', $data);
    }

}
