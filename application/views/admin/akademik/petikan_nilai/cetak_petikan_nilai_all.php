<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <style>
            body {
                font-family: sans-serif;
                font-size: 8pt;
                padding: 0px;
            }

            p.keterangan {
                margin: 0pt;
                font-family: sans-serif;
                font-size: 8pt;
                font-weight: bold;
                text-decoration: underline;
            }

            td {
                vertical-align: top;
            }

            .items td {
                border: 0.1mm solid #000000;
            }

            table thead td {
                background-color: #EEEEEE;
                text-align: center;
                border: 0.1mm solid #000000;
            }

            td.right {
                text-align: right;
            }

            .items td.blanktotal {
                background-color: #FFFFFF;
                border: 0mm none #000000;
                border-top: 0.1mm solid #000000;
                border-right: 0.1mm solid #000000;
            }

            .items td.totals {
                text-align: right;
                border: 0.1mm solid #000000;
            }
            .header-text{
                font-size: 10pt;
                text-align: center;
            }
            .footer {
                font-family: sans-serif;
                font-size: 8pt;
            }

            .garis_bawah {
                text-decoration: underline;
            }

            h4 {
                text-align: center;
            }
            .data-diri {
                font-size: 8pt;
            }
            @page {
                size: auto;
                margin: 4mm 10mm 10mm 10mm;
            }
        </style>
    </head>
    <body style="font-size: 8pt; font-family: sans-serif; margin: 0px">
        <?php
        $kop_nama = !empty($kop_file) ? $kop_file : (function_exists('bodo_kop') && !empty($mahasiswa->nim) ? (bodo_kop($mahasiswa->nim)['kop'] ?? '') : '');
        ?>
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin-top: 0px;">
            <tr>
                <td align="right" style="font-size: 7.5pt; color: #333333; padding-bottom: 2px;">BG/BAA/QSR/032-00/09</td>
            </tr>
            <tr>
                <td style="text-align: center; vertical-align: middle; padding: 0;">
                    <img style="max-width: 100%; max-height: 110px; height: auto; display: inline-block; margin: 0 auto;" src="<?= e(base_url('assets/gambar/kop/' . rawurlencode($kop_nama))) ?>" alt="Kop Surat">
                </td>
            </tr>
            <tr>
                <td style="padding-top: 4px; padding-bottom: 0;">
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                        <tr><td style="border-top: 0.75px solid #000000; height: 1.5px; font-size: 1px; line-height: 1px; padding: 0;"></td></tr>
                        <tr><td style="border-top: 2.5px solid #000000; height: 0px; font-size: 1px; line-height: 1px; padding: 0;"></td></tr>
                    </table>
                </td>
            </tr>
        </table>
        <!-- Start Header Petikan Nilai -->
        <h4 class="header-text" style="text-align: center; font-size: 8pt; margin-top: 10px; margin-bottom: 8px;">PETIKAN NILAI MAHASISWA SEMESTER <?= $tahun_akademik->semester % 2 == (0) ? "GENAP" : "GANJIL"; ?>
            TA. <?= e($tahun_akademik->ta) ?> ANGKATAN 20<?= e(substr($mahasiswa->nim, 0, 2)) ?></h4>
        <table width="100%" style="font-size: 8pt; border-collapse: collapse;" cellpadding="2">
            <tr>
                <td>
                    <table width="100%">
                        <tr>
                            <td style="font-size: 8pt;"><b>Nama Mahasiswa</b></td>
                            <td style="font-size: 8pt;"><b>:</b></td>
                            <td style="font-size: 8pt;"><?php echo e($mahasiswa->nama_mahasiswa); ?></td>
                        </tr>
                        <tr>
                            <td style="font-size: 8pt;"><b>NIM</b></td>
                            <td style="font-size: 8pt;"><b>:</b></td>
                            <td style="font-size: 8pt;"><?php echo e($mahasiswa->nim); ?></td>
                        </tr>
                        <tr>
                            <td style="font-size: 8pt;"><b>NPM</b></td>
                            <td style="font-size: 8pt;"><b>:</b></td>
                            <td style="font-size: 8pt;"><?php echo e($mahasiswa->npm); ?></td>
                        </tr>
                    </table>
                </td>
                <td width="10%">&nbsp;</td>
                <td>
                    <table>
                        <tr>
                            <td style="font-size: 8pt;"><b>Jurusan</b></td>
                            <td style="font-size: 8pt;"><b>:</b></td>
                            <td style="font-size: 8pt;"><?php echo strtoupper(e($prodi->nama_program_studi)); ?></td>
                        </tr>
                        <tr>
                            <td style="font-size: 8pt;"><b>Fakultas</b></td>
                            <td style="font-size: 8pt;"><b>:</b></td>
                            <td style="font-size: 8pt;"><?php echo e(bodo_kop($mahasiswa->nim)['nama_fakultas']); ?></td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table width="100%" style="border-collapse: collapse;">
            <tr>
                <td width="50%" style="vertical-align: top; padding-right: 2px;">
                    <table border="1" class="items" width="100%" style="font-size: 8pt; border-collapse: collapse;" cellpadding="2">
                        <thead>
                            <tr>
                                <th width="20" style="text-align: center;">No.</th>
                                <th width="30" style="text-align: center;">KODE MK</th>
                                <th width="110" style="text-align: center;">MATAKULIAH</th>
                                <th width="20" style="text-align: center;">SKS</th>
                                <th width="30" style="text-align: center;">GRADE</th>
                                <th width="20" style="text-align: center;">SKSN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            for ($i = 0; $i <= 4; $i++) :
                                if (isset($data[$i]['data_nilai'])) :
                                    $j = 1;
                                    foreach ($data[$i]['data_nilai'] as $row) :
                                        $belum = (!isset($row['jumlah_data']) || $row['jumlah_data'] == 0);
                                        $n_sks = $belum ? '-' : (isset($row['sks']) ? $row['sks'] : 0);
                                        $n_grade = $belum ? '-' : ((isset($row['grade']) && $row['grade'] !== '-') ? $row['grade'] : 'E');
                                        $n_sksn = $belum ? '-' : (isset($row['sksn']) ? $row['sksn'] : 0);
                                        ?>
                                        <tr>
                                            <td align="center"><?= $j++ ?>.</td>
                                            <td align="center"><?= e($row['kode_matakuliah']) ?></td>
                                            <td><?= e($row['nama_matakuliah']) ?></td>
                                            <td align="center"><?= e($n_sks) ?></td>
                                            <td align="center"><?= e($n_grade) ?></td>
                                            <td align="center"><?= e($n_sksn) ?></td>
                                        </tr>
                                        <?php
                                    endforeach;
                                    ?>
                                    <tr>
                                        <td colspan="6" style="border: none; height: 3px; line-height: 3px;"></td>
                                    </tr>
                                    <?php
                                endif;
                            endfor;
                            ?>
                        </tbody>
                    </table>
                </td>
                <td width="50%" style="vertical-align: top; padding-left: 2px;">
                    <table border="1" class="items" width="100%" style="font-size: 8pt; border-collapse: collapse;" cellpadding="2">
                        <thead>
                            <tr>
                                <th width="20" style="text-align: center;">No.</th>
                                <th width="30" style="text-align: center;">KODE MK</th>
                                <th width="110" style="text-align: center;">MATAKULIAH</th>
                                <th width="20" style="text-align: center;">SKS</th>
                                <th width="30" style="text-align: center;">GRADE</th>
                                <th width="20" style="text-align: center;">SKSN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            for ($k = 5; $k <= 7; $k++) :
                                if (isset($data[$k]['data_nilai'])) :
                                    $j = 1;
                                    foreach ($data[$k]['data_nilai'] as $row) :
                                        $belum = (!isset($row['jumlah_data']) || $row['jumlah_data'] == 0);
                                        $n_sks = $belum ? '-' : (isset($row['sks']) ? $row['sks'] : 0);
                                        $n_grade = $belum ? '-' : ((isset($row['grade']) && $row['grade'] !== '-') ? $row['grade'] : 'E');
                                        $n_sksn = $belum ? '-' : (isset($row['sksn']) ? $row['sksn'] : 0);
                                        ?>
                                        <tr>
                                            <td align="center"><?= $j++ ?>.</td>
                                            <td align="center"><?= e($row['kode_matakuliah']) ?></td>
                                            <td><?= e($row['nama_matakuliah']) ?></td>
                                            <td align="center"><?= e($n_sks) ?></td>
                                            <td align="center"><?= e($n_grade) ?></td>
                                            <td align="center"><?= e($n_sksn) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr>
                                        <td colspan="6" style="border: none; height: 3px; line-height: 3px;"></td>
                                    </tr>
                                    <?php
                                endif;
                            endfor;
                            ?>
                        </tbody>
                    </table>
                    <div style="padding-left: 5px; margin-top: 8px;">
                        <table width="100%" style="font-weight: bold; font-size: 8pt; border-collapse: collapse;" cellpadding="2">
                            <tr>
                                <td width="15%" rowspan="2" style="vertical-align: middle; text-align: center;">IPK</td>
                                <td width="5%" rowspan="2" style="vertical-align: middle; text-align: center;">=</td>
                                <td width="25%" style="border-bottom: 1px solid black; text-align: center;">SKSN</td>
                                <td width="5%" rowspan="2" style="vertical-align: middle; text-align: center;">=</td>
                                <td width="30%" style="border-bottom: 1px solid black; text-align: center;"><?= e($total_sksn) ?></td>
                                <td width="5%" rowspan="2" style="vertical-align: middle; text-align: center;">=</td>
                                <td width="15%" rowspan="2" style="vertical-align: middle; text-align: center;"><?= e(format_ipk($ipk)) ?></td>
                            </tr>
                            <tr>
                                <td style="text-align: center;">SKS</td>
                                <td style="text-align: center;"><?= e($total_sks) ?></td>
                            </tr>
                        </table>
                        <?php
                        $dekan_nama = !empty($nama_dekan) ? $nama_dekan : (bodo_kop($mahasiswa->nim)['dekan'] ?? '');
                        $dekan_nik  = !empty($nik_dekan) ? $nik_dekan : (bodo_kop($mahasiswa->nim)['nik'] ?? '');
                        ?>
                        <table width="100%" style="font-size: 8pt; border-collapse: collapse; margin-top: 10px;" cellpadding="2">
                            <tr>
                                <td>Mataram, <?= tgl_indo(date('d F Y')) ?></td>
                            </tr>
                            <tr>
                                <td>Dekan,</td>
                            </tr>
                            <tr>
                                <td><img style="height: 50px" src="<?= e(!empty($ttd) && file_exists(FCPATH . 'assets/signature-dosen/' . $ttd) ? base_url('assets/signature-dosen/'.rawurlencode($ttd)) : base_url('assets/gambar/notfound.png')) ?>"/></td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="garis_bawah"><?= e($dekan_nama) ?></div>
                                    NIK: <?= e($dekan_nik) ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>
    </body>
</html>
