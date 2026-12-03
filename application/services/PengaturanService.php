<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class PengaturanService extends MY_Service
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
            'akademik/Krs_kpat_model',
            'jurusan/m_tahun_akademik',
        ));
        $this->load->service('AkademikCalculatorService');
    }

    public function updateStatusPendaftaran($nim, $status_pendaftaran)
    {
        return $this->db->where('nim', $nim)->update('mahasiswa', array(
            'status_pendaftaran' => $status_pendaftaran,
        ));
    }

    public function getMahasiswaWithProdiSummary($nim)
    {
        return $this->db->select('m.nim, m.nama_mahasiswa, ps.nama_program_studi, m.status_pendaftaran')
            ->from('mahasiswa m')
            ->join('program_studi ps', 'm.program_studi_kode = ps.kode_program_studi', 'left')
            ->where('m.nim', $nim)
            ->get()
            ->row();
    }

    public function getKrsSummaryByNim($nim)
    {
        return $this->db->select('k.kode_krs, k.nim, k.semester, k.kode_tahun_akademik, ta.tahun_akademik, ta.semester as ta_semester, COUNT(kd.kode_krs_detail) as total_mk, COALESCE(SUM(m.sks_teori + m.sks_praktek + m.sks_praktikum), 0) as total_sks')
            ->from('krs k')
            ->join('tahun_akademik ta', 'ta.kode_tahun_akademik = k.kode_tahun_akademik', 'left')
            ->join('krs_detail kd', 'kd.kode_krs = k.kode_krs', 'left')
            ->join('matakuliah m', 'm.id_matakuliah = kd.id_matakuliah', 'left')
            ->where('k.nim', $nim)
            ->group_by(array('k.kode_krs', 'k.nim', 'k.semester', 'k.kode_tahun_akademik', 'ta.tahun_akademik', 'ta.semester'))
            ->order_by('k.kode_tahun_akademik', 'DESC')
            ->get()
            ->result();
    }

    public function getDetailKrsByKode($kode_krs)
    {
        return $this->db->select('kd.kode_krs_detail, m.kode_matakuliah, m.nama_matakuliah, (m.sks_teori + m.sks_praktek + m.sks_praktikum) as sks, kd.status as status_mk, khd.nilai_akhir')
            ->from('krs_detail kd')
            ->join('matakuliah m', 'm.id_matakuliah = kd.id_matakuliah', 'inner')
            ->join('khs_detail khd', 'khd.kode_krs_detail = kd.kode_krs_detail', 'left')
            ->where('kd.kode_krs', $kode_krs)
            ->get()
            ->result();
    }

    public function hapusKrsCascade($kode_krs)
    {
        $krs = $this->db->select('k.kode_krs, k.nim, ta.tahun_akademik, ta.semester as ta_semester')
            ->from('krs k')
            ->join('tahun_akademik ta', 'ta.kode_tahun_akademik = k.kode_tahun_akademik', 'left')
            ->where('k.kode_krs', $kode_krs)
            ->get()->row();

        if (!$krs) {
            return array('found' => false, 'success' => false);
        }

        $ta_label = ($krs->tahun_akademik ?? '-') . ' (' . ($krs->ta_semester == 0 ? 'Genap' : 'Ganjil') . ')';

        $this->db->trans_start();

        if (function_exists('log_aktivitas_nilai')) {
            $krs_details = $this->db->select('kode_krs_detail')->where('kode_krs', $kode_krs)->get('krs_detail')->result();
            foreach ($krs_details as $kd) {
                $row = $this->db->where('kode_krs_detail', $kd->kode_krs_detail)->get('khs_detail')->row();
                if ($row) {
                    $json_nilai = json_encode(array(
                        'nilai_harian' => $row->nilai_harian,
                        'nilai_uts'    => $row->nilai_uts,
                        'nilai_uas'    => $row->nilai_uas,
                        'nilai_akhir'  => $row->nilai_akhir,
                    ));
                    log_aktivitas_nilai('delete', 'nilai_harian,nilai_uts,nilai_uas,nilai_akhir', $json_nilai, null, 'pengaturan_hapus_krs', null, $kd->kode_krs_detail);
                }
            }
            log_aktivitas_nilai('delete', 'kode_krs', (string) $kode_krs, null, 'pengaturan_hapus_krs', null, null, $kode_krs);
        }

        $this->db->where('kode_krs', $kode_krs)->delete('krs');
        $this->db->trans_complete();

        return array(
            'found'    => true,
            'success'  => $this->db->trans_status() !== FALSE,
            'nim'      => $krs->nim,
            'ta_label' => $ta_label,
        );
    }

    public function pindahTahunAkademikKrs($kode_krs, $kode_tahun_akademik)
    {
        $krs = $this->db->select('kode_krs, nim, kode_tahun_akademik')
            ->where('kode_krs', $kode_krs)
            ->get('krs')->row_object();

        if (!$krs) {
            return array('status' => false, 'message' => 'Data KRS tidak ditemukan.');
        }

        if ($krs->kode_tahun_akademik == $kode_tahun_akademik) {
            return array('status' => false, 'message' => 'Tahun akademik tujuan sama dengan tahun akademik saat ini.');
        }

        $tahun = $this->m_tahun_akademik->get_all_byid($kode_tahun_akademik);
        if (!$tahun) {
            return array('status' => false, 'message' => 'Tahun akademik tujuan tidak ditemukan.');
        }

        $existing = $this->Krs_kpat_model->get_kode_krs_kpat($krs->nim, $kode_tahun_akademik);
        if ($existing && $existing != $kode_krs) {
            return array('status' => false, 'message' => 'Mahasiswa sudah memiliki KRS KPAT pada tahun akademik tujuan.');
        }

        $semester = $this->akademikcalculatorservice->hitungSemesterAktif($krs->nim, $kode_tahun_akademik);

        $this->db->where('kode_krs', $kode_krs)->update('krs', array(
            'kode_tahun_akademik' => $kode_tahun_akademik,
            'semester'            => $semester,
        ));

        return array(
            'status'  => true,
            'message' => 'KRS berhasil dipindahkan ke tahun akademik ' . $tahun->tahun_akademik . '.',
        );
    }

    public function generateNimBaru($prodi_kode, $angkatan)
    {
        $angkatan_2digit = substr($angkatan, -2);

        $sample = $this->db->select('nim')
            ->where('program_studi_kode', $prodi_kode)
            ->where('LENGTH(nim)', 11)
            ->order_by('nim', 'DESC')
            ->limit(1)
            ->get('mahasiswa')
            ->row();

        if ($sample) {
            $middle = substr($sample->nim, 2, 5);
        } else {
            $prodi = $this->db->get_where('program_studi', array('kode_program_studi' => $prodi_kode))->row();
            if ($prodi) {
                $jenjang_code = '1';
                if ($prodi->id_jenjang == 2) {
                    $jenjang_code = '0';
                } elseif ($prodi->id_jenjang == 3) {
                    $jenjang_code = '2';
                }
                $middle = sprintf('%02d%02d%s', (int) $prodi->kode_fakultas, (int) $prodi->kode_prodi_univ, $jenjang_code);
            } else {
                $middle = '00000';
            }
        }

        $prefix = $angkatan_2digit . $middle;

        $latest = $this->db->select('nim')
            ->where('program_studi_kode', $prodi_kode)
            ->like('nim', $prefix, 'after')
            ->where('LENGTH(nim)', 11)
            ->order_by('nim', 'DESC')
            ->limit(1)
            ->get('mahasiswa')
            ->row();

        $seq = $latest ? (intval(substr($latest->nim, 7, 4)) + 1) : 1;
        $new_nim = $prefix . sprintf('%04d', $seq);

        while ($this->db->where('nim', $new_nim)->count_all_results('mahasiswa') > 0) {
            $seq++;
            $new_nim = $prefix . sprintf('%04d', $seq);
        }

        return array(
            'status' => true,
            'nim'    => $new_nim,
            'prefix' => $prefix,
            'seq'    => sprintf('%04d', $seq),
        );
    }

    public function getMahasiswaTransferByNim($nim)
    {
        return $this->db->select('m.*, ps.nama_program_studi as nama_prodi_asal')
            ->from('mahasiswa m')
            ->join('program_studi ps', 'm.program_studi_kode = ps.kode_program_studi', 'left')
            ->where('m.nim', $nim)
            ->get()
            ->row();
    }

    public function isNimExists($nim)
    {
        return $this->db->where('nim', $nim)->count_all_results('mahasiswa') > 0;
    }

    public function catatRiwayatPembuatanNim($data)
    {
        return $this->db->insert('riwayat_pembuatan_nim', $data);
    }

    public function getRiwayatPembuatanNim($prodi_filter = 0, $jenis_filter = '')
    {
        $builder = $this->db->select('r.*, ps.nama_program_studi')
            ->from('riwayat_pembuatan_nim r')
            ->join('program_studi ps', 'r.program_studi_kode = ps.kode_program_studi', 'left');

        if ($prodi_filter > 0) {
            $builder->where('r.program_studi_kode', $prodi_filter);
        }
        if (in_array($jenis_filter, array('baru', 'transfer'), true)) {
            $builder->where('r.jenis', $jenis_filter);
        }

        return $builder->order_by('r.id', 'DESC')->get()->result();
    }

    public function getSemesterMasukPaginated($search, $filter_prodi, $filter_angkatan, $filter_status, $page, $per_page)
    {
        $total = $this->buildSemesterMasukQuery($search, $filter_prodi, $filter_angkatan, $filter_status, true)
            ->count_all_results('', true);

        $rows = $this->buildSemesterMasukQuery($search, $filter_prodi, $filter_angkatan, $filter_status, false)
            ->order_by('semester_masuk', 'DESC')
            ->order_by('m.nim', 'ASC')
            ->limit($per_page, ($page - 1) * $per_page)
            ->get()
            ->result();

        return array('total' => $total, 'data' => $rows);
    }

    private function buildSemesterMasukQuery($search, $filter_prodi, $filter_angkatan, $filter_status, $for_count)
    {
        $has_table = $this->db->table_exists('mahasiswa_semester_masuk');

        if ($for_count) {
            $this->db->from('mahasiswa m')
                ->join('program_studi ps', 'ps.kode_program_studi = m.program_studi_kode', 'left')
                ->join('jenjang je', 'je.id_jenjang = ps.id_jenjang', 'left');
        } else {
            $this->db->select('m.nim, m.nama_mahasiswa, m.program_studi_kode, ps.nama_program_studi, je.nama_jenjang');
            if ($has_table) {
                $this->db->select('COALESCE(msm.semester_masuk, "GANJIL") AS semester_masuk, msm.keterangan, msm.diubah_oleh, msm.updated_at');
            } else {
                $this->db->select('"GANJIL" AS semester_masuk, NULL AS keterangan, NULL AS diubah_oleh, NULL AS updated_at');
            }
            $this->db->from('mahasiswa m')
                ->join('program_studi ps', 'ps.kode_program_studi = m.program_studi_kode', 'left')
                ->join('jenjang je', 'je.id_jenjang = ps.id_jenjang', 'left');
        }

        if ($has_table) {
            $this->db->join('mahasiswa_semester_masuk msm', 'msm.nim = m.nim', 'left');
        }

        if ($search !== '') {
            $this->db->group_start()
                ->like('m.nim', $search)
                ->or_like('m.nama_mahasiswa', $search)
                ->group_end();
        }
        if ($filter_prodi > 0) {
            $this->db->where('m.program_studi_kode', $filter_prodi);
        }
        if ($filter_angkatan !== '') {
            $this->db->where("SUBSTR(m.nim,1,2) = " . $this->db->escape($filter_angkatan), null, false);
        }
        if ($filter_status !== '') {
            if ($has_table) {
                $this->db->where('COALESCE(msm.semester_masuk, "GANJIL") = ' . $this->db->escape($filter_status), null, false);
            } elseif ($filter_status === 'GENAP') {
                $this->db->where('1 = 0', null, false);
            }
        }

        return $this->db;
    }

    public function simpanSemesterMasuk($nim, $semester, $keterangan, $admin_nama)
    {
        $mahasiswa = $this->db->select('nim')->where('nim', $nim)->get('mahasiswa')->row();
        if (!$mahasiswa) {
            return array('found' => false, 'status' => 'warning');
        }

        if ($semester === 'GANJIL') {
            $this->db->where('nim', $nim)->delete('mahasiswa_semester_masuk');
            return array('found' => true, 'mode' => 'GANJIL');
        }

        $data = array(
            'nim'            => $nim,
            'semester_masuk' => 'GENAP',
            'keterangan'     => $keterangan !== '' ? $keterangan : null,
            'diubah_oleh'    => $admin_nama,
            'updated_at'     => date('Y-m-d H:i:s'),
        );

        $exists = $this->db->where('nim', $nim)->count_all_results('mahasiswa_semester_masuk') > 0;
        if ($exists) {
            $this->db->where('nim', $nim)->update('mahasiswa_semester_masuk', $data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('mahasiswa_semester_masuk', $data);
        }

        return array('found' => true, 'mode' => 'GENAP');
    }
}
