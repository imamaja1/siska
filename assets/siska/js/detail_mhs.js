function DetailMhs(data) {
    document.getElementById("nim_detail").textContent = data.nim || "";
    document.getElementById("npm_detail").textContent = data.npm || "";
    document.getElementById("pendaftaran_detail").textContent = data.no_pendaftaran || "";
    document.getElementById("pendaftaran_ulang_detail").textContent = data.no_pendaftaran_ulang || "";
    document.getElementById("nama_detail").textContent = data.nama_mhs || "";
    document.getElementById("tempat_t_lahir").textContent = data.tempat_t_lahir || "";
    document.getElementById("alamat").textContent = data.alamat || "";
    document.getElementById('propinsi').textContent = data.propinsi || "";
    document.getElementById('telepon').textContent = data.telepon || "";
    var jenis = data.jenis_kelamin;
    if (jenis === "L") {
        document.getElementById('jenis_kelamin').textContent = "LAKI-LAKI";
    } else {
        document.getElementById('jenis_kelamin').textContent = "PEREMPUAN";
    }
    document.getElementById('agama').textContent = data.agama || "";
    document.getElementById('golongan_darah').textContent = data.golongan_darah || "";

    var warga_negara = data.kewarganegaraan;
    if (warga_negara === "WNI") {
        document.getElementById('kewarganegaraan').textContent = "WNI (Wargan Negara Indonesia)";
    } else {
        document.getElementById('kewarganegaraan').textContent = "WNA (Wargan Negara Asing)";
    }
    document.getElementById('nama_instansi').textContent = data.nama_instansi || "";
    document.getElementById('email').textContent = data.email || "";

    document.getElementById('nama_ayah').textContent = data.nama_ayah || "";
    document.getElementById('agama_ayah').textContent = data.agama_ayah || "";
    document.getElementById('pekerjaan_ayah').textContent = data.pekerjaan_ayah || "";

    document.getElementById('nama_ibu').textContent = data.nama_ibu || "";
    document.getElementById('agama_ibu').textContent = data.agama_ibu || "";
    document.getElementById('pekerjaan_ibu').textContent = data.pekerjaan_ibu || "";
    document.getElementById('alamat_orangtua').textContent = data.alamat_orangtua || "";
    document.getElementById('kota_orangtua').textContent = data.kota_orangtua || "";
    document.getElementById('no_telepon_orangtua').textContent = data.no_telpon_orangtua || "";

    $("#modal_detail").modal('toggle');
}
