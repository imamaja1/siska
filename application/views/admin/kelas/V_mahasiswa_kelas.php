<style>
    .idup{
        background-color: #00a7d0;
        color: white;
        font-size: 25pt;
        justify-content: center;
        align-items: center;
        font-weight: bold;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        text-align: center;
    }
    .nama-kelas{
        font-size: 25pt;
        justify-content: center;
        /*background-color: white;*/
        /*color: black;*/
        align-items: center;
        font-weight: bold;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        text-align: center;
    }
</style>
<?php foreach ($nama_kelas as $row) : ?>
<button class="nama-kelas <?= $kelas_id == $row->kelas_id ? 'idup' : '' ?>" onclick="pilih(this, '<?= e($row->kelas_id) ?>')"><?= e($row->nama_kelas) ?></button>
<?php endforeach; ?>
<div class="modal-content" style="border-radius: 20px">
    <div id="dosen-pengampu"
         style="background-color: white; padding: 20px; padding-bottom:0px;border-top-left-radius: 20px;border-top-right-radius: 20px; ">
        <div class="row">
            <div class="col-md-6 col-xs-12">
                <form id="form-tambah-pengampu" action="" method="post">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                    <div class="form-group">
                        <select name="kode_dosen[]" required multiple data-placeholder="Dosen Pengampu"
                                class="form-control select2" style="width: 100%">
                          <?php foreach ($dosen as $row) : ?>
                              <option value="<?= e($row->kode_dosen) ?>"><?= e($row->nama_dosen) ?></option>
                          <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-sm btn-info"><i class="fa fa-check-square-o"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
            <div class="col-md-6 col-xs-12" id="landing-pengampu">
            </div>
        </div>
        <hr style="margin-bottom: 0px">
    </div>
    <div class="modal-body" style="padding: 20px; border-radius: 10px">
      <?php if (count($data) > 0) : ?>
          <div class="box no-border">
              <div class="box-header">
                  <form id="form-tambah-mahasiswa" action="<?= site_url('admin/kuisioner/kelas/tambah_mahasiswa') ?>"
                        method="post">
                      <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                      <div class="col-sm-4" style="padding-left: 0%">
                          <div>
                              <input autocomplete="off" required type="text" name="nim" id="search-box"
                                     placeholder="Masukkan NIM atau Nama"
                                     class="form-control">
                              <input type="hidden" name="kode_krs_detail" id="kode-krs-detail">
                          </div>
                          <div id="suggesstion-box"></div>
                      </div>
                      <div class="col-sm-2">
                          <button type="submit" name="submit" class="btn btn-info flat"><i class="fa fa-plus"></i>
                              Tambah
                          </button>
                      </div>
                  </form>
                  <div class="pull-right">
                       <a href="#" class="btn btn-default flat" onclick="$('#dosen-pengampu').fadeToggle();"
                         title="Dosen Pengampu"><i class="fa fa-graduation-cap"></i></a>
                      <a href="<?= site_url('admin/kuisioner/kelas/cetak_kelas/' . $kelas_id) ?>" title="Cetak"
                         class="btn btn-danger flat"><i
                                  class="fa fa-print"></i></a>
                  </div>
              </div>
              <div class="box-body">
                  <div class="table-responsive">
                          <form id="form-pindah-kelas" method="post"
                            action="<?= site_url('admin/kuisioner/kelas/pindah_kelas') ?>">
                            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                          <table class="table table-striped table-bordered">
                              <thead>
                              <tr>
                                  <th id="th" width="3%">NO.</th>
                                  <th id="th">NIM</th>
                                  <th id="th" width="5%">HAPUS</th>
                                  <th id="th"><input type="checkbox" id="check-all-kelas"></th>
                                  <th id="th">NAMA MAHASISWA</th>
                              </tr>
                              </thead>
                              <tbody>
                              <?php $i = 1;
                              foreach ($data as $row) : ?>
                                  <tr>
                                      <td align="center"><?= $i++ ?>.</td>
                                      <td align="center"><?= e($row->nim) ?></td>
                                      <td align="center">
                                          <a href="#"
                                             onclick="hapus(this, '<?= site_url('admin/kuisioner/kelas/hapus/' . $row->kelas_mahasiswa_id) ?>'); return false;"><i
                                                      class="fa fa-trash" style="color: red;"></i></a>
                                      </td>
                                      <td align="center">
                                          <input type="checkbox" class="check-kelas-mahasiswa" name="kelas_mahasiswa_id[]"
                                                 value="<?= e($row->kelas_mahasiswa_id) ?>">
                                      </td>
                                      <td><?= e($row->nama_mahasiswa) ?></td>
                                  </tr>
                              <?php endforeach; ?>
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
      <?php else: ?>
          <div class="box no-border">
              <div class="box-header">
                  <form id="form-tambah-mahasiswa" action="<?= site_url('admin/kuisioner/kelas/tambah_mahasiswa') ?>"
                        method="post">
                      <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                      <div class="col-sm-4" style="padding-left: 0%">
                          <div>
                              <input autocomplete="off" required type="text" name="nim" id="search-box"
                                     placeholder="Masukkan NIM atau Nama"
                                     class="form-control">
                              <input type="hidden" name="kode_krs_detail" id="kode-krs-detail">
                          </div>
                          <div id="suggesstion-box"></div>
                      </div>
                      <div class="col-sm-2">
                          <button type="submit" name="submit" class="btn btn-info flat"><i class="fa fa-plus"></i>
                              Tambah
                          </button>
                      </div>
                  </form>
              </div>
              <div class="box-body">
                  <div class="callout callout-info">
                      <h4><i class="fa fa-info"></i> Information!</h4>

                      <p>Data yang anda cari tidak ditemukan.</p>
                  </div>
              </div>
          </div>
      <?php endif; ?>
    </div>
</div>

<script>
  
  $('#matakuliah').val("<?= e($matakuliah->id_matakuliah) ?>");
    $('#nama-kelas-id').val(super_kelas_id);
    $('#kode_tahun_akademik').val(kode_tahun_akademik_mega);
  
    $('.select2').select2()

    $("#search-box").keyup(function () {
        var keyword = $(this).val();
        var id_matakuliah = "<?= e($matakuliah->id_matakuliah) ?>";
        $.ajax({
            url: '<?= site_url("admin/kuisioner/kelas/autocomplete") ?>',
            type: 'post',
            data: 'keyword=' + keyword + '&id_matakuliah=' + id_matakuliah + '&kode_tahun_akademik=' +kode_tahun_akademik_mega,
            beforeSend: function () {
                $("#search-box").css("background", "#FFF url(../../LoaderIcon.gif) no-repeat 165px");
            },
            success: function (data) {
                console.log('kamu berhasil');
                $("#suggesstion-box").show();
                $("#suggesstion-box").html(data);
                $("#search-box").css("background", "#FFF");
            },
            error: function () {
                console.log('kamu gagal');
            }
        });
    });

    function selectNim(val, kode_krs_detail) {
        $("#search-box").val(val);
        $("#kode-krs-detail").val(kode_krs_detail);
        $("#suggesstion-box").hide();
    }

    function hapus(el, url) {
        swal({
            title: '',
            text: "Anda yaikin menghapus data ini?",
            type: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            cancelButtonText: 'Tidak',
            confirmButtonText: 'Ya'
        }).then(function () {
            // window.location.href = url;
            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                data: {
                    kode_program_studi: typeof kode_program_studi !== 'undefined' ? kode_program_studi : '',
                    kode_tahun_akademik: typeof kode_tahun_akademik_mega !== 'undefined' ? kode_tahun_akademik_mega : ''
                },
                success: function (obj) {
                    if (!obj || !obj.status) {
                        swal("Error", (obj && obj.message) ? obj.message : 'Data gagal dihapus', 'error');
                        return;
                    }
                    var $tr = $(el).closest('tr');
                    var $tbody = $tr.closest('tbody');
                    $tr.remove();
                    $tbody.find('tr').each(function (idx) {
                        $(this).find('td:first').text((idx + 1) + '.');
                    });
                    if (obj.summary && typeof applyKelasSummary === 'function') {
                        applyKelasSummary(obj.summary);
                    } else if (typeof refreshKelasSummary === 'function') {
                        refreshKelasSummary();
                    }
                },
                error: function () {
                    swal("Error", 'Terjadi kesalahan saat menghapus data', 'error');
                }
            })
        });
    }

    $("#form-tambah-mahasiswa").submit(function (e) {
        e.preventDefault();
        var url = $(this).prop('action');
        var data = $(this).serialize();
        if (typeof kode_program_studi !== 'undefined') {
            data += '&kode_program_studi=' + encodeURIComponent(kode_program_studi);
        }
        if (typeof kode_tahun_akademik_mega !== 'undefined') {
            data += '&kode_tahun_akademik=' + encodeURIComponent(kode_tahun_akademik_mega);
        }
        $.ajax({
            url: url,
            type: 'post',
            dataType: 'json',
            data: data,
            success: function (obj) {
                if (!obj || !obj.status) {
                    swal("Info", (obj && obj.message) ? obj.message : 'Data gagal ditambahkan', 'info');
                } else if (obj.summary && typeof applyKelasSummary === 'function') {
                    applyKelasSummary(obj.summary);
                } else if (typeof refreshKelasSummary === 'function') {
                    refreshKelasSummary();
                }
                lihat(super_kelas_id);
            },
            error: function () {
                swal("Error", 'Terjadi kesalahan saat menambahkan data', 'error');
            }
        })
    })

    $("#check-all-kelas").on('change', function () {
        $('.check-kelas-mahasiswa').prop('checked', $(this).prop('checked'));
    });

    $("#form-pindah-kelas").submit(function (e) {
        e.preventDefault();
        if ($('.check-kelas-mahasiswa:checked').length === 0) {
            swal("Info", "Pilih minimal satu mahasiswa", "info");
            return;
        }
        var url = $(this).prop('action');
        var data = $(this).serialize();
        if (typeof kode_program_studi !== 'undefined') {
            data += '&kode_program_studi=' + encodeURIComponent(kode_program_studi);
        }
        if (typeof kode_tahun_akademik_mega !== 'undefined') {
            data += '&kode_tahun_akademik=' + encodeURIComponent(kode_tahun_akademik_mega);
        }
        $.ajax({
            url: url,
            type: 'post',
            dataType: 'json',
            data: data,
            success: function (res) {
                if (res && res.status) {
                    swal("Success", res.message || "Data berhasil diubah", "success");
                    if (res.summary && typeof applyKelasSummary === 'function') {
                        applyKelasSummary(res.summary);
                    } else if (typeof refreshKelasSummary === 'function') {
                        refreshKelasSummary();
                    }
                    lihat(super_kelas_id);
                } else {
                    swal("Info", (res && res.message) ? res.message : "Data gagal diubah", "info");
                }
            },
            error: function () {
                swal("Error", "Terjadi kesalahan saat memproses permintaan", "error");
            }
        })
    })

    function load_pegampu() {
        var url = "<?= site_url('admin/kuisioner/kelas/pengampu') ?>/" + super_kelas_id;
        $.ajax({
            url: url,
            success: function (res) {
                $("#landing-pengampu").html(res);
            }
        })
    }

    function hapus_pengampu(id) {
        var url = "<?= site_url('admin/kuisioner/kelas/hapus_pengampu') ?>/" + id;
        swal({
            title: '',
            text: "Anda yaikin menghapus data ini?",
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
                success: function () {
                    load_pegampu();
                }
            })
        });

    }

    function pilih(contex, kelas_id) {
        super_kelas_id = kelas_id;
        $(".nama-kelas").removeClass('idup');
        $(contex).addClass('idup');
        lihat(kelas_id);
        load_pegampu();
    }
</script>
<script>
    $(document).ready(function () {
        var prov = $('[data-toggle="popover"]').popover({
            placement: "bottom",
            trigger: "focus",
            title: "Dosen Pengajar"
        });

        load_pegampu();

        $("#form-tambah-pengampu").submit(function (e) {
            e.preventDefault();
            var url = "<?= site_url('admin/kuisioner/kelas/simpan_pengampu') ?>/" + super_kelas_id;
            var data = $(this).serialize();
            $.ajax({
                url: url,
                type: 'post',
                data: data,
                success: function () {
                    swal('Success!', 'Dosen Pengampu berhasil disimpan', 'success');
                    load_pegampu();
                }
            })
        })
    });
</script>
