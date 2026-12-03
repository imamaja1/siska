<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Khs extends Mahasiswa_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
                'jurusan/m_tahun_akademik',
                'jurusan/program_studi/Nama_jurusan_model',
                'jurusan/program_studi/Jenjang_model',
                'jurusan/program_studi/Kode_jurusan_model',
                'jurusan/program_studi/Ketua_jurusan_model',
                'jurusan/Perwalian_model',
                'akademik/Khs_model',
                'akademik/Krs_model',
                'kuisioner/kuisioner_model',
        ));
        $this->load->service('MahasiswaService');
        $this->load->service('AkademikCalculatorService');

        if ($this->semester_saat_ini() == 1) {
            $this->session->set_flashdata('info', '<div class="callout callout-info">
                <h4><i class="fa fa-info-circle"></i> Informasi!</h4>

                <p>Mohon Maaf, Untuk Mahasiswa Semester 1 Halaman KHS hanya dapat diakses setelah nilai UAS keluar.</p>
              </div>');

            redirect('home/access_denied');
        }

        $this->cek_kuisioner();
      	$this->block();
    }
	function block(){
      	$nim = $this->session->userdata('nim');
    		$block = $this->mahasiswaservice->getBlockByNim($nim);
        if ($block) {
            $this->session->set_flashdata('info', '<div class="callout callout-danger">
            <h4><i class="fa fa-ban"></i> Perhatian!</h4>

            <p><span style="font-size: 12pt"> Anda tidak bisa mengakses halaman ini, Silahkan hubungi bagian <b>Keuangan</b> terkait dengan pembayaran yang mungkin belum anda bayar. Adapun kemungkinan pembayaran yang belum anda lunasi sebagai berikut</span></p>
            <ul>
                <li>Pembayaran DPP</li>
                <li>Dispensasi Pembayaran SPP</li>
                <li>Dispensasi Pembayaran SKS</li>
                <li>DLL.</li>
            </ul>
            <p style="font-size: 12pt">Untuk info lebih jelasnya silahkan hubungi bagian <b>Keuangan</b>. Terimakasih.</p>
          </div>');

            redirect('home/Access_denied');
        }

    }
    function index($semester = null)
    {
        $nim = $this->session->userdata('nim');
        $kode_jenjang = substr($nim, 4, 1);
        $kode_jurusan = substr($nim, 2, 2);
        $angkatan = substr($nim, 0, 2);
        $kode_nama_kurikulum = kode_nama_kurikulum($nim);
        $tahun_akademik = $this->m_tahun_akademik->get_aktif() - 1;
        $kode_tahun_akademik = $this->m_tahun_akademik->get_aktif();
        $data['kode_krs'] = $this->mahasiswaservice->getKrsListForKhs($nim, $kode_tahun_akademik);
        $kode_program_studi = $this->session->userdata('kode_program_studi');

        if ($semester !== null && $semester !== '') {
            // Pilih berdasarkan nomor semester (URL bersih: /mahasiswa/khs/index/{semester})
            $kode_krs = $this->mahasiswaservice->getKodeKrsBySemester($nim, $semester, $kode_tahun_akademik);
        } else {
            // Default: semester terakhir yang sudah mengisi KRS (nilai null tetap dihitung sebagai E)
            $kode_krs = $this->mahasiswaservice->getKodeKrsTerakhir($nim, $kode_tahun_akademik, false);
        }
        if (empty($kode_krs)) {
            $kode_krs = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
        }

//Generate
        $semester = $this->mahasiswaservice->getSemesterByKodeKrs($kode_krs);
        if ($semester) {
            $data_krs = $this->Khs_model->khs($kode_krs);

            $data_penilaian = data_penilaian($nim, $semester->semester);
            $khs['sksn'] = 0;
            $khs['total_sks'] = 0;
            $khs['total_bobot'] = 0;
            $i = 0;
            foreach ($data_krs as $row) {
                $khs['krs'] = $row->kode_krs;
                $khs['nim'] = $row->nim;
                $khs['nama_mahasiswa'] = $row->nama_mahasiswa;
                $khs['tahun_akademik'] = $this->m_tahun_akademik->get_byid($row->kode_tahun_akademik);
                $khs['semester'] = $row->semester;
                $khs['kurikulum'] = nama_kurikulum_nama($nim);
                $khs['data_nilai'][$i]['kode_matakuliah'] = $row->kode_matakuliah;
                $khs['data_nilai'][$i]['nama_matakuliah'] = $row->nama_matakuliah;
                $khs['data_nilai'][$i]['sks'] = $row->sks;
                $calc = $this->akademikcalculatorservice->hitungSksn($row->nilai_akhir, $row->sks, (array) $data_penilaian, '-', true);
                $khs['data_nilai'][$i]['grade'] = $calc['grade'];
                $khs['data_nilai'][$i]['sksn'] = $calc['sksn'];
                $khs['total_sks'] += $khs['data_nilai'][$i]['sks'];
                $khs['sksn'] = $khs['sksn'] + $khs['data_nilai'][$i]['sksn'];
                $khs['nama_jenjang'] = $this->Jenjang_model->get_nama_bykode($kode_jenjang);
                $khs['nama_jurusan'] = $this->Kode_jurusan_model->get_nama_bykode($kode_jurusan);
                $khs['kaprodi'] = $this->Ketua_jurusan_model->get_kaprodi($kode_program_studi);

                $i++;
                $data['judul'] = "KHS | Semester " . $row->semester;
            }
        } else {
            $khs = [];
        }
        $data['content'] = "mahasiswa/V_Khs";
        $data['data'] = $khs;
        $data['prodi'] = $this->Nama_jurusan_model->get_prodi_by_nim($nim);
        $dosen_wali = $this->Perwalian_model->get_perwalian_by_nim($nim);
        $data['dosen_wali'] = !empty($dosen_wali) && is_object($dosen_wali) ? $dosen_wali->nama_dosen : '-';
        $data['hide_page_header'] = true;

        $this->load->view("mahasiswa/template/V_main", $data);
    }

    function semester_saat_ini()
    {
        return $this->akademikcalculatorservice->hitungSemesterAktif($this->session->userdata('nim'));
    }

    public function cek_kuisioner()
    {
        $kode_tahun_akademik = $this->m_tahun_akademik->get_aktif();
        $nim = $this->session->userdata('nim');
        $status_kuisioner = $this->kuisioner_model->get_setting();
        $cek_pengisian = $this->kuisioner_model->get_matakuliah_kuisioner($nim, $kode_tahun_akademik);

        $axis = $this->kuisioner_model->layanan_axis($nim);
        if ($status_kuisioner == 'A' && !$this->mahasiswaservice->isMahasiswaBaru($nim)) {
//            sementara

            if (count($cek_pengisian) > 0 || !$axis){

                $this->session->set_flashdata('info',
                        '<div class="callout callout-info">
                    <h4><i class="fa fa-info-circle"></i> Information!</h4>
                    <p>Silahkan melakukan pengisian kuisioner proses belajar mengajar (PBM) dan kuisioner kepuasan pelayanan untuk bisa melakukan pengaksesan <strong>KHS</strong> .</p>
                    </div>');

                redirect(site_url('mahasiswa/kuisioner'));
            }
        }
    }

    public function cetak($kode_krs, $nim) {
        if ($nim != $this->session->userdata('nim')) {
            redirect('home/access_denied');
        }
        $get_semester = $this->mahasiswaservice->getSemesterByKodeKrs($kode_krs);
        if (!$get_semester) { redirect('home/access_denied'); }
      	$ta = $this->mahasiswaservice->getTahunAkademikById($get_semester->kode_tahun_akademik);
        if (!$ta) { redirect('home/access_denied'); }

        $semester = $get_semester->semester;

        $program_studi = get_kode_prodi($nim);
        if (!$program_studi) { redirect('home/access_denied'); }

        $data_krs = $this->Khs_model->khs($kode_krs);
        $data_penilaian = data_penilaian($nim, $semester);

        $khs['sksn'] = 0;
        $khs['total_sks'] = 0;
        $khs['total_bobot'] = 0;
        $khs['kaprodi'] = null;
        $khs['maksimum_sks'] = 0;

       	$khs['nim'] = $nim;
        $khs['nama_mahasiswa'] = $this->mahasiswaservice->getNamaMahasiswa($nim);
        $khs['tahun_akademik'] = $ta->tahun_akademik;
        $khs['semester'] = $semester;

        $i = 0;
        foreach ($data_krs as $row) {
            $khs['nim'] = $nim;

            $khs['kurikulum'] = nama_kurikulum_nama($nim);
            $khs['data_nilai'][$i]['kode_matakuliah'] = $row->kode_matakuliah;
            $khs['data_nilai'][$i]['nama_matakuliah'] = $row->nama_matakuliah;
            $khs['data_nilai'][$i]['sks'] = $row->sks;
            $khs['data_nilai'][$i]['tb'] = $row->tidak_berhak;
            $calc = $this->akademikcalculatorservice->hitungSksn($row->nilai_akhir, $row->sks, (array) $data_penilaian, '-', true);
            $khs['data_nilai'][$i]['grade'] = $calc['grade'];
            $khs['data_nilai'][$i]['sksn'] = $calc['sksn'];
            $khs['total_sks'] += $khs['data_nilai'][$i]['sks'];
            $khs['sksn'] = $khs['sksn'] + $khs['data_nilai'][$i]['sksn'];

            $khs['kaprodi'] = $this->Ketua_jurusan_model->get_kaprodi($program_studi->kode_program_studi);
            $khs['maksimum_sks'] = $this->maksimum_sks($nim, $row->kode_tahun_akademik, $program_studi->kode_program_studi);

            $i++;
        }
        $nik = bodo_kop($nim)['nik'];
        $data['data'] = $khs;
        $data['prodi'] = $program_studi;
        $khsssssss = $this->mahasiswaservice->getDosenByNik($nik);
        $data['signature'] = $khsssssss ? $khsssssss->signature : null;

        $namafile = $nim . "-KHS.pdf";
        $this->load->library('pdf');
        $this->pdf->reinitialize(['mode' => 'win-1252', 'format' => 'Folio', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 38, 'margin_bottom' => 20, 'margin_header' => 5, 'margin_footer' => 5]);
        $mpdf = $this->pdf;
        $html = $this->load->view('admin/akademik/khs/Cetak', $data, true);
        $header = $this->load->view('admin/akademik/khs/Header_khs',$data,TRUE);
        $mpdf->SetHTMLHeader($header);
        $mpdf->WriteHTML($html);
        $mpdf->Output($namafile, "D");
    }
    public function maksimum_sks($nim, $tahun_akademik, $kode_program_studi) {

        $kode_krs = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);

        $get_semester = $this->mahasiswaservice->getSemesterByKodeKrs($kode_krs);
        if (!$get_semester) { redirect('home/access_denied'); }

        $data_penilaian = data_penilaian($nim, $get_semester->semester);
        $data_krs = $this->Khs_model->khs($kode_krs);
        $ips = $this->akademikcalculatorservice->hitungIpsDariDataKrs((array) $data_krs, (array) $data_penilaian, true);
        return $this->akademikcalculatorservice->getBebanSksDariIps($ips);
    }
    public function print_view($kode_krs, $nim) {
        if ($nim != $this->session->userdata('nim')) {
            redirect('home/access_denied');
        }

        $get_semester = $this->mahasiswaservice->getSemesterByKodeKrs($kode_krs);
        if (!$get_semester) { redirect('home/access_denied'); }
      	$ta = $this->mahasiswaservice->getTahunAkademikById($get_semester->kode_tahun_akademik);
        if (!$ta) { redirect('home/access_denied'); }
        $semester = $get_semester->semester;
        $program_studi = get_kode_prodi($nim);
        if (!$program_studi) { redirect('home/access_denied'); }

        $data_krs = $this->Khs_model->khs($kode_krs);
        $data_penilaian = data_penilaian($nim, $semester);

        $khs['sksn'] = 0;
        $khs['total_sks'] = 0;
        $khs['total_bobot'] = 0;
        $khs['kaprodi'] = null;
        $khs['maksimum_sks'] = 0;

       	$khs['nim'] = $nim;
        $khs['nama_mahasiswa'] = $this->mahasiswaservice->getNamaMahasiswa($nim);
        $khs['tahun_akademik'] = $ta->tahun_akademik;
        $khs['semester'] = $semester;

        $i = 0;
        foreach ($data_krs as $row) {
            $khs['nim'] = $nim;

            $khs['kurikulum'] = nama_kurikulum_nama($nim);
            $khs['data_nilai'][$i]['kode_matakuliah'] = $row->kode_matakuliah;
            $khs['data_nilai'][$i]['nama_matakuliah'] = $row->nama_matakuliah;
            $khs['data_nilai'][$i]['sks'] = $row->sks;
            $khs['data_nilai'][$i]['tb'] = $row->tidak_berhak;
            $calc = $this->akademikcalculatorservice->hitungSksn($row->nilai_akhir, $row->sks, (array) $data_penilaian, '-', true);
            $khs['data_nilai'][$i]['grade'] = $calc['grade'];
            $khs['data_nilai'][$i]['sksn'] = $calc['sksn'];
            $khs['total_sks'] += $khs['data_nilai'][$i]['sks'];
            $khs['sksn'] = $khs['sksn'] + $khs['data_nilai'][$i]['sksn'];
            $khs['kaprodi'] = $this->Ketua_jurusan_model->get_kaprodi($program_studi->kode_program_studi);
            $khs['maksimum_sks'] = $this->maksimum_sks($nim, $row->kode_tahun_akademik, $program_studi->kode_program_studi);

            $i++;
        }

        $data['data'] = $khs;
        $data['prodi'] = $program_studi;
        $this->load->view('admin/akademik/khs/print_view', $data);
    }
}