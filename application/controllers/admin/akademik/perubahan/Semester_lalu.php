<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Semester_lalu extends Admin_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/Nama_jurusan_model',
            'jurusan/program_studi/Ketua_jurusan_model',
            'jurusan/program_studi/Ketua_jurusan_model',
            'jurusan/program_studi/Jenjang_model',
            'jurusan/program_studi/Kode_jurusan_model',
            'jurusan/kurikulum/m_data_kurikulum',
            'keuangan/Status_perkuliahan_model',
            'akademik/Mahasiswa_model',
            'akademik/Krs_model',
            'akademik/Krs_detail_model',
        ));
        $this->load->service('NilaiService');
        $this->load->service('AkademikCalculatorService');

    }

    public function index() {
        $data['judul'] = "Akademik";
        $data['sub_judul'] = "KRS & Nilai Semester Lalu";
        $data['judul_sub_judul'] = "Perubahan";
        $data['content'] = "admin/akademik/perubahan/semester_lalu/V_index.php";

        $this->load->view('admin/template/V_main', $data);
    }

    public function perubahan($nim) {
        // get param

        $tahun_akademik = $this->m_tahun_akademik->get_aktif() - 1;
        $kode_krs = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
        if ($kode_krs):
            //Generate
            $cek = $this->nilaiservice->get_krs_by_nim_ta($nim, $tahun_akademik);

            $data_penilaian = data_penilaian($nim, $cek ? $cek->semester : null);

            $program_studi = get_kode_prodi($nim);

            $data_krs = $this->Krs_model->khs($kode_krs);

            if (is_array($data_krs) && count($data_krs) > 0):
            $khs['sksn'] = 0;
            $khs['total_sks'] = 0;
            $khs['total_bobot'] = 0;
            $i = 0;
            foreach ($data_krs as $row) {
                $khs['nim'] = $row->nim;
                $khs['kode_krs'] = $row->kode_krs;
                $khs['nama_mahasiswa'] = $row->nama_mahasiswa;
                $khs['tahun_akademik'] = $this->m_tahun_akademik->get_byid($row->kode_tahun_akademik);
                $khs['semester'] = $row->semester;
                $khs['kurikulum'] = nama_kurikulum_nama($nim);
                $khs['data_nilai'][$i]['kode_krs_detail'] = $row->kode_krs_detail;
                $khs['data_nilai'][$i]['kode_matakuliah'] = $row->kode_matakuliah;
                $khs['data_nilai'][$i]['nama_matakuliah'] = $row->nama_matakuliah;
                $khs['data_nilai'][$i]['nilai_harian'] = $row->nilai_harian;
                $khs['data_nilai'][$i]['nilai_uts'] = $row->nilai_uts;
                $khs['data_nilai'][$i]['nilai_uas'] = $row->nilai_uas;
                $khs['data_nilai'][$i]['sks'] = $row->sks_teori + $row->sks_praktek + $row->sks_praktikum;
                $khs['data_nilai'][$i]['tb'] = $row->tidak_berhak;

                $nilai_akhir = $row->nilai_akhir * 1;
                $khs['data_nilai'][$i]['nilai_akhir'] = $nilai_akhir;
                $calc = $this->akademikcalculatorservice->hitungSksn($nilai_akhir, $khs['data_nilai'][$i]['sks'], (array) $data_penilaian, '-', true);
                $khs['data_nilai'][$i]['grade'] = $calc['grade'];
                $khs['data_nilai'][$i]['sksn'] = $calc['sksn'];
                $khs['total_sks'] += $khs['data_nilai'][$i]['sks'];
                $khs['sksn'] = $khs['sksn'] + $khs['data_nilai'][$i]['sksn'];
                $khs['prodi'] = $program_studi;
                $khs['kaprodi'] = $this->Ketua_jurusan_model->get_kaprodi($program_studi ? $program_studi->kode_program_studi : null);

                $i++;
            }

            $data['data'] = $khs;
            $data['matakuliah'] = $this->m_data_kurikulum->get_matakuliah_bynim($nim);
            endif;
        endif;
        $data['judul'] = "Krs dan NIlai";
        $data['sub_judul'] = "Semester Lalu";
        $data['content'] = "admin/akademik/perubahan/semester_lalu/V_krs_nilai";

        $this->load->view('admin/template/V_main', $data);

    }

    public function ubah_krs_nilai() {
        $input = filter_input_array(INPUT_POST);

        if (isset($input['action']) && $input['action'] === 'edit') {
            $kode_krs_detail = isset($input['kode_krs_detail']) ? $input['kode_krs_detail'] : '';
            $nilai_harian = isset($input['nilai_harian']) ? $input['nilai_harian'] : null;
            $nilai_uts = isset($input['nilai_uts']) ? $input['nilai_uts'] : null;
            $nilai_uas = isset($input['nilai_uas']) ? $input['nilai_uas'] : null;
            $nilai_akhir = isset($input['nilai_akhir']) ? $input['nilai_akhir'] : null;
            $tidak_berhak = isset($input['tidak_berhak']) ? $input['tidak_berhak'] : 'N';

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

    public function simpan() {
        $kode_krs = $this->input->post('kode_krs');

        $id_matakuliah = $this->input->post('id_matakuliah');
        $nilai_harian = $this->input->post('nilai_harian');
        $nilai_uts = $this->input->post('nilai_uts');
        $nilai_uas = $this->input->post('nilai_uas');
        $nilai_akhir = $this->input->post('nilai_akhir');
        $tidak_berhak = $this->input->post('tidak_berhak');
        $nim = $this->input->post('nim');
        if (empty($nilai_harian))
        {
            $nilai_harian = null;
        }
        if (empty($nilai_uts))
        {
            $nilai_uts=null;
        }
        if (empty($nilai_uas))
        {
            $nilai_uas = null;
        }
        if (empty($nilai_akhir))
        {
            $nilai_akhir=null;
        }
        $data_krs = array(
            'kode_krs' => $kode_krs,
            'id_matakuliah' => $id_matakuliah,
        );
        $id = $this->Krs_detail_model->simpan_krs($data_krs);

        if ($id !== null) {
            $data_khs = array(
                'nilai_harian' => $nilai_harian,
                'nilai_uts' => $nilai_uts,
                'nilai_uas' => $nilai_uas,
                'nilai_akhir' => $nilai_akhir,
                'tidak_berhak' => $tidak_berhak,
                'kode_krs_detail' => $id,
            );
            if ($this->Krs_detail_model->simpan_khs($data_khs)) {
                $this->session->set_flashdata('info', '<script>swal("Success", "Data berhasil disimpan", "success");</script>');

                redirect('admin/akademik/perubahan/semester_lalu/perubahan/' . $nim);
            }
        } else {
            $this->session->set_flashdata('info', '<script>swal("Gagal", "Data gagal disimpan", "error");</script>');

            redirect('admin/akademik/perubahan/semester_lalu/perubahan/' . $nim);
        }
    }

    public function autocomplete() {
        $keyword = $this->input->post('keyword');
        $result = $this->Krs_model->autocomplete($keyword);
        if (!empty($result)) {

            echo '<ul id="nim-list" class="list-group">';
            foreach ($result as $nim) {

                echo '<li onClick="selectNim(' . e(json_encode($nim->nim)) . ')" class="list-group-item">' . e($nim->nim) . '</li>';
            }
            echo '</ul>';
        } else {
            echo "Data tidak ditemukan";
        }
    }

    public function autocomplate() {
        $this->autocomplete();
    }

}
