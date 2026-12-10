<?php

class Validasinilai extends Dekan_Controller {
    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'jurusan/konsultasi_perwalian_model',
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/Nama_jurusan_model',
            'jurusan/universitas/Fakultas_model',
            'laporan/laporan_model',
            'akademik/Nilai_model'
        ));
        $this->load->service('DekanService');

        $this->load->library('pagination');
    }

    private function _authorize_kelas($kelas_id, $is_json = false) {
        if ($this->dekanservice->canAccessKelas($this->session->userdata('kode_dosen'), $kelas_id, 'kelas')) {
            return true;
        }
        if ($is_json) {
            $this->output->set_status_header(403);
            echo json_encode(array('status' => false, 'msg' => 'Akses ditolak untuk kelas ini.'));
            return false;
        }
        show_error('Anda tidak memiliki wewenang untuk mengakses kelas ini.', 403);
        return false;
    }

    public function index() {
        $id_dekan = $this->session->userdata('kode_dosen');

        $prodi = $this->Fakultas_model->getProdiFromDekan($id_dekan);
        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();
        $kelas = empty($kode_prodi) ? array() : $this->dekanservice->get_kelas_validasi($kode_prodi, $kode_tahun_akademik);

        $data['content'] = 'dosen/dekan/V_penilaian';
        $data['judul'] = 'Validas Nilai';
        $data['kelas'] = $kelas;

        $this->load->view('dosen/template/V_main', $data);
    }

    public function kelas_uts() {
        $id_dekan = $this->session->userdata('kode_dosen');
        $prodi = $this->Fakultas_model->getProdiFromDekan($id_dekan);
        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();
        $kelas = empty($kode_prodi) ? array() : $this->dekanservice->get_kelas_uts_dekan($kode_prodi, $kode_tahun_akademik);
        $data['kelas'] = $kelas;

        $pesan_dosen = array();
        foreach ($kelas as $key => $value) {
            $tmp_dosen = $this->dekanservice->get_catatan_revisi_dekan_count($value->kelas_id);
            $pesan_dosen[$value->kelas_id] = count($tmp_dosen);
        }
        $data['pesan_dosen'] = $pesan_dosen;
        $this->load->view('dosen/dekan/V_kelas_uts', $data);
    }

    public function kelas_uas() {
        $id_dekan = $this->session->userdata('kode_dosen');
        $prodi = $this->Fakultas_model->getProdiFromDekan($id_dekan);
        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();
        $kelas = empty($kode_prodi) ? array() : $this->dekanservice->get_kelas_uas_dekan($kode_prodi, $kode_tahun_akademik);

        $data['kelas'] = $kelas;

        $this->load->view('dosen/dekan/V_kelas_uas', $data);
    }

    public function data_mahasiswa_uts($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $kelas_mahasiswa = $this->dekanservice->get_mahasiswa_uts_dekan($kelas_id);
        $data_kelas = $this->dekanservice->get_data_kelas_dekan($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/dekan/V_nilai_uts', $data);
    }

    public function data_mahasiswa_uas($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $kelas_mahasiswa = $this->dekanservice->get_mahasiswa_uas_dekan($kelas_id);
        $data_kelas = $this->dekanservice->get_data_kelas_dekan($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/dekan/V_nilai_uas', $data);
    }

    public function lihat_data_mahasiswa_uts($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $kelas_mahasiswa = $this->dekanservice->get_mahasiswa_uts_dekan($kelas_id);
        $data_kelas = $this->dekanservice->get_data_kelas_dekan($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/dekan/V_lihat_nilai_uts', $data);
    }

    public function lihat_data_mahasiswa_uas($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $kelas_mahasiswa = $this->dekanservice->get_mahasiswa_uas_dekan($kelas_id);
        $data_kelas = $this->dekanservice->get_data_kelas_dekan($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/dekan/V_lihat_nilai_uas', $data);
    }

    public function revisi_uas($kelas_id = null) {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        $note = htmlspecialchars((string) $this->input->post('catatan_prodi'));
        if ($kelas_id === null) {
            $kelas_id = htmlspecialchars((string) $this->input->post('kelas_id'));
        }
        if (!$this->_authorize_kelas($kelas_id)) return;

        $this->dekanservice->update_kelas(array('kelas_id' => $kelas_id), array('catatan_dekan' => $note, 'status_nilai' => 'R', 'validasi_dekan' => 'R', 'validasi_nilai' => 'R'));
        $this->dekanservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian' => 'R', 'validasi_dekan' => 'R', 'validasi_prodi' => 'R']);

        $query_dosen_kelas = $this->dekanservice->get_query_dosen_kelas_dekan($kelas_id);
        $query_prodi = $this->dekanservice->get_query_prodi_dekan($kelas_id);
        $query_fakultas = $this->dekanservice->get_query_fakultas_dekan($kelas_id);

        if ($query_dosen_kelas && $query_fakultas) {
            $message_text = "*SIAKAD UBG* - Catatan " . $query_fakultas['nama_dosen'] . " selaku Dekan " . $query_fakultas['nama_fakultas'] . " untuk nilai akhir matakuliah " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", yaitu: " . $note . ", Kode Kelas *[". $query_dosen_kelas['kelas_id'] ."]*";
            if (!empty($query_dosen_kelas['chatid'])) {
                kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text);
            }
            if ($query_prodi && !empty($query_prodi['chatid'])) {
                kirim_ke_telegram($query_prodi['chatid'], $message_text);
            }
        }

        $massage1 = array('kelas_id' => $kelas_id,
                            'pesan_dekan' => $note,
                            'param_dekan' => 1,
                            'kode_dosen' => 1,
                            'kode_dekan' => 1,
                            'tgl_dekan' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));

        $this->dekanservice->insert_catatan_revisi_uas($massage1);
        return redirect(safe_referer(site_url('dosen')));
    }

    public function revisi_uts($kelas_id = null) {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        $note = htmlspecialchars((string) $this->input->post('catatan_prodi'));
        if ($kelas_id === null) {
            $kelas_id = htmlspecialchars((string) $this->input->post('kelas_id'));
        }
        if (!$this->_authorize_kelas($kelas_id)) return;

        $this->dekanservice->update_kelas(array('kelas_id' => $kelas_id), array('catatan_dekan' => $note, 'status_nilai_uts' => 'R', 'validasi_dekan_uts' => 'R', 'validasi_nilai_uts' => 'R'));
        $this->dekanservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian_uts' => 'R', 'validasi_dekan_uts' => 'R', 'validasi_prodi_uts' => 'R']);

        $query_dosen_kelas = $this->dekanservice->get_query_dosen_kelas_dekan($kelas_id);
        $query_prodi = $this->dekanservice->get_query_prodi_dekan($kelas_id);
        $query_fakultas = $this->dekanservice->get_query_fakultas_dekan($kelas_id);

        if ($query_dosen_kelas && $query_fakultas) {
            $message_text = "*SIAKAD UBG* - Catatan " . $query_fakultas['nama_dosen'] . " selaku Dekan " . $query_fakultas['nama_fakultas'] . " untuk nilai akhir matakuliah " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", yaitu: " . $note . ", Kode Kelas *[". $query_dosen_kelas['kelas_id'] ."]*";
            if (!empty($query_dosen_kelas['chatid'])) {
                kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text);
            }
            if ($query_prodi && !empty($query_prodi['chatid'])) {
                kirim_ke_telegram($query_prodi['chatid'], $message_text);
            }
        }

        $massage1 = array('kelas_id' => $kelas_id,
                            'pesan_dekan' => $note,
                            'param_dekan' => 1,
                            'kode_dosen' => 1,
                            'kode_dekan' => 1,
                            'tgl_dekan' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));

        $this->dekanservice->insert_catatan_revisi($massage1);
        return redirect(safe_referer(site_url('dosen')));
    }

    public function validasi_uts($kelas_id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false));
            return;
        }
        if (!$this->_authorize_kelas($kelas_id, true)) return;
        $nilai = $this->dekanservice->get_dummy_nilai_kelas($kelas_id);
        $this->dekanservice->update_kelas(array('kelas_id' => $kelas_id), array('validasi_dekan_uts' => 'T'));
        $this->dekanservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian_uts' => 'T', 'validasi_prodi_uts' => 'T', 'validasi_dekan_uts' => 'T']);

        foreach ($nilai as $row) {
            $data_nilai = array(
                'nilai_harian' => $row->dummy_harian,
                'nilai_uts' => $row->dummy_uts,
                'nilai_uas' => $row->dummy_uas,
                'nilai_akhir' => $row->dummy_na,
            );
            $ubah = $this->Nilai_model->validasi_dekan($row->dummy_id, $data_nilai);
            if ($ubah) {
                $res['st'][] = true;
            } else {
                $res['st'][] = false;
            }
        }

        $query_dosen_kelas = $this->dekanservice->get_query_dosen_kelas_dekan($kelas_id);
        $query_fakultas = $this->dekanservice->get_query_fakultas_dekan($kelas_id);

        $message_text = '';
        if ($query_dosen_kelas && $query_fakultas) {
            $message_text = "*SIAKAD UBG* - Nilai akhir matakuliah " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", sudah disetujui oleh " . $query_fakultas['nama_dosen'] . " selaku Dekan " . $query_fakultas['nama_fakultas'] . ", nilai per matakuliah dapat dicetak pada menu penilaian untuk keperluan BKD/Lainnya, Kode Kelas *[". $query_dosen_kelas['kelas_id'] ."]*";
            if (!empty($query_dosen_kelas['chatid'])) {
                kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text);
            }
        }

        $massage1 = array('kelas_id' => $kelas_id,
                            'pesan_dekan' => $message_text,
                            'param_dekan' => 1,
                            'kode_dosen' => 1,
                            'kode_dekan' => 1,
                            'tgl_dekan' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));

        $resss = $this->dekanservice->insert_catatan_revisi($massage1);
        echo json_encode(array('status' => (bool) $resss));
    }

    public function validasi_uas($kelas_id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false));
            return;
        }
        if (!$this->_authorize_kelas($kelas_id, true)) return;
        $nilai = $this->dekanservice->get_dummy_nilai_kelas($kelas_id);
        foreach ($nilai as $row) {
            $data_nilai = array(
                'nilai_harian' => $row->dummy_harian,
                'nilai_uts' => $row->dummy_uts,
                'nilai_uas' => $row->dummy_uas,
                'nilai_akhir' => $row->dummy_na,
            );
            $ubah = $this->Nilai_model->validasi_dekan($row->dummy_id, $data_nilai);
            if ($ubah) {
                $res['st'][] = true;
            } else {
                $res['st'][] = false;
            }
        }
        $this->dekanservice->update_kelas(array('kelas_id' => $kelas_id), array('validasi_dekan' => 'T'));
        $this->dekanservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian' => 'T', 'validasi_prodi' => 'T', 'validasi_dekan' => 'T']);

        $query_dosen_kelas = $this->dekanservice->get_query_dosen_kelas_dekan($kelas_id);
        $query_fakultas = $this->dekanservice->get_query_fakultas_dekan($kelas_id);

        $message_text = '';
        if ($query_dosen_kelas && $query_fakultas) {
            $message_text = "*SIAKAD UBG* - Nilai akhir matakuliah " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", sudah disetujui oleh " . $query_fakultas['nama_dosen'] . " selaku Dekan " . $query_fakultas['nama_fakultas'] . ", nilai per matakuliah dapat dicetak pada menu penilaian untuk keperluan BKD/Lainnya, Kode Kelas *[". $query_dosen_kelas['kelas_id'] ."]*";
            if (!empty($query_dosen_kelas['chatid'])) {
                kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text);
            }
        }

        $massage1 = array('kelas_id' => $kelas_id,
                            'pesan_dekan' => $message_text,
                            'param_dekan' => 1,
                            'kode_dosen' => 1,
                            'kode_dekan' => 1,
                            'tgl_dekan' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));

        $resss = $this->dekanservice->insert_catatan_revisi_uas($massage1);
        echo json_encode(array('status' => (bool) $resss));
    }

   public function validasi_nilai_uas() {
        $dekan = $this->dekanservice->get_dekan_prodi($this->session->userdata('kode_dosen'));

        $kode_prodi = array_column($dekan, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();

        $kelas = empty($kode_prodi) ? array() : $this->dekanservice->get_kelas_validasi($kode_prodi, $kode_tahun_akademik);

        $data['content'] = 'dosen/dekan/V_penilaian_uas';
        $data['judul'] = 'Validas Nilai UAS';
        $data['kelas'] = $kelas;

        $data['a_validasi_nilai_dekan'] = 'active';
        $data['a_validasi_nilai_uas_dekan'] = 'active';


        $this->load->view('dosen/template/V_main', $data);
    }
    public function validasi_nilai_uts($ta = null) {
        $dekan = $this->dekanservice->get_dekan_prodi($this->session->userdata('kode_dosen'));

        $kode_prodi = array_column($dekan, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();

        $kelas = empty($kode_prodi) ? array() : $this->dekanservice->get_kelas_validasi_simple($kode_prodi, $kode_tahun_akademik);

        $data['content'] = 'dosen/dekan/V_penilaian_uts';
        $data['judul'] = 'Validas Nilai UTS';
        $data['kelas'] = $kelas;

        $data['a_validasi_nilai_dekan'] = 'active';
        $data['a_validasi_nilai_uts_dekan'] = 'active';

        $this->load->view('dosen/template/V_main', $data);
    }

    public function validasi_nilai_revisi($ta = null) {
        if ($this->input->post('kode_nilai_akademik')) {
            $kode_tahun_akademik = $this->input->post('kode_nilai_akademik');
        } else {
            $kode_tahun_akademik = ta_kode();
        }
        $dekan = $this->dekanservice->get_dekan_prodi($this->session->userdata('kode_dosen'));

        $kode_prodi = array_column($dekan, 'kode_program_studi');

        $kelas = empty($kode_prodi) ? array() : $this->dekanservice->get_kelas_revisi_dekan($kode_prodi, $kode_tahun_akademik);

        foreach ($kelas as $key => $value) {
            $num = $this->dekanservice->get_dummy_update_kelas_status($value->kelas_id, '1');

            $tmp = $this->dekanservice->get_dummy_update_kelas_row($value->kelas_id, $num, 0);

            $nama_dosen = $this->dekanservice->get_nama_dosen_kelas($value->kelas_id);

            $kelas[$key]->data_kelas = $tmp;
            $kelas[$key]->dosen_pengampu = $nama_dosen;
        }
        $data['content'] = 'dosen/dekan/V_index_revisi';
        $data['judul'] = 'Validas Nilai Mahasiswa';
        $data['kelas'] = $kelas;
        $data['select'] = $kode_tahun_akademik;
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();
        $data['a_validasi_nilai_dekan'] = 'active';
        $data['a_validasi_nilai_uts_dekan'] = 'active';

        $this->load->view('dosen/template/V_main', $data);
    }

    public function choose_nilai_revisi() {
        if ($this->input->post('kode_nilai_akademik')) {
            $kode_tahun_akademik = $this->input->post('kode_nilai_akademik');
        } else {
            $kode_tahun_akademik = ta_kode();
        }

        $dekan = $this->dekanservice->get_dekan_prodi($this->session->userdata('kode_dosen'));

        $kode_prodi = array_column($dekan, 'kode_program_studi');

        $kelas = empty($kode_prodi) ? array() : $this->dekanservice->get_kelas_revisi_dekan_choose($kode_prodi, $kode_tahun_akademik);
        $new_kelas = [];

        foreach ($kelas as $key => $value) {
            $num = $this->dekanservice->get_dummy_update_kelas_status($value->kelas_id, '1');
            $num2 = $this->dekanservice->get_dummy_update_kelas_status($value->kelas_id, '2');

            $tmp = $this->dekanservice->get_dummy_update_kelas_row($value->kelas_id, $num, $num2);

            $nama_dosen = $this->dekanservice->get_nama_dosen_kelas($value->kelas_id);

            if(count($nama_dosen) > 0){
                $new_kelas[$key] = $kelas[$key];
                $new_kelas[$key]->data_kelas = $tmp;
                $new_kelas[$key]->order = ($tmp && !empty($tmp->status)) ? (int) $tmp->status : 5;
                $new_kelas[$key]->dosen_pengampu = $nama_dosen;
            }
        }
        $orderedObjects = $this->customSort($new_kelas);
        $data['kelas'] = $orderedObjects;
        $data['pesan_dekan'] = [];
        $this->load->view('dosen/dekan/V_choose_revisi', $data);
    }

    function customSort($array) {
        usort($array, function($a, $b) {
            $order = array(2, 3, 1, 4, 5);
            $indexA = array_search((int) $a->order, $order, true);
            $indexB = array_search((int) $b->order, $order, true);
            $indexA = ($indexA === false) ? 99 : $indexA;
            $indexB = ($indexB === false) ? 99 : $indexB;
            return $indexA - $indexB;
        });
        return $array;
    }

    public function show_nilai_revisi($id) {
        if (!$this->_authorize_kelas($id, true)) return;
        $data['data'] = $this->dekanservice->get_nilai_revisi_dekan($id);

        $data['data_kelas'] = $this->dekanservice->get_data_kelas_revisi_dekan($id);

        echo json_encode($data);
    }
    public function revisi_nilai_validasi(){
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        $kode_ta = $this->input->POST('kode_ta');
        if (!$this->_authorize_kelas($kelas)) return;

        $data['data'] = $this->dekanservice->get_revisi_nilai_validasi_dekan($kelas, $level, $kode_ta);

        $data['kelas'] = $this->dekanservice->get_revisi_nilai_kelas_dekan($kelas, $level);

        $data['nilai'] = true;
        $this->load->view('dosen/dekan/V_revisi_nilai_mahasiswa', $data);
    }
    public function revisi_nilai_divalidasi(){
        $kelas = $this->input->POST('kelas');
        $kode_ta = $this->input->POST('kode_ta');
        if (!$this->_authorize_kelas($kelas)) return;

        $data['kelas'] = $this->dekanservice->get_revisi_nilai_divalidasi_dekan($kelas);

        foreach ($data['kelas'] as $key => $value) {
            $data['kelas'][$key]->isi_nilai = $this->dekanservice->get_isi_nilai_divalidasi_dekan($kelas, $value->level, $kode_ta);
        }
        $this->load->view('dosen/kaprodi/validasi-nilai/V_revisi_nilai_mahasiswa_tervalidasi', $data);
    }
    public function revisi_nilai_validasi_mhs(){
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas)) return;

        $data['data'] = $this->dekanservice->get_mahasiswa_kelas_only_dekan($kelas);
        $data['nilai'] = false;
        $this->load->view('dosen/dekan/V_revisi_nilai_mahasiswa', $data);
    }
    public function revisi_nilai_selesai(){
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false, 'msg' => 'Method not allowed'));
            return;
        }
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas, true)) return;
        $this->dekanservice->update_dummy_update_kelas(array('id_kelas' => $kelas, 'level' => $level), array('status_dekan' => 'T','status' => '3'));
        $nilai = $this->dekanservice->get_dummy_update_nilai($kelas, $level);
        foreach ($nilai as $row) {
            $data_nilai = array(
                'nilai_harian' => $row->harian,
                'nilai_uts' => $row->uts,
                'nilai_uas' => $row->uas,
                'nilai_akhir' => $row->na,
            );
            $this->dekanservice->update_khs_detail($row->kode_khs_detail, $data_nilai);
        }
        echo json_encode(array('status'=> true));
    }
    public function revisi_nilai_revisi(){
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false, 'msg' => 'Method not allowed'));
            return;
        }
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        $pesan = $this->input->POST('pesan');
        if (!$this->_authorize_kelas($kelas, true)) return;
        if (trim((string) $pesan) === '') {
            echo json_encode(array('status' => false, 'msg' => 'Pesan revisi tidak boleh kosong'));
            return;
        }

        $this->dekanservice->update_dummy_update_kelas(array('id_kelas' => $kelas, 'level' => $level), array('status_prodi' => 'R','status_dosen' => 'R','status_dekan' => 'R','status' => '4'));

        $massage1 = array('kelas_id' => $kelas,
            'pesan_dekan' => $pesan,
            'param_dekan' => 1,
            'kode_dosen' => 1,
            'kode_dekan' => 1,
            'tgl_dekan' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));

        $this->dekanservice->insert_catatan_revisi_uas($massage1);

        echo json_encode(array('status'=> true));
    }

    public function revisi_nilai_all_mahasiswa(){
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        $kelas = $this->input->POST('kelas');
        if (!$this->_authorize_kelas($kelas)) return;
        $ta = tahun_akademik();
        $kode_tahun_akademik = $ta ? $ta->kode_tahun_akademik : null;
        $saber = $this->dekanservice->get_dummy_update_kelas_all($kelas);
        foreach ($saber as $key => $value) {
            $saber[$key]->nilai_mhs = $this->dekanservice->get_nilai_revisi_all_dekan($kelas, $value->level);
        }
        $data['content'] = 'dosen/kaprodi/validasi-nilai/V_show_nilai_revisi';
        $data['judul'] = 'Nilai Mahasiswa';
        $data['kelas'] = $kelas;
        $data['all'] = $saber;
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();
        $data['select'] = $kode_tahun_akademik;
        $data['a_validasi_nilai_kaprodi'] = 'active';
        $data['a_validasi_nilai_uas_prodi'] = 'active';
        $this->load->view('dosen/template/V_main', $data);
    }



}
