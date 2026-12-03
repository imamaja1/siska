<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Krs extends Mahasiswa_Controller
{
    public $data_matakuliah;
    public $semester;
    public $status_pendaftaran;
    public $paket;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
            'jurusan/m_tahun_akademik',
            'jurusan/kurikulum/m_data_kurikulum',
            'akademik/Krs_model',
            'akademik/Mahasiswa_model',
        ));
        $this->load->service('MahasiswaService');
        $this->load->service('MahasiswaKrsService');
        $this->load->service('AkademikCalculatorService');
        $this->semester = $this->semester_saat_ini();
        $this->cek_kuisioner();
    }

    private function pastikan_periode_krs_buka()
    {
        $res = $this->mahasiswakrsservice->cekAksesPeriodeKrs($this->session->userdata('nim'));
        if (!$res['allowed']) {
            $this->session->set_flashdata('info', '<div class="callout callout-danger flat">
                <h4><i class="fa fa-calendar-times-o"></i> Akses Pengisian / Perubahan KRS Ditutup!</h4>
                <p>' . $res['akses']['msg'] . '</p>
            </div>');
            redirect($res['redirect']);
        }
        return $res['akses'];
    }

    public function old($semester)
    {
        $data = $this->mahasiswakrsservice->prepareOldKrsData(
            $this->session->userdata('nim'),
            $this->session->userdata('kode_program_studi'),
            $this->session->userdata('nama_mahasiswa'),
            $semester,
            $this->semester
        );
        if (!$data) {
            redirect('mahasiswa/krs');
            return;
        }
        $this->load->view('mahasiswa/template/V_main', $data);
    }

    public function index()
    {
        $nim = $this->session->userdata('nim');
        $tahun_akademik = $this->m_tahun_akademik->get_aktif();
        if ($this->Krs_model->cek_krs_exis($nim, $tahun_akademik) === null) {
            $this->pastikan_periode_krs_buka();
        }

        $starter = $this->starter();
        $res = $this->mahasiswakrsservice->prepareIndexData(
            $nim,
            $this->session->userdata('kode_nama_kurikulum'),
            $this->session->userdata('kode_program_studi'),
            $this->session->userdata('nama_mahasiswa'),
            $this->semester,
            $starter
        );
        if (!empty($res['redirect'])) {
            redirect($res['redirect']);
            return;
        }
        $this->load->view('mahasiswa/template/V_main', $res['data']);
    }

    public function starter()
    {
        $res = $this->mahasiswakrsservice->resolveStarterData(
            $this->session->userdata('nim'),
            $this->session->userdata('kode_nama_kurikulum'),
            $this->semester
        );
        if (!$res['ok']) {
            $this->session->set_flashdata('info', $res['flash']);
            redirect($res['redirect']);
            return $res;
        }
        $this->status_pendaftaran = $res['status_pendaftaran'];
        $this->paket = $res['paket'];
        $this->data_matakuliah = $res['data_matakuliah'];
        if (!empty($res['redirect'])) {
            redirect($res['redirect']);
        }
        return $res;
    }

    public function simpan_krs()
    {
        $this->pastikan_periode_krs_buka();
        $nim = $this->session->userdata('nim');
        $mhs = $this->Mahasiswa_model->get($nim);
        $status_pendaftaran = $mhs ? $mhs->status_pendaftaran : $this->status_pendaftaran;

        $res = $this->mahasiswakrsservice->simpanKrsBaru(
            $nim,
            $this->input->post('baru'),
            $this->input->post('ulang'),
            $status_pendaftaran,
            $this->semester
        );
        if (!empty($res['flash'])) {
            $this->session->set_flashdata('info', $res['flash']);
        }
        redirect($res['redirect']);
    }

    public function edit_krs()
    {
        $this->pastikan_periode_krs_buka();
        $starter = $this->starter();
        $res = $this->mahasiswakrsservice->prepareEditKrsData(
            $this->session->userdata('nim'),
            $this->session->userdata('kode_program_studi'),
            $this->session->userdata('nama_mahasiswa'),
            $this->semester,
            $starter
        );
        if (!empty($res['redirect'])) {
            $this->session->set_flashdata('info', $res['flash']);
            redirect($res['redirect']);
            return;
        }
        $this->load->view('mahasiswa/template/V_main', $res['data']);
    }

    public function cek_prasyarat2()
    {
        $re = $this->mahasiswakrsservice->cekPrasyarat(
            $this->session->userdata('nim'),
            $this->session->userdata('kode_nama_kurikulum'),
            $this->status_pendaftaran,
            $this->semester,
            1785
        );
        echo json_encode($re);
    }

    public function cek_prasyarat()
    {
        $re = $this->mahasiswakrsservice->cekPrasyarat(
            $this->session->userdata('nim'),
            $this->session->userdata('kode_nama_kurikulum'),
            $this->status_pendaftaran,
            $this->semester,
            $this->input->post('id_matakuliah')
        );
        echo json_encode($re);
    }

    public function maksimum_sks()
    {
        return $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa(
            $this->session->userdata('nim'),
            $this->semester,
            $this->status_pendaftaran
        );
    }

    public function maksimum_sks_lalu($tahun_akademik, $semester)
    {
        return $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa(
            $this->session->userdata('nim'),
            $semester,
            $this->status_pendaftaran,
            $tahun_akademik
        );
    }

    public function semester_saat_ini()
    {
        return $this->akademikcalculatorservice->hitungSemesterAktif($this->session->userdata('nim'));
    }

    public function get_krs_matakuliah_pilihan($kode_kompetensi, $matakuliah_pilihan)
    {
        return $this->mahasiswakrsservice->buildKrsGabungan(
            $this->session->userdata('kode_nama_kurikulum'),
            $kode_kompetensi
        );
    }

    public function coba_krs_pilihan($kode_kompetensi = null)
    {
        return $this->mahasiswakrsservice->buildKrsPilihan(
            $this->session->userdata('kode_nama_kurikulum'),
            $kode_kompetensi
        );
    }

    public function status_perkuliahan()
    {
        $this->load->model('keuangan/Status_perkuliahan_model');
        return $this->Status_perkuliahan_model->cek_status_aktif_mahasiswa(
            $this->session->userdata('nim'),
            $this->m_tahun_akademik->get_aktif()
        );
    }

    public function simpan_ubah()
    {
        $this->pastikan_periode_krs_buka();
        $nim = $this->session->userdata('nim');
        $mhs = $this->Mahasiswa_model->get($nim);
        $status_pendaftaran = $mhs ? $mhs->status_pendaftaran : $this->status_pendaftaran;

        $res = $this->mahasiswakrsservice->ubahKrs(
            $nim,
            $this->input->post('baru'),
            $this->input->post('ulang'),
            $status_pendaftaran,
            $this->semester
        );
        if (!$res['ok']) {
            $this->session->set_flashdata('info', $res['flash']);
        }
        redirect($res['redirect']);
    }

    public function matakuliah_awal()
    {
        $this->pastikan_periode_krs_buka();
        $nim = $this->session->userdata('nim');
        $tahun_akademik = $this->m_tahun_akademik->get_aktif();

        $data = $this->mahasiswakrsservice->buildCommonMeta(
            $nim,
            $this->session->userdata('kode_program_studi'),
            $this->session->userdata('nama_mahasiswa'),
            $tahun_akademik,
            $this->semester
        );
        $data['judul'] = 'KRS Semester ' . $this->semester;
        $data['matakuliah_awal'] = $this->m_data_kurikulum->get_matakuliah_awal($this->session->userdata('kode_nama_kurikulum'));
        $data['content'] = 'mahasiswa/V_Krs_one';

        $this->load->view('mahasiswa/template/V_main', $data);
    }

    public function add_one()
    {
        $this->pastikan_periode_krs_buka();
        $nim = $this->session->userdata('nim');
        $mhs = $this->Mahasiswa_model->get($nim);
        $status_pendaftaran = $mhs ? $mhs->status_pendaftaran : $this->status_pendaftaran;

        $res = $this->mahasiswakrsservice->simpanMatakuliahAwal(
            $nim,
            $this->input->post('id_matakuliah'),
            $status_pendaftaran,
            $this->semester
        );
        if (!empty($res['flash'])) {
            $this->session->set_flashdata('info', $res['flash']);
        }
        redirect($res['redirect']);
    }

    public function cek_makul_transfer()
    {
        return $this->mahasiswakrsservice->cekMakulTransfer(
            $this->session->userdata('nim'),
            $this->session->userdata('kode_nama_kurikulum')
        );
    }

    public function cek_kuisioner()
    {
        $alert = $this->mahasiswakrsservice->cekKuisionerDanBlock($this->session->userdata('nim'));
        if ($alert) {
            $this->session->set_flashdata('info', $alert['flash']);
            redirect($alert['redirect']);
        }
    }

    public function cetak()
    {
        $nim = $this->session->userdata('nim');
        $data = $this->mahasiswakrsservice->prepareCetakData($nim, $this->semester, $this->status_pendaftaran);
        if (!$data) {
            return;
        }
        $this->renderCetakKrsPdf($nim, $data);
    }

    public function cetak_lalu($tahun_akademik, $semester)
    {
        $nim = $this->session->userdata('nim');
        $data = $this->mahasiswakrsservice->prepareCetakData($nim, $semester, $this->status_pendaftaran, $tahun_akademik);
        if (!$data) {
            $this->session->set_flashdata('info', '<div class="callout callout-danger">
                <h4><i class="fa fa-ban"></i> Error!</h4>
                <p>Data mahasiswa atau program studi tidak ditemukan.</p>
              </div>');
            redirect('mahasiswa/krs');
            return;
        }
        $this->renderCetakKrsPdf($nim, $data);
    }

    private function renderCetakKrsPdf($nim, array $data)
    {
        $header = $this->load->view('admin/akademik/krs/V_header_krs', $data, TRUE);
        $content = $this->load->view('admin/akademik/krs/V_cetak_krs', $data, true);

        $this->load->library('pdf');
        $this->pdf->reinitialize(['mode' => 'win-1252', 'format' => 'Folio', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 42, 'margin_bottom' => 20, 'margin_header' => 3, 'margin_footer' => 3]);
        $mpdf = $this->pdf;
        $mpdf->SetHeader($header);
        $mpdf->WriteHTML($content);
        $mpdf->defaultheaderline = true;
        $mpdf->Output("KRS - $nim - {$data['nama_mahasiswa']} - Semester {$data['semester']}.pdf", 'D');
    }

    public function cek_nik()
    {
        return $this->mahasiswakrsservice->cekNikValid($this->session->userdata('nim'));
    }

    public function print_view()
    {
        $data = $this->mahasiswakrsservice->preparePrintViewData($this->session->userdata('nim'), $this->status_pendaftaran);
        $this->load->view('admin/akademik/krs/print_view', $data);
    }

    public function print_view_lalu($ta, $semester)
    {
        $data = $this->mahasiswakrsservice->preparePrintViewData($this->session->userdata('nim'), $this->status_pendaftaran, $semester, $ta);
        if (!empty($data['error'])) {
            $this->session->set_flashdata('info', '<div class="callout callout-warning">
                <h4><i class="fa fa-warning"></i> Informasi!</h4>
                <p>KRS yang diminta tidak dapat dicetak.</p>
              </div>');
            redirect('mahasiswa/krs');
            return;
        }
        $this->load->view('admin/akademik/krs/print_view', $data);
    }
}
