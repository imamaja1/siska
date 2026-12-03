<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Status_perkuliahan extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();

        $this->load->model(array(
            'jurusan/m_tahun_akademik',
            'jurusan/program_studi/Nama_jurusan_model',
            'jurusan/program_studi/Jenjang_model',
            'jurusan/program_studi/Kode_jurusan_model',
            'jurusan/Perwalian_model',
            'keuangan/Status_perkuliahan_model',
            'akademik/Mahasiswa_model',
        ));
        $this->load->helper(array('cookie'));
        $this->load->service('KeuanganService');
    }

    private function _set_ta_cookie($name, $value)
    {
        $is_secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on');
        $this->input->set_cookie(array(
            'name'     => $name,
            'value'    => (string) $value,
            'expire'   => 60 * 15,
            'path'     => '/',
            'secure'   => $is_secure,
            'httponly' => TRUE,
            'samesite' => 'Lax',
        ));
    }

    public function index()
    {
        if (is_null(get_cookie('kode_tahun_akademik'))){
            $ta = tahun_akademik();
            if (!empty($ta)) {
                $this->_set_ta_cookie('kode_tahun_akademik', $ta->kode_tahun_akademik);
                $this->_set_ta_cookie('tahun_akademik', $ta->tahun_akademik);
                $this->_set_ta_cookie('semester', $ta->semester);
            }
        }
        $data['content'] = 'admin/keuangan/V_status_perkuliahan';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Status Perkuliahan";
        $data['judul_sub_judul'] = '';
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();
        $data['tahun_angkatan'] = $this->m_tahun_akademik->tahun_angkatan();
        $data['nama_jurusan'] = $this->Nama_jurusan_model->get();

        $this->load->view('admin/template/V_main', $data);
    }

    public function filter()
    {

        $kode_tahun_akademik = $this->input->post('tahun_akademik');
        $tahun_angkatan = $this->input->post('angkatan');
        $kode_program_studi = $this->input->post('prodi');

        $data_sess = array(
            'tahun_akademik_sess' => $kode_tahun_akademik,
            'tahun_angkatan_sess' => $tahun_angkatan,
            'kode_prodi_sess' => $kode_program_studi,
        );
        $this->session->set_userdata($data_sess);

        redirect(site_url('admin/keuangan/Status_perkuliahan/tampil_filter'));
    }

    public function filter1()
    {

        $tahun_angkatan = $this->input->post('angkatan');
        $kode_program_studi = $this->input->post('prodi');

        redirect(site_url('admin/keuangan/Status_perkuliahan/tampil_filter1/' . $tahun_angkatan . '/' . $kode_program_studi));
    }

    public function tampil_filter()
    {
        $kode_tahun_akademik = $this->session->userdata('tahun_akademik_sess');
        $tahun_angkatan = $this->session->userdata('tahun_angkatan_sess');
        $kode_prodi = $this->session->userdata('kode_prodi_sess');

        $data['content'] = 'admin/keuangan/V_mahasiswa_status';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Status Perkuliahan";
        $data['data'] = $this->Status_perkuliahan_model->filter($kode_tahun_akademik, $tahun_angkatan, $kode_prodi);

        $this->load->view('admin/template/V_main', $data);
    }

    public function tampil_filter1($tahun_angkatan, $kode_program_studi)
    {
        $data['content'] = 'admin/keuangan/V_tambah_status';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Status Perkuliahan";
        $tahun_akademik = get_cookie('kode_tahun_akademik');
        $data['data'] = $this->Status_perkuliahan_model->filter1($tahun_angkatan, $kode_program_studi, $tahun_akademik);

        $param = array(
            'tahun_angkatan' => $tahun_angkatan,
            'kode_program_studi' => $kode_program_studi
        );

        $this->session->set_userdata($param);

        $this->load->view('admin/template/V_main', $data);
    }

    public function tambah_status_semua()
    {

        $param = $this->input->post('cekbox');
        $status = $this->input->post('status');
        if (!is_array($param) || empty($param)) {
            $this->session->set_flashdata('info', '<div class="alert alert-warning alert-dismissible">Pilih minimal satu mahasiswa terlebih dahulu.</div>');
            redirect(safe_referer(site_url('admin/keuangan/status_perkuliahan')));
            return;
        }

        $semester = get_cookie('semester');
        $tahun_akademik = substr(get_cookie('tahun_akademik'),2,2);
        $kode_tahun_akademik = get_cookie('kode_tahun_akademik');

        $tahun_angkatan = $this->session->userdata('tahun_angkatan');
        $kode_program_studi = $this->session->userdata('kode_program_studi');

        if ($semester == 0) {
            $sem = ($tahun_akademik - $tahun_angkatan) * 2 + 2;
        } else {
            $sem = ($tahun_akademik - $tahun_angkatan) * 2 + 1;
        }

        foreach ($param as $value) {
            if (semester_masuk_genap($value)) {
                $sem_value = $sem - 1;
            } else {
                $sem_value = $sem;
            }
            $data = array(
                'kode_tahun_akademik' => $kode_tahun_akademik,
                'status_perkuliahan' => $status,
                'semester' => $sem_value,
                'nim' => $value,
            );
            if ($status == 'L') {
                $this->keuanganservice->updateStatusMahasiswa($value, 'N');
            }
            $data_konsultasi_perwalian = array(
                'nim' => $value,
                'kode_tahun_akademik' => $kode_tahun_akademik,
            );
            $this->Status_perkuliahan_model->simpan($data, $value);
            $this->Perwalian_model->simpan_konsultasi_perwalian($data_konsultasi_perwalian);
        }

        redirect(site_url('admin/keuangan/Status_perkuliahan/tampil_filter1/' . $tahun_angkatan . '/' . $kode_program_studi));
    }

    public function simpan_status()
    {

        $nim = $this->input->post('nim');
        $status = $this->input->post('status');

        $tahun_angkatan = substr($nim, 0, 2);

        $semester = get_cookie('semester');
        $tahun_akademik = substr(get_cookie('tahun_akademik'),2,2);
        $kode_tahun_akademik = get_cookie('kode_tahun_akademik');

        if ($semester == 0) {

            $sem = ($tahun_akademik - $tahun_angkatan) * 2 + 2;
        } else {
            $sem = ($tahun_akademik - $tahun_angkatan) * 2 + 1;
        }
        if (semester_masuk_genap($nim)) {
            $sem = $sem - 1;
        }
        $data = array(
            'nim' => $nim,
            'status_perkuliahan' => $status,
            'kode_tahun_akademik' => $kode_tahun_akademik,
            'semester' => $sem,
        );
        if ($status == 'L') {
            $this->keuanganservice->updateStatusMahasiswa($nim, 'N');
        }
        $data_konsultasi_perwalian = array(
            'nim' => $nim,
            'kode_tahun_akademik' => $kode_tahun_akademik,
        );
        $this->Perwalian_model->simpan_konsultasi_perwalian($data_konsultasi_perwalian);
        if ($this->Status_perkuliahan_model->simpan($data)) {
            echo 1;
        } else {
            echo 0;
        }
    }

    public function cek_exis()
    {
        $nim = $this->input->post('nim');
        $tahun = $this->m_tahun_akademik->get_aktif();
        $kode_tahun_akademik = get_cookie('kode_tahun_akademik');
        $mah = $this->keuanganservice->getMahasiswaByNim($nim);

        $cek = $this->Status_perkuliahan_model->cek_exis($nim, $kode_tahun_akademik);
        if ($cek > 0) {
            $res['status'] = 1;
        } else {
            $res['status'] = 0;
            $res['data'] = $mah;
        }

        echo json_encode($res);
    }

    public function autocomplete()
    {
        $keyword = $this->input->post('keyword');
        $result = $this->Status_perkuliahan_model->autocomplete($keyword);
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

    public function autocomplate()
    {
        $this->autocomplete();
    }

    public function edit($kode_status_perkuliahan)
    {
        $data['id'] = $kode_status_perkuliahan;
        $data['data'] = $this->keuanganservice->getStatusPerkuliahanByKode($kode_status_perkuliahan);
        if (empty($data['data'])) {
            echo '<div class="alert alert-warning">Data tidak ditemukan.</div>';
            return;
        }
        $this->load->view('admin/keuangan/Popover_edit', $data);
    }

    public function update($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(site_url('admin/keuangan/status_perkuliahan'));
            return;
        }
        $angkatan = $this->session->userdata('tahun_angkatan_sess');
        $kode_tahun_akademik = $this->session->userdata('tahun_akademik_sess');
        $kode_prodi = $this->session->userdata('kode_prodi_sess');
        $sp = $this->keuanganservice->getNimFromStatusPerkuliahan($id);
        if (empty($sp)) {
            redirect(site_url('admin/keuangan/status_perkuliahan'));
            return;
        }
        $status = (string) $this->input->post('status_perkuliahan');
        if (!in_array($status, array('A', 'C', 'T', 'B', 'P', 'L'), true)) {
            redirect(site_url('admin/keuangan/status_perkuliahan/tampil_filter/' . $kode_tahun_akademik . '/' . $angkatan . '/' . $kode_prodi));
            return;
        }
        if ($status == 'L') {
            $this->keuanganservice->updateStatusMahasiswa($sp->nim, 'N');
        } else {
            $this->keuanganservice->updateStatusMahasiswa($sp->nim, 'A');
        }
        $this->keuanganservice->updateStatusPerkuliahan($id, array('status_perkuliahan' => $status));
        redirect(site_url('admin/keuangan/status_perkuliahan/tampil_filter/' . $kode_tahun_akademik . '/' . $angkatan . '/' . $kode_prodi));

    }

    public function rekap()
    {
        $data['content'] = 'admin/keuangan/V_rekap';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Rekap Status Perkuliahan";
        $data['judul_sub_judul'] = '';
        $data['tahun_akademik'] = $this->m_tahun_akademik->get();
        $data['nama_jurusan'] = $this->Nama_jurusan_model->get();

        $this->load->view('admin/template/V_main', $data);
    }

    public function filter_rekap()
    {
        $kode_tahun_akademik = $this->input->post('tahun_akademik');
        $kode_program_studi = $this->input->post('prodi');

        $kode = $this->Nama_jurusan_model->get_kode($kode_program_studi);
        if (empty($kode)) {
            $this->session->set_flashdata('info', '<div class="alert alert-danger alert-dismissible">Program studi tidak ditemukan.</div>');
            redirect(site_url('admin/keuangan/status_perkuliahan/rekap'));
        }
        $kode_jurusan_row = $this->Kode_jurusan_model->get_kode($kode->id_jurusan);
        $kode_jenjang_row = $this->Jenjang_model->get_kode($kode->id_jenjang);
        $kode_jurusan = $kode_jurusan_row ? $kode_jurusan_row->kode_jurusan : null;
        $kode_jenjang = $kode_jenjang_row ? $kode_jenjang_row->kode_jenjang : null;

        $data_sess = array(
            'tahun_akademik_sess' => $kode_tahun_akademik,
            'kode_jenjang_sess' => $kode_jenjang,
            'kode_jurusan_sess' => $kode_jurusan,
            'kode_prodi_sess' => $kode_program_studi,
        );
        $this->session->set_userdata($data_sess);

        redirect(site_url('admin/keuangan/status_perkuliahan/data_rekap'));
    }

    public function data()
    {
        $kode_tahun_akademik = $this->session->userdata('tahun_akademik_sess');
        $kode_jurusan = $this->session->userdata('kode_jurusan_sess');
        $kode_jenjang = $this->session->userdata('kode_jenjang_sess');
        $kode_prodi = $this->session->userdata('kode_prodi_sess');
        $tahun_angkatan = $this->m_tahun_akademik->tahun_angkatan();

        $status = array('A', 'C', 'T', 'B', 'P', 'L');
        $res = [];
        $i = 0;
        foreach ($tahun_angkatan as $row) {
            $angkatan = substr($row->tahun_akademik, 2, 2);
            $tahun_angkatan = substr($row->tahun_akademik, 0, 4);
            $nama_kurikulum = $this->keuanganservice->getNamaKurikulumByAngkatan($angkatan, $kode_prodi);
            $tugas_akhir = $nama_kurikulum ? $this->keuanganservice->getTugasAkhirId($nama_kurikulum->kode_nama_kurikulum) : null;
            if ($angkatan < 19) {
                $mhs_tugas_akhir = $tugas_akhir ? $this->keuanganservice->getMhsTugasAkhirOld($kode_tahun_akademik, $tugas_akhir->id_matakuliah, $kode_jurusan, $kode_jenjang, $angkatan) : [];
            } else {
                $kode = $this->keuanganservice->getProgramStudiByKode($kode_prodi);
                $mhs_tugas_akhir = ($tugas_akhir && $kode) ? $this->keuanganservice->getMhsTugasAkhirNew($kode_tahun_akademik, $tugas_akhir->id_matakuliah, $kode->kode_fakultas, $kode->kode_prodi_univ, $angkatan) : [];
            }

            $res[$i]['mhs_tugas_akhir'] = count($mhs_tugas_akhir);
            $res[$i]['tugas_akhir'] = $tugas_akhir ? $tugas_akhir->id_matakuliah : null;
            $res[$i]['kode_nama_kuirkulum'] = $nama_kurikulum ? $nama_kurikulum->kode_nama_kurikulum : null;
            $res[$i]['angkatan'] = $tahun_angkatan;
            if ($angkatan < 19) {
                foreach ($status as $key => $val) {
                    $sp = $this->keuanganservice->getStatusPerkuliahanCountOld($kode_tahun_akademik, $angkatan, $kode_jurusan, $kode_jenjang, $val);
                    $res[$i][$val] = !empty($sp) ? $sp->jumlah : 0;
                }
            } else {
                $kode = $this->keuanganservice->getProgramStudiByKode($kode_prodi);
                foreach ($status as $key => $val) {
                    $sp = $kode ? $this->keuanganservice->getStatusPerkuliahanCountNew($kode_tahun_akademik, $angkatan, $kode->kode_fakultas, $kode->kode_prodi_univ, $val) : null;
                    $res[$i][$val] = !empty($sp) ? $sp->jumlah : 0;
                }
            }

            $i++;
        }

        return $res;
    }

    public function data_rekap()
    {
        $kode_tahun_akademik = $this->session->userdata('tahun_akademik_sess');
        $kode_prodi = $this->session->userdata('kode_prodi_sess');
        $data['content'] = 'admin/keuangan/V_data_rekap';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Data Rekap";
        $data['judul_sub_judul'] = '';
        $data['data'] = $this->data();
        $data['tahun_akademik'] = $this->m_tahun_akademik->get_all_byid($kode_tahun_akademik);
        $data['prodi'] = $this->Nama_jurusan_model->get_all_byid($kode_prodi);

        $this->load->view('admin/template/V_main', $data);
    }

    public function cetak()
    {
        $kode_prodi = $this->session->userdata('kode_prodi_sess');
        $prodi = $this->Nama_jurusan_model->get_all_byid($kode_prodi);
        if (empty($prodi)) {
            show_error('Program studi tidak ditemukan.');
        }
        $data = $this->data();

        $table = '<table border="1">';
        $table .= '<tr>';
        $table .= '<th>TAHUN ANGKATAN</th>';
        $table .= '<th>AKTIF</th>';
        $table .= '<th>PINDAH</th>';
        $table .= '<th>TANPA KETERANGAN</th>';
        $table .= '<th>CUTI</th>';
        $table .= '<th>TUGAS AKHIR</th>';
        $table .= '</tr>';
        foreach ($data as $row) :
            $table .= '<tr>';
            $table .= '<td>' . $row['angkatan'] . '</td>';
            $table .= '<td>' . $row['A'] . '</td>';
            $table .= '<td>' . $row['P'] . '</td>';
            $table .= '<td>' . $row['T'] . '</td>';
            $table .= '<td>' . $row['C'] . '</td>';
            $table .= '<td>' . $row['mhs_tugas_akhir'] . '</td>';
            $table .= '</tr>';
        endforeach;
        $table .= '</table>';

        $data['table'] = $table;
        $data['file_name'] = $prodi->singkatan_program_studi . '-' . $prodi->nama_program_studi;

        $this->load->view('admin/laporan/rekap_ipk/V_spreadsheet_view', $data);
    }

    public function rekap_sks()
    {
        $data['content'] = 'admin/keuangan/V_rekap_sks';
        $data['judul'] = "Keuangan";
        $data['sub_judul'] = "Rekap SKS Mahasiswa";

        $this->load->view('admin/template/V_main', $data);
    }

    public function filter_rekap_sks(){
        $ta = tahun_akademik();
        if (empty($ta)) {
            echo '<p class="alert alert-warning">Tahun akademik aktif tidak ditemukan.</p>';
            return;
        }
        $kode_tahun_akademik = $ta->kode_tahun_akademik;
        $kkp_skripsi = get_kode_matakuliah_skripsi();

        $data['data'] = $this->keuanganservice->getRekapSksData($kode_tahun_akademik, $kkp_skripsi);
        return $this->load->view('admin/keuangan/V_hasil_rekap_sks', $data);

    }

  public function cetak_filter_rekap_sks()
    {
        $ta = tahun_akademik();
        if (empty($ta)) {
            show_error('Tahun akademik aktif tidak ditemukan.');
        }
        $kode_tahun_akademik = $ta->kode_tahun_akademik;
        $kkp_skripsi = get_kode_matakuliah_skripsi();

        $data['data'] = $this->keuanganservice->getRekapSksData($kode_tahun_akademik, $kkp_skripsi);
        $data['filename'] = 'Rekap SKS Mahasiswa ' . $ta->tahun_akademik . ' ' . ($ta->semester == 0 ? 'Genap' : 'Ganjil') . ' - ' . date('d-m-Y');
        return $this->load->view('admin/keuangan/V_cetak_hasil_rekap_sks', $data);

    }

    public function filter_rekap_sks_skripsi(){
        $ta = tahun_akademik();
        if (empty($ta)) {
            echo '<p class="alert alert-warning">Tahun akademik aktif tidak ditemukan.</p>';
            return;
        }
        $kode_tahun_akademik = $ta->kode_tahun_akademik;
        $kkp_skripsi = get_kode_matakuliah_skripsi();

        $data['data'] = $this->keuanganservice->getRekapSksSkripsiData($kode_tahun_akademik, $kkp_skripsi);
        return $this->load->view('admin/keuangan/V_hasil_rekap_sks_skripsi', $data);
    }

   public function cetak_filter_rekap_sks_skripsi()
    {
        $ta = tahun_akademik();
        if (empty($ta)) {
            show_error('Tahun akademik aktif tidak ditemukan.');
        }
        $kode_tahun_akademik = $ta->kode_tahun_akademik;
        $kkp_skripsi = get_kode_matakuliah_skripsi();

        $data['data'] = $this->keuanganservice->getRekapSksSkripsiData($kode_tahun_akademik, $kkp_skripsi);
        $data['filename'] = 'Rekap Pembayaran Skripsi Mahasiswa ' . $ta->tahun_akademik . ' ' . ($ta->semester == 0 ? 'Genap' : 'Ganjil') . ' - ' . date('d-m-Y');
        return $this->load->view('admin/keuangan/V_cetak_hasil_rekap_sks_skripsi', $data);
    }

    public function bayar_sks($kode_status_perkuliahan){
        $sp = $this->keuanganservice->getStatusPerkuliahanByKode($kode_status_perkuliahan);
        if (empty($sp)) {
            $res['status'] = 'false';
            echo json_encode($res);
            return;
        }
        if ($sp->pembayaran_sks == '0'){
            $val = '1';
        }else{
            $val = '0';
        }
        $ubah = $this->keuanganservice->updatePembayaranStatus($kode_status_perkuliahan, array('pembayaran_sks'=> $val));
        if ($ubah){
            $res['status'] = 'true';
            $res['val'] = $val;
        }else{
            $res['status'] = 'false';
        }

        echo json_encode($res);
    }

    public function bayar_lab($kode_status_perkuliahan){
        $sp = $this->keuanganservice->getStatusPerkuliahanByKode($kode_status_perkuliahan);
        if (empty($sp)) {
            $res['status'] = 'false';
            echo json_encode($res);
            return;
        }
        if ($sp->pembayaran_lab == '0'){
            $val = '1';
        }else{
            $val = '0';
        }
        $ubah = $this->keuanganservice->updatePembayaranStatus($kode_status_perkuliahan, array('pembayaran_lab'=> $val));
        if ($ubah){
            $res['status'] = 'true';
            $res['val'] = $val;
        }else{
            $res['status'] = 'false';
        }

        echo json_encode($res);
    }

    public function bayar(){
        if (strtoupper($this->input->method()) !== 'POST') {
            echo json_encode(array('status' => '0'));
            return;
        }
        $key = (string) $this->input->post('key');
        $value = (string) $this->input->post('value');
        $kode_status_perkuliahan = $this->input->post('kode_status_perkuliahan');
        $allowed_keys = array('pembayaran_spp', 'pembayaran_sks', 'pembayaran_lab');
        $allowed_values = array('0', '1', '2');
        if (!in_array($key, $allowed_keys, true) || !in_array($value, $allowed_values, true)) {
            echo json_encode(array(
                'status' => '0',
                'id' => $kode_status_perkuliahan,
                'status_pembayaran' => $value,
                'pembayaran' => $key,
            ));
            return;
        }
        $ubah = $this->keuanganservice->updatePembayaranStatus($kode_status_perkuliahan, array($key => $value));
        if ($ubah){
            $res['status'] = '1';
            $res['id'] = $kode_status_perkuliahan;
            $res['status_pembayaran'] = $value;
            $res['pembayaran'] = $key;
        }else{
            $res['status'] = '0';
            $res['id'] = $kode_status_perkuliahan;
            $res['status_pembayaran'] = $value;
            $res['pembayaran'] = $key;
        }

        echo json_encode($res);
    }

    public function ganti_tahun_akademik(){
        if (strtoupper($this->input->method()) !== 'POST') {
            return redirect(site_url('admin/keuangan/status_perkuliahan'));
        }
        $kode_tahun_akademik = $this->input->post('kode_tahun_akademik');
        $ta = $this->keuanganservice->getTahunAkademikByKode($kode_tahun_akademik);
        if (empty($ta)) {
            $this->session->set_flashdata('info', '<div class="alert alert-danger alert-dismissible">Tahun akademik tidak ditemukan.</div>');
            return redirect(safe_referer(site_url('admin/keuangan/status_perkuliahan')));
        }
        $this->_set_ta_cookie('kode_tahun_akademik', $ta->kode_tahun_akademik);
        $this->_set_ta_cookie('tahun_akademik', $ta->tahun_akademik);
        $this->_set_ta_cookie('semester', $ta->semester);

        return redirect(safe_referer(site_url('admin/keuangan/status_perkuliahan')));
    }

}
