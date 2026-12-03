<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Institusi extends Admin_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->service('UniversitasService');
        
    }

    public function index() {
        $data = array(
            'content' => 'admin/jurusan/V_Institusi',
            'judul' => 'Jurusan',
            'sub_judul' => 'Institusi',
            'judul_sub_judul' => '',
            'title_h1' => '<i class="fa fa-map"></i> <li>Jurusan</li>',
            'title_h2' => '<li>Institusi</li>',
            'title_h3' => '',
            'data_institusi' => $this->universitasservice->getInstitusiLengkap()
        );

        $this->load->view('admin/template/V_main', $data);
    }

    public function tambah() {
        $res = $this->universitasservice->simpanInstitusi($this->input->post());

        if ($res['status']) {
            $this->session->set_flashdata('info', '<script>swal("Sukses!",' . json_encode($res['msg']) . ',"success")</script>');
        } else {
            $this->session->set_flashdata('info', '<script>swal("Gagal!",' . json_encode($res['msg']) . ',"error")</script>');
        }
        redirect('admin/jurusan/institusi');
    }

    public function ubah() {
        $res = $this->universitasservice->ubahInstitusi($this->input->post());

        if ($res['status']) {
            $this->session->set_flashdata('info', '<script>swal("Sukses!",' . json_encode($res['msg']) . ',"success")</script>');
        } else {
            $this->session->set_flashdata('info', '<script>swal("Gagal!",' . json_encode($res['msg']) . ',"error")</script>');
        }
        redirect('admin/jurusan/institusi');
    }

    public function hapus($kode) {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('admin/jurusan/institusi');
            return;
        }
        $res = $this->universitasservice->hapusInstitusi($kode);

        if ($res['status']) {
            $this->session->set_flashdata('info', '<script>swal("Sukses!",' . json_encode($res['msg']) . ',"success")</script>');
        } else {
            $this->session->set_flashdata('info', '<script>swal("Gagal!",' . json_encode($res['msg']) . ',"error")</script>');
        }
        redirect('admin/jurusan/institusi');
    }
}
