<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Krs_detail_model extends CI_Model{

    private $table = "krs_detail";

    public function __construct()
    {
        parent::__construct();
    }

    public function simpan_krs($data_krs)
    {
        $this->db->insert($this->table, $data_krs);
        $insert_id = $this->db->insert_id();
        return $insert_id;
    }

    public function simpan_khs($data_khs)
    {
        return $this->db->insert('khs_detail', $data_khs);
    }

    public function simpan_krs_batch(array $rows)
    {
        if (empty($rows)) {
            return 0;
        }
        return $this->db->insert_batch($this->table, $rows);
    }

    public function simpan_khs_batch(array $rows)
    {
        if (empty($rows)) {
            return 0;
        }
        return $this->db->insert_batch('khs_detail', $rows);
    }

    public function get_ids_by_krs_and_mk($kode_krs, array $mk_ids)
    {
        if (empty($mk_ids)) {
            return array();
        }
        return $this->db->select('kode_krs_detail, id_matakuliah')
            ->from($this->table)
            ->where('kode_krs', $kode_krs)
            ->where_in('id_matakuliah', $mk_ids)
            ->order_by('kode_krs_detail', 'ASC')
            ->get()
            ->result();
    }

    public function get_data_krs($kode_krs)
    {

        $query = $this->db->select('*')
            ->from('krs_detail as krd')
            ->join('matakuliah as mk', 'krd.id_matakuliah=mk.id_matakuliah')
            ->where('kode_krs', $kode_krs)
            ->where_not_in('krd.status', 'K')
            ->get()->result();
        return $query;
    }
}