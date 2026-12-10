<?php

class Penilaian extends Dosen_Controller {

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
            echo json_encode(array('status' => false, 'msg' => 'Akses ditolak untuk kelas ini.'));
            return false;
        }
        show_error('Anda tidak memiliki wewenang untuk mengakses kelas ini.', 403);
        return false;
    }

    private function _authorize_khs_detail($kode_khs_detail, $is_json = false) {
        $kelas_id = $this->dosenakademikservice->getKelasIdByKhsDetail($kode_khs_detail);
        if (!$kelas_id) {
            if ($is_json) {
                $this->output->set_status_header(404);
                echo json_encode(array('status' => false, 'msg' => 'Data nilai tidak ditemukan.'));
                return false;
            }
            show_error('Data nilai tidak ditemukan.', 404);
            return false;
        }
        return $this->_authorize_kelas($kelas_id, $is_json);
    }

    private function renderPenilaianIndexView($view, $judul, $extra_active = null, $use_result = true) {
        $kode_dosen = $this->session->userdata('kode_dosen');
        $tahun_akademik = tahun_akademik();
        $data = array(
            'content'     => $view,
            'judul'       => $judul,
            'a_penilaian' => 'active',
            'data'        => $use_result
                ? $this->dosenakademikservice->getKelasAmpuResult($kode_dosen, $tahun_akademik->kode_tahun_akademik)
                : $this->dosenakademikservice->getKelasAmpu($kode_dosen, $tahun_akademik->kode_tahun_akademik),
            'tahun_akademik' => $this->m_tahun_akademik->get(),
            'setting'        => $this->dosenakademikservice->getSettingKuisioner(),
            'chat_id'        => $this->dosenakademikservice->getChatIdDosen($kode_dosen),
            'get_kode_ta'    => $tahun_akademik->kode_tahun_akademik,
        );
        if ($extra_active) {
            $data[$extra_active] = 'active';
        }
        $this->load->view('dosen/template/V_main', $data);
    }

    public function presentasi_penilaian() {
        $this->renderPenilaianIndexView('dosen/penilaian/V_presentasi_penilaian', 'Presentasi Penilaian', 'a_presentasi_penilaian', false);
    }

    public function isi_default($id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('dosen/penilaian/presentasi_penilaian');
            return;
        }
        if (!$this->_authorize_kelas($id)) return;
        if ($this->dosenakademikservice->insertPersentasiNilaiDefault($id)) {
            redirect('dosen/penilaian/presentasi_penilaian');
        }
    }

    public function penilaian_uts() {
        $this->renderPenilaianIndexView('dosen/penilaian/V_penilaian_uts', 'Penilaian UTS', 'a_penilaian_uts', true);
    }

    public function penilaian_harian_uas() {
        $this->renderPenilaianIndexView('dosen/penilaian/V_penilaian_harian_uas', 'Penilaian', null, true);
    }

    public function penilaian_kuisioner() {
        $this->renderPenilaianIndexView('dosen/penilaian/V_penilaian_kuisioner', 'Hasil Kuisioner PBM (Proses Belajar Mengajar)', null, true);
    }

    private function renderNilaiMahasiswaUtsView($kelas_id, $exp) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data_kelas = $this->dosenakademikservice->getKelasById($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }

        if (!$exp && $data_kelas->param_uts == '1') {
            $content = 'dosen/penilaian/V_input_penilaian_uts';
        } else {
            $content = ($data_kelas->status_nilai_uts != 'T')
                ? 'dosen/penilaian/V_input_penilaian_uts'
                : 'dosen/penilaian/V_nilai_uts';
        }

        $this->session->set_userdata(array('sess_kelas_id' => $kelas_id));
        $this->load->view('dosen/template/V_main', array(
            'content'          => $content,
            'judul'            => 'Penilaian Mahasiswa',
            'a_penilaian'      => 'active',
            'data'             => $this->dosenakademikservice->getNilaiMahasiswaUts($kelas_id),
            'data_kelas'       => $data_kelas,
            'exp'              => $exp,
            'kelas_id'         => $kelas_id,
            'persentasi_nilai' => $this->dosenakademikservice->getPersentasiNilai($kelas_id),
        ));
    }

    public function nilai_mahasiswa_uts($kelas_id) {
        $this->renderNilaiMahasiswaUtsView($kelas_id, false);
    }

    public function nilai_mahasiswa_uts_exp($kelas_id, $kode_tahun_akademik) {
        $this->renderNilaiMahasiswaUtsView($kelas_id, true);
    }

    private function prepareNilaiMahasiswaUasData($kelas_id, $exp) {
        $this->session->set_userdata(array('sess_kelas_id' => $kelas_id));
        $data_kelas = $this->dosenakademikservice->getKelasById($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }

        $kelas_mahasiswa = ($data_kelas->status_nilai != 'T')
            ? $this->dosenakademikservice->getNilaiMahasiswaUas($kelas_id)
            : $this->dosenakademikservice->getNilaiMahasiswaUasWithGrade($kelas_id);

        $data = array(
            'content'          => ($data_kelas->status_nilai != 'T') ? 'dosen/penilaian/V_input_penilaian_uas' : 'dosen/penilaian/V_nilai_uas',
            'judul'            => 'Penilaian Mahasiswa',
            'a_penilaian'      => 'active',
            'data'             => $kelas_mahasiswa,
            'data_kelas'       => $data_kelas,
            'kelas_id'         => $kelas_id,
            'persentasi_nilai' => $this->dosenakademikservice->getPersentasiNilai($kelas_id),
            'exp'              => $exp,
        );
        if (!$exp) {
            $data['homebase'] = $this->dosenakademikservice->getHomebaseDosen();
        }
        return $data;
    }

    public function nilai_mahasiswa_uas($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data = $this->prepareNilaiMahasiswaUasData($kelas_id, false);
        $this->load->view('dosen/template/V_main', $data);
    }

    public function nilai_mahasiswa_uas_exp($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $this->prepareNilaiMahasiswaUasData($kelas_id, true);
    }

    public function nilai($kode_khs_detail, $kode_krs_detail) {
        if (!$this->_authorize_khs_detail($kode_khs_detail, true)) return;
        $res = $this->penilaianrevisiservice->simpanInputKomponenDummyNilai(
            $kode_khs_detail,
            $kode_krs_detail,
            null,
            'dummy_na',
            $this->input->post('nilai_akhir')
        );
        echo $res['ubah'] ? 'true' : 'false';
    }

    public function harian($kode_khs_detail, $kode_krs_detail, $kelas) {
        if (!$this->_authorize_kelas($kelas, true)) return;
        if (!$this->_authorize_khs_detail($kode_khs_detail, true)) return;
        echo json_encode($this->penilaianrevisiservice->simpanInputKomponenDummyNilai(
            $kode_khs_detail,
            $kode_krs_detail,
            $kelas,
            'dummy_harian',
            $this->input->post('nilai_harian')
        ));
    }

    public function uts($kode_khs_detail, $kode_krs_detail) {
        if (!$this->_authorize_khs_detail($kode_khs_detail, true)) return;
        echo json_encode($this->penilaianrevisiservice->simpanInputKomponenDummyNilai(
            $kode_khs_detail,
            $kode_krs_detail,
            $this->session->userdata('sess_kelas_id'),
            'dummy_uts',
            $this->input->post('nilai_uts')
        ));
    }

    public function uas($kode_khs_detail, $kode_krs_detail, $kelas) {
        if (!$this->_authorize_kelas($kelas, true)) return;
        if (!$this->_authorize_khs_detail($kode_khs_detail, true)) return;
        echo json_encode($this->penilaianrevisiservice->simpanInputKomponenDummyNilai(
            $kode_khs_detail,
            $kode_krs_detail,
            $kelas,
            'dummy_uas',
            $this->input->post('nilai_uas')
        ));
    }

    public function kuisioner() {
        $kode_tahun_akademik = $this->input->post('kode_tahun_akademik') ?: ta_kode();
        $kode_dosen = $this->session->userdata('kode_dosen');
        $kelas_kuisioner = $this->dosenakademikservice->getKuisionerKelas($kode_dosen, $kode_tahun_akademik);

        $kuisioner = [];
        if ($kelas_kuisioner) {
            $i = 0;
            foreach ($kelas_kuisioner as $item) {
                $sub = $this->dosenakademikservice->getKuisionerSub($kode_dosen, $item->kelas_id);
                $kuisioner['isi'][$i] = $this->dosenakademikservice->getKuisionerRata($sub);
                $kuisioner['mhs'][$i] = $item->jum_mhs;
                $i++;
            }
        }
        $this->load->view('dosen/penilaian/V_kuisioner', array('kuisioner' => $kuisioner));
    }

    public function choose_presentasi_nilai() {
        $kode_tahun_akademik = $this->input->post('kode_nilai_akademik') ?: ta_kode();
        $kode_dosen = $this->session->userdata('kode_dosen');
        $data = $this->dosenakademikservice->getChoosePresentasiNilai($kode_dosen, $kode_tahun_akademik);
        foreach ($data as $key => $value) {
            $data[$key]->dosen_pengampu = $this->dosenakademikservice->getMengajarDosen($value->kelas_id);
        }
        $data['data'] = $data;
        $this->load->view('dosen/penilaian/V_choose_presentasi_nilai', $data);
    }

    public function choose_nilai() {
        $kode_tahun_akademik = $this->input->post('kode_nilai_akademik') ?: ta_kode();
        $data['data'] = $this->dosenakademikservice->getChooseNilaiUts($this->session->userdata('kode_dosen'), $kode_tahun_akademik);
        $this->load->view('dosen/penilaian/V_choose_nilai', $data);
    }

    public function choose_nilai_uts() {
        $kode_tahun_akademik = $this->input->post('kode_nilai_akademik') ?: ta_kode();
        $res = $this->penilaianrevisiservice->prepareChooseNilaiData($this->session->userdata('kode_dosen'), $kode_tahun_akademik, 'uts');
        $this->load->view($res['view'], $res['data']);
    }

    public function choose_nilai_uas() {
        $kode_tahun_akademik = $this->input->post('kode_nilai_akademik') ?: ta_kode();
        $res = $this->penilaianrevisiservice->prepareChooseNilaiData($this->session->userdata('kode_dosen'), $kode_tahun_akademik, 'uas');
        $this->load->view($res['view'], $res['data']);
    }

    private function renderCetakPdf($id, $body_view, $header_view, $prefix, $query2, $query4, $extra = array()) {
        $data['query1'] = $this->dosenakademikservice->getCetakQuery1($id);
        if (!$data['query1']) show_404();
        $data['query2'] = $query2;
        $data['query3'] = $this->dosenakademikservice->getCetakQuery3($id);
        $data['query4'] = $query4;
        $data['nama_dosen'] = $this->dosenakademikservice->getCetakNamaDosen($id);
        foreach ($extra as $k => $v) {
            $data[$k] = $v;
        }

        $namafile = $prefix . $data['query1']->mtkm . ' - ' . $data['query1']->nama_matakuliah . ' - Kelas ' . $data['query1']->nama_kelas . '.pdf';
        $this->load->library('pdf');
        $this->pdf->reinitialize(['mode' => 'win-1252', 'format' => 'Folio', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 38, 'margin_bottom' => 20, 'margin_header' => 5, 'margin_footer' => 5]);
        $mpdf = $this->pdf;
        $mpdf->SetHTMLHeader($this->load->view($header_view, $data, TRUE));
        $mpdf->WriteHTML($this->load->view($body_view, $data, true));
        $mpdf->Output($namafile, 'D');
    }

    public function cetak_validasi_uts($id) {
        if (!$this->_authorize_kelas($id)) return;
        $this->renderCetakPdf($id, 'admin/akademik/nilai/V_cetak_nilai_uts', 'admin/akademik/nilai/V_cetak_header_uts', '', $this->dosenakademikservice->getCetakQuery2($id), $this->dosenakademikservice->getCetakQuery4());
    }

    public function cetak_validasi_uas($id, $ta = null) {
        if (!$this->_authorize_kelas($id)) return;
        $this->renderCetakPdf($id, 'admin/akademik/nilai/V_cetak_nilai_uas', 'admin/akademik/nilai/V_cetak_header_uts', '', $this->dosenakademikservice->getCetakQuery2WithBlock($id, $ta), $this->dosenakademikservice->getCetakQuery4());
    }

    public function cetak_validasi_not_valid_uts($id) {
        if (!$this->_authorize_kelas($id)) return;
        $this->renderCetakPdf($id, 'dosen/penilaian/V_cetak_validasi', 'dosen/penilaian/V_cetak_validasi_header', 'Validasi Nilai - ', $this->dosenakademikservice->getCetakQuery2Dummy($id), $this->dosenakademikservice->getCetakQuery3Kaprodi($id));
    }

    public function cetak_validasi_not_valid_uas($id) {
        if (!$this->_authorize_kelas($id)) return;
        $this->renderCetakPdf($id, 'dosen/penilaian/V_cetak_validasi_uas', 'dosen/penilaian/V_cetak_validasi_header', 'Validasi Nilai - ', $this->dosenakademikservice->getCetakQuery2DummyUas($id), $this->dosenakademikservice->getCetakQuery3Kaprodi($id));
    }

    public function cetak_nilai_revisi_kelas($id, $level, $ta) {
        if (!$this->_authorize_kelas($id)) return;
        $this->renderCetakPdf($id, 'admin/akademik/nilai/V_cetak_nilai_revisi', 'admin/akademik/nilai/V_cetak_header_uts', '', $this->penilaianrevisiservice->getRevisiQuery2($id, $level, $ta), $this->dosenakademikservice->getCetakQuery4(), array(
            'persentase' => $this->penilaianrevisiservice->getPersentaseFrom('persentasi_nilai_dosen', $id),
            'dosen'      => 'true',
        ));
    }

    public function show_comment($kelas_id, $jenis) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $komentar = ($jenis == 'kuisioner')
            ? $this->dosenakademikservice->getKomentarKuisioner($kelas_id)
            : $this->dosenakademikservice->getKomentarCatatan($kelas_id);
        return $this->load->view('dosen/penilaian/V_comment', array('komentar' => $komentar, 'jenis' => $jenis));
    }

    private function renderPesanView($kelas_id, $user1, $user2, $table, $param_label) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data = $this->penilaianrevisiservice->buildPesanRevisiData($kelas_id, $user1, $user2, $table, $param_label, false);
        if ($user1 == 'dosen') {
            return $this->load->view('dosen/penilaian/V_catatan_revisi_dosen', $data);
        } elseif ($user1 == 'prodi') {
            return $this->load->view('dosen/penilaian/V_catatan_revisi_kaprodi', $data);
        } elseif ($user1 == 'dekan') {
            return $this->load->view('dosen/penilaian/V_catatan_revisi_dekan', $data);
        }
    }

    public function pesan_uts($kelas_id, $user1, $user2) {
        return $this->renderPesanView($kelas_id, $user1, $user2, 'catatan_revisi', 'uts');
    }

    public function pesan_uas($kelas_id, $user1, $user2) {
        return $this->renderPesanView($kelas_id, $user1, $user2, 'catatan_revisi_uas', 'uas');
    }

    public function pesan_all($kelas_id, $user1, $param, $user2 = 'dosen') {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->output->set_status_header(405);
            return;
        }
        if (!$this->_authorize_kelas($kelas_id)) return;
        $pesan_input = $this->input->post('pesan');
        $tgl_input = $this->input->post('tgl');
        if (!empty($pesan_input)) {
            $data = $this->penilaianrevisiservice->buildPesanPayload($kelas_id, $user1, $user2, $pesan_input, $tgl_input);
            $resutl = false;
            if ($data !== null && $param == 'uts') {
                $resutl = $this->dosenakademikservice->insertCatatanRevisi('catatan_revisi', $data);
            } elseif ($data !== null && $param == 'uas') {
                $resutl = $this->dosenakademikservice->insertCatatanRevisi('catatan_revisi_uas', $data);
            }
            echo $resutl ? 'success' : 'error';
        }
    }

    public function show_history_comment_uts($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        return $this->load->view('dosen/penilaian/V_history_comment_uts', $this->dosenakademikservice->getHistoryComment($kelas_id));
    }

    public function show_history_comment($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        return $this->load->view('dosen/penilaian/V_history_comment', $this->dosenakademikservice->getHistoryComment($kelas_id));
    }

    public function addOrUpdate($kode_khs_detail, array $data_add, array $data_update) {
        return $this->dosenakademikservice->addOrUpdateDummyNilai($kode_khs_detail, $data_add, $data_update);
    }

    public function exis($kode_khs_detail) {
        return $this->dosenakademikservice->exisDummyNilai($kode_khs_detail);
    }

    public function selesai($kelas_id, $validasi_prodi = null) {
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(site_url('dosen/penilaian/nilai_mahasiswa_uas/' . $kelas_id));
        }
        if (!$this->_authorize_kelas($kelas_id)) return;
        $this->penilaianrevisiservice->prosesSelesaiNilai($kelas_id, $validasi_prodi, 'akhir', false);
        return redirect(site_url('dosen/penilaian/nilai_mahasiswa_uas/' . $kelas_id));
    }

    public function selesai_uts($kelas_id, $validasi_prodi = null) {
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(site_url('dosen/penilaian/nilai_mahasiswa_uts/' . $kelas_id));
        }
        if (!$this->_authorize_kelas($kelas_id)) return;
        $this->penilaianrevisiservice->prosesSelesaiNilai($kelas_id, $validasi_prodi, 'uts', true);
        return redirect(site_url('dosen/penilaian/nilai_mahasiswa_uts/' . $kelas_id));
    }

    public function selesai_uas($kelas_id, $validasi_prodi = null) {
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(site_url('dosen/penilaian/nilai_mahasiswa_uas/' . $kelas_id));
        }
        if (!$this->_authorize_kelas($kelas_id)) return;
        $this->penilaianrevisiservice->prosesSelesaiNilai($kelas_id, $validasi_prodi, 'uas', true);
        return redirect(site_url('dosen/penilaian/nilai_mahasiswa_uas/' . $kelas_id));
    }

    private function simpanPersentasi($is_update = false) {
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(safe_referer(site_url('dosen')));
        }
        $kelas_id = $this->input->post('kelas_id');
        $this->_authorize_kelas($kelas_id);
        $nilai_harian = (float) $this->input->post('nilai_harian');
        $nilai_uts = (float) $this->input->post('nilai_uts');
        $nilai_uas = (float) $this->input->post('nilai_uas');
        if (($nilai_harian + $nilai_uts + $nilai_uas) != 100) {
            $this->session->set_flashdata('info', 'swal("Gagal!","Jumlah Gabungan Presentase Nilai Harus 100 %","error")');
            return redirect(safe_referer(site_url('dosen')));
        }
        $data_store = array(
            'kelas_id'     => $kelas_id,
            'nilai_harian' => $nilai_harian,
            'nilai_uts'    => $nilai_uts,
            'nilai_uas'    => $nilai_uas,
        );
        $save = $is_update
            ? $this->dosenakademikservice->updatePersentasiNilai($kelas_id, $data_store)
            : $this->dosenakademikservice->storePersentasiNilai($data_store);
        $msg = $is_update ? 'Data berhasil diubah' : 'Data berhasil disimpan';
        $fail_msg = $is_update ? 'Data gagal diubah' : 'Data gagal disimpan';
        $this->session->set_flashdata('info', $save
            ? 'swal("Success!","' . $msg . '","success")'
            : 'swal("Gagal!","' . $fail_msg . '","error")');
        return redirect(safe_referer(site_url('dosen')));
    }

    public function store_persentasi_penilaian() {
        return $this->simpanPersentasi(false);
    }

    public function update_persentasi_penilaian($id) {
        return $this->simpanPersentasi(true);
    }

    public function penilaian_final() {
        $tahun_akademik = tahun_akademik();
        $this->load->view('dosen/template/V_main', array(
            'content'        => 'dosen/penilaian/V_penilaian_final',
            'judul'          => 'Penilaian Final',
            'a_penilaian'    => 'active',
            'tahun_akademik' => $this->m_tahun_akademik->get(),
            'select'         => $tahun_akademik->kode_tahun_akademik,
        ));
    }

    public function choose_final() {
        $kode_tahun_akademik = $this->input->post('kode_nilai_akademik') ?: ta_kode();
        $data_kelas = $this->dosenakademikservice->getChooseFinal($this->session->userdata('kode_dosen'), $kode_tahun_akademik);
        foreach ($data_kelas as $key => $row) {
            if ($row->cek) {
                $data_kelas[$key]->final_route = 'revisi_final';
            } elseif ($row->param_uts == '1') {
                $data_kelas[$key]->final_route = 'uts_final';
            } else {
                $data_kelas[$key]->final_route = 'uas_final';
            }
        }
        $this->load->view('dosen/penilaian/V_choose_final', array('data' => $data_kelas));
    }

    public function penilaian_revisi() {
        $kode_dosen = $this->session->userdata('kode_dosen');
        $tahun_akademik = tahun_akademik();
        $data_kelas_ampu = $this->dosenakademikservice->getKelasAmpuWithUpdate($kode_dosen, $tahun_akademik->kode_tahun_akademik);
        foreach ($data_kelas_ampu as $value) {
            if (!$value->cek) {
                $this->penilaianrevisiservice->insertDummyUpdateKelas(array('id_kelas' => $value->kelas_id, 'level' => '1', 'status' => '4'));
            }
        }
        $this->load->view('dosen/template/V_main', array(
            'content'        => 'dosen/penilaian/V_penilaian_revisi',
            'judul'          => 'Penilaian',
            'a_penilaian'    => 'active',
            'data'           => $data_kelas_ampu,
            'tahun_akademik' => $this->m_tahun_akademik->get(),
            'setting'        => $this->dosenakademikservice->getSettingKuisioner(),
            'chat_id'        => $this->dosenakademikservice->getChatIdDosen($kode_dosen),
            'get_kode_ta'    => $tahun_akademik->kode_tahun_akademik,
        ));
    }

    public function choose_revisi() {
        $kode_tahun_akademik = $this->input->post('kode_nilai_akademik') ?: ta_kode();
        $data = $this->penilaianrevisiservice->prepareChooseRevisiData($this->session->userdata('kode_dosen'), $kode_tahun_akademik);
        $this->load->view('dosen/penilaian/V_choose_revisi', $data);
    }

    public function nilai_mahasiswa_uas_revisi($kelas_id, $ta = null) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $this->session->set_userdata(array('sess_kelas_id' => $kelas_id));
        $data = $this->penilaianrevisiservice->prepareHalamanRevisiData($kelas_id, $ta);
        $data['content'] = 'dosen/penilaian/V_nilai_revisi';
        $this->load->view('dosen/template/V_main', $data);
    }

    public function revisi_final($kelas_id, $ta = null) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $this->session->set_userdata(array('sess_kelas_id' => $kelas_id));
        $data = $this->penilaianrevisiservice->prepareHalamanRevisiData($kelas_id, $ta);
        $data['content'] = 'dosen/penilaian/V_nilai_revisi_final';
        $this->load->view('dosen/template/V_main', $data);
    }

    function nilai_revisi() {
        try {
            $id = $this->input->POST('id');
            $kelas = $this->input->POST('kelas');
            $level = $this->input->POST('level');
            if (!$this->_authorize_kelas($kelas, true)) return;

            $res = $this->penilaianrevisiservice->simpanNilaiRevisi(
                $id,
                $kelas,
                $level,
                (float) $this->input->POST('harian'),
                (float) $this->input->POST('uts'),
                (float) $this->input->POST('uas')
            );
            echo json_encode($res);
        } catch (\Exception $e) {
            echo json_encode(array('status' => false, 'error' => $e->getMessage()));
        }
    }

    public function revisi_dosen_selesai() {
        $kelas = $this->input->POST('kelas');
        $jum = $this->input->POST('jum');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas, true)) return;
        $res = $this->penilaianrevisiservice->selesaikanRevisiDosen($kelas, $jum, $level, function ($key) {
            return $this->input->POST($key);
        });
        echo json_encode($res);
    }

    public function revisi_dosen_update($id) {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('dosen/penilaian/nilai_mahasiswa_uas_revisi/' . $id);
            return;
        }
        if (!$this->_authorize_kelas($id)) return;
        $this->penilaianrevisiservice->updateDosenKelasRevisi($id);
        redirect('dosen/penilaian/nilai_mahasiswa_uas_revisi/' . $id);
    }

    public function revisi_new_penilaian() {
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas, true)) return;
        $this->penilaianrevisiservice->insertDummyUpdateKelas(array(
            'id_kelas'     => $kelas,
            'level'        => $level + 1,
            'status'       => '4',
            'status_dosen' => 'T',
            'status_prodi' => 'T',
            'status_dekan' => 'T',
        ));
        echo json_encode(array('status' => 'success'));
    }

    public function revisi_pebatalan_penilaian() {
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas, true)) return;
        $this->penilaianrevisiservice->deleteDummyUpdateKelas($kelas, $level);
        $this->penilaianrevisiservice->deleteDummyUpdateNilai($kelas, $level);
        echo json_encode(array('status' => 'success'));
    }

    public function revisi_nilai_mahasiswa($ta = null) {
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas)) return;
        $data['data'] = $this->penilaianrevisiservice->prepareRevisiMahasiswaList($kelas, $level, $ta);
        $this->load->view('dosen/penilaian/V_revisi_nilai_mahasiswa', $data);
    }

    public function revisi_ket() {
        $id = $this->input->POST('id');
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        if (!$this->_authorize_kelas($kelas, true)) return;

        $data = $this->penilaianrevisiservice->getDummyUpdateNilaiKet($id, $kelas, $level);
        if (!$data) {
            $data = $this->penilaianrevisiservice->getDummyUpdateNilaiKetPrev($id, $kelas, $level);
        }
        echo json_encode($data);
    }

    public function revisi_ket_val() {
        $id = $this->input->POST('id');
        $kelas = $this->input->POST('kelas');
        $level = $this->input->POST('level');
        $ket = $this->input->POST('ket');
        if (!$this->_authorize_kelas($kelas, true)) return;

        $result = $this->penilaianrevisiservice->simpanKeteranganRevisi($id, $kelas, $level, $ket);
        echo json_encode(array('status' => $result));
    }

    public function excel($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $filename = 'data_nilai ' . $kelas_id;
        $kelas_mahasiswa = $this->penilaianrevisiservice->getExcelMahasiswa($kelas_id);
        $persentase = $this->penilaianrevisiservice->getPersentaseFrom('persentasi_nilai_dosen', $kelas_id);
        if (!$persentase) {
            $this->session->set_flashdata('fail_download', 'Tidak Dapar Mendownload Excel Anda Harus Mengisi <b>Presentasi Penilaian</b> Terlebih Dahulu');
            redirect(safe_referer(site_url('dosen')));
        }

        require_once FCPATH . 'vendor/autoload.php';
        $excel = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $excel->setActiveSheetIndex(0);
        $sheet = $excel->getActiveSheet();

        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'Nim'); $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->setCellValue('C1', 'Nama Mahasiswa'); $sheet->getColumnDimension('C')->setWidth(30);
        $sheet->setCellValue('D1', 'Harian');
        $sheet->setCellValue('E1', 'UTS');
        $sheet->setCellValue('F1', 'UAS');
        $sheet->setCellValue('G1', 'Nilai Akhir');
        $sheet->setCellValue('H1', 'Grade');
        $sheet->setCellValue('I1', 'Keterangan');

        $row = 2;
        foreach ($kelas_mahasiswa as $key => $value) {
            $sheet->setCellValue('A' . $row, $key + 1);
            $sheet->setCellValue('B' . $row, $value->nim);
            $sheet->setCellValue('C' . $row, $value->nama_mahasiswa);
            $sheet->setCellValue('D' . $row, '');
            $sheet->setCellValue('E' . $row, '');
            $sheet->setCellValue('F' . $row, '');
            $sheet->setCellValue('G' . $row, '=ROUND(D' . $row . '*' . $persentase->nilai_harian . '/100+E' . $row . '*' . $persentase->nilai_uts . '/100+F' . $row . '*' . $persentase->nilai_uas . '/100,1)');
            $sheet->setCellValue('H' . $row, '=IF(G' . $row . '>=81,"A",IF(G' . $row . '>=71,"B+",IF(G' . $row . '>=66,"B",IF(G' . $row . '>=61,"C",IF(G' . $row . '>=50,"C+",IF(G' . $row . '>=40,"D","E"))))))');
            $sheet->setCellValue('I' . $row, '=IF(G' . $row . '>=81,"Sempurna",IF(G' . $row . '>=71,"Baik",IF(G' . $row . '>=66,"Baik",IF(G' . $row . '>=61,"Cukup",IF(G' . $row . '>=50,"Cukup",IF(G' . $row . '>=40,"Kurang","Kurang"))))))');
            $row++;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$filename.xlsx\"");
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($excel);
        $writer->save('php://output');
        exit;
    }

    public function import_excel($kelas, $level) {
        if (!$this->_authorize_kelas($kelas)) return;
        if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] != 0) {
            $this->session->set_flashdata('fail_download', 'Tidak DapaT Mengupload Excel Anda');
            redirect(safe_referer(site_url('dosen')));
            return;
        }
        $ext = strtolower(pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('xlsx', 'xls'), true)) {
            $this->session->set_flashdata('fail_download', 'Format file harus .xlsx atau .xls');
            redirect(safe_referer(site_url('dosen')));
            return;
        }

        $this->penilaianrevisiservice->importExcelRevisi($kelas, $level, $_FILES['file_excel']['tmp_name'], $ext);
        $this->session->set_flashdata('success', 'Data Berhasil di Import');
        redirect(safe_referer(site_url('dosen')));
    }

    public function uts_final($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data_kelas = $this->dosenakademikservice->getKelasById($kelas_id);
        if (!$data_kelas) {
            show_error('Data kelas tidak ditemukan.');
        }
        $this->session->set_userdata(array('sess_kelas_id' => $kelas_id));
        $this->load->view('dosen/template/V_main', array(
            'content'          => 'dosen/penilaian/V_input_penilaian_uts_final',
            'judul'            => 'Penilaian Mahasiswa',
            'a_penilaian'      => 'active',
            'data'             => $this->dosenakademikservice->getNilaiMahasiswaUts($kelas_id),
            'data_kelas'       => $data_kelas,
            'exp'              => false,
            'kelas_id'         => $kelas_id,
            'persentasi_nilai' => $this->dosenakademikservice->getPersentasiNilai($kelas_id),
        ));
    }

    public function uas_final($kelas_id) {
        if (!$this->_authorize_kelas($kelas_id)) return;
        $data = $this->prepareNilaiMahasiswaUasData($kelas_id, false);
        $data['content'] = 'dosen/penilaian/V_input_penilaian_uas_final';
        $this->load->view('dosen/template/V_main', $data);
    }
}
