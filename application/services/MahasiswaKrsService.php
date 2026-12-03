<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MahasiswaKrsService extends MY_Service
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array(
            'jurusan/m_tahun_akademik',
            'jurusan/M_periode_krs',
            'jurusan/program_studi/Nama_jurusan_model',
            'jurusan/program_studi/Jenjang_model',
            'jurusan/program_studi/Ketua_jurusan_model',
            'jurusan/program_studi/Kompetensi_model',
            'jurusan/kurikulum/m_data_kurikulum',
            'jurusan/kurikulum/m_matakuliah',
            'jurusan/Perwalian_model',
            'jurusan/m_dosen',
            'keuangan/Status_perkuliahan_model',
            'akademik/Krs_model',
            'akademik/Krs_detail_model',
            'akademik/Khs_model',
            'akademik/Mahasiswa_model',
            'kuisioner/kuisioner_model',
        ));
        $this->load->service('MahasiswaService');
        $this->load->service('AkademikCalculatorService');
    }

    public function cekAksesPeriodeKrs($nim)
    {
        $kode_ta = $this->m_tahun_akademik->get_aktif();
        $akses = $this->M_periode_krs->cek_akses_krs($kode_ta);
        if (!$akses['status']) {
            $cek_exis = $kode_ta ? $this->Krs_model->cek_krs_exis($nim, $kode_ta) : null;
            return array(
                'allowed'  => false,
                'akses'    => $akses,
                'redirect' => ($cek_exis !== null) ? 'mahasiswa/krs' : 'home/Access_krs_denied',
            );
        }
        return array('allowed' => true, 'akses' => $akses);
    }

    public function cekKuisionerDanBlock($nim)
    {
        $kode_tahun_akademik = $this->m_tahun_akademik->get_aktif();
        $status_kuisioner = $this->kuisioner_model->get_setting();
        if ($status_kuisioner != 'A' || $this->akademikcalculatorservice->isMahasiswaBaru($nim)) {
            return null;
        }

        $cek_pengisian = $this->kuisioner_model->get_matakuliah_kuisioner($nim, $kode_tahun_akademik);
        $axis_layanan = $this->kuisioner_model->layanan_axis($nim);

        if (!empty($cek_pengisian) || !$axis_layanan) {
            return array(
                'redirect' => site_url('mahasiswa/kuisioner'),
                'flash'    => '<div class="callout callout-info">
                    <h4><i class="fa fa-info-circle"></i> Information!</h4>
                    <p>Silahkan melakukan pengisian kuisioner proses belajar mengajar (PBM) dan kuisioner kepuasan pelayanan untuk bisa melakukan pengaksesan <strong>KRS</strong> .</p>
                    </div>',
            );
        }

        if (block($nim)) {
            return array(
                'redirect' => 'home/Access_denied',
                'flash'    => '<div class="callout callout-danger">
                <h4><i class="fa fa-ban"></i> Perhatian!</h4>
                <p><span style="font-size: 12pt"> Anda tidak bisa mengakses halaman ini, Silahkan hubungi bagian <b>Keuangan</b> terkait dengan pembayaran yang mungking belum anda bayar. Adapun kemungkinan pembayaran yang belum anda lunasi sebagai berikut</span></p>
                <ul>
                    <li>Pembayaran DPP</li>
                    <li>Dispensaisi Pembayaran SPP</li>
                    <li>Dispensaisi Pembayaran SKS</li>
                    <li>DLL.</li>
                </ul>
                <p style="font-size: 12pt">Untuk info lebih jelasnya silahkan hubungi baigian <b>Keuangan</b>. Terimakasih.</p>
              </div>',
            );
        }

        return null;
    }

    public function resolveKompetensiMatakuliah($nim, $kode_nama_kurikulum)
    {
        $kompetensi = $this->Kompetensi_model->get_kompetensi_mahasiswa($nim);
        if ($kompetensi->num_rows() == 0 && !available_extensi($nim)) {
            return array('redirect' => site_url('mahasiswa/kompetensi'), 'data_matakuliah' => null);
        }
        if (available_extensi($nim)) {
            return array('redirect' => null, 'data_matakuliah' => $this->buildKrsPilihan($kode_nama_kurikulum));
        }
        $data_kompetensi = $kompetensi->row_object();
        return array(
            'redirect'        => null,
            'data_matakuliah' => $this->buildKrsPilihan($kode_nama_kurikulum, $data_kompetensi->kode_kompetensi),
        );
    }

    public function resolveStarterData($nim, $kode_nama_kurikulum, $semester_aktif)
    {
        $mahasiswa = $this->Mahasiswa_model->get($nim);
        $status_pendaftaran = $mahasiswa ? $mahasiswa->status_pendaftaran : 'B';
        $cek_paket = $this->m_data_kurikulum->get_nama_kurikulum($nim);
        $paket = $cek_paket ? $cek_paket->paket : null;
        $tahun_akademik = $this->m_tahun_akademik->get_semester();
        $sem_ta = $tahun_akademik ? $tahun_akademik->semester : 1;

        $status_perkuliahan = $this->Status_perkuliahan_model->cek_status_aktif_mahasiswa($nim, $this->m_tahun_akademik->get_aktif());
        if (!$status_perkuliahan) {
            return array(
                'ok'       => false,
                'redirect' => 'home/Access_krs_denied',
                'flash'    => '<div class="callout callout-danger flat">
                <h4><i class="fa fa-ban"></i> Peringatan!</h4>
                <p>Anda tidak dapat melakukan pengisian KRS untuk semester berlangsung, karena status perkuliahan Anda belum "AKTIF"!<br>Silakan melunasi SPP atau mengurus dispensasi SPP terlebih dahulu agar Anda berhak melakukan pengisian KRS ini!. Jika sudah melakukan pembayaran SPP silahkan untuk menunggu validasi pembayaran SPP maksimal 1 hari setelah pembayaran.</p>
              </div>',
            );
        }

        $is_valid_status = in_array($status_pendaftaran, array('B', 'T', 'L'), true);
        $kode_prodi_4 = substr($nim, 2, 4);
        $angkatan = substr($nim, 0, 2);
        $data_matakuliah = null;
        $redirect = null;

        $pakai_kompetensi = false;
        $use_wajib_plain = false;

        if ($kode_prodi_4 == '0108') {
            $pakai_kompetensi = ($semester_aktif >= 2 && $is_valid_status);
        } elseif (($kode_prodi_4 == '0301' && $angkatan < 24) || ($kode_prodi_4 == '0501' && $angkatan >= 24)) {
            if ($semester_aktif >= 4 && $is_valid_status) {
                $pakai_kompetensi = true;
            } elseif (available_kompetensi($nim) && ($semester_aktif >= 5 || $this->Kompetensi_model->get_kompetensi_mahasiswa($nim)->num_rows() > 0) && $is_valid_status) {
                $pakai_kompetensi = true;
            } elseif ($semester_aktif >= 1 && $status_pendaftaran !== 'B' && available_kompetensi($nim)) {
                if ($this->cekMakulTransfer($nim, $kode_nama_kurikulum)) {
                    $pakai_kompetensi = true;
                } else {
                    $use_wajib_plain = true;
                }
            }
        } else {
            if (available_kompetensi($nim) && ($semester_aktif >= 5 || $this->Kompetensi_model->get_kompetensi_mahasiswa($nim)->num_rows() > 0) && $is_valid_status) {
                $pakai_kompetensi = true;
            } elseif ($semester_aktif >= 1 && $status_pendaftaran !== 'B' && available_kompetensi($nim)) {
                if ($this->cekMakulTransfer($nim, $kode_nama_kurikulum)) {
                    $pakai_kompetensi = true;
                } else {
                    $use_wajib_plain = true;
                }
            }
        }

        if ($pakai_kompetensi) {
            $res_komp = $this->resolveKompetensiMatakuliah($nim, $kode_nama_kurikulum);
            $redirect = $res_komp['redirect'];
            $data_matakuliah = $res_komp['data_matakuliah'];
        } elseif ($use_wajib_plain) {
            $data_matakuliah = $this->m_data_kurikulum->get_krs_matakuliah_wajib($kode_nama_kurikulum, $sem_ta, $semester_aktif);
        } else {
            $data_matakuliah = $this->m_data_kurikulum->get_krs_matakuliah_wajib($kode_nama_kurikulum, $sem_ta, $semester_aktif, $status_pendaftaran);
        }

        return array(
            'ok'                 => true,
            'redirect'           => $redirect,
            'status_pendaftaran' => $status_pendaftaran,
            'paket'              => $paket,
            'data_matakuliah'    => $data_matakuliah,
        );
    }

    public function buildKrsPilihan($kode_nama_kurikulum, $kode_kompetensi = null)
    {
        $tahun_akademik = $this->m_tahun_akademik->get_semester();
        if ($kode_kompetensi == null) {
            $matakuliah_pilihan = $this->m_data_kurikulum->get_data_kurikulum_krs_pilihan($kode_nama_kurikulum, $tahun_akademik->semester);
        } else {
            $komp = $this->mahasiswaservice->getKompetensiByKode($kode_kompetensi);
            $kode_mk_pilihan = $komp ? $komp->matakuliah_pilihan : null;
            $matakuliah_pilihan = $this->m_data_kurikulum->get_data_kurikulum_krs_pilihan($kode_nama_kurikulum, $tahun_akademik->semester, $kode_kompetensi, $kode_mk_pilihan);
        }
        $matakuliah_wajib = $this->m_data_kurikulum->get_krs_matakuliah_wajib($kode_nama_kurikulum, $tahun_akademik->semester);

        $data = array();
        $i = 1;
        foreach ($matakuliah_wajib as $item) {
            $semester = $item['semester'];
            $data[$i]['semester'] = $semester;
            $j = 0;
            foreach ($item['data'] as $makul) {
                $data[$i]['data'][$j] = array(
                    'nama_matakuliah'     => $makul['nama_matakuliah'],
                    'kode_matakuliah'     => $makul['kode_matakuliah'],
                    'id_matakuliah'       => $makul['id_matakuliah'],
                    'kode_nama_kurikulum' => $makul['kode_nama_kurikulum'],
                    'sks_teori'           => $makul['sks_teori'],
                    'sks_praktek'         => $makul['sks_praktek'],
                    'sks_praktikum'       => $makul['sks_praktikum'],
                );
                $j++;
            }
            $mk_pilihan = isset($matakuliah_pilihan[$semester]['data']) ? $matakuliah_pilihan[$semester]['data'] : array();
            $k = 0;
            foreach ($mk_pilihan as $pilih) {
                $data[$i]['pilihan'][$k] = array(
                    'nama_matakuliah'     => $pilih['nama_matakuliah'],
                    'id_matakuliah'       => $pilih['id_matakuliah'],
                    'kode_matakuliah'     => $pilih['kode_matakuliah'],
                    'kode_nama_kurikulum' => $pilih['kode_nama_kurikulum'],
                    'sks_teori'           => $pilih['sks_teori'],
                    'sks_praktek'         => $pilih['sks_praktek'],
                    'sks_praktikum'       => $pilih['sks_praktikum'],
                );
                $k++;
            }
            $i++;
        }
        return $data;
    }

    public function buildKrsGabungan($kode_nama_kurikulum, $kode_kompetensi)
    {
        $tahun_akademik = $this->m_tahun_akademik->get_semester();
        $matakuliah_wajib = $this->m_data_kurikulum->get_krs_matakuliah_wajib($kode_nama_kurikulum, $tahun_akademik->semester);
        $matakuliah_pilihan = $this->m_data_kurikulum->get_data_kurikulum_krs_pilihan($kode_nama_kurikulum, $tahun_akademik->semester, $kode_kompetensi);
        $data = array();
        $i = 1;
        foreach ($matakuliah_wajib as $item) {
            $semester = $item['semester'];
            $data[$i]['semester'] = $semester;
            $j = 0;
            foreach ($item['data'] as $makul) {
                $data[$i]['data'][$j++] = array(
                    'nama_matakuliah'     => $makul['nama_matakuliah'],
                    'kode_matakuliah'     => $makul['kode_matakuliah'],
                    'kode_nama_kurikulum' => $makul['kode_nama_kurikulum'],
                    'sks_teori'           => $makul['sks_teori'],
                    'sks_praktek'         => $makul['sks_praktek'],
                    'sks_praktikum'       => $makul['sks_praktikum'],
                );
                $k = $j;
                foreach ($matakuliah_pilihan as $item_pilih) {
                    if ($semester == $item_pilih['semester']) {
                        foreach ($item_pilih['data'] as $mak_pilihan) {
                            $data[$i]['data'][$k++] = array(
                                'nama_matakuliah'     => $mak_pilihan['nama_matakuliah'],
                                'kode_matakuliah'     => $mak_pilihan['kode_matakuliah'],
                                'kode_nama_kurikulum' => $mak_pilihan['kode_nama_kurikulum'],
                                'sks_teori'           => $mak_pilihan['sks_teori'],
                                'sks_praktek'         => $mak_pilihan['sks_praktek'],
                                'sks_praktikum'       => $mak_pilihan['sks_praktikum'],
                            );
                        }
                    }
                }
            }
            $i++;
        }
        return $data;
    }

    public function buildCommonMeta($nim, $kode_program_studi, $nama_mahasiswa, $tahun_akademik_id, $semester_aktif)
    {
        $dosen_wali = $this->Perwalian_model->get_perwalian_by_nim($nim);
        $prodi = $this->Nama_jurusan_model->get_all_byid($kode_program_studi);
        $jenjang = !empty($prodi) ? $this->Jenjang_model->get_nama($prodi->id_jenjang) : '';

        $data = array(
            'prodi'          => $prodi,
            'jenjang'        => $jenjang,
            'nama_mahasiswa' => $nama_mahasiswa,
            'dosen_wali'     => !empty($dosen_wali) && is_object($dosen_wali) ? $dosen_wali->nama_dosen : '-',
            'nim'            => $nim,
            'semester'       => $semester_aktif,
            'semester_aktif' => $semester_aktif,
            'data_mahasiswa' => $this->Mahasiswa_model->get($nim),
            'tahun_akademik' => $this->m_tahun_akademik->get_all_byid($tahun_akademik_id),
            'hide_page_header' => true,
        );

        if (!empty($dosen_wali->kode_dosen_perwakilan)) {
            $dosen_perwakilan = $this->m_dosen->get_dosen_by_kode($dosen_wali->kode_dosen_perwakilan);
            $data['dosen_perwakilan'] = ($dosen_perwakilan !== null)
                ? array(
                    'nama_dosen' => $dosen_perwakilan->nama_dosen,
                    'no_telp'    => isset($dosen_perwakilan->no_telp) ? $dosen_perwakilan->no_telp : '',
                )
                : null;
        }

        return $data;
    }

    public function prepareIndexData($nim, $kode_nama_kurikulum, $kode_program_studi, $nama_mahasiswa, $semester_aktif, array $starter)
    {
        $tahun_akademik = $this->m_tahun_akademik->get_aktif();
        $cek_exis = $this->Krs_model->cek_krs_exis($nim, $tahun_akademik);
        $akses_krs = $this->M_periode_krs->cek_akses_krs($tahun_akademik);
        $status_pendaftaran = $starter['status_pendaftaran'];
        $paket = $starter['paket'];
        $data_matakuliah = $starter['data_matakuliah'];

        $data = array(
            'ta'          => $tahun_akademik,
            'ta_selected' => $tahun_akademik,
            'is_old_krs'  => false,
            'akses_krs'   => $akses_krs,
            'krs_mhs'     => $this->mahasiswaservice->getKrsMhsHistoryWithoutTa($nim, $tahun_akademik),
        );

        $beban = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester_aktif, $status_pendaftaran);

        if ($cek_exis !== null) {
            $kode_krs = $this->Krs_model->get_kode_krs($nim, $tahun_akademik);
            $data['aktif_dosen'] = $this->mahasiswaservice->getKonsultasiPerwalianAktif($nim, $tahun_akademik);
            $data['bayar_sks'] = $this->mahasiswaservice->getBayarSks($nim, $tahun_akademik);
            $data['content'] = 'mahasiswa/V_Krs';
            $data['beban_sks'] = $beban;
            $data['data'] = $this->Krs_detail_model->get_data_krs($kode_krs);
        } else {
            if (($semester_aktif == 1 || $semester_aktif == 2) && $status_pendaftaran !== 'B' && available_kompetensi($nim)) {
                $cek_krs_biasa = $this->mahasiswaservice->getCekKrsBiasa($nim, $tahun_akademik);
                $krs_lalu = !empty($cek_krs_biasa)
                    ? $this->Krs_model->get_kodemk_krs($nim)
                    : $this->Krs_model->get_kodemk_krs_konversi($nim);

                if ($this->cekMakulTransfer($nim, $kode_nama_kurikulum)) {
                    $res_komp = $this->resolveKompetensiMatakuliah($nim, $kode_nama_kurikulum);
                    if ($res_komp['redirect']) {
                        return array('redirect' => $res_komp['redirect']);
                    }
                    $data_matakuliah = $res_komp['data_matakuliah'];
                }

                $data['jumlah_maksimum_sks'] = $beban;
                $data['content'] = 'mahasiswa/V_Krs_add';
                $data['data_matakuliah'] = $data_matakuliah;
                $data['krs_lalu'] = $krs_lalu;
            } elseif ($semester_aktif == 1 && $status_pendaftaran !== 'B' && !available_kompetensi($nim)) {
                $data['jumlah_maksimum_sks'] = $beban;
                $data['content'] = 'mahasiswa/V_Krs_add';
                $data['data_matakuliah'] = $data_matakuliah;
                $data['krs_lalu'] = $this->Krs_model->get_kodemk_krs_konversi($nim);
            } elseif ($semester_aktif == 1) {
                if ($paket == 'Y') {
                    $data['jumlah_maksimum_sks'] = $beban;
                    $data['data_matakuliah'] = $data_matakuliah;
                    $data['content'] = 'mahasiswa/V_Krs_paket';
                } else {
                    return array('redirect' => 'mahasiswa/krs/matakuliah_awal');
                }
            } else {
                if ($paket == 'Y') {
                    if ($status_pendaftaran !== 'B' && $semester_aktif == 1) {
                        $data['jumlah_maksimum_sks'] = $beban;
                        $data['data_matakuliah'] = $data_matakuliah;
                        $data['krs_lalu'] = $this->Krs_model->get_kodemk_krs_konversi($nim);
                    } elseif (($status_pendaftaran !== 'B' && $semester_aktif > 1) || $semester_aktif > 6) {
                        $data['jumlah_maksimum_sks'] = $beban;
                        $data['content'] = 'mahasiswa/V_Krs_add';
                        $data['data_matakuliah'] = $data_matakuliah;
                        $data['krs_lalu'] = $this->Krs_model->get_kodemk_krs($nim);
                    } else {
                        $data['data_matakuliah'] = $data_matakuliah;
                        $data['content'] = 'mahasiswa/V_Krs_paket';
                    }
                } else {
                    $data['jumlah_maksimum_sks'] = $beban;
                    $data['content'] = 'mahasiswa/V_Krs_add';
                    $data['data_matakuliah'] = $data_matakuliah;
                    $data['krs_lalu'] = $this->Krs_model->get_kodemk_krs($nim);
                }
            }
        }

        $meta = $this->buildCommonMeta($nim, $kode_program_studi, $nama_mahasiswa, $tahun_akademik, $semester_aktif);
        $meta['judul'] = 'KRS | Semester ' . $semester_aktif;

        return array('redirect' => null, 'data' => array_merge($data, $meta));
    }

    public function prepareOldKrsData($nim, $kode_program_studi, $nama_mahasiswa, $semester, $semester_aktif)
    {
        $ta = $this->m_tahun_akademik->get_aktif();
        $tahun_akademik = $this->mahasiswaservice->getKodeTahunAkademikBySemester($nim, $semester);
        if (empty($tahun_akademik)) {
            return null;
        }
        $kode_krs = ($semester === 'K')
            ? $this->Krs_model->get_kode_krs_konversi($nim, $tahun_akademik)
            : $this->Krs_model->get_kode_krs($nim, $tahun_akademik);

        $mahasiswa = $this->Mahasiswa_model->get($nim);
        $status_pendaftaran = $mahasiswa ? $mahasiswa->status_pendaftaran : 'B';

        $data = $this->buildCommonMeta($nim, $kode_program_studi, $nama_mahasiswa, $tahun_akademik, $semester_aktif);
        $data['content'] = 'mahasiswa/V_Krs';
        $data['beban_sks'] = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester, $status_pendaftaran, $tahun_akademik);
        $data['data'] = $this->Krs_detail_model->get_data_krs($kode_krs);
        $data['judul'] = ($semester === 'K') ? 'KRS | Konversi' : 'KRS | Semester ' . $semester;
        $data['semester'] = $semester;
        $data['krs_mhs'] = $this->mahasiswaservice->getKrsMhsHistory($nim, $ta);
        $data['aktif_dosen'] = $this->mahasiswaservice->getKonsultasiPerwalianAktif($nim, $tahun_akademik);
        $data['bayar_sks'] = $this->mahasiswaservice->getBayarSks($nim, $tahun_akademik);
        $data['ta'] = $ta;
        $data['ta_selected'] = $tahun_akademik;
        $data['is_old_krs'] = true;
        $data['akses_krs'] = array('status' => false, 'msg' => '', 'periode' => null);

        return $data;
    }

    public function prepareEditKrsData($nim, $kode_program_studi, $nama_mahasiswa, $semester_aktif, array $starter)
    {
        $kode_tahun_akademik = $this->m_tahun_akademik->get_aktif();
        $status_cetak = $this->Perwalian_model->cek_status_cetak($nim, $kode_tahun_akademik);

        if ($semester_aktif == 1 || $starter['paket'] == 'Y') {
            return array(
                'redirect' => 'mahasiswa/krs',
                'flash'    => '<div class="alert alert-info alert-dismissible flat">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h4><i class="icon fa fa-info"></i> Info!</h4>
                Perubahan KRS tidak bisa dilakukan untuk mahasiswa semeter 1 atau mahasiswa yang menggunakan sistem paket.
              </div>',
            );
        }

        if (!empty($status_cetak)) {
            return array(
                'redirect' => 'mahasiswa/krs',
                'flash'    => '<div class="alert alert-info alert-dismissible flat">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h4><i class="icon fa fa-info"></i> Info!</h4>
                Untuk melakukan perubahan KRS silahkan konsultasi dengan Dosen Wali terlebih dahulu.
              </div>',
            );
        }

        $kode_krs = $this->Krs_model->get_kode_krs($nim, $kode_tahun_akademik);
        $krs = $this->Krs_detail_model->get_data_krs($kode_krs);
        $data_krs = array();
        foreach ($krs as $row) {
            $data_krs[] = $row->id_matakuliah;
        }

        $cek_krs_biasa = $this->mahasiswaservice->getCekKrsBiasa($nim, $kode_tahun_akademik);
        $beban = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester_aktif, $starter['status_pendaftaran']);
        if (!empty($cek_krs_biasa)) {
            $krs_lalu = $this->Krs_model->get_kodemk_krs($nim);
        } else {
            $beban['beban_sks'] = 19;
            $krs_lalu = $this->Krs_model->get_kodemk_krs_konversi($nim);
        }

        $data = $this->buildCommonMeta($nim, $kode_program_studi, $nama_mahasiswa, $kode_tahun_akademik, $semester_aktif);
        $data['krs_exis'] = $data_krs;
        $data['jumlah_maksimum_sks'] = $beban;
        $data['content'] = 'mahasiswa/V_edit_krs';
        $data['data_matakuliah'] = $starter['data_matakuliah'];
        $data['krs_lalu'] = $krs_lalu;
        $data['judul'] = 'KRS | Semester ' . $semester_aktif;
        $data['krs_mhs'] = $this->mahasiswaservice->getKrsMhsHistoryWithoutTa($nim, $kode_tahun_akademik);
        $data['ta'] = $kode_tahun_akademik;

        return array('redirect' => null, 'data' => $data);
    }

    public function extractIdsFromSelections($data_baru, $data_ulang)
    {
        $ids_mk = array();
        foreach (array($data_baru, $data_ulang) as $group) {
            if (is_array($group)) {
                foreach ($group as $kode_mk) {
                    $mak = explode(',', $kode_mk);
                    if (isset($mak[0]) && $mak[0] !== '') {
                        $ids_mk[] = $mak[0];
                    }
                }
            }
        }
        return $ids_mk;
    }

    private function simpanKrsDetails($kode_krs, $items, array $krs_lalu)
    {
        if (!is_array($items) || empty($items)) {
            return;
        }
        $krs_rows = array();
        $mk_ids = array();
        foreach ($items as $kode_mk) {
            $mak = explode(',', $kode_mk);
            if (!isset($mak[0]) || $mak[0] === '') {
                continue;
            }
            $status = in_array($mak[0], $krs_lalu) ? 'U' : 'B';
            $krs_rows[] = array(
                'kode_krs'      => $kode_krs,
                'id_matakuliah' => $mak[0],
                'status'        => $status,
            );
            $mk_ids[] = $mak[0];
        }
        if (empty($krs_rows)) {
            return;
        }

        $this->Krs_detail_model->simpan_krs_batch($krs_rows);
        $inserted = $this->Krs_detail_model->get_ids_by_krs_and_mk($kode_krs, $mk_ids);

        $khs_rows = array();
        foreach ($inserted as $row) {
            $khs_rows[] = array(
                'kode_krs_detail' => $row->kode_krs_detail,
            );
        }
        $this->Krs_detail_model->simpan_khs_batch($khs_rows);
    }

    public function simpanKrsBaru($nim, $data_baru, $data_ulang, $status_pendaftaran, $semester_aktif)
    {
        $krs_lalu = $this->Krs_model->get_kodemk_krs($nim);
        $beban = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester_aktif, $status_pendaftaran);
        $beban_sekarang = isset($beban['beban_sks']) ? $beban['beban_sks'] : 0;

        $ids_mk = $this->extractIdsFromSelections($data_baru, $data_ulang);
        if (empty($ids_mk)) {
            return array(
                'ok'       => false,
                'redirect' => 'mahasiswa/krs',
                'flash'    => '<script>swal("Gagal!","Tidak ada matakuliah yang dipilih.","error")</script>',
            );
        }

        $total_sks_server = $this->mahasiswaservice->hitungTotalSksByMatakuliahIds($ids_mk);

        if ($total_sks_server > $beban_sekarang) {
            return array(
                'ok'       => false,
                'redirect' => 'mahasiswa/krs',
                'flash'    => '<script>swal("Gagal!","Jumlah SKS yang dipilih (' . $total_sks_server . ' SKS) melebihi kuota maksimal ' . $beban_sekarang . ' SKS. Silakan kurangi pilihan matakuliah Anda.","error")</script>',
            );
        }

        $tahun = $this->m_tahun_akademik->get_semester();
        $kode_tahun_akademik = $tahun->kode_tahun_akademik;
        $semester = $this->akademikcalculatorservice->hitungSemesterAktif($nim);
        $cek_krs_exis = $this->mahasiswaservice->getCekKrsExis($nim, $kode_tahun_akademik);

        if (empty($cek_krs_exis)) {
            $this->mahasiswaservice->transStart();
            $kode_krs = $this->Krs_model->simpan_krs(array(
                'kode_tahun_akademik' => $kode_tahun_akademik,
                'nim'                 => $nim,
                'semester'            => $semester,
            ));
            if ($kode_krs !== null) {
                $this->Khs_model->simpan_khs(array('kode_krs' => $kode_krs));
                $this->simpanKrsDetails($kode_krs, $data_baru, $krs_lalu);
                $this->simpanKrsDetails($kode_krs, $data_ulang, $krs_lalu);
            }
            $this->mahasiswaservice->transComplete();
            if ($this->mahasiswaservice->transStatus() === FALSE || $kode_krs === null) {
                $this->mahasiswaservice->transRollback();
                return array(
                    'ok'       => false,
                    'redirect' => 'mahasiswa/krs',
                    'flash'    => '<script>swal("Gagal!","Terjadi kesalahan saat menyimpan KRS. Silakan coba lagi.","error")</script>',
                );
            }
            $this->mahasiswaservice->transCommit();
        }

        return array(
            'ok'       => true,
            'redirect' => 'mahasiswa/krs',
            'flash'    => '<script>swal("Berhasil!","KRS berhasil disimpan.","success")</script>',
        );
    }

    public function ubahKrs($nim, $data_baru, $data_ulang, $status_pendaftaran, $semester_aktif)
    {
        $krs_lalu = $this->Krs_model->get_kodemk_krs($nim);
        $kode_tahun_akademik = $this->m_tahun_akademik->get_aktif();
        $kode_krs_lama = $this->Krs_model->get_kode_krs($nim, $kode_tahun_akademik);
        $beban = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester_aktif, $status_pendaftaran);
        $beban_sekarang = isset($beban['beban_sks']) ? $beban['beban_sks'] : 0;

        $ids_mk = $this->extractIdsFromSelections($data_baru, $data_ulang);
        $total_sks_server = $this->mahasiswaservice->hitungTotalSksByMatakuliahIds($ids_mk);

        if ($total_sks_server > $beban_sekarang) {
            return array(
                'ok'       => false,
                'redirect' => 'mahasiswa/krs/edit_krs',
                'flash'    => '<script>swal("Gagal!","Jumlah SKS yang dipilih (' . $total_sks_server . ' SKS) melebihi kuota maksimal ' . $beban_sekarang . ' SKS. Silakan kurangi pilihan matakuliah Anda.","error")</script>',
            );
        }

        $semester = $this->akademikcalculatorservice->hitungSemesterAktif($nim);
        $this->Krs_model->hapus($kode_krs_lama);
        $kode_krs = $this->Krs_model->simpan_krs(array(
            'kode_tahun_akademik' => $kode_tahun_akademik,
            'nim'                 => $nim,
            'semester'            => $semester,
        ));
        if ($kode_krs !== null) {
            $this->Khs_model->simpan_khs(array('kode_krs' => $kode_krs));
            $this->simpanKrsDetails($kode_krs, $data_baru, $krs_lalu);
            $this->simpanKrsDetails($kode_krs, $data_ulang, $krs_lalu);
        }

        return array('ok' => true, 'redirect' => 'mahasiswa/krs');
    }

    public function simpanMatakuliahAwal($nim, $matakuliah_awal, $status_pendaftaran, $semester_aktif)
    {
        if (!is_array($matakuliah_awal) || empty($matakuliah_awal)) {
            return array(
                'ok'       => false,
                'redirect' => 'mahasiswa/krs',
                'flash'    => '<script>swal("Gagal!","Tidak ada matakuliah yang dipilih.","error")</script>',
            );
        }

        $beban = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester_aktif, $status_pendaftaran);
        $beban_sekarang = isset($beban['beban_sks']) ? $beban['beban_sks'] : 24;
        $total_sks_server = $this->mahasiswaservice->hitungTotalSksByMatakuliahIds($matakuliah_awal);

        if ($total_sks_server > $beban_sekarang) {
            return array(
                'ok'       => false,
                'redirect' => 'mahasiswa/krs',
                'flash'    => '<script>swal("Gagal","Jumlah SKS Matakuliah melebihi beban yang diberikan","error")</script>',
            );
        }

        $tahun = $this->m_tahun_akademik->get_semester();
        $kode_tahun_akademik = $tahun->kode_tahun_akademik;
        $cek_krs_exis = $this->mahasiswaservice->getCekKrsExis($nim, $kode_tahun_akademik);

        if (empty($cek_krs_exis)) {
            $this->mahasiswaservice->transStart();
            $kode_krs = $this->Krs_model->simpan_krs(array(
                'kode_tahun_akademik' => $kode_tahun_akademik,
                'nim'                 => $nim,
                'semester'            => $semester_aktif,
            ));

            if ($kode_krs !== null) {
                $this->Khs_model->simpan_khs(array('kode_krs' => $kode_krs));
                $krs_rows = array();
                $mk_ids = array();
                foreach ($matakuliah_awal as $kode_mk) {
                    if ($kode_mk === '' || $kode_mk === null) {
                        continue;
                    }
                    $krs_rows[] = array(
                        'kode_krs'      => $kode_krs,
                        'id_matakuliah' => $kode_mk,
                        'status'        => 'B',
                    );
                    $mk_ids[] = $kode_mk;
                }
                if (!empty($krs_rows)) {
                    $this->Krs_detail_model->simpan_krs_batch($krs_rows);
                    $inserted = $this->Krs_detail_model->get_ids_by_krs_and_mk($kode_krs, $mk_ids);
                    $khs_rows = array();
                    foreach ($inserted as $row) {
                        $khs_rows[] = array(
                            'kode_krs_detail' => $row->kode_krs_detail,
                        );
                    }
                    $this->Krs_detail_model->simpan_khs_batch($khs_rows);
                }
            }

            $this->mahasiswaservice->transComplete();
            if ($this->mahasiswaservice->transStatus() === FALSE || $kode_krs === null) {
                $this->mahasiswaservice->transRollback();
                return array(
                    'ok'       => false,
                    'redirect' => 'mahasiswa/krs',
                    'flash'    => '<script>swal("Gagal!","Terjadi kesalahan saat menyimpan KRS. Silakan coba lagi.","error")</script>',
                );
            }
            $this->mahasiswaservice->transCommit();
        }

        return array(
            'ok'       => true,
            'redirect' => 'mahasiswa/krs',
            'flash'    => '<script>swal("Berhasil!","KRS berhasil disimpan.","success")</script>',
        );
    }

    public function cekPrasyarat($nim, $kode_nama_kurikulum, $status_pendaftaran, $semester_aktif, $id_matakuliah)
    {
        $data_krs = ($status_pendaftaran == 'B')
            ? $this->Krs_model->get_kodemk_krs($nim)
            : $this->Krs_model->get_kodemk_krs_sudah_ambil($nim);

        $matakuliah_yg_diambil = $this->Krs_model->get_kodemk_diambil($kode_nama_kurikulum);
        $re = array();

        $get_pra = $this->mahasiswaservice->getMatakuliahPrasyaratSelect($kode_nama_kurikulum, $id_matakuliah);
        if ($get_pra) {
            $re['pra'] = false;
            $re['mak_ambil'] = $get_pra->matakuliah_yg_diambil;
        }

        $data_penilaian = stup_grade($kode_nama_kurikulum, $semester_aktif) ?: sistem_penilaian($nim);

        $matakuliah_2 = $this->mahasiswaservice->getSemesterFromKurikulum($kode_nama_kurikulum, $id_matakuliah);
        $mk_semester = !empty($matakuliah_2) ? $matakuliah_2->semester : 0;
        $mhs = $this->Mahasiswa_model->get_mahasiswa_by_nim($nim);
        $status_pen = !empty($mhs) ? $mhs->status_pendaftaran : '';
        if ($semester_aktif == 2 && $mk_semester != 2 && $status_pen != 'T') {
            $re['semester'] = 2;
            $re['status'] = false;
            return $re;
        }

        if (!in_array($id_matakuliah, $matakuliah_yg_diambil)) {
            $re['status'] = true;
            return $re;
        }

        $cek = $this->mahasiswaservice->getMatakuliahPrasyaratById($id_matakuliah, $kode_nama_kurikulum);
        $n = 0;
        $res = array('st' => array());
        foreach ($cek as $row) {
            if (!in_array($row->id_matakuliah_syarat, $data_krs)) {
                $res['st'][] = false;
                $nama_makul = $this->m_matakuliah->get_nama_matakuliah($row->id_matakuliah_syarat);
                if ($row->jenis_prasyarat == 'LA') {
                    $re['res'][$n]['la'] = false;
                    $re['res'][$n]['kode_prasyarat'] = $row->id_matakuliah_syarat;
                    $re['res'][$n]['msg'] = 'Anda harus memilih matakuliah <strong>' . $nama_makul . '</strong> untuk mengambil matakuliah ini';
                } else {
                    $re['res'][$n]['data'] = $row->id_matakuliah_syarat;
                    $re['res'][$n]['msg'] = 'Anda harus sudah mengambil matakuliah <strong>' . $nama_makul . '</strong> untuk mengambil matakuliah ini';
                }
            } else {
                $mak = $this->mahasiswaservice->getMakKrsDetail($nim, $row->id_matakuliah_syarat);
                if ($row->jenis_prasyarat == 'LU') {
                    $target = ($mak->jumlah == 1) ? $mak : $this->mahasiswaservice->getLebihKrsDetail($nim, $row->id_matakuliah_syarat);
                    $resolved = $this->akademikcalculatorservice->resolveGradeFromArray($target ? $target->nilai_akhir : null, (array) $data_penilaian, '', true);
                    $ket = strtolower($resolved['keterangan']);
                    if ($ket !== 'lulus') {
                        $res['st'][] = false;
                        $re['res'][$n]['data'] = ($mak->jumlah == 1) ? $row->id_matakuliah_syarat : $target;
                        $nama_makul = $this->m_matakuliah->get_nama_matakuliah($row->id_matakuliah_syarat);
                        $re['res'][$n]['msg'] = 'Anda harus lulus matakuliah <strong>' . $nama_makul . '</strong> untuk mengambil matakuliah ini';
                    } else {
                        $res['st'][] = true;
                    }
                } else {
                    $res['st'][] = true;
                }
            }
            $n++;
        }

        $re['status'] = (count(array_unique($res['st'])) === 1 && current($res['st']) == true);
        return $re;
    }

    public function cekMakulTransfer($nim, $kode_nama_kurikulum)
    {
        $jml_makul_wajib = $this->m_data_kurikulum->get_jml_makul_wajib($kode_nama_kurikulum);
        $jml_makul_sebelum = $this->Krs_model->get_jml_makul_transfer($nim);
        return ($jml_makul_sebelum >= $jml_makul_wajib);
    }

    public function cekNikValid($nim)
    {
        $tahun_akademik = tahun_akademik();
        $c1 = substr($nim, 0, 2);
        $c2 = substr($tahun_akademik->tahun_akademik, 2, 2);
        if ($c1 != $c2) {
            return true;
        }
        $nik = $this->mahasiswaservice->getNikTeleponEmail($nim);
        if (!$nik) {
            return false;
        }
        return (
            strlen($nik->nik) == 16 &&
            is_numeric($nik->nik) &&
            strlen($nik->telepon) > 8 &&
            is_numeric($nik->telepon) &&
            filter_var($nik->email, FILTER_VALIDATE_EMAIL)
        );
    }

    public function prepareCetakData($nim, $semester, $status_pendaftaran, $tahun_akademik = null)
    {
        $mahasiswa = $this->Mahasiswa_model->get_mahasiswa_by_nim($nim);
        $prodi = get_kode_prodi($nim);
        if (!$mahasiswa || !$prodi) {
            return null;
        }

        $beban_sks = ($tahun_akademik !== null)
            ? $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester, $status_pendaftaran, $tahun_akademik)
            : $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester, $status_pendaftaran);

        return array(
            'kode_jenjang'   => substr($nim, 4, 1),
            'beban_sks'      => $beban_sks,
            'kajur'          => $this->Ketua_jurusan_model->get_kaprodi($prodi->kode_program_studi),
            'jurusan'        => $prodi,
            'prodi'          => $prodi,
            'semester'       => $semester,
            'krs_mahasiswa'  => $this->Krs_model->get_krs_mahasiswa_by_nim($nim, $semester),
            'krs_matakuliah' => $this->Krs_model->get_krs_matakuliah_by_nim_semester($nim, $semester),
            'nama_mahasiswa' => $mahasiswa->nama_mahasiswa,
        );
    }

    public function preparePrintViewData($nim, $status_pendaftaran, $semester_target = null, $ta_target = null)
    {
        $ta_aktif = $this->m_tahun_akademik->get_aktif();
        if ($ta_target !== null) {
            $kode_krs = $this->Krs_model->get_kode_krs($nim, $ta_target);
            $krs_gg = $this->Krs_model->get_krs($nim, $ta_aktif);
            if (!$krs_gg || $ta_aktif <= $ta_target || (isset($krs_gg->semester) && $krs_gg->semester == $semester_target)) {
                return array('error' => true);
            }
            $semester = $semester_target;
            $beban_sks = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester, $status_pendaftaran, $ta_target);
        } else {
            $kode_krs = $this->Krs_model->get_kode_krs($nim, $ta_aktif);
            $krs = $this->Krs_model->get_krs($nim, $ta_aktif);
            $semester = $krs ? $krs->semester : 1;
            $beban_sks = $this->akademikcalculatorservice->hitungMaksimumSksMahasiswa($nim, $semester, $status_pendaftaran);
        }

        $ps = get_kode_prodi($nim);
        return array(
            'error'          => false,
            'data'           => $this->Krs_detail_model->get_data_krs($kode_krs),
            'kode_jenjang'   => substr($nim, 4, 1),
            'jurusan'        => $ps,
            'prodi'          => $ps,
            'beban_sks'      => $beban_sks,
            'krs_mahasiswa'  => $this->Krs_model->get_krs_mahasiswa_by_nim($nim, $semester),
            'krs_matakuliah' => $this->Krs_model->get_krs_matakuliah_by_nim_semester($nim, $semester),
            'kajur'          => $ps ? $this->Ketua_jurusan_model->get_kaprodi($ps->kode_program_studi) : null,
        );
    }
}
