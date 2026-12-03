<?php

class Update_nilai extends Dosen_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model(array(
            'jurusan/m_tahun_akademik',
        ));
        $this->load->service('DosenAkademikService');
        $this->load->service('PenilaianRevisiService');
        $this->load->service('AkademikCalculatorService');
    }

    private function _authorize_kelas($kelas_id, $is_json = false) {
        $kode_dosen = $this->session->userdata('kode_dosen');
        if ($this->dosenakademikservice->canAccessKelas($kode_dosen, $kelas_id)) {
            return true;
        }
        if ($is_json) {
            $this->output->set_status_header(403);
            echo json_encode(array('status' => 'false', 'msg' => 'Akses ditolak untuk kelas ini.'));
            return false;
        }
        show_error('Anda tidak memiliki wewenang untuk mengakses kelas ini.', 403);
        return false;
    }

    public function update_uts() {
        $kode_dosen = $this->session->userdata('kode_dosen');
        $ta = $this->m_tahun_akademik->get();
        $tahun_akademik = tahun_akademik();
        $data_kelas_ampu = $this->dosenakademikservice->getKelasAmpuResult($kode_dosen, $tahun_akademik->kode_tahun_akademik);

        $data['content'] = 'dosen/penilaian/V_update_penilaian_uts';
        $data['judul'] = 'Update Penilaian UTS';
        $data['a_update_penilaian'] = 'active';
        $data['a_update_penilaian_uts'] = 'active';
        $data['data'] = $data_kelas_ampu;
        $data['tahun_akademik'] = $ta;
        $data['setting'] = $this->dosenakademikservice->getSettingKuisioner();
        $data['chat_id'] = $this->dosenakademikservice->getChatIdDosen($kode_dosen);

        $data['get_kode_ta'] = $tahun_akademik->kode_tahun_akademik;
        $this->load->view('dosen/template/V_main', $data);
    }

    public function update_nilai_uts(){
        if ($this->input->post('kode_nilai_akademik')) {
            $kode_tahun_akademik = $this->input->post('kode_nilai_akademik');
        } else {
            $kode_tahun_akademik = ta_kode();
        }
        $time = $this->dosenakademikservice->getAktivasi($kode_tahun_akademik);
        if (!$time) {
            show_error('Data aktivasi nilai belum tersedia.');
        }
        $kode_dosen = $this->session->userdata('kode_dosen');

        $data['data'] = $this->penilaianrevisiservice->getMengajarWithUpdate($kode_dosen, $kode_tahun_akademik);
        $data1['data'] = $this->penilaianrevisiservice->getMengajarWithUpdateProdi($kode_dosen, $kode_tahun_akademik);

        $pesan_prodi = array();
        $pesan_dekan = array();
        foreach ($data['data'] as $key => $value) {
            $tmp_prodi = $this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, 'update_catatan_revisi', 'prodi');
            $tmp_dekan = $this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, 'update_catatan_revisi', 'dekan');
            $pesan_prodi[$key] = count($tmp_prodi);
            $pesan_dekan[$key] = count($tmp_dekan);
        }

        foreach ($data1['data'] as $key => $value) {
            $tmp_prodi = $this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, 'update_catatan_revisi', 'prodi');
            $tmp_dekan = $this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, 'update_catatan_revisi', 'dekan');
            $pesan_prodi[$key] = count($tmp_prodi);
            $pesan_dekan[$key] = count($tmp_dekan);
        }

        $data['pesan_dekan'] = $pesan_dekan;
        $data['pesan_prodi'] = $pesan_prodi;

        $data1['pesan_dekan'] = $pesan_dekan;
        $data1['pesan_prodi'] = $pesan_prodi;

        $data['time'] = $time;
        $data1['time'] = $time;

        if ($time->param_uts == "0") {
            $this->load->view('dosen/penilaian/V_failed_uts', $data);
        } else {
            if (strtotime($time->tgl_awal_uts) <= strtotime(date('Y-m-d H:s:i')) && strtotime($time->tgl_akhir_uts) >= strtotime(date('Y-m-d H:s:i'))) {
                $data_update = array(
                    'param_uts' => "1",
                );

                $this->dosenakademikservice->updateKelasParamUts($kode_tahun_akademik);

                if (date('Y-m-d H:s:i') >= date('Y-m-d H:s:i', strtotime('+2 days', strtotime($time->tgl_akhir_uts)))) {
                    $data_update1 = array(
                        'param_uts' => "1",
                        'status_revisi_uts' => "",
                    );

                    $this->dosenakademikservice->updateKelasParamUtsRevisi($kode_tahun_akademik);
                }
                $this->load->view('dosen/penilaian/V_choose_update_nilai_uts', $data1);
            } else {
                 $data_update = array(
                    'param_uts' => "1",
                );

                $where_in = array('F', 'R');
                $this->dosenakademikservice->updateKelasParamUts($kode_tahun_akademik);

                $this->load->view('dosen/penilaian/V_choose_update_nilai_uts', $data1);
            }
        }
    }
    public function nilai_mahasiswa_uts($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data_kelas = $this->dosenakademikservice->getKelasByIdWithUpdate($kelas_id);

        $cek = $this->penilaianrevisiservice->checkDummyUpdateKelas($kelas_id);

        if(!$cek){
            $this->penilaianrevisiservice->insertDummyUpdateKelas(array('id_kelas'=>$kelas_id));
        }

        $kelas_mahasiswa = $this->penilaianrevisiservice->getNilaiMahasiswaUpdateUts($kelas_id);

        $data['content'] = 'dosen/penilaian/V_update_input_penilaian_uts';
        $data['judul'] = 'Penilaian Mahasiswa';
        $data['a_update_penilaian'] = 'active';
        $data['a_update_penilaian_uts'] = 'active';
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;
        $data['exp'] = false;
        $data['kelas_id'] = $kelas_id;
        $data['persentasi_nilai'] = $this->dosenakademikservice->getPersentasiNilai($kelas_id);
        $this->session->set_userdata(array('sess_kelas_id' => $kelas_id));
        $this->load->view('dosen/template/V_main', $data);
    }
    public function exis($kode_khs_detail) {
        $cek = $this->penilaianrevisiservice->exisDummyUpdateNilai($kode_khs_detail);
        return !empty($cek);
    }
    public function addOrUpdate($kode_khs_detail, array $data_add, array $data_update) {
        return $this->penilaianrevisiservice->addOrUpdateDummyUpdateNilai($kode_khs_detail, $data_add, $data_update);
    }
    public function uts($kode_khs_detail, $kode_krs_detail){
        $kelas_id_db = $this->dosenakademikservice->getKelasIdByKrsDetail($kode_krs_detail);
        $kelas_id_cek = $kelas_id_db ?: $this->session->userdata('sess_kelas_id');
        if (!$this->_authorize_kelas($kelas_id_cek, true)) return;
        $nilai_uts = $this->input->post('nilai_uts');
        $data_add = array(
            'kode_khs_detail' => $kode_khs_detail,
        );
        if ($nilai_uts == "") {
            $data_add['uts'] = null;
            $data_update['uts'] = null;
            $ubah = $this->addOrUpdate($kode_khs_detail, $data_add, $data_update);
        } else {
            $data_add['uts'] = $nilai_uts;
            $data_update['uts'] = $nilai_uts;
            $ubah = $this->addOrUpdate($kode_khs_detail, $data_add, $data_update);
        }
        $persentasi_nilai = $this->dosenakademikservice->getPersentasiNilai($this->session->userdata('sess_kelas_id'));
        $nil = $this->penilaianrevisiservice->getDummyUpdateNilai($kode_khs_detail);
        $nilai_akhir = $nil ? $this->akademikcalculatorservice->hitungNilaiAkhir($nil->harian, $nil->uts, $nil->uas, $persentasi_nilai, null) : 0;
        $this->penilaianrevisiservice->updateDummyUpdateNilaiNa($kode_khs_detail, $nilai_akhir);
        if ($ubah) {
            $res['status'] = 'true';
        } else {
            $res['status'] = 'false';
        }
        echo json_encode($res);
    }
    public function selesai_uts($kelas_id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('dosen/update_nilai/nilai_mahasiswa_uts/'.$kelas_id);
            return;
        }
        if (!$this->_authorize_kelas($kelas_id)) return;
        $query_dosen_kelas = $this->penilaianrevisiservice->getSelesaiUtsQueryDosenKelas($kelas_id);
        $query_prodi = $this->penilaianrevisiservice->getSelesaiUtsQueryProdi($kelas_id);

        $this->penilaianrevisiservice->updateDummyKelasStatusUts($kelas_id);
        try {
            $message_text2 = "*SIAKAD UBG* - Nilai UTS " . $query_dosen_kelas['kdmk'] . " - " . $query_dosen_kelas['nama_matakuliah'] . " Kelas " . $query_dosen_kelas['nama_kelas'] . " Semester " . $query_dosen_kelas['semester'] . ", sudah selesai diinputkan oleh " . $query_dosen_kelas['nama_dosen'] . " selaku dosen pengampu dan menunggu validasi dari " . $query_prodi['nama_dosen'] . " selaku Ketua Program Studi " . $query_prodi['nama_program_studi'] . ", Kode Kelas *[" . $query_dosen_kelas['kelas_id'] . "]*";
            kirim_ke_telegram($query_prodi['chatid'], $message_text2);
            $this->dosenakademikservice->transCommit();
        } catch (\Throwable $th) {
            $this->dosenakademikservice->transCommit();
        }
        redirect('dosen/update_nilai/nilai_mahasiswa_uts/'.$kelas_id);
    }

    // pesan uts
    public function pesan_uts($kelas_id, $user1, $user2) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data = $this->penilaianrevisiservice->buildPesanRevisiData($kelas_id, $user1, $user2, 'update_catatan_revisi', 'uts', true);

        if ($user1 == 'dosen') {
            return $this->load->view("dosen/penilaian/V_update_catatan_revisi_dosen", $data);
        } else if ($user1 == 'prodi') {
            return $this->load->view("dosen/penilaian/V_update_catatan_revisi_kaprodi", $data);
        } else if ($user1 == 'dekan') {
            return $this->load->view("dosen/penilaian/V_update_catatan_revisi_dekan", $data);
        }
    }
    public function pesan_all($kelas_id, $user1, $param, $user2) {
        if (!$this->_authorize_kelas($kelas_id, true)) return;
        $pesan = $this->input->post('pesan');
        if (!empty($pesan)) {
            $tgl = $this->input->post('tgl') ?: date('Y-m-d H:i:s');
            $data = $this->penilaianrevisiservice->buildPesanPayload($kelas_id, $user1, $user2, $pesan, $tgl);

            $resutl = false;
            if (!empty($data)) {
                if ($param == 'uts') {
                    $resutl = $this->penilaianrevisiservice->insertUpdateCatatanRevisi('update_catatan_revisi', $data);
                } else if ($param == 'uas') {
                    $resutl = $this->penilaianrevisiservice->insertUpdateCatatanRevisi('update_catatan_revisi_uas', $data);
                }
            }

            echo $resutl ? 'success' : 'error';
        }
    }

    public function uts_final($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data_kelas = $this->dosenakademikservice->getKelasByIdWithUpdate($kelas_id);
        $cek = $this->penilaianrevisiservice->checkDummyUpdateKelas($kelas_id);
        if (!$cek) {
            $this->penilaianrevisiservice->insertDummyUpdateKelas(array('id_kelas' => $kelas_id));
        }
        $kelas_mahasiswa = $this->penilaianrevisiservice->getNilaiMahasiswaUpdateUts($kelas_id);
        $data['content'] = 'dosen/penilaian/V_update_input_penilaian_uts_final';
        $data['judul'] = 'Penilaian Mahasiswa';
        $data['a_update_penilaian'] = 'active';
        $data['a_update_penilaian_uts'] = 'active';
        $data['data'] = $kelas_mahasiswa;
        $data['data_kelas'] = $data_kelas;
        $data['exp'] = false;
        $data['kelas_id'] = $kelas_id;
        $data['persentasi_nilai'] = $this->dosenakademikservice->getPersentasiNilai($kelas_id);
        $this->session->set_userdata(array('sess_kelas_id' => $kelas_id));
        $this->load->view('dosen/template/V_main', $data);
    }
}