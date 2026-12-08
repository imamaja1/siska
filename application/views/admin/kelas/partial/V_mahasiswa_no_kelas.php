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
    $("#check-all-no-kelas").on('change', function () {
        $('.check-kode-krs-detail').prop('checked', $(this).prop('checked'));
    });

    $("#form-add-mahasiswa").on('submit', function (e) {
        e.preventDefault();
        var $checked = $('.check-kode-krs-detail:checked');
        if ($checked.length === 0) {
            swal("Info", "Pilih minimal satu mahasiswa", "info");
            return;
        }
        var postData = $(this).serialize();
        if (typeof kode_program_studi !== 'undefined') {
            postData += '&kode_program_studi=' + encodeURIComponent(kode_program_studi);
        }
        if (typeof kode_tahun_akademik_mega !== 'undefined') {
            postData += '&kode_tahun_akademik=' + encodeURIComponent(kode_tahun_akademik_mega);
        }
        $.ajax({
            url: $(this).prop('action'),
            type: 'post',
            dataType: 'json',
            data: postData,
            success: function (res) {
                if (res && res.status) {
                    $checked.closest('tr').remove();
                    $('#check-all-no-kelas').prop('checked', false);
                    var $tbody = $('#form-add-mahasiswa tbody');
                    if ($tbody.find('.check-kode-krs-detail').length === 0) {
                        $tbody.html('<tr><td colspan="4" align="center">Semua mahasiswa sudah memiliki kelas.</td></tr>');
                    } else {
                        $tbody.find('tr').each(function (idx) {
                            $(this).find('td:first').text((idx + 1) + '.');
                        });
                    }
                    if (res.summary && typeof applyKelasSummary === 'function') {
                        applyKelasSummary(res.summary);
                    } else if (typeof refreshKelasSummary === 'function') {
                        refreshKelasSummary();
                    }
                    swal("Success", res.message || "Data berhasil ditambahkan", "success");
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
