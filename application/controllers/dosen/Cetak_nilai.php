<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Cetak_nilai extends Dosen_Controller {

    protected $allow_admin_access = true;

    public function __construct() {
        parent::__construct();
        $this->load->library('qrcode/ciqrcode');
        $this->load->service('DosenAkademikService');
    }

    public function index($id) {
        if (!$this->session->userdata('nama_login')) {
            $kode_dosen = $this->session->userdata('kode_dosen');
            if (!$this->dosenakademikservice->canAccessKelas($kode_dosen, $id)) {
                show_error('Anda tidak memiliki wewenang untuk mengakses kelas ini.', 403);
                return;
            }
        }
        $data['query1'] = $this->dosenakademikservice->getCetakQuery1($id);
        $data['query2'] = $this->dosenakademikservice->getCetakQuery2($id);
        $data['query3'] = $this->dosenakademikservice->getCetakQuery3($id);
        $data['query4'] = $this->dosenakademikservice->getCetakQuery4();
        $data['nama_dosen'] = $this->dosenakademikservice->getCetakNamaDosen($id);

        if ($data['query1']) {
            $namafile = $data['query1']->mtkm . " - " . $data['query1']->nama_matakuliah . " - Kelas " . $data['query1']->nama_kelas . ".pdf";
        } else {
            show_error('Data nilai tidak ditemukan.');
        }
        $this->load->library('pdf');
        $this->pdf->reinitialize(['mode' => 'win-1252', 'format' => 'Folio', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 38, 'margin_bottom' => 20, 'margin_header' => 5, 'margin_footer' => 5]);
        $mpdf = $this->pdf;
        $html = $this->load->view("dosen/V_cetak_nilai", $data, true);
        $header = $this->load->view('dosen/V_cetak_header', $data, TRUE);
        $mpdf->SetHTMLHeader($header);
        $mpdf->WriteHTML($html);
        $mpdf->Output($namafile, "D");

    }

}
