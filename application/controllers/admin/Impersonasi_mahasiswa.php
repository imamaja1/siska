<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Impersonasi_mahasiswa extends Admin_Controller
{
    protected $limit = 20;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
            'akademik/Mahasiswa_model',
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/nama_jurusan_model',
        ));
    }

    public function index()
    {
        $keyword = trim($this->input->get('q'));
        $prodi_filter = $this->input->get('prodi');
        $angkatan_filter = $this->input->get('angkatan');
        $offset = (int) $this->input->get('hal') ?: 0;

        $data['list_prodi'] = $this->nama_jurusan_model->get();
        $data['list_angkatan'] = $this->Mahasiswa_model->getListAngkatan();
        $data['prodi_filter'] = $prodi_filter;
        $data['angkatan_filter'] = $angkatan_filter;

        $total = $this->Mahasiswa_model->countFiltered($prodi_filter, $angkatan_filter, $keyword);

        if ($total > $this->limit) {
            $this->load->library('pagination');
            $this->pagination->initialize([
                'base_url'             => site_url('admin/impersonasi_mahasiswa/index'),
                'total_rows'           => $total,
                'per_page'             => $this->limit,
                'page_query_string'    => TRUE,
                'query_string_segment' => 'hal',
                'full_tag_open'        => '<div class="btn-group">',
                'full_tag_close'       => '</div>',
                'cur_tag_open'         => '<a href="#!" class="btn btn-xs btn-flat btn-default disabled">',
                'cur_tag_close'        => '</a>',
                'attributes'           => ['class' => 'btn btn-flat btn-xs btn-default'],
            ]);
        }
        $data['pagination'] = ($total > $this->limit) ? $this->pagination->create_links() : '';
        $data['mahasiswa'] = $this->Mahasiswa_model->getFilteredPaginated($prodi_filter, $angkatan_filter, $keyword, $this->limit, $offset);

        $this->load->view('admin/template/V_main', [
            'content'   => 'admin/impersonasi/V_mahasiswa',
            'judul'     => 'Impersonasi',
            'sub_judul' => 'Mahasiswa',
            'title_h1'  => '<li>Impersonasi</li>',
            'title_h2'  => '<li>Mahasiswa</li>',
        ] + $data);
    }

    public function menyamar($nim)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('admin/impersonasi_mahasiswa');
            return;
        }
        if ($this->session->userdata('is_impersonating')) {
            redirect('admin/impersonasi_mahasiswa');
            return;
        }
        $mahasiswa = $this->Mahasiswa_model->get_mahasiswa_by_nim($nim);
        if (!$mahasiswa) {
            show_404();
        }

        $kode_program_studi = $mahasiswa->program_studi_kode;
        $kode_nama_kurikulum = kode_nama_kurikulum($nim);

        $this->session->set_userdata('is_impersonating', true);
        $this->session->set_userdata('original_admin', [
            'nama_pengguna' => $this->session->userdata('nama_pengguna'),
            'nama_login'    => $this->session->userdata('nama_login'),
            'kode_pengguna' => $this->session->userdata('kode_pengguna'),
            'id_role'       => $this->session->userdata('id_role'),
            'id'            => $this->session->userdata('id'),
            'sekarang'      => $this->session->userdata('sekarang'),
        ]);

        $this->session->unset_userdata([
            'nama_pengguna', 'nama_login', 'kode_pengguna', 'id_role', 'id', 'sekarang',
            'kode_dosen', 'nama_dosen', 'alamat_email',
        ]);

        $this->session->set_userdata([
            'nim'                 => $mahasiswa->nim,
            'nama_mahasiswa'      => $mahasiswa->nama_mahasiswa,
            'kode_program_studi'  => $kode_program_studi,
            'kode_nama_kurikulum' => $kode_nama_kurikulum,
            'status'              => 'login_mahasiswa',
            'foto'                => $mahasiswa->foto,
            'jenis_kelamin'       => $mahasiswa->jenis_kelamin,
        ]);
        $this->session->sess_regenerate(TRUE);

        redirect('mahasiswa/home');
    }
}
