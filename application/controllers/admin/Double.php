<?php

class Double extends Admin_Controller
{
    public function __construct() {
        parent::__construct();
        $this->load->service('DoubleService');
    }

    public function index($ta = null)
    {
        $kta = ($ta == null ? 22: $ta);
        $data['data'] = $this->doubleservice->getDoubleKrs($kta);
        return $this->load->view('admin/double/double', $data);
    }

    public function detail($nim, $semester)
    {
        $data['data'] = $this->doubleservice->getKrsDetailByNimSemester($nim, $semester);

        $data['krs'] =  $this->doubleservice->getKrsByNim($nim);

        return $this->load->view('admin/double/double_detail', $data);
    }

    function update_nilai($kode_khs_detail)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        $input_name = $this->input->post('input_name');
        $nilai = $this->input->post('nilai');
        $fields = array(
            'nilai_harian' => 'nilai_harian',
            'nilai_uts' => 'nilai_uts',
            'nilai_uas' => 'nilai_uas',
        );

        $field = isset($fields[$input_name]) ? $fields[$input_name] : 'nilai_akhir';
        $ubah = $this->doubleservice->updateKhsDetail($kode_khs_detail, $field, empty($nilai) ? null : $nilai);

        if ($ubah)
        {
            echo 'true';
        }else{
            echo 'false';
        }
    }

    public function hapus_krs($kode_krs)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(safe_referer(site_url('admin/double')));
        }
        $this->doubleservice->deleteKrs($kode_krs);
        return redirect(safe_referer(site_url('admin/double')));
    }
}