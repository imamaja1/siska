<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class VerifikasiService extends MY_Service {

    public function __construct() {
        parent::__construct();
    }

    public function getKelasIdList() {
        return $this->db->select("kelas_id")->from('kelas')->get()->result();
    }

    /**
     * Cari kelas_id dari hash SHA-256 tanpa memuat objek per baris.
     * Hanya kolom kelas_id (PK) yang dibaca; perbandingan tetap konstan-waktu.
     */
    public function resolveKelasIdByHash($hash) {
        if (!preg_match('/^[a-f0-9]{64}$/i', $hash)) {
            return null;
        }
        $rows = $this->db->select('kelas_id')->from('kelas')->get()->result_array();
        foreach ($rows as $row) {
            if (hash_equals(hash('sha256', (string) $row['kelas_id']), strtolower($hash))) {
                return $row['kelas_id'];
            }
        }
        return null;
    }

    public function getNilaiViewQuery1($kelas_id) {
        return $this->db->select('*,kl.semester as kls, ta.semester as tas, mt.kode_matakuliah as mtkm')
            ->from('kelas as kl')
            ->join('tahun_akademik as ta', 'ta.kode_tahun_akademik=kl.kode_tahun_akademik')
            ->join('matakuliah as mt', 'mt.id_matakuliah=kl.id_matakuliah')
            ->join('program_studi as ps', 'ps.kode_program_studi=kl.kode_program_studi')
            ->join('fakultas as pt', 'pt.kode_fakultas=ps.kode_fakultas')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kl.nama_kelas_id')
            ->join('mengajar as mj', 'mj.kelas_id=kl.kelas_id')
            ->join('dosen as ds', 'ds.kode_dosen=mj.kode_dosen')
            ->join('kelas_mahasiswa as km', 'km.kelas_id=kl.kelas_id')
            ->join('krs_detail as kde', 'kde.kode_krs_detail=km.kode_krs_detail')
            ->join('krs as rs', 'rs.kode_krs=kde.kode_krs')
            ->join('persentasi_nilai_dosen as pnd', 'pnd.kelas_id=kl.kelas_id')
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->row();
    }

    public function getNilaiViewNamaDosen($kelas_id) {
        return $this->db->select('ps.singkatan_program_studi,status_nilai, validasi_nilai, validasi_dekan, nama_kelas, nama_matakuliah,kelas.kelas_id, mengajar_id, GROUP_CONCAT(nama_dosen SEPARATOR "/") as nama_dosen, mak.kode_matakuliah')
            ->from('kelas')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas.nama_kelas_id')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kelas.id_matakuliah')
            ->join('mengajar as meng', 'meng.kelas_id=kelas.kelas_id', 'left')
            ->join('dosen', 'meng.kode_dosen=dosen.kode_dosen', 'left')
            ->join('program_studi as ps', 'ps.kode_program_studi=kelas.kode_program_studi')
            ->where('kelas.kelas_id', $kelas_id)
            ->get()->row();
    }

    public function getNilaiViewQuery2($kelas_id) {
        return $this->db->select('*')
            ->from('kelas as kl, sistem_penilaian_detail as spd')
            ->join('kelas_mahasiswa as km', 'km.kelas_id=kl.kelas_id')
            ->join('krs_detail as kde', 'kde.kode_krs_detail=km.kode_krs_detail')
            ->join('khs_detail as khde', 'khde.kode_krs_detail=kde.kode_krs_detail')
            ->join('krs as rs', 'rs.kode_krs=kde.kode_krs')
            ->join('mahasiswa as mhs', 'mhs.nim=rs.nim')
            ->where('spd.kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->result();
    }

    public function getNilaiViewQuery3($kelas_id) {
        return $this->db->select('ds.nama_dosen as dosen_fakultas, ds.nik as nik_dosen_fakultas')
            ->from('kelas as kl')
            ->join('program_studi as ps', 'ps.kode_program_studi=kl.kode_program_studi')
            ->join('fakultas as pt', 'pt.kode_fakultas=ps.kode_fakultas')
            ->join('dosen as ds', 'ds.kode_dosen=pt.dekan')
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->row();
    }

    public function getNilaiViewQuery4($kelas_id) {
        return $this->db->select('ds.nama_dosen as dosen_program_studi, kv.updated_at as tanggal_tandantangan')
            ->from('kelas as kl')
            ->join('program_studi as ps', 'ps.kode_program_studi=kl.kode_program_studi')
            ->join('kaprodi as kp', 'kp.kode_program_studi=ps.kode_program_studi')
            ->join('dosen as ds', 'ds.kode_dosen=kp.kode_dosen')
            ->join('kelas_validasi as kv', 'kv.kelas_id=kl.kelas_id')
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->row();
    }
}
