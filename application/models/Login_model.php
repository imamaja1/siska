<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Login_model extends CI_Model
{

    function login_mahasiswa($nim, $sandi)
    {
        $row = $this->db->where('nim', $nim)->where('status', 'A')->get('mahasiswa')->row_object();
        if (!$row) {
            password_verify((string) $sandi, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            return false;
        }
        if (!$this->verify_password($sandi, $row->sandi)) {
            return false;
        }
        if (!password_get_info($row->sandi)['algo']) {
            $new_hash = password_hash((string) $sandi, PASSWORD_BCRYPT);
            $this->db->where('nim', $nim)->update('mahasiswa', array('sandi' => $new_hash));
            $row->sandi = $new_hash;
        }
        return $row;
    }

    function login_dosen($email, $sandi)
    {
        $query = $this->db->select('*')->where('alamat_email', $email)->get('dosen');
        $row = $query->row_object();
        if ($row && $this->verify_password($sandi, $row->sandi_pengguna)) {
            if (!password_get_info($row->sandi_pengguna)['algo']) {
                $new_hash = password_hash((string) $sandi, PASSWORD_BCRYPT);
                $this->db->where('kode_dosen', $row->kode_dosen)->update('dosen', array('sandi_pengguna' => $new_hash));
                $query = $this->db->select('*')->where('alamat_email', $email)->get('dosen');
            }
            return $query;
        }
        if (!$row) {
            password_verify((string) $sandi, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        }
        return $this->db->select('*')->where('alamat_email', $email)->where('1', '0')->get('dosen');
    }

    private function verify_password($plain, $stored)
    {
        if ($stored === null || $stored === '') {
            return false;
        }
        if (password_get_info($stored)['algo']) {
            return password_verify($plain, $stored);
        }
        return hash_equals($stored, md5($plain));
    }

    function login_admin($nama_login, $sandi)
    {
        $row = $this->get_admin_by_username($nama_login);
        if ($row && $this->verify_password($sandi, $row->sandi_pengguna)) {
            if (!password_get_info($row->sandi_pengguna)['algo']) {
                $new_hash = password_hash((string) $sandi, PASSWORD_BCRYPT);
                $this->db->where('kode_pengguna', $row->kode_pengguna)->update('pengguna', array('sandi_pengguna' => $new_hash));
            }
            return $this->db->select('*')->where('nama_login', $nama_login)->get('pengguna');
        }
        return $this->db->select('*')->where('nama_login', $nama_login)->where('1', '0')->get('pengguna');
    }

    function get_admin_by_username($nama_login)
    {
        return $this->db->select('*')->where('nama_login', $nama_login)->get('pengguna')->row_object();
    }

    function get_mahasiswa_by_nim($nim)
    {
        return $this->db->select('*')->where(array('nim' => $nim, 'status' => 'A'))->get('mahasiswa')->row_object();
    }

    function get_dosen_by_email($email)
    {
        return $this->db->select('*')->where('alamat_email', $email)->get('dosen')->row_object();
    }

    public function updateAdminPasswordHash($kode_pengguna, $hash)
    {
        return $this->db->where('kode_pengguna', $kode_pengguna)->update('pengguna', array(
            'sandi_pengguna' => $hash,
        ));
    }

}
