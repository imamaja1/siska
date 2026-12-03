<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Verifikasi extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->service('VerifikasiService');

        if ($this->router->fetch_method() !== 'nilai') {
            $class = $this->router->fetch_class();
            if (!$this->session->userdata('nama_login')) {
                redirect('login/admin');
                exit;
            }
            $id_user = $this->session->userdata('id');
            if (!rbac_cek($class, $id_user)) {
                redirect(site_url('denied'));
                exit;
            }
        }
    }

    public function nilai($id) {
        $banding = $id;
        $has_id = $this->verifikasiservice->resolveKelasIdByHash((string) $banding);

        if ($has_id === null) {
            $this->output->set_status_header('404');
            $this->load->view('View_notfound');
            return;
        }

        $data['query1'] = $this->verifikasiservice->getNilaiViewQuery1($has_id);
        $data['nama_dosen'] = $this->verifikasiservice->getNilaiViewNamaDosen($has_id);
        $data['query3'] = $this->verifikasiservice->getNilaiViewQuery3($has_id);
        $data['query4'] = $this->verifikasiservice->getNilaiViewQuery4($has_id);

        $this->load->view("dosen/V_verifikasi", $data);
    }

}
