<div class="modal-content">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">×</span></button>
        <h4 class="modal-title"><i class="fa fa-users"></i> Mahasiswa tidak punya kelas</h4>
    </div>
    <div class="modal-body">
        <div class="table-responsive">
            <form id="form-add-mahasiswa" method="post" action="<?= site_url('admin/kuisioner/kelas/add_mahasiswa') ?>">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                <table class="table table-striped table-bordered">
                    <thead>
                    <tr>
                        <th id="th" width="3%">NO.</th>
                        <th id="th">NIM</th>
                        <th id="th"><input type="checkbox" id="check-all-no-kelas"></th>
                        <th id="th">NAMA MAHASISWA</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($semua_mhs)) : ?>
                        <?php $i = 1;
                        foreach ($semua_mhs as $row) : ?>
                            <tr>
                                <td align="center"><?= $i++ ?>.</td>
                                <td align="center"><?= !empty($row->nim) ? e($row->nim) : '-' ?></td>
                                <td align="center">
                                    <input type="checkbox" class="check-kode-krs-detail" name="kode_krs_detail[]"
                                           value="<?= !empty($row->kode_krs_detail) ? e($row->kode_krs_detail) : '' ?>">
                                </td>
                                <td><?= !empty($row->nama_mahasiswa) ? e($row->nama_mahasiswa) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="4" align="center">Semua mahasiswa sudah memiliki kelas.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                <hr>
                <div class="form-group">
                    <div class="col-sm-4 col-xs-12" style="padding: 0px">
                        <label> Pindah ke : </label>
                        <div class="input-group">
                            <select required name="kelas_id" class="form-control">
                                <option value="" selected disabled>Pilih</option>
                                <?php foreach ($nama_kelas as $row) : ?>
                                    <option value="<?= e($row->kelas_id) ?>">Kelas
                                        - <?= e($row->nama_kelas) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="input-group-btn">
                                <button type="submit" name="submit" class="btn btn-danger btn-flat"><i
                                            class="fa fa-arrow-circle-right"></i></button>
                            </span>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    if (typeof matakuliah_id !== 'undefined' && matakuliah_id) {
        var $viewBtn = $('#btn-view-kelas-' + matakuliah_id);
        if ($viewBtn.length) {
            if (typeof summaryUnassignedMhs !== 'undefined') {
                var prevUnCount = parseInt($viewBtn.attr('data-unassigned-count'), 10) || 0;
                var newUnCount = <?= !empty($semua_mhs) ? count($semua_mhs) : 0 ?>;
                if (prevUnCount !== newUnCount) {
                    summaryUnassignedMhs = Math.max(0, summaryUnassignedMhs - prevUnCount + newUnCount);
                    if (prevUnCount > 0 && newUnCount === 0) {
                        summaryUnassignedMk = Math.max(0, summaryUnassignedMk - 1);
                    } else if (prevUnCount === 0 && newUnCount > 0) {
                        summaryUnassignedMk++;
                    }
                    $viewBtn.attr('data-unassigned-count', newUnCount);
                    updateSummaryCards();
                }
            }
            <?php if (empty($semua_mhs)) : ?>
                $viewBtn.removeClass('btn-danger').addClass('btn-default').attr('title', 'Lihat Kelas');
            <?php else : ?>
                $viewBtn.removeClass('btn-default').addClass('btn-danger').attr('title', 'Ada mahasiswa KRS belum masuk kelas');
            <?php endif; ?>
        }
    }

    $("#check-all-no-kelas").on('change', function () {
        $('.check-kode-krs-detail').prop('checked', $(this).prop('checked'));
    });

    $("#form-add-mahasiswa").on('submit', function (e) {
        e.preventDefault();
        if ($('.check-kode-krs-detail:checked').length === 0) {
            swal("Info", "Pilih minimal satu mahasiswa", "info");
            return;
        }
        $.ajax({
            url: $(this).prop('action'),
            type: 'post',
            dataType: 'json',
            data: $(this).serialize(),
            success: function (res) {
                if (res && res.status) {
                    swal("Success", res.message || "Data berhasil ditambahkan", "success");
                    tidak_ada_kelas();
                } else {
                    swal("Info", (res && res.message) ? res.message : "Data gagal ditambahkan", "info");
                }
            },
            error: function () {
                swal("Error", "Terjadi kesalahan saat memproses permintaan", "error");
            }
        });
    });
</script>
