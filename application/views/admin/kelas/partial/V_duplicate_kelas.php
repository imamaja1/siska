<div class="modal-content">
    <div class="modal-header bg-yellow">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-copy"></i> Duplicate Mahasiswa &mdash; <?= e($kode_matakuliah . ' - ' . $nama_matakuliah) ?></h4>
    </div>
    <div class="modal-body">
        <?php if (!empty($duplicates)) : ?>
            <div class="alert alert-info" style="margin-bottom: 12px;">
                <i class="fa fa-info-circle"></i>
                Pilih dan keluarkan baris duplikat satu per satu. Sistem memastikan <strong>minimal 1 entri per mahasiswa</strong> tetap tersisa di kelas untuk matakuliah ini.
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th width="3%">NO.</th>
                        <th>NIM</th>
                        <th>NAMA MAHASISWA</th>
                        <th>KELAS</th>
                        <th>KODE KRS / DETAIL</th>
                        <th>DATA TERKAIT</th>
                        <th width="10%">AKSI</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; foreach ($duplicates as $row) : ?>
                        <tr data-nim="<?= e($row->nim) ?>">
                            <td align="center"><?= $i++ ?>.</td>
                            <td><?= !empty($row->nim) ? e($row->nim) : '-' ?></td>
                            <td><?= !empty($row->nama_mahasiswa) ? e($row->nama_mahasiswa) : '-' ?></td>
                            <td>
                                <span class="label label-info">Kelas - <?= e($row->nama_kelas) ?></span>
                            </td>
                            <td>
                                <code><?= e($row->kode_krs) ?></code> / <code><?= e($row->kode_krs_detail) ?></code>
                            </td>
                            <td>
                                <?php if ((int) $row->jml_kuisioner > 0) : ?>
                                    <span class="label label-success">Sudah Isi Kuisioner</span>
                                <?php endif; ?>
                                <?php if ((int) $row->jml_nilai > 0) : ?>
                                    <span class="label label-primary">Ada Nilai KHS</span>
                                <?php endif; ?>
                                <?php if ((int) $row->jml_kuisioner === 0 && (int) $row->jml_nilai === 0) : ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td align="center">
                                <button type="button"
                                        class="btn btn-xs btn-danger"
                                        onclick="hapusDuplicateKelas(this, '<?= site_url('admin/kuisioner/kelas/hapus_duplicate_kelas/' . $row->kelas_mahasiswa_id) ?>')">
                                    <i class="fa fa-trash"></i> Keluarkan
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="text-center" style="padding: 15px 0;">
                <h4><i class="fa fa-check text-success"></i> Bersih</h4>
                <p>Tidak ada mahasiswa duplikat pada matakuliah ini.</p>
            </div>
        <?php endif; ?>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
    </div>
</div>
<script>
    function hapusDuplicateKelas(btn, url) {
        swal({
            title: '',
            text: "Keluarkan baris duplikat ini dari kelas? (Minimal 1 entri tetap dipertahankan)",
            type: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            cancelButtonText: 'Tidak',
            confirmButtonText: 'Ya'
        }).then(function () {
            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                data: {
                    kode_program_studi: typeof kode_program_studi !== 'undefined' ? kode_program_studi : '',
                    kode_tahun_akademik: typeof kode_tahun_akademik_mega !== 'undefined' ? kode_tahun_akademik_mega : ''
                },
                success: function (res) {
                    if (res && res.status) {
                        var $tr = $(btn).closest('tr');
                        var $tbody = $tr.closest('tbody');
                        var nim = $tr.attr('data-nim');
                        $tr.remove();

                        // Jika untuk NIM ini sekarang tinggal 1 baris di kelas, keluarkan baris terakhir itu dari daftar duplikat
                        if (typeof res.remaining !== 'undefined' && parseInt(res.remaining, 10) <= 1 && nim) {
                            $tbody.find('tr').filter(function () {
                                return $(this).attr('data-nim') === nim;
                            }).remove();
                        }

                        if ($tbody.find('tr').length === 0) {
                            $('#modal-error-kelas .modal-body').html(
                                '<div class="text-center" style="padding: 15px 0;">' +
                                '<h4><i class="fa fa-check text-success"></i> Bersih</h4>' +
                                '<p>Tidak ada mahasiswa duplikat pada matakuliah ini.</p>' +
                                '</div>'
                            );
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
                    } else {
                        swal("Error", (res && res.message) ? res.message : "Gagal mengeluarkan mahasiswa", "error");
                    }
                },
                error: function () {
                    swal("Error", "Terjadi kesalahan saat memproses permintaan", "error");
                }
            });
        });
    }
</script>
