<?php if (count($data) > 0): ?>
    <?php
    $summary_error_mk = 0;
    $summary_error_mhs = 0;
    $summary_unassigned_mk = 0;
    $summary_unassigned_mhs = 0;
    foreach ($data as $row_sum) {
        if (!empty($row_sum->kelas_id)) {
            if (!empty($row_sum->error_count)) {
                $summary_error_mk++;
                $summary_error_mhs += (int) $row_sum->error_count;
            }
            if (!empty($row_sum->unassigned_count)) {
                $summary_unassigned_mk++;
                $summary_unassigned_mhs += (int) $row_sum->unassigned_count;
            }
        }
    }
    ?>
    <div class="row">
        <div class="col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-red">
                <span class="info-box-icon"><i class="fa fa-exclamation-triangle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Error Class</span>
                    <span class="info-box-number" id="summary-error-mhs"><?= $summary_error_mhs ?> Mahasiswa</span>
                    <span class="progress-description" id="summary-error-mk"><?= $summary_error_mk ?> Matakuliah</span>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-yellow">
                <span class="info-box-icon"><i class="fa fa-users"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Belum Masuk Kelas</span>
                    <span class="info-box-number" id="summary-unassigned-mhs"><?= $summary_unassigned_mhs ?> Mahasiswa</span>
                    <span class="progress-description" id="summary-unassigned-mk"><?= $summary_unassigned_mk ?> Matakuliah</span>
                </div>
            </div>
        </div>
    </div>
    <div class="box box-primary flat">
        <div class="box-header">
            <h3 class="box-title"><i class="fa fa-list"></i> List Matakuliah</h3>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped data-table">
                    <thead>
                        <tr>
                            <th>NO.</th>
                            <th>KODE MATAKULIAH</th>
                            <th>MATAKULIAH</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        foreach ($data as $key => $row):
                            ?>
                            <tr>
                                <td><?= $no++ ?>.</td>
                                <td>
                                    <?= e($row->kode_matakuliah) ?>
                                </td>
                                <td><?= e($row->nama_matakuliah) ?></td>
                                <td style="white-space: nowrap;">
                                    <?php if ($row->kelas_id): ?>
                                        <button id="btn-view-kelas-<?= e($row->id_matakuliah) ?>" onclick="kelas('<?= $row->id_matakuliah ?>')"
                                                data-unassigned-count="<?= (int) ($row->unassigned_count ?? 0) ?>"
                                                class="btn btn-xs <?= !empty($row->has_unassigned) ? 'btn-danger' : 'btn-default' ?>"
                                                title="<?= !empty($row->has_unassigned) ? 'Ada mahasiswa KRS belum masuk kelas' : 'Lihat Kelas' ?>"><i class="fa fa-eye"></i> View
                                        </button>
                                        <?php if (!empty($row->has_duplicate)): ?>
                                            <button id="btn-duplicate-kelas-<?= e($row->id_matakuliah) ?>" onclick="duplicate_kelas('<?= $row->id_matakuliah ?>')"
                                                    data-duplicate-count="<?= (int) ($row->duplicate_count ?? 0) ?>"
                                                    class="btn btn-xs btn-warning"
                                                    title="Ada mahasiswa duplikat di kelas"><i class="fa fa-copy"></i> Duplicate
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!empty($row->has_error)): ?>
                                            <button id="btn-error-kelas-<?= e($row->id_matakuliah) ?>" onclick="error_kelas('<?= $row->id_matakuliah ?>')"
                                                    data-error-count="<?= (int) ($row->error_count ?? 0) ?>"
                                                    class="btn btn-xs btn-danger"
                                                    title="Mahasiswa KRS tidak sesuai / KPAT"><i class="fa fa-exclamation-triangle"></i> Class
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button onclick="generate('<?= $row->id_matakuliah ?>')" class="btn btn-xs btn-primary"
                                                title="Generate Kelas"><i class="fa fa-gear"></i> Generate
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="callout callout-warning">
        <h4><i class="fa fa-warning"></i> Peringatan</h4>

        <p>Belum ada data matakuliah untuk program studi tersebut!</p>
    </div>
<?php endif; ?>
<div class="modal fade" id="modal-error-kelas" style="display: none;">
    <div class="modal-dialog modal-lg" id="landing-modal-error-kelas"></div>
</div>
<script>
                                            var matakuliahTable = $('.data-table').DataTable();

                                            function applyKelasSummary(res) {
                                                if (!res) return;
                                                $('#summary-error-mhs').text((res.error_mhs || 0) + ' Mahasiswa');
                                                $('#summary-error-mk').text((res.error_mk || 0) + ' Matakuliah');
                                                $('#summary-unassigned-mhs').text((res.unassigned_mhs || 0) + ' Mahasiswa');
                                                $('#summary-unassigned-mk').text((res.unassigned_mk || 0) + ' Matakuliah');

                                                var $rows = matakuliahTable ? $(matakuliahTable.rows().nodes()) : $('#landing-matakuliah table tbody tr');
                                                var unMap = res.unassigned_map || {};
                                                var errMap = res.error_map || {};
                                                var dupMap = res.duplicate_map || {};

                                                $rows.find('[id^="btn-view-kelas-"]').each(function () {
                                                    var $btn = $(this);
                                                    var mkId = String($btn.attr('id')).replace('btn-view-kelas-', '');
                                                    var cnt = parseInt(unMap[mkId] || 0, 10);
                                                    $btn.attr('data-unassigned-count', cnt);
                                                    if (cnt > 0) {
                                                        $btn.removeClass('btn-default').addClass('btn-danger').attr('title', 'Ada mahasiswa KRS belum masuk kelas');
                                                    } else {
                                                        $btn.removeClass('btn-danger').addClass('btn-default').attr('title', 'Lihat Kelas');
                                                    }
                                                });

                                                $rows.find('[id^="btn-error-kelas-"]').each(function () {
                                                    var $btn = $(this);
                                                    var mkId = String($btn.attr('id')).replace('btn-error-kelas-', '');
                                                    var cnt = parseInt(errMap[mkId] || 0, 10);
                                                    if (cnt > 0) {
                                                        $btn.attr('data-error-count', cnt);
                                                    } else {
                                                        $btn.remove();
                                                    }
                                                });

                                                $rows.find('[id^="btn-duplicate-kelas-"]').each(function () {
                                                    var $btn = $(this);
                                                    var mkId = String($btn.attr('id')).replace('btn-duplicate-kelas-', '');
                                                    var cnt = parseInt(dupMap[mkId] || 0, 10);
                                                    if (cnt > 0) {
                                                        $btn.attr('data-duplicate-count', cnt);
                                                    } else {
                                                        $btn.remove();
                                                    }
                                                });
                                            }

                                            function refreshKelasSummary() {
                                                if (typeof kode_program_studi === 'undefined' || typeof kode_tahun_akademik_mega === 'undefined') {
                                                    return;
                                                }
                                                $.ajax({
                                                    url: "<?= site_url('admin/kuisioner/kelas/summary') ?>/" + kode_program_studi + "/" + kode_tahun_akademik_mega,
                                                    type: 'get',
                                                    cache: false,
                                                    dataType: 'json',
                                                    success: applyKelasSummary
                                                });
                                            }

                                            function generate(id_matakuliah) {
                                                var url = "<?= site_url('admin/kuisioner/kelas/generate_kelas') ?>/" + kode_program_studi + "/" + id_matakuliah + "/" + kode_tahun_akademik_mega;
                                                $.ajax({
                                                    url: url,
                                                    type: 'POST',
                                                    beforeSend: function () {
                                                        $('#landing-matakuliah').html(loader);
                                                    },
                                                    success: function () {
                                                        makul(kode_program_studi);
                                                    }
                                                })
                                            }

                                            function kelas(id_matakuliah) {
                                                matakuliah_id = id_matakuliah;
                                                var url = "<?= site_url('admin/kuisioner/kelas/get_nama_kelas') ?>/" + kode_program_studi + "/" + id_matakuliah + "/" + kode_tahun_akademik_mega;
                                                // window.open(url, '_blank');
                                                $.ajax({
                                                    url: url,
                                                    type: 'get',
                                                    beforeSend: function () {
                                                        $('#landing-kelas').html(loader);
                                                    },
                                                    success: function (data) {
                                                        $('#landing-kelas').html(data);
                                                    },
                                                    error: function () {
                                                        console.log('gagal');
                                                    }
                                                })
                                            }

                                            function error_kelas(id_matakuliah) {
                                                var url = "<?= site_url('admin/kuisioner/kelas/error_kelas') ?>/" + id_matakuliah + "/" + kode_tahun_akademik_mega;
                                                $.ajax({
                                                    url: url,
                                                    type: 'get',
                                                    cache: false,
                                                    beforeSend: function () {
                                                        $('#landing-modal-error-kelas').html(loader);
                                                    },
                                                    success: function (data) {
                                                        $('#landing-modal-error-kelas').html(data);
                                                        $('#modal-error-kelas').modal('show');
                                                    }
                                                });
                                            }

                                            function duplicate_kelas(id_matakuliah) {
                                                var url = "<?= site_url('admin/kuisioner/kelas/duplicate_kelas') ?>/" + id_matakuliah + "/" + kode_tahun_akademik_mega;
                                                $.ajax({
                                                    url: url,
                                                    type: 'get',
                                                    cache: false,
                                                    beforeSend: function () {
                                                        $('#landing-modal-error-kelas').html(loader);
                                                    },
                                                    success: function (data) {
                                                        $('#landing-modal-error-kelas').html(data);
                                                        $('#modal-error-kelas').modal('show');
                                                    }
                                                });
                                            }
</script>