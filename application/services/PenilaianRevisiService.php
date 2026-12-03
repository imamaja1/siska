<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class PenilaianRevisiService extends MY_Service
{
    public function __construct()
    {
        parent::__construct();
        $this->load->service('DosenAkademikService');
        $this->load->service('AkademikCalculatorService');
    }

    // ========== DUMMY UPDATE KELAS / NILAI (REGULER) ==========

    public function getDummyUpdateKelas($kelas_id)
    {
        return $this->db->select('*')->from('dummy_update_kelas')->where('id_kelas', $kelas_id)->get()->result_object();
    }

    public function insertDummyUpdateKelas($data)
    {
        $this->db->insert('dummy_update_kelas', $data);
    }

    public function getDummyUpdateKelasById($kelas_id)
    {
        return $this->db->select('*')
            ->from('dummy_update_kelas')
            ->where('id_kelas', $kelas_id)
            ->order_by('level', 'desc')
            ->get()->row_object();
    }

    public function getKelasRevisi($kelas_id)
    {
        return $this->db->select('*')
            ->from('kelas')
            ->join('dummy_update_kelas as duk', 'duk.id_kelas = kelas.kelas_id')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas.nama_kelas_id')
            ->join('matakuliah as mak', 'mak.id_matakuliah=kelas.id_matakuliah')
            ->where('duk.id_kelas', $kelas_id)
            ->order_by('duk.level', 'desc')
            ->get()->row_object();
    }

    public function getNilaiRevisiLevel1($kelas_id, $level, $ta)
    {
        return $this->db->select('khd.kode_khs_detail, khd.kode_krs_detail, mah.nim, nama_mahasiswa, max(ket) as ket, max(dumm.harian) as nilai_harian, max(dumm.uts) as nilai_uts, max(dumm.uas) as nilai_uas, max(dumm.na) as nilai_akhir,block.id as block_id,mbkm.id as mbkm_id,harian,uts,uas,na,dumm.level, khd.nilai_harian as khs_harian, khd.nilai_uts as khs_uts, khd.nilai_uas as khs_uas, khd.nilai_akhir as khs_na')
            ->from('kelas_mahasiswa as km')
            ->join('kelas', 'kelas.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->join('mbkm', 'mbkm.nim = mah.nim AND mbkm.kode_ta = ' . $this->db->escape($ta), 'left')
            ->join('block', 'block.nim = mah.nim', 'left')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('dummy_update_nilai as dumm', 'dumm.kode_khs_detail=khd.kode_khs_detail and dumm.level = ' . $this->db->escape($level), 'left')
            ->where('km.kelas_id', $kelas_id)
            ->group_by('mah.nim')
            ->get()->result_object();
    }

    public function getNilaiRevisiLevel2($kelas_id, $level, $ta)
    {
        return $this->db->select('khd.kode_khs_detail, khd.kode_krs_detail, mah.nim, nama_mahasiswa, max(ket) as ket, max(dumm.harian) as nilai_harian, max(dumm.uts) as nilai_uts, max(dumm.uas) as nilai_uas, max(dumm.na) as nilai_akhir,block.id as block_id,mbkm.id as mbkm_id,harian,uts,uas,na,dumm.level, khd.nilai_harian as khs_harian, khd.nilai_uts as khs_uts, khd.nilai_uas as khs_uas, khd.nilai_akhir as khs_na')
            ->from('kelas_mahasiswa as km')
            ->join('kelas', 'kelas.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->join('mbkm', 'mbkm.nim = mah.nim AND mbkm.kode_ta = ' . $this->db->escape($ta), 'left')
            ->join('block', 'block.nim = mah.nim', 'left')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('dummy_update_nilai as dumm', 'dumm.kode_khs_detail=khd.kode_khs_detail and dumm.level = ' . $this->db->escape($level + 1), 'left')
            ->where('km.kelas_id', $kelas_id)
            ->group_by('mah.nim')
            ->get()->result_object();
    }

    public function getSistemPenilaian()
    {
        return $this->db->select('*')
            ->from('sistem_penilaian_detail as spd')
            ->where('spd.kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->get()->result();
    }

    public function getPersentaseFrom($table, $kelas_id)
    {
        return $this->db->from($table)->where('kelas_id', $kelas_id)->get()->row_object();
    }

    public function checkDummyUpdateNilai($id, $level)
    {
        return $this->db->select('*')->from('dummy_update_nilai')
            ->where('kode_khs_detail', $id)
            ->where('level', $level)
            ->get()->num_rows();
    }

    public function updateDummyUpdateNilai($id, $level, $data)
    {
        $this->db->where('kode_khs_detail', $id)
            ->where('level', $level)
            ->update('dummy_update_nilai', $data);
    }

    public function insertDummyUpdateNilai($data)
    {
        $this->db->insert('dummy_update_nilai', $data);
    }

    public function getGradeNilaiRevisi($id, $level)
    {
        return $this->db->select('grade,dun.harian,dun.uts,dun.uas,dun.na')
            ->from('dummy_update_nilai as dun,sistem_penilaian_detail as spd')
            ->where('kode_khs_detail', $id)
            ->where('dun.level', $level)
            ->where('spd.kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->where('na >= spd.nilai_minimum AND na <= spd.nilai_maksimum')
            ->get()->row_object();
    }

    public function getDummyUpdateKelasStatus($kelas_id)
    {
        return $this->db->select('*')
            ->from('dummy_update_kelas')
            ->where('id_kelas', $kelas_id)
            ->where('status !=', 3)
            ->get()->num_rows();
    }

    public function getDummyUpdateKelasValid($kelas_id)
    {
        return $this->db->select('*')
            ->from('dummy_update_kelas')
            ->where('id_kelas', $kelas_id)
            ->where('status !=', 3)
            ->order_by('level', 'asc')
            ->limit('1')
            ->get()->result_object();
    }

    public function getDummyUpdateKelasLast($kelas_id)
    {
        return $this->db->select('*')
            ->from('dummy_update_kelas')
            ->where('id_kelas', $kelas_id)
            ->order_by('level', 'desc')
            ->limit('1')
            ->get()->result_object();
    }

    public function getDummyUpdateKelasByLevel($kelas_id)
    {
        return $this->db->where('status_dosen', 'R')->where('id_kelas', $kelas_id)->get('dummy_update_kelas')->row_object();
    }

    public function getChooseRevisi($kode_dosen, $kode_tahun_akademik)
    {
        return $this->db->select('*')
            ->from('mengajar as meng')
            ->join('kelas', 'kelas.kelas_id=meng.kelas_id')
            ->join('matakuliah as mak', 'kelas.id_matakuliah=mak.id_matakuliah')
            ->join('program_studi as ps', 'ps.kode_program_studi=kelas.kode_program_studi')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas.nama_kelas_id')
            ->where("EXISTS (
                SELECT 1 FROM kelas_mahasiswa km
                JOIN krs_detail kd ON kd.kode_krs_detail = km.kode_krs_detail
                JOIN krs ON krs.kode_krs = kd.kode_krs
                JOIN mahasiswa m ON m.nim = krs.nim
                WHERE km.kelas_id = kelas.kelas_id
                AND LEFT(m.nim, 2) <= '24'
            )")
            ->where('kode_dosen', $kode_dosen)
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->get()->result_object();
    }

    public function deleteDummyUpdateKelas($kelas, $level)
    {
        $this->db->where(array('id_kelas' => $kelas, 'level' => $level))->delete('dummy_update_kelas');
    }

    public function deleteDummyUpdateNilai($kelas, $level)
    {
        $this->db->where(array('kelas_id' => $kelas, 'level' => $level))->delete('dummy_update_nilai');
    }

    public function getDummyUpdateNilaiKet($id, $kelas_id, $level)
    {
        return $this->db->select('ket')
            ->from('dummy_update_nilai')
            ->where('kode_khs_detail', $id)
            ->where('kelas_id', $kelas_id)
            ->where('level', $level)
            ->get()->row_object();
    }

    public function getDummyUpdateNilaiKetPrev($id, $kelas_id, $level)
    {
        return $this->db->select('ket')
            ->from('dummy_update_nilai')
            ->where('kode_khs_detail', $id)
            ->where('kelas_id', $kelas_id)
            ->where('level', ($level - 1))
            ->get()->row_object();
    }

    public function getDummyUpdateNilaiData($id, $level)
    {
        return $this->db->select('*')
            ->from('dummy_update_nilai')
            ->where('kode_khs_detail', $id)
            ->where('level', $level)
            ->get()->row_object();
    }

    public function getDummyUpdateNilaiDataPrev($id, $level)
    {
        return $this->db->select('*')
            ->from('dummy_update_nilai')
            ->where('kode_khs_detail', $id)
            ->where('level', $level - 1)
            ->get()->row_object();
    }

    public function updateDummyUpdateNilaiKet($kelas, $level, $id, $ket)
    {
        return $this->db->where('kelas_id', $kelas)->where('level', $level)->where('kode_khs_detail', $id)->update('dummy_update_nilai', array('ket' => $ket));
    }

    public function getExcelMahasiswa($kelas_id)
    {
        return $this->db->select('mah.nim, mah.nama_mahasiswa')
            ->from('kelas_mahasiswa as km')
            ->join('kelas', 'kelas.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->where('km.kelas_id', $kelas_id)
            ->group_by('mah.nim')
            ->get()->result_object();
    }

    public function getImportExcelMahasiswa($kelas)
    {
        return $this->db->select('*')
            ->from('kelas_mahasiswa')
            ->join('krs_detail', 'krs_detail.kode_krs_detail = kelas_mahasiswa.kode_krs_detail')
            ->join('krs', 'krs.kode_krs = krs_detail.kode_krs')
            ->join('khs_detail', 'khs_detail.kode_krs_detail = krs_detail.kode_krs_detail')
            ->where('kelas_mahasiswa.kelas_id', $kelas)
            ->get()->result_object();
    }

    public function insertBatchDummyUpdateNilai($obj)
    {
        $this->db->insert_batch('dummy_update_nilai', $obj);
    }

    public function updateDummyUpdateKelas($kelas, $level)
    {
        $this->db->where('id_kelas', $kelas)->where('level', $level)->update('dummy_update_kelas', array('status_dosen' => 'T', 'status' => '1'));
    }

    public function getRevisiNilaiMahasiswa($kelas, $level, $ta)
    {
        return $this->db->select('mah.nim,mah.nama_mahasiswa,dun.ket,dun.harian,dun.uts,dun.uas,dun.na,khd.nilai_harian as khs_harian,khd.nilai_uts as khs_uts,khd.nilai_uas as khs_uas,khd.nilai_akhir as khs_na,mbkm.id as mbkm_id,block.id as block_id')
            ->from('kelas_mahasiswa as km')
            ->join('kelas', 'kelas.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('dummy_update_nilai as dun', 'dun.kode_khs_detail=khd.kode_khs_detail AND dun.level = ' . $this->db->escape($level), 'left')
            ->join('mbkm', 'mbkm.nim = mah.nim AND mbkm.kode_ta = ' . $this->db->escape($ta), 'left')
            ->join('block', 'block.nim = mah.nim', 'left')
            ->where('km.kelas_id', $kelas)
            ->group_by('mah.nim')
            ->get()->result_object();
    }

    public function getRevisiDosenKelas($kelas_id)
    {
        return $this->db->select('*, mt.kode_matakuliah as kdmk')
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
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->row();
    }

    public function getRevisiQuery2($id, $level, $ta)
    {
        return $this->db->select('mah.nim, nama_mahasiswa, ket, harian, uts, uas, na, grade, block.id as block_id, mbkm.id as mbkm_id')
            ->from('kelas_mahasiswa as km, sistem_penilaian_detail as spd')
            ->join('kelas', 'kelas.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'krs.nim=mah.nim')
            ->join('mbkm', 'mbkm.nim = mah.nim AND mbkm.kode_ta = ' . $this->db->escape($ta), 'left')
            ->join('block', 'block.nim = mah.nim', 'left')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('dummy_update_nilai as dun', 'dun.kode_khs_detail=khd.kode_khs_detail')
            ->where('kelas.kelas_id', $id)
            ->where('dun.level', $level)
            ->where('spd.kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->where('na >= spd.nilai_minimum AND na <= spd.nilai_maksimum')
            ->where('block.nim', null)
            ->group_by('nim')
            ->order_by('substr(mah.nim,1,2) asc')
            ->order_by('substr(mah.nim,6,1) asc')
            ->order_by('substr(mah.nim,-4,4) asc')
            ->get()->result();
    }

    public function getPersentaseNilaiDosen($id)
    {
        return $this->db->from('persentasi_nilai_dosen')->where('kelas_id', $id)->get()->row_object();
    }

    public function updateDosenKelasRevisi($id)
    {
        $this->db->where('id_kelas', $id)->update('dummy_update_kelas', array('status_dosen' => 'F'));
    }

    // ========== KPAT REVISI ==========

    public function getChooseRevisiKpat($kode_dosen, $kode_tahun_akademik)
    {
        return $this->db->select('*')
            ->from('mengajar_kpat as meng')
            ->join('kelas_kpat', 'kelas_kpat.kelas_id=meng.kelas_id')
            ->join('matakuliah as mak', 'kelas_kpat.id_matakuliah=mak.id_matakuliah')
            ->join('program_studi as ps', 'ps.kode_program_studi=kelas_kpat.kode_program_studi')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas_kpat.nama_kelas_id')
            ->where('kode_dosen', $kode_dosen)
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->get()->result_object();
    }

    public function getDummyUpdateKelasKpatStatus($kelas_id)
    {
        return $this->db->select('*')
            ->from('dummy_update_kelas_kpat')
            ->where('id_kelas', $kelas_id)
            ->where('status !=', 3)
            ->get()->num_rows();
    }

    public function getDummyUpdateKelasKpatValid($kelas_id)
    {
        return $this->db->select('*')
            ->from('dummy_update_kelas_kpat')
            ->where('id_kelas', $kelas_id)
            ->where('status !=', 3)
            ->order_by('level', 'asc')
            ->limit('1')
            ->get()->result_object();
    }

    public function getDummyUpdateKelasKpatLast($kelas_id)
    {
        return $this->db->select('*')
            ->from('dummy_update_kelas_kpat')
            ->where('id_kelas', $kelas_id)
            ->order_by('level', 'desc')
            ->limit('1')
            ->get()->result_object();
    }

    public function getDummyUpdateKelasKpatAll($kelas_id)
    {
        return $this->db->select('*')->from('dummy_update_kelas_kpat')->where('id_kelas', $kelas_id)->get()->result_object();
    }

    public function getDummyUpdateKelasKpatByLevel($kelas_id)
    {
        return $this->db->where('status_dosen', 'R')->where('id_kelas', $kelas_id)->get('dummy_update_kelas_kpat')->row_object();
    }

    public function getNilaiMahasiswaKpatRevisi($kelas_id, $level, $ta)
    {
        return $this->db->select('khd.kode_khs_detail, khd.kode_krs_detail, mah.nim, nama_mahasiswa, ket, dumm.harian as nilai_harian, dumm.uts as nilai_uts, dumm.uas as nilai_uas, dumm.na as nilai_akhir,block.id as block_id,mbkm.id as mbkm_id,harian,uts,uas,na')
            ->from('kelas_mahasiswa_kpat as km')
            ->join('kelas_kpat', 'kelas_kpat.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->join('mbkm', 'mbkm.nim = mah.nim AND mbkm.kode_ta = ' . $this->db->escape($ta), 'left')
            ->join('block', 'block.nim = mah.nim', 'left')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('dummy_update_nilai_kpat as dumm', 'dumm.kode_khs_detail=khd.kode_khs_detail')
            ->where('dumm.kelas_id', $kelas_id)
            ->where('dumm.level', $level)
            ->group_by('mah.nim')
            ->get()->result();
    }

    public function getNilaiMahasiswaKpatRevisiPrev($kelas_id, $level, $ta)
    {
        return $this->db->select('khd.kode_khs_detail, khd.kode_krs_detail, mah.nim, nama_mahasiswa, max(ket) as ket, max(dumm.harian) as nilai_harian, max(dumm.uts) as nilai_uts, max(dumm.uas) as nilai_uas, max(dumm.na) as nilai_akhir,block.id as block_id,mbkm.id as mbkm_id,harian,uts,uas,na')
            ->from('kelas_mahasiswa_kpat as km')
            ->join('kelas_kpat', 'kelas_kpat.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->join('mbkm', 'mbkm.nim = mah.nim AND mbkm.kode_ta = ' . $this->db->escape($ta), 'left')
            ->join('block', 'block.nim = mah.nim', 'left')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('dummy_update_nilai_kpat as dumm', 'dumm.kode_khs_detail=khd.kode_khs_detail and dumm.level = ' . $this->db->escape($level - 1), 'left')
            ->where('km.kelas_id', $kelas_id)
            ->group_by('mah.nim')
            ->get()->result_object();
    }

    public function deleteDummyUpdateKelasKpat($kelas, $level)
    {
        $this->db->where(array('id_kelas' => $kelas, 'level' => $level))->delete('dummy_update_kelas_kpat');
    }

    public function deleteDummyUpdateNilaiKpat($kelas, $level)
    {
        $this->db->where(array('kelas_id' => $kelas, 'level' => $level))->delete('dummy_update_nilai_kpat');
    }

    public function checkDummyUpdateNilaiKpat($id, $level)
    {
        return $this->db->select('*')->from('dummy_update_nilai_kpat')
            ->where('kode_khs_detail', $id)
            ->where('level', $level)
            ->get()->num_rows();
    }

    public function updateDummyUpdateNilaiKpat($id, $level, $data)
    {
        $this->db->where('kode_khs_detail', $id)
            ->where('level', $level)
            ->update('dummy_update_nilai_kpat', $data);
    }

    public function insertDummyUpdateNilaiKpat($data)
    {
        $this->db->insert('dummy_update_nilai_kpat', $data);
    }

    public function getGradeNilaiKpatRevisi($id)
    {
        return $this->db->select('grade,dun.harian,dun.uts,dun.uas,dun.na')
            ->from('dummy_update_nilai_kpat as dun,sistem_penilaian_detail as spd')
            ->where('kode_khs_detail', $id)
            ->where('spd.kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->where('na >= spd.nilai_minimum AND na <= spd.nilai_maksimum')
            ->get()->row_object();
    }

    public function getDummyUpdateNilaiKpatKet($id, $kelas_id, $level)
    {
        return $this->db->select('ket')
            ->from('dummy_update_nilai_kpat')
            ->where('kode_khs_detail', $id)
            ->where('kelas_id', $kelas_id)
            ->where('level', $level)
            ->get()->row_object();
    }

    public function getDummyUpdateNilaiKpatPrev($id, $kelas_id, $level)
    {
        return $this->db->select('ket')
            ->from('dummy_update_nilai_kpat')
            ->where('kode_khs_detail', $id)
            ->where('kelas_id', $kelas_id)
            ->where('level', ($level - 1))
            ->get()->row_object();
    }

    public function getDummyUpdateNilaiKpatData($id, $level)
    {
        return $this->db->select('*')
            ->from('dummy_update_nilai_kpat')
            ->where('kode_khs_detail', $id)
            ->where('level', $level)
            ->get()->row_object();
    }

    public function getDummyUpdateNilaiKpatDataPrev($id, $level)
    {
        return $this->db->select('*')
            ->from('dummy_update_nilai_kpat')
            ->where('kode_khs_detail', $id)
            ->where('level', $level - 1)
            ->get()->row_object();
    }

    public function updateDummyUpdateNilaiKpatKet($kelas_id, $level, $id, $ket)
    {
        return $this->db->where('kelas_id', $kelas_id)->where('level', $level)->where('kode_khs_detail', $id)->update('dummy_update_nilai_kpat', array('ket' => $ket));
    }

    public function updateDummyUpdateKelasKpat($kelas, $level)
    {
        $this->db->where('id_kelas', $kelas)->where('level', $level)->update('dummy_update_kelas_kpat', array('status_dosen' => 'T', 'status' => '1'));
    }

    public function insertDummyUpdateKelasKpat($data)
    {
        $this->db->insert('dummy_update_kelas_kpat', $data);
    }

    public function getRevisiNilaiMahasiswaKpat($kelas, $level, $ta)
    {
        return $this->db->select('mah.nim,mah.nama_mahasiswa,ket,grade,dun.harian,dun.uts,dun.uas,dun.na,mbkm.id as mbkm_id,block.id as block_id')
            ->from('dummy_update_nilai_kpat as dun,sistem_penilaian_detail as spd')
            ->join('khs_detail as khd', 'khd.kode_khs_detail=dun.kode_khs_detail')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->join('mbkm', 'mbkm.nim = mah.nim AND mbkm.kode_ta = ' . $this->db->escape($ta), 'left')
            ->join('block', 'block.nim = mah.nim', 'left')
            ->where('spd.kode_sistem_penilaian', self::KODE_SISTEM_PENILAIAN_AKTIF)
            ->where('dun.kelas_id', $kelas)
            ->where('dun.level', $level)
            ->where('dun.na >= spd.nilai_minimum AND dun.na <= spd.nilai_maksimum')
            ->group_by('mah.nim')
            ->get()->result_object();
    }

    public function getDosenPengampuFromKelas($kelas_id)
    {
        return $this->db->select('kelas_kpat.kelas_id, DS.nama_dosen')
            ->from('kelas_kpat')
            ->join('mengajar_kpat', 'mengajar_kpat.kelas_id=kelas_kpat.kelas_id')
            ->join('dosen as DS', 'DS.kode_dosen=mengajar_kpat.kode_dosen')
            ->where('kelas_kpat.kelas_id', $kelas_id)
            ->get()->row();
    }

    public function getKaprodiFromKelasKpat($kelas_id)
    {
        return $this->db->select('kelas_kpat.kelas_id, KP.nama_dosen')->from('kelas_kpat')
            ->join('program_studi', 'kelas_kpat.kode_program_studi = program_studi.kode_program_studi')
            ->join('kaprodi', 'kaprodi.kode_program_studi=program_studi.kode_program_studi')
            ->join('dosen as KP', 'KP.kode_dosen=kaprodi.kode_dosen')
            ->where('kelas_id', $kelas_id)
            ->get()->row();
    }

    public function getDekanFromKelasKpat($kelas_id)
    {
        return $this->db->select('kelas_kpat.kelas_id, DK.nama_dosen')->from('kelas_kpat')
            ->join('program_studi', 'kelas_kpat.kode_program_studi = program_studi.kode_program_studi')
            ->join('fakultas', 'fakultas.kode_fakultas=program_studi.kode_fakultas')
            ->join('dosen as DK', 'DK.kode_dosen=fakultas.dekan')
            ->where('kelas_id', $kelas_id)
            ->get()->row();
    }

    public function updateDosenKelasRevisiKpat($id)
    {
        $this->db->where('id_kelas', $id)->update('dummy_update_kelas_kpat', array('status_dosen' => 'F'));
    }

    // ========== UPDATE NILAI & CATATAN REVISI BATCH ==========

    public function getMengajarWithUpdate($kode_dosen, $kode_tahun_akademik)
    {
        return $this->db->select('*')
            ->from('mengajar as meng')
            ->join('kelas', 'kelas.kelas_id=meng.kelas_id')
            ->join('matakuliah as mak', 'kelas.id_matakuliah=mak.id_matakuliah')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas.nama_kelas_id')
            ->join('dummy_update_kelas as duk', 'duk.id_kelas = kelas.kelas_id', 'left')
            ->where('kode_dosen', $kode_dosen)
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->get()->result();
    }

    public function getMengajarWithUpdateProdi($kode_dosen, $kode_tahun_akademik)
    {
        return $this->db->select('*')
            ->from('mengajar as meng')
            ->join('kelas', 'kelas.kelas_id=meng.kelas_id')
            ->join('program_studi as ps', 'ps.kode_program_studi=kelas.kode_program_studi')
            ->join('matakuliah as mak', 'kelas.id_matakuliah=mak.id_matakuliah')
            ->join('nama_kelas as nk', 'nk.nama_kelas_id=kelas.nama_kelas_id')
            ->join('dummy_update_kelas as duk', 'duk.id_kelas = kelas.kelas_id', 'left')
            ->where('kode_dosen', $kode_dosen)
            ->where('kode_tahun_akademik', $kode_tahun_akademik)
            ->get()->result();
    }

    public function exisDummyUpdateNilai($kode_khs_detail)
    {
        $cek = $this->db->get_where('dummy_update_nilai', array('kode_khs_detail' => $kode_khs_detail))->row_object();
        return !empty($cek);
    }

    public function addOrUpdateDummyUpdateNilai($kode_khs_detail, array $data_add, array $data_update)
    {
        if ($this->exisDummyUpdateNilai($kode_khs_detail)) {
            return $this->db->where('kode_khs_detail', $kode_khs_detail)->update('dummy_update_nilai', $data_update);
        }
        return $this->db->insert('dummy_update_nilai', $data_add);
    }

    public function getDummyUpdateNilai($kode_khs_detail)
    {
        return $this->db->select('*')->from('dummy_update_nilai')->where('kode_khs_detail', $kode_khs_detail)->get()->row_object();
    }

    public function getNilaiMahasiswaUpdateUts($kelas_id)
    {
        return $this->db->select('khd.kode_khs_detail, khd.kode_krs_detail, mah.nim, nama_mahasiswa,nilai_harian,nilai_uts,nilai_uas,dun.harian,dun.uts,dun.uas')
            ->from('kelas_mahasiswa as km')
            ->join('kelas', 'kelas.kelas_id=km.kelas_id')
            ->join('krs_detail as kd', 'kd.kode_krs_detail=km.kode_krs_detail')
            ->join('krs', 'krs.kode_krs=kd.kode_krs')
            ->join('mahasiswa as mah', 'mah.nim=krs.nim')
            ->join('khs_detail as khd', 'kd.kode_krs_detail=khd.kode_krs_detail')
            ->join('dummy_update_nilai as dun', 'dun.kode_khs_detail = khd.kode_khs_detail', 'left')
            ->where('km.kelas_id', $kelas_id)
            ->order_by('mah.nim', 'asc')
            ->get()->result();
    }

    public function checkDummyUpdateKelas($kelas_id)
    {
        return $this->db->from('dummy_update_kelas')->where('id_kelas', $kelas_id)->get()->row_object();
    }

    public function updateDummyUpdateNilaiNa($kode_khs_detail, $nilai_akhir)
    {
        $this->db->where('kode_khs_detail', $kode_khs_detail)->update('dummy_update_nilai', array('na' => round($nilai_akhir)));
    }

    public function getSelesaiUtsQueryDosenKelas($kelas_id)
    {
        return $this->db->select('*, mt.kode_matakuliah as kdmk')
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
            ->get()->row_array();
    }

    public function getSelesaiUtsQueryProdi($kelas_id)
    {
        return $this->db->select('*')
            ->from('kelas as kl')
            ->join('program_studi as ps', 'ps.kode_program_studi=kl.kode_program_studi')
            ->join('fakultas as pt', 'pt.kode_fakultas=ps.kode_fakultas')
            ->join('kaprodi as kp', 'kp.kode_program_studi=ps.kode_program_studi')
            ->join('dosen as ds', 'ds.kode_dosen=kp.kode_dosen')
            ->where('kl.kelas_id=', $kelas_id)
            ->get()->row_array();
    }

    public function updateDummyKelasStatusUts($kelas_id)
    {
        $this->db->where('id_kelas', $kelas_id)->update('dummy_update_kelas', array('status_uts_dosen' => 'T'));
    }

    public function getUpdateCatatanRevisi($kelas_id, $table, $user1, $user2)
    {
        $this->db->select('*')->from($table)->where('kelas_id', $kelas_id)->where('kode_dosen !=', null);
        if (($user1 == 'dosen' && $user2 == 'prodi') || ($user2 == 'dosen' && $user1 == 'prodi')) {
            $this->db->where('kode_prodi !=', null);
        } elseif (($user1 == 'dosen' && $user2 == 'dekan') || ($user2 == 'dosen' && $user1 == 'dekan')) {
            $this->db->where('kode_dekan !=', null);
        }
        return $this->db->get()->result_object();
    }

    private function markCatatanRevisiReadBatch($kelas_id, $table, $role_col, $target_param_col, $read_param_col)
    {
        $this->db->where('kelas_id', $kelas_id)
            ->where('kode_dosen !=', null)
            ->where($role_col . ' !=', null)
            ->where($target_param_col, null)
            ->where($read_param_col, 1)
            ->update($table, array($target_param_col => 1));
    }

    public function updateCatatanRevisiDosenBatch($kelas_id, $table)
    {
        $this->markCatatanRevisiReadBatch($kelas_id, $table, 'kode_prodi', 'param_dosen', 'param_prodi');
    }

    public function updateCatatanRevisiProdiBatch($kelas_id, $table)
    {
        $this->markCatatanRevisiReadBatch($kelas_id, $table, 'kode_prodi', 'param_prodi', 'param_dosen');
    }

    public function updateCatatanRevisiDosenDekanBatch($kelas_id, $table)
    {
        $this->markCatatanRevisiReadBatch($kelas_id, $table, 'kode_dekan', 'param_dosen', 'param_dekan');
    }

    public function updateCatatanRevisiDekanBatch($kelas_id, $table)
    {
        $this->markCatatanRevisiReadBatch($kelas_id, $table, 'kode_dekan', 'param_dekan', 'param_dosen');
    }

    public function insertUpdateCatatanRevisi($table, $data)
    {
        return $this->db->insert($table, $data);
    }

    // ========== HIGH-LEVEL ORCHESTRATION (PENILAIAN CONTROLLER) ==========

    public function simpanInputKomponenDummyNilai($kode_khs_detail, $kode_krs_detail, $kelas_id, $field, $nilai)
    {
        $val = ($nilai === '') ? null : $nilai;
        $data_add = array(
            'dummy_id'        => $kode_khs_detail,
            'kode_khs_detail' => $kode_khs_detail,
            'kode_krs_detail' => $kode_krs_detail,
            $field            => $val,
        );
        $data_update = array($field => $val);
        $ubah = $this->dosenakademikservice->addOrUpdateDummyNilai($kode_khs_detail, $data_add, $data_update);

        if ($field === 'dummy_na') {
            return array('ubah' => (bool) $ubah, 'na' => $val);
        }

        $persentasi_nilai = $this->dosenakademikservice->getPersentasiNilai($kelas_id);
        $nil = $this->dosenakademikservice->getDummyNilaiByKhs($kode_khs_detail);
        $nilai_akhir = $nil
            ? $this->akademikcalculatorservice->hitungNilaiAkhir($nil->dummy_harian, $nil->dummy_uts, $nil->dummy_uas, $persentasi_nilai, null)
            : 0;
        $this->dosenakademikservice->updateDummyNilaiNa($kode_khs_detail, $nilai_akhir);

        return array(
            'status' => $ubah ? 'true' : 'false',
            'na'     => $nilai_akhir,
        );
    }

    public function buildPesanRevisiData($kelas_id, $user1, $user2, $table, $param_label, $is_update_batch = false)
    {
        $pesan = array();
        if ($is_update_batch) {
            $pesan = $this->getUpdateCatatanRevisi($kelas_id, $table, $user1, $user2);
            if ($user1 == 'dosen' && $user2 == 'prodi') {
                $this->updateCatatanRevisiDosenBatch($kelas_id, $table);
            } elseif ($user2 == 'dosen' && $user1 == 'prodi') {
                $this->updateCatatanRevisiProdiBatch($kelas_id, $table);
            } elseif ($user1 == 'dosen' && $user2 == 'dekan') {
                $this->updateCatatanRevisiDosenDekanBatch($kelas_id, $table);
            } elseif ($user2 == 'dosen' && $user1 == 'dekan') {
                $this->updateCatatanRevisiDekanBatch($kelas_id, $table);
            }
        } else {
            $pesan = $this->dosenakademikservice->getCatatanRevisi($kelas_id, $user1, $user2);
            if ($user1 == 'dosen' && $user2 == 'prodi') {
                $this->dosenakademikservice->updateCatatanRevisiDosen($kelas_id, $table);
            } elseif ($user2 == 'dosen' && $user1 == 'prodi') {
                $this->dosenakademikservice->updateCatatanRevisiProdi($kelas_id, $table);
            } elseif ($user1 == 'dosen' && $user2 == 'dekan') {
                $this->dosenakademikservice->updateCatatanRevisiDosenDekan($kelas_id, $table);
            } elseif ($user2 == 'dosen' && $user1 == 'dekan') {
                $this->dosenakademikservice->updateCatatanRevisiDekan($kelas_id, $table);
            }
        }

        $dosen = $this->dosenakademikservice->getDosenPengampu($kelas_id);
        $prodi = $this->dosenakademikservice->getKaprodiFromKelas($kelas_id);
        $dekan = $this->dosenakademikservice->getDekanFromKelas($kelas_id);

        return array(
            'pesan'  => $pesan,
            'param'  => $param_label,
            'target' => $user2,
            'dosen'  => $dosen ? $dosen->nama_dosen : '',
            'prodi'  => $prodi ? $prodi->nama_dosen : '',
            'dekan'  => $dekan ? $dekan->nama_dosen : '',
        );
    }

    public function buildPesanPayload($kelas_id, $user1, $user2, $pesan_input, $tgl_input)
    {
        if ($user1 == 'dosen') {
            $target_col = ($user2 == 'prodi') ? 'kode_prodi' : 'kode_dekan';
            return array(
                'kelas_id'    => $kelas_id,
                'kode_dosen'  => 1,
                $target_col   => 1,
                'param_dosen' => 1,
                'pesan_dosen' => $pesan_input,
                'tgl_dosen'   => $tgl_input,
            );
        }
        if ($user1 == 'koprodi') {
            return array(
                'kelas_id'    => $kelas_id,
                'kode_dosen'  => 1,
                'kode_prodi'  => 1,
                'param_prodi' => 1,
                'pesan_prodi' => $pesan_input,
                'tgl_prodi'   => $tgl_input,
            );
        }
        if ($user1 == 'dekan') {
            return array(
                'kelas_id'    => $kelas_id,
                'kode_dosen'  => 1,
                'kode_dekan'  => 1,
                'param_dekan' => 1,
                'pesan_dekan' => $pesan_input,
                'tgl_prodi'   => $tgl_input,
            );
        }
        return null;
    }

    public function prosesSelesaiNilai($kelas_id, $validasi_prodi, $tipe = 'uas', $ensure_dummy = true)
    {
        $query_dosen_kelas = $this->dosenakademikservice->getQueryDosenKelas($kelas_id);
        $query_prodi = $this->dosenakademikservice->getQueryProdi($kelas_id);
        $this->dosenakademikservice->getQueryFakultas($kelas_id);

        if ($ensure_dummy) {
            $kelas_mahasiswa_1 = $this->dosenakademikservice->getNilaiMahasiswaUts($kelas_id);
            $kelas_mahasiswa_2 = $this->dosenakademikservice->getNilaiMahasiswaUasWithGrade($kelas_id);
            if (count($kelas_mahasiswa_1) != count($kelas_mahasiswa_2)) {
                $field_check = ($tipe === 'uts') ? 'dummy_uts' : 'dummy_uas';
                $this->dosenakademikservice->checkAndInsertDummyNilai($kelas_mahasiswa_1, 'dummy_nilai', $field_check);
            }
        }

        $label_nilai = ($tipe === 'uts') ? 'Nilai UTS' : (($tipe === 'uas') ? 'Nilai UAS' : 'Nilai akhir matakuliah');

        try {
            $this->dosenakademikservice->transBegin();
            if ($tipe === 'uts') {
                $this->dosenakademikservice->updateKelasStatusNilaiUts($kelas_id);
                $validasi_row = ($validasi_prodi == 'T')
                    ? array('kelas_id' => $kelas_id, 'isian_uts' => 'T', 'validasi_prodi_uts' => 'T')
                    : array('kelas_id' => $kelas_id, 'isian_uts' => 'T');
            } else {
                $this->dosenakademikservice->updateKelasStatusNilai($kelas_id);
                $validasi_row = ($validasi_prodi == 'T')
                    ? array('kelas_id' => $kelas_id, 'isian' => 'T', 'validasi_prodi' => 'T')
                    : array('kelas_id' => $kelas_id, 'isian' => 'T');
            }
            $this->dosenakademikservice->insertKelasValidasi($validasi_row);

            if ($validasi_prodi != 'T' && $query_dosen_kelas && $query_prodi) {
                $aksi = ($validasi_prodi == 'F')
                    ? 'sudah selesai diinputkan oleh ' . $query_dosen_kelas['nama_dosen'] . ' selaku dosen pengampu dan menunggu validasi dari '
                    : 'sudah selesai direvisi oleh ' . $query_dosen_kelas['nama_dosen'] . ' selaku dosen pengampu dan menunggu validasi ulang dari ';
                $msg = '*SIAKAD UBG* - ' . $label_nilai . ' ' . $query_dosen_kelas['kdmk'] . ' - ' . $query_dosen_kelas['nama_matakuliah']
                     . ' Kelas ' . $query_dosen_kelas['nama_kelas'] . ' Semester ' . $query_dosen_kelas['semester'] . ', '
                     . $aksi . $query_prodi['nama_dosen'] . ' selaku Ketua Program Studi ' . $query_prodi['nama_program_studi']
                     . ', Kode Kelas *[' . $query_dosen_kelas['kelas_id'] . ']*';
                kirim_ke_telegram($query_prodi['chatid'], $msg);
            }

            $this->dosenakademikservice->transCommit();
        } catch (PDOException $exception) {
            $this->dosenakademikservice->transRollback();
        }
    }

    public function prepareChooseNilaiData($kode_dosen, $kode_tahun_akademik, $tipe = 'uts')
    {
        $time = $this->dosenakademikservice->getAktivasi($kode_tahun_akademik);
        $is_uts = ($tipe === 'uts');
        $table_catatan = $is_uts ? 'catatan_revisi' : 'catatan_revisi_uas';

        $data_list = $is_uts
            ? $this->dosenakademikservice->getChooseNilaiUts($kode_dosen, $kode_tahun_akademik)
            : $this->dosenakademikservice->getChooseNilaiUas($kode_dosen, $kode_tahun_akademik);
        $data1_list = $is_uts
            ? $data_list
            : $this->dosenakademikservice->getChooseNilaiUasWithProdi($kode_dosen, $kode_tahun_akademik);

        $pesan_prodi = array();
        $pesan_dekan = array();
        foreach ($data1_list as $key => $value) {
            $pesan_prodi[$key] = count($this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, $table_catatan, 'prodi'));
            $pesan_dekan[$key] = count($this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, $table_catatan, 'dekan'));
        }

        $common = array(
            'pesan_dekan' => $pesan_dekan,
            'pesan_prodi' => $pesan_prodi,
            'time'        => $time,
        );

        $param_flag = $is_uts ? $time->param_uts : $time->param_uas;
        if ($param_flag == '0') {
            return array(
                'view' => $is_uts ? 'dosen/penilaian/V_failed_uts' : 'dosen/penilaian/V_failed_uas',
                'data' => $common + array('data' => $data_list),
            );
        }

        $tgl_awal = $is_uts ? $time->tgl_awal_uts : $time->tgl_awal_uas;
        $tgl_akhir = $is_uts ? $time->tgl_akhir_uts : $time->tgl_akhir_uas;
        $now_ts = strtotime(date('Y-m-d H:s:i'));

        if (strtotime($tgl_awal) <= $now_ts && strtotime($tgl_akhir) >= $now_ts) {
            return array(
                'view' => $is_uts ? 'dosen/penilaian/V_choose_nilai_uts' : 'dosen/penilaian/V_choose_nilai_uas',
                'data' => $common + array('data' => $data_list),
            );
        }

        if ($is_uts) {
            $this->dosenakademikservice->updateKelasParamUts($kode_tahun_akademik);
            if (date('Y-m-d H:s:i') >= date('Y-m-d H:s:i', strtotime('+2 days', strtotime($tgl_akhir)))) {
                $this->dosenakademikservice->updateKelasParamUtsRevisi($kode_tahun_akademik);
            }
        } else {
            $this->dosenakademikservice->updateKelasParamUas($kode_tahun_akademik);
            if (date('Y-m-d H:s:i') >= date('Y-m-d H:s:i', strtotime('+2 days', strtotime($tgl_akhir)))) {
                $this->dosenakademikservice->updateKelasParamUasRevisi($kode_tahun_akademik);
            }
        }

        return array(
            'view' => $is_uts ? 'dosen/penilaian/V_choose_nilai_uts_validated' : 'dosen/penilaian/V_choose_nilai_uas_validated',
            'data' => $common + array('data' => $data1_list),
        );
    }

    public function prepareChooseRevisiData($kode_dosen, $kode_tahun_akademik)
    {
        $data_kelas = $this->getChooseRevisi($kode_dosen, $kode_tahun_akademik);
        $pesan_prodi = array();
        $pesan_dekan = array();

        foreach ($data_kelas as $key => $value) {
            $data_cek = $this->getDummyUpdateKelasStatus($value->kelas_id);
            $data_kelas_valid = ($data_cek > 0)
                ? $this->getDummyUpdateKelasValid($value->kelas_id)
                : $this->getDummyUpdateKelasLast($value->kelas_id);

            $data_kelas[$key]->validasi = $data_kelas_valid;
            $row_status = !empty($data_kelas_valid) ? $data_kelas_valid[0] : null;
            $data_kelas[$key]->status_dosen = $row_status->status_dosen ?? null;
            $data_kelas[$key]->status_prodi = $row_status->status_prodi ?? null;
            $data_kelas[$key]->status_dekan = $row_status->status_dekan ?? null;

            $pesan_prodi[$key] = count($this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, 'catatan_revisi_uas', 'prodi'));
            $pesan_dekan[$key] = count($this->dosenakademikservice->getCatatanRevisiCount($value->kelas_id, 'catatan_revisi_uas', 'dekan'));
        }

        return array(
            'pesan_dekan'         => $pesan_dekan,
            'pesan_prodi'         => $pesan_prodi,
            'data'                => $data_kelas,
            'kode_tahun_akademik' => $kode_tahun_akademik,
        );
    }

    public function prepareHalamanRevisiData($kelas_id, $ta = null)
    {
        $ta = $ta ?: ta_kode();
        $semua_kelas = $this->getDummyUpdateKelas($kelas_id);
        if (!$semua_kelas) {
            $this->insertDummyUpdateKelas(array('id_kelas' => $kelas_id, 'level' => '1'));
            $semua_kelas = $this->getDummyUpdateKelas($kelas_id);
        }
        $level = $semua_kelas[0]->level;
        $data_kelas = $this->getKelasRevisi($kelas_id);

        $kelas_mahasiswa1 = $this->getNilaiRevisiLevel1($kelas_id, $level, $ta);
        $kelas_mahasiswa2 = $this->getNilaiRevisiLevel2($kelas_id, $level, $ta);
        $sistem_nilai = $this->getSistemPenilaian();

        foreach ($kelas_mahasiswa1 as $key => $val) {
            if ($val->nilai_akhir) {
                $kelas_mahasiswa1[$key]->grade = $this->akademikcalculatorservice->resolveGradeFromObjects($val->nilai_akhir, $sistem_nilai, true, '');
            }
        }
        foreach ($kelas_mahasiswa2 as $key => $val) {
            if ($val->nilai_akhir) {
                $kelas_mahasiswa2[$key]->grade = $this->akademikcalculatorservice->resolveGradeFromObjects($val->nilai_akhir, $sistem_nilai, true, '');
            }
        }
        foreach ($kelas_mahasiswa2 as $key => $val) {
            if ($kelas_mahasiswa2[$key]->na == null) {
                $kelas_mahasiswa2[$key]->na = $kelas_mahasiswa1[$key]->na ?? $kelas_mahasiswa1[$key]->khs_na;
                $kelas_mahasiswa2[$key]->uas = $kelas_mahasiswa1[$key]->uas ?? $kelas_mahasiswa1[$key]->khs_uas;
                $kelas_mahasiswa2[$key]->uts = $kelas_mahasiswa1[$key]->uts ?? $kelas_mahasiswa1[$key]->khs_uts;
                $kelas_mahasiswa2[$key]->harian = $kelas_mahasiswa1[$key]->harian ?? $kelas_mahasiswa1[$key]->khs_harian;
            }
            $kelas_mahasiswa2[$key]->khs_grade = $val->khs_na
                ? $this->akademikcalculatorservice->resolveGradeFromObjects($val->khs_na, $sistem_nilai, true, '-')
                : '-';
            if ($kelas_mahasiswa2[$key]->na) {
                $kelas_mahasiswa2[$key]->grade = $this->akademikcalculatorservice->resolveGradeFromObjects($kelas_mahasiswa2[$key]->na, $sistem_nilai, false, '-');
            } elseif (!isset($kelas_mahasiswa2[$key]->grade)) {
                $kelas_mahasiswa2[$key]->grade = '-';
            }
        }

        return array(
            'semua_kelas'      => $semua_kelas,
            'judul'            => 'Penilaian Mahasiswa',
            'a_penilaian'      => 'active',
            'data'             => $kelas_mahasiswa2,
            'data_kelas'       => $data_kelas,
            'kelas_id'         => $kelas_id,
            'ta'               => $ta,
            'persentasi_nilai' => $this->dosenakademikservice->getPersentasiNilai($kelas_id),
            'exp'              => false,
            'homebase'         => $this->dosenakademikservice->getHomebaseDosen(),
        );
    }

    public function simpanNilaiRevisi($id, $kelas, $level, $harian, $uts, $uas)
    {
        $persentase = $this->getPersentaseFrom('persentasi_nilai_dosen', $kelas);
        if (!$persentase) {
            return array('status' => false, 'data' => null);
        }

        $status = $this->checkDummyUpdateNilai($id, $level);
        $na = $this->akademikcalculatorservice->hitungNilaiAkhir($harian, $uts, $uas, $persentase, 1);

        $payload = array(
            'kelas_id' => $kelas,
            'harian'   => $harian,
            'uts'      => $uts,
            'uas'      => $uas,
            'na'       => $na,
            'level'    => $level,
        );
        if ($status) {
            $this->updateDummyUpdateNilai($id, $level, $payload);
        } else {
            $payload['kode_khs_detail'] = $id;
            $this->insertDummyUpdateNilai($payload);
        }

        $sistem_nilai = $this->getSistemPenilaian();
        $grade = $this->akademikcalculatorservice->resolveGradeFromObjects($na, (array) $sistem_nilai, false, '-');

        return array(
            'status' => true,
            'data'   => array('grade' => $grade, 'na' => $na),
        );
    }

    public function selesaikanRevisiDosen($kelas, $jum, $level, $input_callback)
    {
        $persentase = $this->getPersentaseFrom('persentasi_nilai_dosen', $kelas);
        if (!$persentase) {
            return array('status' => false, 'msg' => 'Persentase penilaian belum diisi');
        }
        for ($i = 0; $i <= $jum; $i++) {
            $obj = $input_callback('data' . $i);
            if (!$obj || !isset($obj['id'])) {
                continue;
            }
            if (!$this->checkDummyUpdateNilai($obj['id'], $level)) {
                $xxxx = $this->getDummyUpdateNilaiDataPrev($obj['id'], $level);
                $this->insertDummyUpdateNilai(array(
                    'kelas_id'        => $kelas,
                    'kode_khs_detail' => $obj['id'],
                    'harian'          => (float) $obj['harian'],
                    'uts'             => (float) $obj['uts'],
                    'uas'             => (float) $obj['uas'],
                    'ket'             => $xxxx ? $xxxx->ket : '',
                    'na'              => $this->akademikcalculatorservice->hitungNilaiAkhir($obj['harian'], $obj['uts'], $obj['uas'], $persentase, 1),
                    'level'           => $level,
                ));
            }
        }
        $this->updateDummyUpdateKelas($kelas, $level);
        return array('status' => true);
    }

    public function prepareRevisiMahasiswaList($kelas, $level, $ta = null)
    {
        $ta = $ta ?: ta_kode();
        $kelas_mahasiswa = $this->getRevisiNilaiMahasiswa($kelas, $level, $ta);
        $sistem_nilai = $this->getSistemPenilaian();

        foreach ($kelas_mahasiswa as $key => $val) {
            if ($val->na == null) {
                $kelas_mahasiswa[$key]->harian = $val->khs_harian;
                $kelas_mahasiswa[$key]->uts = $val->khs_uts;
                $kelas_mahasiswa[$key]->uas = $val->khs_uas;
                $kelas_mahasiswa[$key]->na = $val->khs_na;
            }
            $tmp = $kelas_mahasiswa[$key]->na;
            if ($tmp) {
                $kelas_mahasiswa[$key]->grade = $this->akademikcalculatorservice->resolveGradeFromObjects($tmp, (array) $sistem_nilai, false, '');
            }
        }
        return $kelas_mahasiswa;
    }

    public function simpanKeteranganRevisi($id, $kelas, $level, $ket)
    {
        $data = $this->getDummyUpdateNilaiData($id, $level);
        if (!$data) {
            if ($level == 1) {
                $this->insertDummyUpdateNilai(array(
                    'kelas_id'        => $kelas,
                    'kode_khs_detail' => $id,
                    'harian'          => 0,
                    'uts'             => 0,
                    'uas'             => 0,
                    'ket'             => $ket,
                    'na'              => 0,
                    'level'           => $level,
                ));
            } else {
                $datax = $this->getDummyUpdateNilaiData($id, $level - 1);
                if ($datax) {
                    $this->insertDummyUpdateNilai(array(
                        'kelas_id'        => $kelas,
                        'kode_khs_detail' => $id,
                        'harian'          => $datax->harian,
                        'uts'             => $datax->uts,
                        'uas'             => $datax->uas,
                        'ket'             => $ket,
                        'na'              => $datax->na,
                        'level'           => $level,
                    ));
                }
            }
        }
        return (bool) $this->updateDummyUpdateNilaiKet($kelas, $level, $id, $ket);
    }

    public function importExcelRevisi($kelas, $level, $tmp_file, $ext)
    {
        require_once FCPATH . 'vendor/autoload.php';
        $reader = ($ext === 'xls')
            ? new \PhpOffice\PhpSpreadsheet\Reader\Xls()
            : new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $excel = $reader->load($tmp_file);
        $sheet = $excel->getActiveSheet()->toArray(null, true, true, true);

        $this->deleteDummyUpdateNilai($kelas, $level);
        $kelas_mahasiswa = $this->getImportExcelMahasiswa($kelas);
        $obj = array();

        foreach ($sheet as $key => $value) {
            if ($key == 1) {
                continue;
            }
            $search_nim = isset($value['B']) ? trim((string) $value['B']) : '';
            if ($search_nim === '') {
                continue;
            }
            $matched = null;
            foreach ($kelas_mahasiswa as $row) {
                if ($row->nim == $search_nim) {
                    $matched = $row;
                    break;
                }
            }
            if (!$matched) {
                continue;
            }
            $obj[] = array(
                'kode_khs_detail' => $matched->kode_khs_detail,
                'kelas_id'        => $kelas,
                'level'           => $level,
                'harian'          => $value['D'],
                'uts'             => $value['E'],
                'uas'             => $value['F'],
                'na'              => $value['G'],
            );
        }

        if (!empty($obj)) {
            $this->insertBatchDummyUpdateNilai($obj);
        }
    }
}
