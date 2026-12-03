<div class="box box-solid flat">
    <div class="box-body">
        <a href="<?= site_url('admin/laporan/rekap_ipk') ?>" class="btn btn-success btn-sm flat"><i class="fa fa-arrow-left"></i> Kembali</a>
        <div class="pull-right">
            <a href="<?= site_url('admin/laporan/rekap_ipk/ipk_rata') ?>" class="btn btn-sm btn-primary"><i class="fa fa-line-chart"></i> Rata-rata IPK</a>
        </div>
    </div>
</div>
<div class="box box-primary flat">
    <div class="box-header with-border">
        <h4 class="box-title"><i class="fa fa-calendar"></i><strong> TA. <?= e(isset($tahun_akademik->tahun_akademik) ? $tahun_akademik->tahun_akademik : '') ?> <?= (isset($tahun_akademik->semester) && $tahun_akademik->semester == 0) ? "GENAP" : "GANJIL" ?></strong> (<?= e(isset($prodi->singkatan_program_studi) ? $prodi->singkatan_program_studi : '') ?> - <?= strtoupper(e(isset($prodi->nama_program_studi) ? $prodi->nama_program_studi : '')) ?>)</h4>
        <div class="box-tools pull-right">
          <!--            <a href="--><?//= site_url('admin/laporan/rekap_ipk/cetak') ?><!--" class="btn btn-danger btn-sm flat"><i class="fa fa-file-excel-o"></i> Export</a>-->
            <a href="<?= site_url('admin/laporan/rekap_ipk/cetak_baru') ?>" class="btn btn-danger btn-sm flat"><i class="fa fa-file-excel-o"></i> Export New</a>
        </div>
    </div>
    <div class="box-body">
        <div class="table-responsive">
            <table class="table demo-table">
                <thead>
                    <tr>
                        <th id="th">NO.</th>
                        <th id="th">NIM</th>
                        <th id="th">NAMA</th>
                        <th id="th">SKS (SEMESTER)</th>
                        <th id="th">IP (SEMESTER)</th>
                        <th id="th">IPK</th>
                        <th id="th">SKS TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = 1 + (int) $this->uri->segment(5); foreach ($data as $row) : ?>
                    <tr>
                        <td width="3%" align="center"><?= $i++ ?>.</td>
                        <td align="center"><?= !empty($row->nim) ? e($row->nim) : '-' ?></td>
                        <td ><?= !empty($row->nama_mahasiswa) ? e($row->nama_mahasiswa) : '-' ?></td>
                        <td align="center"><?= e($row->sks) ?></td>
                        <td align="center"><?= format_ipk($row->ip) ?></td>
                        <td align="center"><?= format_ipk($row->ipk) ?></td>
                        <td align="center"><?= e($row->total_sks) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div>
                <?php if (count($data) > 0): ?>
                    <button class="btn btn-default btn-sm ">Terdapat <b><?= $jumlah_data; ?> Record</b></button>
                    <div class="pull-right">
                        <?= $halaman; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>