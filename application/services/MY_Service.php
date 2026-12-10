<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base Service Class
 * 
 * Provides all services with access to the CodeIgniter super-object
 * so that they can use $this->load, $this->db, $this->session, etc.
 */
class MY_Service {

    public const KODE_SISTEM_PENILAIAN_AKTIF = 1;

    public function __construct() {
        log_message('info', 'Service Class Initialized');
    }

    public function __get($key) {
        $CI =& get_instance();
        if (isset($CI->$key)) {
            return $CI->$key;
        }
        $alt = ucfirst($key);
        if (isset($CI->$alt)) {
            return $CI->$alt;
        }
        return $CI->$key;
    }

    /**
     * Ambil baris dummy_update_kelas prioritas (status '2' -> '1' -> level tertinggi) per kelas_id.
     */
    public function get_dummy_update_kelas_map($kelas_ids) {
        if (empty($kelas_ids)) {
            return array();
        }
        $rows = $this->db->select('*')
            ->from('dummy_update_kelas')
            ->where_in('id_kelas', $kelas_ids)
            ->order_by('level', 'DESC')
            ->get()->result_object();

        $grouped = array();
        foreach ($rows as $row) {
            $grouped[$row->id_kelas][] = $row;
        }

        $map = array();
        foreach ($grouped as $kid => $items) {
            $picked = null;
            foreach ($items as $it) {
                if ((string) $it->status === '2') {
                    $picked = $it;
                    break;
                }
            }
            if (!$picked) {
                foreach ($items as $it) {
                    if ((string) $it->status === '1') {
                        $picked = $it;
                        break;
                    }
                }
            }
            if (!$picked) {
                $picked = $items[0];
            }
            $map[$kid] = $picked;
        }
        return $map;
    }

    /**
     * Ambil daftar dosen pengampu per kelas_id dalam satu query batch.
     */
    public function get_nama_dosen_by_kelas_map($kelas_ids) {
        if (empty($kelas_ids)) {
            return array();
        }
        $rows = $this->db->select('mengajar.kelas_id, dosen.nama_dosen')
            ->from('mengajar')
            ->join('dosen', 'mengajar.kode_dosen=dosen.kode_dosen')
            ->where_in('mengajar.kelas_id', $kelas_ids)
            ->get()->result_object();

        $map = array();
        foreach ($rows as $row) {
            $map[$row->kelas_id][] = $row;
        }
        return $map;
    }
}
