
<div class="box box-warning direct-chat direct-chat-warning">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-envelope"></i> UBGChat V.1</h3>

        <div class="box-tools pull-right">

            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">x</span></button>
        </div>
    </div>

    <div class="box-body" >
        <div class="direct-chat-messages">
        <?php
            foreach ($pesan as $row)
            {
            if ($row->pesan_prodi) {
                ?>
                <div class="direct-chat-msg right ">
                    <div class="direct-chat-info clearfix">
                        <span class="direct-chat-name pull-right"><?= e($prodi) ?></span>
                        <span class="direct-chat-timestamp pull-left">Tanggal:<?= tgl_indo($row->tgl_prodi); ?>&nbsp;Jam:<?= date('h:i:s A', strtotime($row->tgl_prodi)) ?></span>
                    </div>
                    <div class="direct-chat-text">
                        <?= e($row->pesan_prodi) ?>
                    </div>
                </div>
                <?php 
            }else{
                ?>
                    <div class="direct-chat-msg">
                        <div class="direct-chat-info clearfix">
                            <span class="direct-chat-name pull-left">
                                <?php 
                                if($row->kode_dosen){
                                    echo e($dosen);
                                }else{
                                    echo e($dekan);
                                }
                                ?>
                            </span>
                            <span class="direct-chat-timestamp pull-right">
                            <?php 
                                if($row->tgl_dosen){
                                    echo e($row->tgl_dosen);
                                }else{
                                    echo e($row->tgl_dekan);
                                }
                            ?>    
                            </span>
                        </div>
                        <div class="direct-chat-text">
                            <?php 
                                if($row->pesan_dosen){
                                    echo e($row->pesan_dosen);
                                }else{
                                    echo e($row->pesan_dekan);
                                }
                            ?>
                        </div>
                    </div>
                <?php
                }
            }
            ?>
            <div class="direct-chat-msg right mychat"></div>
        </div>
    </div>
     <!-- /.box-body -->
    <div class="box-footer">
        <form action="#" method="post">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
            <div class="input-group">
                <input type="text" name="message" placeholder="Tulisan Pesan ..." class="form-control tulis-pesan">
                <span class="input-group-btn">
                    <button type="button" class="btn btn-warning btn-flat btn-chat">Kirim</button>
                </span>
            </div>
        </form>
    </div>
    <!-- /.box-footer-->
</div>

<script>
(function() {
    var modalRoot = document.getElementById('modal-pesan') || document;
    var buttonSend = modalRoot.querySelector('.btn-chat');
    var inputPesan = modalRoot.querySelector('.tulis-pesan');
    var chatForm = modalRoot.querySelector('.box-footer form');
    var myChat = modalRoot.querySelector('.mychat');
    if (!buttonSend || !inputPesan || !myChat) return;

    var myDate = new Date();
    var daysList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    var monthsList = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var date = myDate.getDate();
    var month = monthsList[myDate.getMonth()];
    var year = myDate.getFullYear();
    var day = daysList[myDate.getDay()];
    var today = date + ' ' + month + ' ' + year + ', ' + day;
    var rawHours = myDate.getHours();
    var amOrPm = rawHours >= 12 ? 'PM' : 'AM';
    var hours = rawHours % 12 || 12;
    var minutes = ('0' + myDate.getMinutes()).slice(-2);
    var currentTime = hours + ':' + minutes + ' ' + amOrPm;

    function kirimPesan() {
        var formControl = inputPesan.value;
        if (!$.trim(formControl)) {
            return;
        }
        var newMessage = document.createElement('div');
        var sendingName = '<div class="direct-chat-info clearfix">' +
                    '<span class="direct-chat-name pull-right"><?= e($prodi) ?></span>' +
                    '<span class="direct-chat-timestamp pull-left">' + today + ' ' + currentTime + '</span>' +
                    '</div>';
        newMessage.className = 'direct-chat-text';
        newMessage.innerText = formControl;
        var url = "<?= site_url('dosen/penilaian/pesan_all') ?>/" + super_kelas_id + "/koprodi/<?= e($param) ?>/<?= e(!empty($target) ? $target : 'dosen') ?>";
        $.ajax({
            url: url,
            type: "POST",
            data: {
                pesan: formControl,
                tgl: year + '-' + (myDate.getMonth() + 1) + '-' + myDate.getDate() + ' ' + myDate.getHours() + ':' + myDate.getMinutes() + ':' + myDate.getSeconds()
            },
            success: function (res) {
                if (res === 'success') {
                    myChat.insertAdjacentHTML('beforeend', sendingName);
                    myChat.append(newMessage);
                    inputPesan.value = '';
                }
            }
        });
    }

    buttonSend.addEventListener("click", kirimPesan);
    if (chatForm) {
        chatForm.addEventListener("submit", function (e) {
            e.preventDefault();
            kirimPesan();
        });
    }
})();
</script>
