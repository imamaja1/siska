<?php

class Bimbingan_kkp extends Dosen_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->service('DosenService');
    }

    public function index()
    {
        $kode_dosen = $this->session->userdata('kode_dosen');
        $bimbingan = $this->dosenservice->getBimbinganKkp($kode_dosen);

        $data['content'] = 'dosen/bimbingan_kkp/V_index';
        $data['judul'] = 'Bimbingan KKP';
        $data['a_kkp'] = 'active';
        $data['data'] = $bimbingan;

        $this->load->view('dosen/template/V_main',$data);
    }

    private function _authorize_bimbingan($id_pembimbing_kkp)
    {
        if (!$this->dosenservice->hasBimbinganKkpAccess($this->session->userdata('kode_dosen'), $id_pembimbing_kkp)) {
            show_error('Anda tidak memiliki akses ke data bimbingan KKP ini.', 403, 'Akses Ditolak');
            exit;
        }
    }

    public function get_content($id)
    {
        $this->_authorize_bimbingan($id);
        $cek = $this->dosenservice->getNilaiKkp($id);
        if (!empty($cek))
        {
            $this->load->view('dosen/bimbingan_kkp/V_form_update_nilai',array('id'=>$id, 'data' => $cek));
        }else{
            $this->load->view('dosen/bimbingan_kkp/V_form_add_nilai',array('id'=>$id));
        }
    }

    public function add_nilai()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(site_url('dosen/bimbingan_kkp'));
            return;
        }
        $id_pembimbing_kkp = $this->input->post('id_pembimbing_kkp');
        $this->_authorize_bimbingan($id_pembimbing_kkp);

        $bab1 = (float) $this->input->post('bab_1');
        $bab2 = (float) $this->input->post('bab_2');
        $bab3 = (float) $this->input->post('bab_3');
        $bab4 = (float) $this->input->post('bab_4');
        $bab5 = (float) $this->input->post('bab_5');
        $laporan = ($bab1 * 0.15) + ($bab2 * 0.15) + ($bab3 * 0.25) + ($bab4 * 0.3) + ($bab5 * 0.15);
        $kinerja = (float) $this->input->post('kinerja');
        $data = array(
            'id_pembimbing_kkp' => $id_pembimbing_kkp,
            'bab_1'             => $bab1,
            'bab_2'             => $bab2,
            'bab_3'             => $bab3,
            'bab_4'             => $bab4,
            'bab_5'             => $bab5,
            'kinerja'           => $kinerja,
            'laporan'           => $laporan,
            'nilai_akhir'       => ($laporan * 0.4) + ($kinerja * 0.6),
        );

        $simpan = $this->dosenservice->insertNilaiKkp($data);
        if ($simpan)
        {
            $this->session->set_flashdata('info',
                '<script>swal("Berhasil", "Data berhasil disimpan","success");</script>');
        }else{
            $this->session->set_flashdata('info',
                '<script>swal("Gagal", "Data gagal disimpan","error");</script>');
        }
        redirect(site_url('dosen/bimbingan_kkp'));

    }

    public function update_nilai($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(site_url('dosen/bimbingan_kkp'));
            return;
        }
        $this->_authorize_bimbingan($id);

        $bab1 = (float) $this->input->post('bab_1');
        $bab2 = (float) $this->input->post('bab_2');
        $bab3 = (float) $this->input->post('bab_3');
        $bab4 = (float) $this->input->post('bab_4');
        $bab5 = (float) $this->input->post('bab_5');
        $laporan = ($bab1 * 0.15) + ($bab2 * 0.15) + ($bab3 * 0.25) + ($bab4 * 0.3) + ($bab5 * 0.15);
        $kinerja = (float) $this->input->post('kinerja');
        $data = array(
            'bab_1'       => $bab1,
            'bab_2'       => $bab2,
            'bab_3'       => $bab3,
            'bab_4'       => $bab4,
            'bab_5'       => $bab5,
            'kinerja'     => $kinerja,
            'laporan'     => $laporan,
            'nilai_akhir' => ($laporan * 0.4) + ($kinerja * 0.6),
        );

        $update = $this->dosenservice->updateNilaiKkp($id, $data);
        if ($update)
        {
            $this->session->set_flashdata('info',
                '<script>swal("Berhasil", "Data berhasil diupdate","success");</script>');
        }else{
            $this->session->set_flashdata('info',
                '<script>swal("Gagal", "Data gagal diupdate","error");</script>');
        }
        redirect(site_url('dosen/bimbingan_kkp'));

    }

}