<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengguna extends SuperAdmin_Controller
{
    protected $limit = 10;
    protected $allow_impersonation_return = true;

    public function __construct()
    {
        parent::__construct();
        $this->load->service('UserService');
        $this->load->library(['pagination', 'form_validation']);
    }

    public function index($offset = 0)
    {
        $uri_segment = 5;
        $offset = $this->uri->segment($uri_segment) ?: 0;

        $total = $this->userservice->countAllUsers();

        if ($total > 0) {
            $this->pagination->initialize([
                'base_url'       => site_url('admin/pengguna/pengguna/index'),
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
            'judul'         => 'Pengguna',
            'sub_judul'     => 'Pengguna',
            'title_h1'      => 'Pengguna',
            'data_pengguna' => $this->userservice->getPaginatedUsers($this->limit, $offset),
            'halaman'       => $this->pagination->create_links(),
            'jumlah_data'   => $total,
        ]);
    }

    function tambah()
    {
        $this->load->view('admin/template/V_main', [
            'content'   => 'admin/pengguna/V_tambah_pengguna',
            'judul'     => 'Pengguna',
            'roles'     => $this->userservice->getUserRoles(),
            'sub_judul' => 'Tambah Data',
            'title_h1'  => '<li>Pengguna</li>',
            'title_h2'  => '<li>Tambah Data</li>',
        ]);
    }

    function simpan()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('admin/pengguna/pengguna');
            return;
        }
        $roles = $this->userservice->getUserRoles();

        $this->form_validation->set_rules('nama_pengguna', 'nama_pengguna', 'required');
        $this->form_validation->set_rules('nama_login', 'nama_login', 'required');
        $this->form_validation->set_rules('sandi_pengguna', 'Sandi Pengguna', 'trim|required|min_length[8]|max_length[20]|callback_valid_password_complexity|matches[ulangi_sandi_pengguna]');
        $this->form_validation->set_rules('ulangi_sandi_pengguna', 'Ulangi Sandi Pengguna', 'trim|required');
        $this->form_validation->set_rules('id_role', 'id_role', 'required|integer');

        if ($this->form_validation->run() == false) {
            return $this->load->view('admin/template/V_main', [
                'content'   => 'admin/pengguna/V_tambah_pengguna',
                'judul'     => 'Pengguna',
                'roles'     => $roles,
                'sub_judul' => 'Tambah Data',
                'title_h1'  => '<li>Pengguna</li>',
                'title_h2'  => '<li>Tambah Data</li>',
            ]);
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

        if ($res['status']) {
            $this->session->set_flashdata('pesan', '<script>swal("Sukses!","Tambah data berhasil","success")</script>');
            redirect('admin/pengguna/pengguna');
        }
    }

    function valid_password_complexity($str)
    {
        $error = $this->userservice->validatePasswordComplexity($str);
        if ($error) {
            $this->form_validation->set_message('valid_password_complexity', $error);
            return false;
        }
        return true;
    }

    function edit($kode)
    {
        $this->load->view('admin/template/V_main', [
            'content'       => 'admin/pengguna/V_ubah_pengguna',
            'judul'         => 'Pengguna',
            'sub_judul'     => 'Ubah Data',
            'active_1_1'    => 'active',
            'active_1_2'    => 'active',
            'roles'         => $this->userservice->getUserRoles(),
            'data_pengguna' => $this->userservice->getUserById($kode),
            'title_h1'      => '<li>Pengguna</li>',
            'title_h2'      => '<li>Ubah Data</li>',
        ]);
    }

    function hapus($kode)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('admin/pengguna/pengguna');
            return;
        }
        $res = $this->userservice->deleteUser($kode);
        if ($res['status']) {
            $this->session->set_flashdata('pesan', '<script>swal("Sukses!","Hapus data berhasil","success")</script>');
            redirect('admin/pengguna/pengguna');
        }
    }

    function menyamar($kode)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('admin/pengguna/pengguna');
            return;
        }
        if ($this->session->userdata('is_impersonating')) {
            $this->session->set_flashdata('pesan', '<script>swal("Info!","Silakan kembali ke akun admin utama sebelum menyamar lagi","info")</script>');
            redirect('admin/pengguna/pengguna');
            return;
        }
        $pengguna = $this->userservice->getUserById($kode);
        if (!$pengguna) {
            show_404();
        }
        if ((int) $pengguna->id_role === 1 && (int) $this->session->userdata('id_role') !== 1) {
            redirect(site_url('denied'));
            return;
        }

        if ($kode == $this->session->userdata('kode_pengguna')) {
            $this->session->set_flashdata('pesan', '<script>swal("Info!","Anda tidak bisa menyamar sebagai diri sendiri","info")</script>');
            redirect('admin/pengguna/pengguna');
            return;
        }

        $this->session->set_userdata('is_impersonating', true);
        $this->session->set_userdata('original_admin', array(
            'nama_pengguna' => $this->session->userdata('nama_pengguna'),
            'nama_login'    => $this->session->userdata('nama_login'),
            'kode_pengguna' => $this->session->userdata('kode_pengguna'),
            'id_role'       => $this->session->userdata('id_role'),
            'id'            => $this->session->userdata('id'),
            'sekarang'      => $this->session->userdata('sekarang'),
        ));

        $this->session->set_userdata(array(
            'nama_pengguna' => $pengguna->nama_pengguna,
            'nama_login'    => $pengguna->nama_login,
            'kode_pengguna' => $pengguna->kode_pengguna,
            'id_role'       => $pengguna->id_role,
            'id'            => $pengguna->kode_pengguna,
            'sekarang'      => $this->_tanggal_indo(),
        ));
        $this->session->sess_regenerate(TRUE);

        redirect('home/admin');
    }

    function kembali()
    {
        $original = $this->session->userdata('original_admin');
        if (!$original || !is_array($original)) {
            redirect('home/admin');
            return;
        }

        $this->session->unset_userdata('is_impersonating');
        $this->session->unset_userdata('original_admin');
        $this->session->set_userdata($original);
        $this->session->sess_regenerate(TRUE);

        redirect('home/admin');
    }

    private function _tanggal_indo()
    {
        $hari = date('w');
        $bulan = date('n');
        $nama_hari = array('Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu');
        $nama_bulan = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');

        return $nama_hari[$hari] . ', ' . date('d') . ' ' . $nama_bulan[$bulan] . ' ' . date('Y');
    }

    function ubah_data()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('admin/pengguna/pengguna');
            return;
        }
        $kode_pengguna = $this->input->post('kode_pengguna');
        $roles = $this->userservice->getUserRoles();

        $this->form_validation->set_rules('nama_pengguna', 'nama_pengguna', 'required');
        $this->form_validation->set_rules('nama_login', 'nama_login', 'required');
        $this->form_validation->set_rules('id_role', 'id_role', 'required|integer');

        if ($this->form_validation->run() == false) {
            return $this->load->view('admin/template/V_main', [
                'content'       => 'admin/pengguna/V_ubah_pengguna',
                'judul'         => 'Pengguna',
                'sub_judul'     => 'Ubah Data',
                'active_1_1'    => 'active',
                'active_1_2'    => 'active',
                'roles'         => $roles,
                'data_pengguna' => $this->userservice->getUserById($kode_pengguna),
                'title_h1'      => '<li>Pengguna</li>',
                'title_h2'      => '<li>Tambah Data</li>',
            ]);
        }

        $target_role = (int) $this->input->post('id_role');
        if ($target_role === 1 && (int) $this->session->userdata('id_role') !== 1) {
            redirect(site_url('denied'));
            return;
        }

        $login_error = $this->userservice->checkDuplicateLogin($this->input->post('nama_login'), $kode_pengguna);
        if ($login_error) {
            $this->session->set_flashdata('pesan', '<script>swal("Gagal!",' . json_encode($login_error) . ',"error")</script>');
            return $this->edit($kode_pengguna);
        }

        $this->userservice->updateUser($kode_pengguna, [
            'nama_pengguna' => $this->input->post('nama_pengguna'),
            'nama_login'    => $this->input->post('nama_login'),
            'id_role'       => $target_role,
        ]);

        $this->session->set_flashdata('pesan', '<script>swal("Sukses!","Ubah Data berhasil","success")</script>');
        redirect('admin/pengguna/pengguna');
    }

    function ubah_password()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('admin/pengguna/pengguna');
            return;
        }
        $kode_pengguna = $this->input->post('kode_pengguna');

        $this->form_validation->set_rules('sandi_pengguna', 'Sandi Pengguna', 'trim|required|min_length[8]|max_length[20]|callback_valid_password_complexity|matches[ulangi_sandi_pengguna]');
        $this->form_validation->set_rules('ulangi_sandi_pengguna', 'Ulangi Sandi Pengguna', 'trim|required');

        if ($this->form_validation->run() == false) {
            return $this->load->view('admin/template/V_main', [
                'content'       => 'admin/pengguna/V_ubah_pengguna',
                'judul'         => 'Pengguna',
                'sub_judul'     => 'Tambah Data',
                'active_2_1'    => 'active',
                'active_2_2'    => 'active',
                'data_pengguna' => $this->userservice->getUserById($kode_pengguna),
                'title_h1'      => '<li>Pengguna</li>',
                'title_h2'      => '<li>Tambah Data</li>',
            ]);
        }

        $this->userservice->updatePassword($kode_pengguna, $this->input->post('sandi_pengguna', FALSE));

        $this->session->set_flashdata('pesan', '<script>swal("Sukses!","Ubah sandi berhasil","success")</script>');
        redirect('admin/pengguna/pengguna');
    }
}
