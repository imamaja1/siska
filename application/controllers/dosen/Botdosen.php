<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Botdosen extends Dosen_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->service('DosenService');
    }

    public function index() {
        $kode_dosen = $this->session->userdata('kode_dosen');
        $data = array(
            'content' => 'dosen/V_bot_dosen',
            'judul' => 'Notifikasi Telegram',
            'a_botdosen' => 'active',
            'title_h1' => '<li>Konsultasi Perwalian</li>',
            'kode_dosen' => $kode_dosen,
            'nama_dosen' => $this->session->userdata('nama_dosen'),
            'chat_id' => $this->dosenservice->getChatIdDosenByKode($kode_dosen)
        );

        $this->load->view('dosen/template/V_main', $data);
    }

    public function getchatid() {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('dosen/botdosen');
            return;
        }
        $alamat_email = $this->session->userdata('alamat_email');
        $token = getenv('TELEGRAM_BOT_TOKEN') ?: '5764172748:AAH2CxbnErR25yJebFdGaxFzrpIaiKh2OgA';
        $ctx = stream_context_create(array('http' => array('timeout' => 10)));
        $sumber = @file_get_contents('https://api.telegram.org/bot' . $token . '/getUpdates', false, $ctx);
        $konten = $sumber ? json_decode($sumber, true) : null;
        if (!is_array($konten) || !isset($konten['result']) || !is_array($konten['result'])) {
            $this->session->set_flashdata('infoxy', '<script>swal("Gagal!","Gagal mengambil data dari Telegram. Silakan coba lagi.","error")</script>');
            redirect('dosen/botdosen');
            return;
        }
        $cid = null;
        foreach ($konten['result'] as $update) {
            if (!isset($update['message']['chat']['id'], $update['message']['text'])) {
                continue;
            }
            if (trim((string) $update['message']['text']) === trim((string) $alamat_email)) {
                $cid = $update['message']['chat']['id'];
            }
        }
        if ($cid === null) {
            $this->session->set_flashdata('infoxy', '<script>swal("Info!","Alamat email Anda belum ditemukan di pesan bot Telegram. Kirim email Anda ke bot terlebih dahulu.","warning")</script>');
            redirect('dosen/botdosen');
            return;
        }
        $this->dosenservice->updateChatIdDosen($cid, $alamat_email);
        redirect('home/dosen');
    }

    public function kirimpesan() {
        if (strtoupper($this->input->method()) !== 'POST') {
            redirect('dosen/botdosen');
            return;
        }
        $kode_dosen = $this->session->userdata('kode_dosen');
        $kode_chat = $this->dosenservice->getChatIdDosenByKode($kode_dosen);

        if (empty($kode_chat['chatid'])) {
            $this->session->set_flashdata('infoxy', '<script>swal("Info!","Akun Telegram belum tersambung. Klik tombol Mulai terlebih dahulu.","warning")</script>');
            redirect('dosen/botdosen');
            return;
        }

        $message_text = "*[SIAKAD UNIVERSITAS BUMIGORA]*";
        kirim_ke_telegram($kode_chat['chatid'], $message_text);

        $this->session->set_flashdata('infoxy', '<script>swal("Sukses!","Pesan sudah terkirim, mohon periksa aplikasi telegram anda, pada akun Universitas Bumigora","success")</script>');
        redirect('home/dosen');
    }

}
