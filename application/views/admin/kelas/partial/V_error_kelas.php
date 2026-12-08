<div class="modal-content">
    <div class="modal-header bg-red">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">×</span></button>
        <h4 class="modal-title"><i class="fa fa-exclamation-triangle"></i> Error Class &mdash; <?= e($kode_matakuliah . ' - ' . $nama_matakuliah) ?></h4>
    </div>
    <div class="modal-body">
        <?php if (!empty($errors)) : ?>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th width="3%">NO.</th>
                        <th>NIM</th>
                        <th>NAMA MAHASISWA</th>
                        <th>MASUK KE KELAS</th>
                        <th>SIFAT KRS</th>
                        <th>TAHUN AKADEMIK KRS</th>
                        <th width="10%">AKSI</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; foreach ($errors as $row) :
                        $sifat = 'Tidak Ada di KRS';
                        if ($row->kode_krs_detail && $row->kd_status !== null) {
                            if ($row->kd_status === 'K' || $row->krs_semester === 'K') {
                                $sifat = 'KPAT (Status: K)';
                            } elseif ($row->kd_status === 'B') {
                                $sifat = 'Reguler - Baru (B)';
                            } elseif ($row->kd_status === 'U') {
                                $sifat = 'Reguler - Ulang (U)';
                            } else {
                                $sifat = 'Reguler (' . ($row->kd_status !== '' ? $row->kd_status : '-') . ')';
                            }
                        }

                        $ta_krs_label = '-';
                        if (!empty($row->ta_krs_nama)) {
                            $sem_krs = ((string)$row->ta_krs_semester === '0') ? 'GENAP' : 'GANJIL';
                            $ta_krs_label = $row->ta_krs_nama . ' - ' . $sem_krs;
                        }
                    ?>
                        <tr>
                            <td align="center"><?= $i++ ?>.</td>
                            <td><?= !empty($row->nim) ? e($row->nim) : '-' ?></td>
                            <td><?= !empty($row->nama_mahasiswa) ? e($row->nama_mahasiswa) : '-' ?></td>
                            <td>
                                <span class="label label-info">Kelas - <?= e($row->nama_kelas) ?></span>
                            </td>
                            <td>
                                <span class="label label-danger"><?= e($sifat) ?></span>
                            </td>
                            <td>
                                <strong><?= e($ta_krs_label) ?></strong>
                            </td>
                            <td align="center">
                                <button type="button"
                                        class="btn btn-xs btn-danger"
                                        onclick="hapusErrorKelas(this, '<?= site_url('admin/kuisioner/kelas/hapus_error_kelas/' . $row->kelas_mahasiswa_id) ?>')">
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
                <p>Tidak ada mahasiswa bermasalah pada matakuliah ini.</p>
            </div>
        <?php endif; ?>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
    </div>
</div>
<script>
    function hapusErrorKelas(btn, url) {
        swal({
            title: '',
            text: "Keluarkan mahasiswa ini dari kelas?",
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
                        $tr.remove();
                        if ($tbody.find('tr').length === 0) {
                            $('#modal-error-kelas .modal-body').html(
                                '<div class="text-center" style="padding: 15px 0;">' +
                                '<h4><i class="fa fa-check text-success"></i> Bersih</h4>' +
                                '<p>Tidak ada mahasiswa bermasalah pada matakuliah ini.</p>' +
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
