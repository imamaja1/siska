<div class="box box-primary">
    <div class="box-header">
        <h3 class="box-title">Rekap SKS Mahasiswa TA. <?php $ta = tahun_akademik(); echo e($ta ? $ta->tahun_akademik : '-'); ?> <?= $ta ? ($ta->semester == '0' ? 'GENAP' : 'GANJIL') : '' ?></h3>
    </div>
    <div class="box-body">
        <?php if(count($data) > 0) : ?>
        <div class="table-responsive">
            <table class="table demo-table data-table">
                <thead>
                <tr>
                    <th>No.</th>
                    <th>NIM</th>
                    <th>Nama Siswa</th>
                    <th>Program Studi</th>
                    <th>Semester</th>
                    <th>SKS Teori</th>
                    <th>SKS Praktikum</th>
                    <th>Status Bayar</th>
                </tr>
                </thead>
                <tbody>
                <?php $no = 1; foreach ($data as $row) : ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= e($row->nim) ?></td>
                    <td><?= e($row->nama_mahasiswa) ?></td>
                    <td><?= e(get_kode_prodi($row->nim) ? get_kode_prodi($row->nim)->nama_program_studi : '-') ?></td>
                    <td style="text-align: center"><?= e($row->semester) ?></td>
                    <td style="text-align: center"><span class="badge bg-aqua-active"><?= e($row->teori) ?></span></td>
                    <td style="text-align: center"><span class="badge bg-red"><?= e($row->praktikum) ?></span></td>
                    <td style="text-align: center; width: 18%">
                        <div class="form-group">
                            <div class="checkbox pilihan">
                                <!--<label id="input" style="<?= $row->pembayaran_spp ? 'display:none' : '' ?>">
                                    <input type="checkbox" <?= $row->pembayaran_spp ? 'checked' : '' ?> >
                                    SPP
                                </label>-->
                                <!--<span id="done" ondblclick="input(this, event)" style="<?= !$row->pembayaran_spp ? 'display:none' : '' ?>" class="text-success"><i class="fa fa-check"></i> SPP</span>-->
                                <?php if ($row->pembayaran_spp == '0') : ?>
                                    <button onclick="bayar_spp('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-danger btn-xs"><i class="fa fa-times"></i> SPP</button>
                                <?php elseif ($row->pembayaran_spp == '1') : ?>
                                    <button onclick="bayar_spp('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-success btn-xs"><i class="fa fa-check"></i> SPP</button>
                                <?php else : ?>
                                    <button onclick="bayar_spp('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-warning btn-xs"><i class="fa fa-history"></i> SPP</button>
                                <?php endif; ?>
                            </div>&nbsp;&nbsp;

                            <div class="checkbox pilihan">
                                <!--<label id="input" style=" display:none">
                                    <input onclick="bayar_sks('<?= e($row->kode_status_perkuliahan) ?>', this, event)" type="checkbox" <?= $row->pembayaran_sks ? 'checked' : '' ?>>
                                    SKS
                                </label>
                                <span id="done" ondblclick="input(this, event)" style="<?= !$row->pembayaran_sks ? 'display:none' : '' ?>" class="text-success"><i class="fa fa-check"></i> SKS</span>
                                <span id="batal" ondblclick="batal(this, event)" style="<?= $row->pembayaran_sks ? 'display:none' : '' ?>" class="text-danger"><i class="fa fa-times"></i> SKS</span>-->
                                <?php if ($row->pembayaran_sks == '0') : ?>
                                    <button onclick="bayar_sks('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-danger btn-xs"><i class="fa fa-times"></i> SKS</button>
                                <?php elseif ($row->pembayaran_sks == '1') : ?>
                                    <button onclick="bayar_sks('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-success btn-xs"><i class="fa fa-check"></i> SKS</button>
                                <?php else : ?>
                                    <button onclick="bayar_sks('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-warning btn-xs"><i class="fa fa-history"></i> SKS</button>
                                <?php endif; ?>
                            </div>&nbsp;&nbsp;

                            <div class="checkbox pilihan">
                                <!--<label id="input" style="display:none">
                                    <input onclick="bayar_lab('<?= e($row->kode_status_perkuliahan) ?>', this, event)" type="checkbox" <?= $row->pembayaran_lab ? 'checked' : '' ?>>
                                    LAB
                                </label>
                                <span id="done" ondblclick="input(this, event)" style="<?= !$row->pembayaran_lab ? 'display:none' : '' ?>" class="text-success"><i class="fa fa-check"></i> LAB</span>
                                <span id="batal" ondblclick="batal(this, event)" style="<?= $row->pembayaran_lab ? 'display:none' : '' ?>" class="text-danger"><i class="fa fa-times"></i> LAB</span>-->
                                <?php if ($row->pembayaran_lab == '0') : ?>
                                    <button onclick="bayar_lab('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-danger btn-xs"><i class="fa fa-times"></i> LAB</button>
                                <?php elseif ($row->pembayaran_lab == '1') : ?>
                                    <button onclick="bayar_lab('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-success btn-xs"><i class="fa fa-check"></i> LAB</button>
                                <?php else : ?>
                                    <button onclick="bayar_lab('<?= e($row->kode_status_perkuliahan) ?>',this, event)"  class="btn btn-warning btn-xs"><i class="fa fa-history"></i> LAB</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach;?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p style="text-align: center; font-size: 20pt; font-weight: bold"><i> Tidak ada data ditemukan</i></p>
        <?php endif; ?>
    </div>
</div>
<script>
    $(function () {
        $(".data-table").dataTable();
    })
    var key = '';
    var kode_status_perkuliahan = '';
    function esc(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }
    function content() {
        return  '<form action="<?= e(site_url('admin/keuangan/status_perkuliahan/bayar')) ?>" method="post">\n' +
            '    <div class="form-group">\n' +
            '        <div class="input-group">\n' +
            '<input type="hidden" id="key" name="key" value="'+ esc(key) +'">\n'+
            '<input type="hidden" id="kode_status_perkuliahan" name="kode_status_perkuliahan" value="'+ esc(kode_status_perkuliahan) +'">\n'+
            '            <select name="value" required style="width:200px;" class="form-control">\n' +
            '                <option value="" selected disabled >Pilih</option>\n' +
            '                <option value="0" >Belum Lunas</option>\n' +
            '                <option value="1" >Lunas</option>\n' +
            '                <option value="2" >Dispensasi</option>\n' +
            '            </select>\n' +
            '            <span class="input-group-btn">\n' +
            '                      <button type="button" onclick="kirim(this)" class="btn btn-danger"><i class="fa fa-arrow-right"></i></button>\n' +
            '                </span>\n' +
            '        </div>\n' +
            '    </div>\n' +
            '</form>';
    }

    function status(status,status_perkuliahan_id,key) {
        if(key == 'pembayaran_spp'){
            if(status == '0'){
                return '<button onclick="bayar_spp(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-danger btn-xs"><i class="fa fa-times"></i> SPP</button>';
            }else if(status == '1'){
                return '<button onclick="bayar_spp(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-success btn-xs"><i class="fa fa-check"></i> SPP</button>';
            }else{
                return '<button onclick="bayar_spp(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-warning btn-xs"><i class="fa fa-history"></i> SPP</button>';
            }
        }else if(key == 'pembayaran_sks'){
            if(status == '0'){
                return '<button onclick="bayar_sks(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-danger btn-xs"><i class="fa fa-times"></i> SKS</button>';
            }else if(status == '1'){
                return '<button onclick="bayar_sks(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-success btn-xs"><i class="fa fa-check"></i> SKS</button>';
            }else{
                return '<button onclick="bayar_sks(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-warning btn-xs"><i class="fa fa-history"></i> SKS</button>';
            }
        }else{
            if(status == '0'){
                return '<button onclick="bayar_lab(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-danger btn-xs"><i class="fa fa-times"></i> LAB</button>';
            }else if(status == '1'){
                return '<button onclick="bayar_lab(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-success btn-xs"><i class="fa fa-check"></i> LAB</button>';
            }else{
                return '<button onclick="bayar_lab(\''+esc(status_perkuliahan_id)+'\',this, event)"  class="btn btn-warning btn-xs"><i class="fa fa-history"></i> LAB</button>';
            }
        }

    }

    function bayar_spp(id, contex, e) {
        kode_status_perkuliahan = id;
        key = 'pembayaran_spp';
        $('.pilihan button').not(contex).popover('hide');
        $(contex).popover({
            placement: 'left',
            title: 'Pembayaran SPP',
            html: true,
            trigger: 'manual',
            content: content(),
        });
        $(contex).popover('toggle');
    }

    function bayar_sks(id, contex, e) {
        kode_status_perkuliahan = id;
        key = 'pembayaran_sks';
        $('.pilihan button').not(contex).popover('hide');
        $(contex).popover({
            placement: 'left',
            title: 'Pembayaran SKS',
            html: true,
            trigger: 'manual',
            content: content(),
        });
        $(contex).popover('toggle');
    }

    function bayar_lab(id, contex, e) {
        kode_status_perkuliahan = id;
        key = 'pembayaran_lab';
        $('.pilihan button').not(contex).popover('hide');
        $(contex).popover({
            placement: 'left',
            title: 'Pembayaran LAB',
            html: true,
            trigger: 'manual',
            content: content(),
        });
        $(contex).popover('toggle');
    }

    function kirim(contex) {
        var data = $(contex).closest('form').serialize();
        var url = $(contex).closest('form').prop('action');
        $.ajax({
            url : url,
            type : 'post',
            data : data,
            // beforeSend : function(){
            //     $(contex).closest('.pilihan').html('Loading...');
            // },
            success : function (res) {
                var obj = JSON.parse(res);
                if (obj.status == '1'){
                    var html = status(obj.status_pembayaran, obj.id,obj.pembayaran);
                    $(contex).closest('.pilihan').html(html);
                }
            }
        })
    }


    //
    //function bayar_sks(id, contex, e) {
    //    var $par = $(contex).closest('.pilihan')
    //    // e.preventDefault();
    //    var url = "<?//= site_url('admin/keuangan/status_perkuliahan/bayar_sks') ?>///"+id;
    //    $.ajax({
    //        url : url,
    //        success :  function (res) {
    //            console.log(res);
    //            var obj = JSON.parse(res);
    //            if (obj.status){
    //                if (obj.val == '1'){
    //                    $(contex).attr('checked', true);
    //                    $par.find("#done").show();
    //                    $par.find("#batal").hide();
    //                }else{
    //                    $(contex).attr('checked', false);
    //                    $par.find("#done").hide();
    //                    $par.find("#batal").show();
    //                }
    //                $par.find("#input").hide();
    //                swal('Success','Berhasil merubah status','success');
    //            }else{
    //                swal('Gagal mengirim data ke server','error');
    //            }
    //        }
    //    })
    //}
    //
    //function bayar_lab(id, contex, e) {
    //    // e.preventDefault();
    //    var $par = $(contex).closest('.pilihan')
    //    var url = "<?//= site_url('admin/keuangan/status_perkuliahan/bayar_lab') ?>///"+id;
    //    $.ajax({
    //        url : url,
    //        success :  function (res) {
    //            var obj = JSON.parse(res);
    //            if (obj.status){
    //                if (obj.val == '1'){
    //                    $(contex).attr('checked', true);
    //                    $par.find("#done").show();
    //                    $par.find("#batal").hide();
    //                }else{
    //                    $(contex).attr('checked', false);
    //                    $par.find("#done").hide();
    //                    $par.find("#batal").show();
    //                }
    //                $par.find("#input").hide();
    //                swal('Success','Berhasil merubah status','success');
    //            }else{
    //                swal('Gagal mengirim data ke server','error');
    //            }
    //        }
    //    })
    //}
    //
    //function input(contex, e) {
    //    var $par = $(contex).closest('.pilihan')
    //    $par.find("#input").show();
    //    $par.find("#done").hide();
    //    $par.find("#batal").hide();
    //}
    //
    //function batal(contex, e) {
    //    var $par = $(contex).closest('.pilihan')
    //    $par.find("#input").show();
    //    $par.find("#done").hide();
    //    $par.find("#batal").hide();
    //}
</script>