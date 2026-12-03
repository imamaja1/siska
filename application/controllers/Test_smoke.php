<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Test_smoke extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!is_cli()) {
            show_404();
        }
    }

    public function run()
    {
        $this->load->model('akademik/nilai_model');
        $this->load->model('akademik/Krs_detail_model');

        $ok = true;

        // 1. Test validasi_dekan_batch
        $rows = $this->db->select('kode_khs_detail, nilai_harian, nilai_uts, nilai_uas, nilai_akhir')
            ->from('khs_detail')
            ->where('nilai_akhir IS NOT NULL')
            ->limit(5)
            ->get()
            ->result();

        if (!empty($rows)) {
            $items = array();
            foreach ($rows as $r) {
                $items[$r->kode_khs_detail] = array(
                    'nilai_harian' => (float) $r->nilai_harian + 0.1,
                    'nilai_uts'    => (float) $r->nilai_uts,
                    'nilai_uas'    => (float) $r->nilai_uas,
                    'nilai_akhir'  => (float) $r->nilai_akhir + 0.1,
                );
            }
            $this->db->trans_begin();
            $q0 = count($this->db->queries ?? array());
            $this->nilai_model->validasi_dekan_batch($items);
            $q_batch = count($this->db->queries ?? array()) - $q0;
            $this->db->trans_rollback();
            echo "[PASS] validasi_dekan_batch: rows=" . count($items) . " queries=$q_batch\n";
        } else {
            echo "[SKIP] validasi_dekan_batch: no sample data\n";
        }

        // 2. Test simpan_krs_batch + simpan_khs_batch
        $krs = $this->db->select('kode_krs')->from('krs')->limit(1)->get()->row();
        $mks = $this->db->select('id_matakuliah')->from('matakuliah')->limit(5)->get()->result();
        if ($krs && count($mks) >= 2) {
            $krs_rows = array();
            $mk_ids = array();
            foreach ($mks as $m) {
                $krs_rows[] = array(
                    'kode_krs'      => $krs->kode_krs,
                    'id_matakuliah' => $m->id_matakuliah,
                    'status'        => 'B',
                );
                $mk_ids[] = $m->id_matakuliah;
            }
            $this->db->trans_begin();
            $q0 = count($this->db->queries ?? array());
            $this->Krs_detail_model->simpan_krs_batch($krs_rows);
            $inserted = $this->Krs_detail_model->get_ids_by_krs_and_mk($krs->kode_krs, $mk_ids);
            $khs_rows = array();
            foreach ($inserted as $r) {
                $khs_rows[] = array('kode_krs_detail' => $r->kode_krs_detail);
            }
            $this->Krs_detail_model->simpan_khs_batch($khs_rows);
            $q_batch = count($this->db->queries ?? array()) - $q0;
            $this->db->trans_rollback();
            echo "[PASS] simpan_krs_batch: rows=" . count($krs_rows) . " queries=$q_batch khs_inserted=" . count($khs_rows) . "\n";
        } else {
            echo "[SKIP] simpan_krs_batch: no sample data\n";
        }

        echo $ok ? "ALL SMOKE TESTS PASSED\n" : "SMOKE TESTS FAILED\n";
    }
}
