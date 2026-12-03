<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Krs_mahasiswa extends Admin_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'akademik/Krs_model',
            'jurusan/m_tahun_akademik',
        ));
        $this->load->service('NilaiService');

    }

    public function index() {
        $data['judul'] = "Akademik";
        $data['sub_judul'] = "KRS Mahasiswa";
        $data['judul_sub_judul'] = "Perubahan";
        $data['content'] = "admin/akademik/perubahan/krs_mahasiswa/V_index";

        $this->load->view('admin/template/V_main', $data);
    }

    public function autocomplete() {
        $keyword = $this->input->post('keyword');
        $result = $this->Krs_model->autocomplete($keyword);
        if ($keyword != '') {
            if (!empty($result)) {
                echo '<ul id="nim-list" class="list-group">';
                foreach ($result as $row) {
                    echo '<li onClick="selectNim(' . e(json_encode($row->nim)) . ')" class="list-group-item">' . e($row->nim) . '</li>';
                }
                echo '</ul>';
            } else {
                echo "Data tidak ditemukan";
            }
        }
    }

    public function autocomplate() {
        $this->autocomplete();
    }

    public function tampil($nim) {
        $mahasiswa = $this->nilaiservice->getMahasiswaWithProdiByNim($nim);

        if (!$mahasiswa) {
            $this->session->set_flashdata('info', '<script>swal("Gagal", "Mahasiswa tidak ditemukan", "error");</script>');
            redirect('admin/akademik/perubahan/krs_mahasiswa');
        }

        $data['judul'] = "Akademik";
        $data['sub_judul'] = "KRS Mahasiswa";
        $data['judul_sub_judul'] = "Perubahan";
        $data['content'] = "admin/akademik/perubahan/krs_mahasiswa/V_krs_mahasiswa";
        $data['mahasiswa'] = $mahasiswa;

        $data_krs = $this->Krs_model->get_all_krs_detail_by_nim($nim);
        foreach ($data_krs as $row) {
            $grade = $this->nilaiservice->get_grade($nim, $row->semester, $row->nilai_akhir);
            $row->grade = $grade['grade'];
        }
        $data['data'] = $data_krs;

        $this->load->view('admin/template/V_main', $data);
    }

    public function ubah_krs_nilai() {
        $input = filter_input_array(INPUT_POST);

        if (isset($input['action']) && $input['action'] === 'edit') {
            $kode_krs_detail = isset($input['kode_krs_detail']) ? $input['kode_krs_detail'] : '';
            $nilai_harian = isset($input['edit_nilai_harian']) ? $input['edit_nilai_harian'] : null;
            $nilai_uts = isset($input['edit_nilai_uts']) ? $input['edit_nilai_uts'] : null;
            $nilai_uas = isset($input['edit_nilai_uas']) ? $input['edit_nilai_uas'] : null;
            $nilai_akhir = isset($input['edit_nilai_akhir']) ? $input['edit_nilai_akhir'] : null;
            $tidak_berhak = isset($input['tidak_berhak']) ? $input['tidak_berhak'] : null;
            if ($tidak_berhak === null) {
                $tidak_berhak = $this->nilaiservice->getTidakBerhakByKrsDetail($kode_krs_detail);
            }

            $this->nilaiservice->edit_khs_detail_full($kode_krs_detail, $nilai_harian, $nilai_uts, $nilai_uas, $nilai_akhir, $tidak_berhak);

            $grade = '';
            if ($nilai_akhir !== null && $nilai_akhir !== '') {
                $mhs = $this->nilaiservice->getNimSemesterByKrsDetail($kode_krs_detail);
                if ($mhs) {
                    $grade_data = $this->nilaiservice->get_grade($mhs->nim, $mhs->semester, $nilai_akhir);
                    $grade = $grade_data['grade'];
                }
            }

            echo json_encode(array('status' => true, 'action' => 'edit', 'grade' => $grade));
        } else if (isset($input['action']) && $input['action'] === 'delete') {
            $this->nilaiservice->delete_krs_detail_cascade(isset($input['kode_krs_detail']) ? $input['kode_krs_detail'] : '');
            echo json_encode(array('status' => true, 'action' => 'delete'));
        } else {
            echo json_encode(array('status' => false));
        }
    }
}
