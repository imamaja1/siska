<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User extends SuperAdmin_Controller
{
    protected $limit = 10;

    public function __construct()
    {
        parent::__construct();
        $this->load->service('UserService');
        $this->load->library(['pagination', 'form_validation']);
    }

    public function index($offset = 0)
    {
        $uri_segment = 3;
        $offset = $this->uri->segment($uri_segment) ?: 0;

        $total = $this->userservice->countAllUsers();

        if ($total > 0) {
            $this->pagination->initialize([
                'base_url'       => site_url('user/index'),
                'total_rows'     => $total,
                'per_page'       => $this->limit,
                'uri_segment'    => $uri_segment,
                'full_tag_open'  => '<div class="btn-group">',
                'full_tag_close' => '</div>',
                'cur_tag_open'   => '<a href="#!" class="btn btn-xs btn-flat btn-default disabled">',
                'cur_tag_close'  => '</a>',
                'attributes'     => ['class' => 'btn btn-flat btn-xs btn-default'],
            ]);
        }

        $this->load->view('admin/template/V_main', [
            'content'       => 'admin/pengguna/V_pengguna',
            'judul'         => 'User',
            'sub_judul'     => 'User',
            'title_h1'      => 'User',
            'data_pengguna' => $this->userservice->getPaginatedUsers($this->limit, $offset),
            'halaman'       => $this->pagination->create_links(),
            'jumlah_data'   => $total,
        ]);
    }

    public function tambah()
    {
        $this->load->view('admin/template/V_main', [
            'content'   => 'admin/pengguna/V_tambah_pengguna',
            'judul'     => 'User',
            'sub_judul' => 'Tambah Data',
            'title_h1'  => '<li>User</li>',
            'title_h2'  => '<li>Tambah Data</li>',
            'roles'     => $this->userservice->getUserRoles(),
        ]);
    }

    public function simpan()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('user');
            return;
        }
        $this->form_validation->set_rules('nama_pengguna', 'Nama Pengguna', 'required');
        $this->form_validation->set_rules('nama_login', 'Nama Login', 'required');
        $this->form_validation->set_rules('sandi_pengguna', 'Sandi Pengguna', 'trim|required|min_length[8]|max_length[20]|callback_valid_password_complexity|matches[ulangi_sandi_pengguna]');
        $this->form_validation->set_rules('ulangi_sandi_pengguna', 'Ulangi Sandi Pengguna', 'trim|required');
        $this->form_validation->set_rules('id_role', 'Role', 'required|integer');

        if ($this->form_validation->run() == false) {
            return $this->tambah();
        }

        $target_role = (int) $this->input->post('id_role');
        if ($target_role === 1 && (int) $this->session->userdata('id_role') !== 1) {
            redirect(site_url('denied'));
            return;
        }

        $login_error = $this->userservice->checkDuplicateLogin($this->input->post('nama_login'));
        if ($login_error) {
            $this->session->set_flashdata('pesan', '<script>swal("Gagal!",' . json_encode($login_error) . ',"error")</script>');
            return $this->tambah();
        }

        $res = $this->userservice->createUser([
            'nama_pengguna'  => $this->input->post('nama_pengguna'),
            'nama_login'     => $this->input->post('nama_login'),
            'sandi_pengguna' => $this->input->post('sandi_pengguna', FALSE),
            'id_role'        => $target_role,
        ]);
        $this->session->set_flashdata('pesan', '<script>swal("Sukses!",' . json_encode($res['msg']) . ',"success")</script>');
        redirect('user');
    }

    public function edit($kode)
    {
        $this->load->view('admin/template/V_main', [
            'content'       => 'admin/pengguna/V_ubah_pengguna',
            'judul'         => 'User',
            'sub_judul'     => 'Ubah Data',
            'active_1_1'    => 'active',
            'active_1_2'    => 'active',
            'roles'         => $this->userservice->getUserRoles(),
            'data_pengguna' => $this->userservice->getUserById($kode),
            'title_h1'      => '<li>User</li>',
            'title_h2'      => '<li>Ubah Data</li>',
        ]);
    }

    public function ubah_data()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('user');
            return;
        }
        $kode = $this->input->post('kode_pengguna');

        $this->form_validation->set_rules('nama_pengguna', 'Nama Pengguna', 'required');
        $this->form_validation->set_rules('nama_login', 'Nama Login', 'required');
        $this->form_validation->set_rules('id_role', 'Role', 'required|integer');

        if ($this->form_validation->run() == false) {
            return $this->edit($kode);
        }

        $target_role = (int) $this->input->post('id_role');
        if ($target_role === 1 && (int) $this->session->userdata('id_role') !== 1) {
            redirect(site_url('denied'));
            return;
        }

        $login_error = $this->userservice->checkDuplicateLogin($this->input->post('nama_login'), $kode);
        if ($login_error) {
            $this->session->set_flashdata('pesan', '<script>swal("Gagal!",' . json_encode($login_error) . ',"error")</script>');
            return $this->edit($kode);
        }

        $res = $this->userservice->updateUser($kode, [
            'nama_pengguna' => $this->input->post('nama_pengguna'),
            'nama_login'    => $this->input->post('nama_login'),
            'id_role'       => $target_role,
        ]);
        $this->session->set_flashdata('pesan', '<script>swal("Sukses!",' . json_encode($res['msg']) . ',"success")</script>');
        redirect('user');
    }

    public function ubah_password()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('user');
            return;
        }
        $kode = $this->input->post('kode_pengguna');

        $this->form_validation->set_rules('sandi_pengguna', 'Sandi Pengguna', 'trim|required|min_length[8]|max_length[20]|matches[ulangi_sandi_pengguna]');
        $this->form_validation->set_rules('ulangi_sandi_pengguna', 'Ulangi Sandi Pengguna', 'trim|required');

        if ($this->form_validation->run() == false) {
            return $this->edit($kode);
        }

        $sandi_error = $this->userservice->validatePasswordComplexity($this->input->post('sandi_pengguna', FALSE));
        if ($sandi_error) {
            $this->session->set_flashdata('pesan', '<script>swal("Gagal!",' . json_encode($sandi_error) . ',"error")</script>');
            return $this->edit($kode);
        }

        $res = $this->userservice->updatePassword($kode, $this->input->post('sandi_pengguna', FALSE));
        $this->session->set_flashdata('pesan', '<script>swal("Sukses!",' . json_encode($res['msg']) . ',"success")</script>');
        redirect('user');
    }

    public function hapus($kode)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('user');
            return;
        }
        $res = $this->userservice->deleteUser($kode);
        $this->session->set_flashdata('pesan', '<script>swal("Sukses!",' . json_encode($res['msg']) . ',"success")</script>');
        redirect('user');
    }

    public function valid_password_complexity($str)
    {
        $error = $this->userservice->validatePasswordComplexity($str);
        if ($error) {
            $this->form_validation->set_message('valid_password_complexity', $error);
            return false;
        }
        return true;
    }
}
