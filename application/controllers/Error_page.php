<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Error_page extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('url');
    }

    public function index()
    {
        $this->output->set_status_header(404);
        $data['content'] = "error404";
        $this->load->view('dosen/template/V_open_window', $data);
    }
}
