<?php

class Validasinilai_kpat extends Kaprodi_Controller {

    var $limit = 25;
    var $kode_program_studi;

    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'jurusan/konsultasi_perwalian_model',
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/Nama_jurusan_model',
            'laporan/laporan_model',
        ));
        $this->load->service('KaprodiService');

        $this->load->library('pagination');
    }

    private function _authorize_kelas($kelas_id, $table = 'kelas_kpat', $is_json = false) {
        if ($this->kaprodiservice->canAccessKelas($this->session->userdata('kode_dosen'), $kelas_id, $table)) {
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
    public function validasi_nilai_revisi() {
        $prodi = $this->kaprodiservice->get_kaprodi_prodi_array($this->session->userdata('kode_dosen'));
        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();
        $data['content'] = 'dosen/kaprodi/validasi-nilai-kpat/V_index_revisi';
        $data['judul'] = 'Validas Nilai KPAT';
        $data['tahun_akademik'] = $this->m_tahun_akademik->get_nilai_26();
        $data['select'] = $kode_tahun_akademik;
        $data['a_validasi_nilai_kaprodi_kpat'] = 'active';
        $data['a_validasi_nilai_prodi_kpat'] = 'active';
        $this->load->view('dosen/template/V_main', $data);
    }
    public function choose_nilai_revisi() {
        if ($this->input->post('kode_nilai_akademik')) {
            $kode_tahun_akademik = $this->input->post('kode_nilai_akademik');
        } else {
            $kode_tahun_akademik = ta_kode();
        }
        $prodi = $this->kaprodiservice->get_kaprodi_prodi_array($this->session->userdata('kode_dosen'));
        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kelas = $this->kaprodiservice->get_kelas_revisi_kpat($kode_prodi, $kode_tahun_akademik);
    
        foreach ($kelas as $key => $value) {
            $num = $this->kaprodiservice->get_dummy_update_kelas_kpat_status($value->kelas_id, '1');
            $num2 = $this->kaprodiservice->get_dummy_update_kelas_kpat_status($value->kelas_id, '2');

            $tmp = $this->kaprodiservice->get_dummy_update_kelas_kpat_row($value->kelas_id, $num, $num2);

            $nama_dosen = $this->kaprodiservice->get_nama_dosen_by_kelas_kpat($value->kelas_id);

            $kelas[$key]->data_kelas = $tmp;
            $kelas[$key]->order = $tmp ? ($tmp->status ? $tmp->status : '5') : '5';
            $kelas[$key]->dosen_pengampu = $nama_dosen;
        }
        $orderedObjects = $this->customSort($kelas);
        $data['kelas'] = $orderedObjects;
        $this->load->view('dosen/kaprodi/validasi-nilai-kpat/V_choose_revisi', $data);
    }
    public function revisi_nilai_validasi_mhs(){
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas, 'kelas_kpat')) return;
        $data['data'] = $this->kaprodiservice->get_mahasiswa_kelas_only_kpat($kelas);
        $data['nilai'] = false;
        $this->load->view('dosen/kaprodi/validasi-nilai-kpat/V_revisi_nilai_mahasiswa', $data);
    }
    public function revisi_nilai_validasi(){
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        $kode_ta = $this->input->POST('kode_ta');
        if (!$this->_authorize_kelas($kelas, 'kelas_kpat')) return;

        $data['data'] = $this->kaprodiservice->get_revisi_nilai_validasi_kpat($kelas, $level, $kode_ta);
        $data['nilai'] = true;
        $data['kelas'] = $this->kaprodiservice->get_revisi_nilai_kelas_kpat($kelas, $level);
        $this->load->view('dosen/kaprodi/validasi-nilai-kpat/V_revisi_nilai_mahasiswa', $data);
    }
    public function revisi_nilai_revisi(){
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        $pesan = $this->input->POST('pesan');
        if (!$this->_authorize_kelas($kelas, 'kelas_kpat', true)) return;
        $this->kaprodiservice->update_dummy_update_kelas_kpat(array('id_kelas' => $kelas, 'level' => $level), array('status_prodi' => 'R','status_dosen' => 'R','status' => '4'));
        $massage1 = array('kelas_id' => $kelas,
            'pesan_prodi' => $pesan,
            'param_prodi' => 1,
            'kode_dosen' => 1,
            'kode_prodi' => 1,
            'tgl_prodi' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));
        $this->kaprodiservice->insert_catatan_revisi_kpat($massage1);
        echo json_encode(array('status'=> true));
    }
    public function revisi_nilai_selesai(){
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas, 'kelas_kpat', true)) return;
        
        $this->kaprodiservice->update_dummy_update_kelas_kpat(array('id_kelas' => $kelas, 'level' => $level), array('status_prodi' => 'T','status' => '2'));

        echo json_encode(array('status'=> true));
    }
    public function revisi_nilai_divalidasi(){
        $kelas = $this->input->POST('kelas');
        $kode_ta = $this->input->POST('kode_ta');
        if (!$this->_authorize_kelas($kelas, 'kelas_kpat')) return;

        $data['kelas'] = $this->kaprodiservice->get_dummy_update_kelas_kpat_all($kelas, 'T');
        
        foreach ($data['kelas'] as $key => $value) {
            $data['kelas'][$key]->isi_nilai = $this->kaprodiservice->get_nilai_revisi_kpat_all($kelas, $value->level, $kode_ta);
        }
        $this->load->view('dosen/kaprodi/validasi-nilai-kpat/V_revisi_nilai_mahasiswa_tervalidasi', $data);
    }

    // =============================================================================
    public function validasi_nilai_uts() {
        $prodi = $this->kaprodiservice->get_kaprodi_prodi_array($this->session->userdata('kode_dosen'));

        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();

        $kelas = $this->kaprodiservice->get_kelas_index_uts($kode_prodi, $kode_tahun_akademik);
        
        $data['content'] = 'dosen/kaprodi/validasi-nilai/V_index_uts';
        $data['judul'] = 'Validas Nilai UTS';
        $data['kelas'] = $kelas;
       
        $data['a_validasi_nilai_kaprodi'] = 'active';
        $data['a_validasi_nilai_uts_prodi'] = 'active';

        $this->load->view('dosen/template/V_main', $data);
    }

    public function validasi_nilai_uas() {
        $prodi = $this->kaprodiservice->get_kaprodi_prodi_array($this->session->userdata('kode_dosen'));

        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();

        $kelas = $this->kaprodiservice->get_kelas_index_uts($kode_prodi, $kode_tahun_akademik);

        $data['content'] = 'dosen/kaprodi/validasi-nilai/V_index_uas';
        $data['judul'] = 'Validas Nilai UAS';
        $data['kelas'] = $kelas;
       
        $data['a_validasi_nilai_kaprodi'] = 'active';
        $data['a_validasi_nilai_uas_prodi'] = 'active';

        $this->load->view('dosen/template/V_main', $data);
    }

    public function kelas_uts() {
        $prodi = $this->kaprodiservice->get_kaprodi_prodi_array($this->session->userdata('kode_dosen'));
        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();

        $kelas = $this->kaprodiservice->get_kelas_validasi_uts($kode_prodi, $kode_tahun_akademik);

        $data['kelas'] = $kelas;

        $pesan_dosen = array();
        foreach ($kelas as $key => $value) {
            $tmp_dosen = $this->kaprodiservice->get_catatan_revisi_count($value->kelas_id);
            $pesan_dosen[$value->kelas_id] = count($tmp_dosen);
        }
        $data['pesan_dosen'] = $pesan_dosen;

        $this->load->view('dosen/kaprodi/validasi-nilai/V_kelas_uts', $data);
    }

    public function kelas_uas() {
        $prodi = $this->kaprodiservice->get_kaprodi_prodi_array($this->session->userdata('kode_dosen'));
        $kode_prodi = array_column($prodi, 'kode_program_studi');
        $kode_tahun_akademik = ta_kode();

        $kelas = $this->kaprodiservice->get_kelas_validasi_uas($kode_prodi, $kode_tahun_akademik);
      
        $data['kelas'] = $kelas;

        $pesan_dosen = array();
        foreach ($kelas as $key => $value) {
            $tmp_dosen = $this->kaprodiservice->get_catatan_revisi_uas_count($value->kelas_id);
            $pesan_dosen[$value->kelas_id] = count($tmp_dosen);
        }
        $data['pesan_dosen'] = $pesan_dosen;

        $this->load->view('dosen/kaprodi/validasi-nilai/V_kelas_uas', $data);
    }

    public function cari_kelas() {
        $prodi = $this->kaprodiservice->get_kaprodi_prodi_row($this->session->userdata('kode_dosen'));
        $this->kode_program_studi = $prodi ? $prodi->kode_program_studi : null;
        $keyword = $this->input->post('keyword');
        $kode_tahun_akademik = ta_kode();
        if ($keyword == '') {
            $this->kelas_uas();
        } else {
            $kelas = $this->kaprodiservice->get_kelas_search($this->kode_program_studi, $kode_tahun_akademik, $keyword);
            $data['kelas'] = $kelas;

            $this->load->view('dosen/kaprodi/validasi-nilai/V_kelas', $data);
        }
    }

    public function data_mahasiswa_uts($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        $kelas_mahasiswa = $this->kaprodiservice->get_mahasiswa_uts($kelas_id);
        $data_kelas = $this->kaprodiservice->get_data_kelas($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
                        
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/kaprodi/validasi-nilai/V_nilai_uts', $data);
    }
    
    public function lihat_data_mahasiswa_uts($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        $kelas_mahasiswa = $this->kaprodiservice->get_mahasiswa_uts_asc($kelas_id);
        $data_kelas = $this->kaprodiservice->get_data_kelas($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/kaprodi/validasi-nilai/V_lihat_nilai_uts', $data);
    }

    public function lihat_data_mahasiswa_uas($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        $kelas_mahasiswa = $this->kaprodiservice->get_mahasiswa_uts_asc($kelas_id);
        $data_kelas = $this->kaprodiservice->get_data_kelas($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/kaprodi/validasi-nilai/V_lihat_nilai_uas', $data);
    }

    public function data_mahasiswa($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        $kelas_mahasiswa = $this->kaprodiservice->get_mahasiswa_uas($kelas_id);
        $data_kelas = $this->kaprodiservice->get_data_kelas($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;

        $this->load->view('dosen/kaprodi/validasi-nilai/V_nilai_uas', $data);
    }

    public function revisi_nilai($kelas_id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return false;
        }
        if (!$this->_authorize_kelas($kelas_id, 'kelas', true)) return;
        return $this->kaprodiservice->update_kelas(array('kelas_id' => $kelas_id), array('status_nilai' => 'F'));
    }

    public function revisi_nilai_uts($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        echo e($kelas_id);
    }

    public function rev_uas() {
        $note = htmlspecialchars((string) $this->input->post('catatan_prodi'));
        $kelas_id = htmlspecialchars((string) $this->input->post('kelas_id'));
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        $this->kaprodiservice->update_kelas(array('kelas_id' => $kelas_id), array('catatan_prodi' => $note, 'status_nilai' => 'R','status_revisi_uas' => '1'));
        $this->kaprodiservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian' => 'R', 'catatan_prodi' => $note, 'validasi_prodi' => 'R']);

        $query_dosen_kelas = $this->kaprodiservice->get_query_dosen_kelas($kelas_id);

        $query_prodi = $this->kaprodiservice->get_query_prodi($kelas_id);

        $message_text = "*SIAKAD UBG* - Catatan " . $query_prodi['nama_dosen'] . " selaku Ketua Program Studi " . $query_prodi['nama_program_studi'] . " untuk nilai UAS " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", yaitu: " . $note . ", Kode Kelas *[" . $query_dosen_kelas['kelas_id'] . "]*";
        kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text);

        $massage1 = array('kelas_id' => $kelas_id,
            'pesan_prodi' => $note,
            'param_prodi' => 1,
            'kode_dosen' => 1,
            'kode_prodi' => 1,
            'tgl_prodi' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));

        $this->kaprodiservice->insert_catatan_revisi_uas($massage1);
        return redirect(safe_referer(site_url('dosen')));
    }

    public function rev_uts() {
        $kode_dosen = $this->session->userdata('kode_dosen');
        $note = htmlspecialchars((string) $this->input->post('catatan_prodi'));

        $kelas_id = htmlspecialchars((string) $this->input->post('kelas_id'));
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;

        $this->kaprodiservice->update_kelas(array('kelas_id' => $kelas_id), array('status_nilai_uts' => 'R', 'validasi_nilai_uts' => 'R','status_revisi_uts' => '1'));
        $this->kaprodiservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian_uts' => 'R', 'validasi_prodi_uts' => 'R']);

        $this->kaprodiservice->insert_catatan_revisi(['kelas_id' => $kelas_id, 'kode_prodi' => $kode_dosen, 'pesan_prodi' => $note, 'param_prodi' => 0, 'tgl_prodi' => date("Y-m-d H:i:s")]);

        $query_dosen_kelas = $this->kaprodiservice->get_query_dosen_kelas_no_pnd($kelas_id);

        $query_prodi = $this->kaprodiservice->get_query_prodi($kelas_id);

        $message_text = "*SIAKAD UBG* - Catatan " . $query_prodi['nama_dosen'] . " selaku Ketua Program Studi " . $query_prodi['nama_program_studi'] . " untuk nilai UTS " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", yaitu: " . $note . ", Kode Kelas *[" . $query_dosen_kelas['kelas_id'] . "]*";

        kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text);

        $massage1 = array('kelas_id' => $kelas_id,
            'pesan_prodi' => $note,
            'param_prodi' => 1,
            'kode_dosen' => 1,
            'kode_prodi' => 1,
            'tgl_prodi' => date_create('now', timezone_open('Asia/Singapore'))->format('Y-m-d H:i:s'));

        $this->kaprodiservice->insert_catatan_revisi($massage1);

        return redirect(safe_referer(site_url('dosen')));
    }

    public function validasi($kelas_id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            echo json_encode(array('status' => false));
            return;
        }
        if (!$this->_authorize_kelas($kelas_id, 'kelas', true)) return;
        $nilai = $this->kaprodiservice->validasi_kelas_dummy($kelas_id);
        $res = array('st' => array());
        $re = array('status' => false);
        foreach ($nilai as $row) {
            $data_nilai = array(
                'nilai_harian' => $row->dummy_harian,
                'nilai_uts' => $row->dummy_uts,
                'nilai_uas' => $row->dummy_uas,
                'nilai_akhir' => $row->dummy_na,
            );
            $ubah = $this->kaprodiservice->update_khs_detail($row->dummy_id, $data_nilai);

            if ($ubah) {
                $res['st'][] = true;
            } else {
                $res['st'][] = false;
            }
        }

        if (!empty($res['st']) && count(array_unique($res['st'])) === 1) {
            if (current($res['st']) == true) {
                $re['status'] = true;
                $this->kaprodiservice->update_kelas(array('kelas_id' => $kelas_id), array('validasi_nilai' => 'T'));
            }
        }
        echo json_encode($re);
    }

    public function validasi_prodi($kelas_id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(safe_referer(site_url('dosen')));
        }
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        $this->kaprodiservice->update_kelas(array('kelas_id' => $kelas_id), array('validasi_nilai' => 'T'));
        $this->kaprodiservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian' => 'T', 'validasi_prodi' => 'T']);

        $query_dosen_kelas = $this->kaprodiservice->get_query_dosen_kelas($kelas_id);

        $query_prodi = $this->kaprodiservice->get_query_prodi($kelas_id);

        $query_fakultas = $this->kaprodiservice->get_query_fakultas($kelas_id);

        $message_text1 = "*SIAKAD UBG* - Nilai akhir matakuliah " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", sudah disetujui oleh " . $query_prodi['nama_dosen'] . " selaku Ketua Program Studi " . $query_prodi['nama_program_studi'] . " selanjutnya menunggu validasi dari Dekan " . $query_fakultas['nama_fakultas'] . ", Kode Kelas *[" . $query_dosen_kelas['kelas_id'] . "]*";
        kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text1);

        $message_text2 = "*SIAKAD UBG* - Nilai akhir matakuliah " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", menunggu validasi dari" . $query_fakultas['nama_dosen'] . " selaku Dekan " . $query_fakultas['nama_fakultas'] . ", Kode Kelas *[" . $query_dosen_kelas['kelas_id'] . "]*";
        kirim_ke_telegram($query_fakultas['chatid'], $message_text2);

        return redirect(safe_referer(site_url('dosen')));
    }

    public function validasi_prodi_uts($kelas_id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(safe_referer(site_url('dosen')));
        }
        if (!$this->_authorize_kelas($kelas_id, 'kelas')) return;
        $this->kaprodiservice->update_kelas(array('kelas_id' => $kelas_id), array('validasi_nilai_uts' => 'T'));
        $this->kaprodiservice->insert_kelas_validasi(['kelas_id' => $kelas_id, 'isian_uts' => 'T', 'validasi_prodi_uts' => 'T']);

        $query_dosen_kelas = $this->kaprodiservice->get_query_dosen_kelas_no_pnd($kelas_id);

        $query_prodi = $this->kaprodiservice->get_query_prodi($kelas_id);

        $query_fakultas = $this->kaprodiservice->get_query_fakultas($kelas_id);

        $message_text1 = "*SIAKAD UBG* - Nilai UTS " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", sudah disetujui oleh " . $query_prodi['nama_dosen'] . " selaku Ketua Program Studi " . $query_prodi['nama_program_studi'] . " selanjutnya menunggu validasi dari Dekan " . $query_fakultas['nama_fakultas'] . ", Kode Kelas *[" . $query_dosen_kelas['kelas_id'] . "]*";
        kirim_ke_telegram($query_dosen_kelas['chatid'], $message_text1);

        $message_text2 = "*SIAKAD UBG* - Nilai UTS " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", menunggu validasi dari" . $query_fakultas['nama_dosen'] . " selaku Dekan " . $query_fakultas['nama_fakultas'] . ", Kode Kelas *[" . $query_dosen_kelas['kelas_id'] . "]*";
        kirim_ke_telegram($query_fakultas['chatid'], $message_text2);

        return redirect(safe_referer(site_url('dosen')));
    }

    function customSort($array) {
        usort($array, function($a, $b) {
            $order = [1, 2, 3, 4, 5];
            $indexA = array_search($a->order, $order);
            $indexB = array_search($b->order, $order);
            return $indexA - $indexB;
        });
        return $array;
    }
    
    public function show_nilai_revisi($id) {
        if (!$this->_authorize_kelas($id, 'kelas', true)) return;
        $data['data'] = $this->kaprodiservice->get_nilai_revisi($id);

        $data['data_kelas'] = $this->kaprodiservice->get_data_kelas_revisi($id);
        
        echo json_encode($data);
    }
    
    public function revisi_nilai_all_mahasiswa(){
        $kelas = $this->input->POST('kelas');
        if (!$this->_authorize_kelas($kelas, 'kelas_kpat')) return;
        $ta = tahun_akademik();
        $kode_tahun_akademik = $ta ? $ta->kode_tahun_akademik : null;
        $saber = $this->kaprodiservice->get_dummy_update_kelas_all($kelas);
        foreach ($saber as $key => $value) {
            $saber[$key]->nilai_mhs = $this->kaprodiservice->get_nilai_revisi_all($kelas, $value->level);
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
