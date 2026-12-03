<style>
@media (max-width: 767px) {
    .box-header.with-border {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 10px;
    }
    .box-header .box-tools {
        position: static !important;
        float: none !important;
        width: 100%;
    }
    .box-header .box-tools .btn {
        display: block;
        width: 100%;
        text-align: center;
    }
    .form-btn-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .form-btn-actions .btn {
        width: 100%;
        margin-left: 0 !important;
        text-align: center;
    }
}
</style>

<?= $this->session->flashdata('info') ?>

<div class="box box-solid flat">
    <div class="box-header with-border">
        <h4 class="box-title"><i class="fa fa-pencil-square-o text-primary"></i> <strong>Form Pengajuan Tiket Bantuan & Kendala</strong></h4>
        <div class="box-tools pull-right">
            <a href="<?= site_url('dukungan/tiket/data') ?>" class="btn btn-default btn-sm flat">
                <i class="fa fa-arrow-left"></i> Kembali ke Tiket Saya
            </a>
        </div>
    </div>
    <div class="box-body">
        <p class="text-muted" style="margin-bottom:20px;">
            Pilih kategori kendala atau usulan Anda. Formulir isian di bawah akan otomatis menyesuaikan kebutuhan data sesuai kategori yang dipilih.
        </p>

        <?php if (empty($kategori_list)): ?>
            <div class="alert alert-warning">
                <i class="fa fa-exclamation-triangle"></i> Belum ada kategori tiket yang aktif. Hubungi Super Admin untuk menambahkan kategori di menu <strong>Kategori &amp; Form Dinamis</strong>.
            </div>
        <?php endif; ?>

        <?php
            $old = isset($old) && is_array($old) ? $old : [];
            $old_kat = isset($old['kategori_id']) ? (string) $old['kategori_id'] : '';
            $old_judul = isset($old['judul']) ? (string) $old['judul'] : '';
            $old_urgensi = isset($old['urgensi']) ? (string) $old['urgensi'] : 'sedang';
            $old_deskripsi = isset($old['deskripsi']) ? (string) $old['deskripsi'] : '';
            $old_custom = isset($old['custom']) && is_array($old['custom']) ? $old['custom'] : [];
        ?>

        <form id="form-buat-tiket" method="post" action="<?= site_url('dukungan/tiket/simpan') ?>" enctype="multipart/form-data" class="form-horizontal">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

            <!-- Kategori -->
            <div class="form-group">
                <label class="control-label col-sm-3">Kategori Tiket <span class="text-danger">*</span> :</label>
                <div class="col-sm-7">
                    <select name="kategori_id" id="select-kategori" class="form-control select2" required>
                        <option value="">-- Pilih Kategori Kendala / Pengajuan --</option>
                        <?php foreach ($kategori_list as $kat): ?>
                            <option value="<?= $kat->id ?>" <?= ($old_kat === (string) $kat->id) ? 'selected' : '' ?>>
                                [<?= e($kat->kode_prefix) ?>] <?= e($kat->nama_kategori) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="kat-deskripsi-info" class="text-muted" style="font-size:12px; margin-top:4px;"></div>
                </div>
            </div>

            <!-- Judul -->
            <div class="form-group">
                <label class="control-label col-sm-3">Judul Tiket <span class="text-danger">*</span> :</label>
                <div class="col-sm-7">
                    <input type="text" name="judul" class="form-control" placeholder="Tuliskan ringkasan kendala (contoh: Nilai UTS tidak tersimpan di kelas A)" value="<?= e($old_judul) ?>" required>
                </div>
            </div>

            <!-- Urgensi -->
            <div class="form-group">
                <label class="control-label col-sm-3">Tingkat Urgensi <span class="text-danger">*</span> :</label>
                <div class="col-sm-4">
                    <select name="urgensi" class="form-control" required>
                        <option value="rendah" <?= ($old_urgensi === 'rendah') ? 'selected' : '' ?>>Rendah (Pertanyaan umum / usulan santai)</option>
                        <option value="sedang" <?= ($old_urgensi === 'sedang') ? 'selected' : '' ?>>Sedang (Operasional normal)</option>
                        <option value="tinggi" <?= ($old_urgensi === 'tinggi') ? 'selected' : '' ?>>Tinggi (Mengganggu pekerjaan utama)</option>
                        <option value="mendesak" <?= ($old_urgensi === 'mendesak') ? 'selected' : '' ?>>Mendesak (Sistem macet / batas waktu segera)</option>
                    </select>
                </div>
            </div>

            <!-- Dynamic Custom Form Fields Container -->
            <div id="dynamic-fields-container" style="display:none; padding:15px; margin-bottom:15px; background:#f9fbfe; border:1px solid #d9e6f7; border-radius:4px;">
                <div style="font-weight:bold; margin-bottom:15px; color:#0073b7;">
                    <i class="fa fa-wpforms"></i> Data Isian Khusus Kategori Ini:
                </div>
                <div id="dynamic-fields-body"></div>
            </div>

            <!-- Deskripsi Utama -->
            <div class="form-group">
                <label class="control-label col-sm-3">Deskripsi Lengkap <span class="text-danger">*</span> :</label>
                <div class="col-sm-7">
                    <textarea name="deskripsi" rows="5" class="form-control" placeholder="Jelaskan secara rinci detail kendala yang dialami atau usulan yang diajukan..." required><?= e($old_deskripsi) ?></textarea>
                </div>
            </div>

            <!-- Lampiran File / Screenshot -->
            <div class="form-group">
                <label class="control-label col-sm-3">Lampiran Gambar / Berkas :</label>
                <div class="col-sm-7">
                    <input type="file" name="lampiran" class="form-control">
                    <small class="text-muted">Format didukung: JPG, PNG, GIF, PDF, DOC, ZIP (Maks. 5MB). Sangat disarankan melampirkan screenshot bila terjadi error.</small>
                </div>
            </div>

            <div class="form-group" style="margin-top:25px;">
                <div class="col-sm-7 col-sm-offset-3 form-btn-actions">
                    <button type="submit" class="btn btn-primary flat" style="padding:8px 25px;">
                        <i class="fa fa-paper-plane"></i> Kirim Tiket Sekarang
                    </button>
                    <a href="<?= site_url('dukungan/tiket/data') ?>" class="btn btn-default flat" style="margin-left:10px;">Batal</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function escHtml(str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function(m) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
    });
}
$(document).ready(function() {
    var oldCustomValues = <?= json_encode($old_custom) ?>;

    $('#select-kategori').on('change', function() {
        var katId = $(this).val();
        $(this).next('.select2-container').find('.select2-selection').css('border-color', '');
        if (!katId) {
            $('#dynamic-fields-container').hide();
            $('#dynamic-fields-body').empty();
            $('#kat-deskripsi-info').empty();
            return;
        }

        $('#dynamic-fields-container').hide();
        $('#dynamic-fields-body').empty();
        $('#kat-deskripsi-info').html('<i class="fa fa-spinner fa-spin"></i> Memuat form...');

        $.ajax({
            url: '<?= site_url('dukungan/tiket/get_form_fields_ajax/') ?>' + katId,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.deskripsi) {
                    $('#kat-deskripsi-info').html('<i class="fa fa-info-circle"></i> ' + escHtml(res.deskripsi));
                } else {
                    $('#kat-deskripsi-info').empty();
                }

                if (res.fields && res.fields.length > 0) {
                    var html = '';
                    $.each(res.fields, function(i, f) {
                        var reqAttr = f.required ? 'required' : '';
                        var reqStar = f.required ? ' <span class="text-danger">*</span>' : '';
                        var safeName = escHtml(f.name);
                        var safeLabel = escHtml(f.label);
                        var safePh = escHtml(f.placeholder || '');
                        var oldVal = oldCustomValues && Object.prototype.hasOwnProperty.call(oldCustomValues, f.name) ? oldCustomValues[f.name] : '';
                        var safeVal = escHtml(oldVal);

                        html += '<div class="form-group">' +
                                '<label class="control-label col-sm-3">' + safeLabel + reqStar + ' :</label>' +
                                '<div class="col-sm-7">';

                        if (f.type === 'textarea') {
                            html += '<textarea name="custom_' + safeName + '" rows="3" class="form-control" placeholder="' + safePh + '" ' + reqAttr + '>' + safeVal + '</textarea>';
                        } else if (f.type === 'number') {
                            html += '<input type="number" name="custom_' + safeName + '" class="form-control" placeholder="' + safePh + '" value="' + safeVal + '" ' + reqAttr + '>';
                        } else {
                            html += '<input type="text" name="custom_' + safeName + '" class="form-control" placeholder="' + safePh + '" value="' + safeVal + '" ' + reqAttr + '>';
                        }

                        html += '</div></div>';
                    });

                    $('#dynamic-fields-body').html(html);
                    $('#dynamic-fields-container').slideDown(200);
                }
                oldCustomValues = {};
            },
            error: function() {
                $('#kat-deskripsi-info').empty();
            }
        });
    });

    if ($('#select-kategori').val()) {
        $('#select-kategori').trigger('change');
    }

    $('#form-buat-tiket').on('submit', function(e) {
        var $kat = $('#select-kategori');
        var katVal = $.trim($kat.val() || '');
        var judulVal = $.trim($('input[name="judul"]').val() || '');
        var deskVal = $.trim($('textarea[name="deskripsi"]').val() || '');

        if (!katVal) {
            e.preventDefault();
            $kat.next('.select2-container').find('.select2-selection').css('border-color', '#dd4b39');
            $kat.focus();
            alert('Silakan pilih Kategori Tiket terlebih dahulu.');
            return false;
        }
        if (!judulVal || !deskVal) {
            e.preventDefault();
            alert('Judul dan Deskripsi kendala wajib diisi.');
            return false;
        }
    });
});
</script>
