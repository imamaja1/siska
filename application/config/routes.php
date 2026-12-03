<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/*
  | -------------------------------------------------------------------------
  | URI ROUTING
  | -------------------------------------------------------------------------
  | This file lets you re-map URI requests to specific controller functions.
  |
  | Typically there is a one-to-one relationship between a URL string
  | and its corresponding controller class/method. The segments in a
  | URL normally follow this pattern:
  |
  |	example.com/class/method/id/
  |
  | In some instances, however, you may want to remap this relationship
  | so that a different class/function is called than the one
  | corresponding to the URL.
  |
  | Please see the user guide for complete details:
  |
  |	https://codeigniter.com/user_guide/general/routing.html
  |
  | -------------------------------------------------------------------------
  | RESERVED ROUTES
  | -------------------------------------------------------------------------
  |
  | There are three reserved routes:
  |
  |	$route['default_controller'] = 'welcome';
  |
  | This route indicates which controller class should be loaded if the
  | URI contains no data. In the above example, the "welcome" class
  | would be loaded.
  |
  |	$route['404_override'] = 'errors/page_missing';
  |
  | This route will tell the Router which controller/method to use if those
  | provided in the URL cannot be matched to a valid route.
  |
  |	$route['translate_uri_dashes'] = FALSE;
  |
  | This is not exactly a route, but allows you to automatically route
  | controller and method names that contain dashes. '-' isn't a valid
  | class or method name character, so it requires translation.
  | When you set this option to TRUE, it will replace ALL dashes in the
  | controller and method URI segments.
  |
  | Examples:	my-controller/index	-> my_controller/index
  |		my-controller/my-method	-> my_controller/my_method
 */
$route['default_controller'] = 'Login';
$route['404_override'] = 'Maintance/notfound';
$route['translate_uri_dashes'] = FALSE;
$route['error'] = 'Error_page/index';
$route['maintenance'] = 'Maintance/index';
$route['maintenance/(:any)'] = 'Maintance/$1';

$route['admin'] = "login/admin";
$route['dosen'] = "login";
$route['mahasiswa'] = "login";

// User Management
$route['user'] = "user/index";
$route['user/tambah'] = "user/tambah";
$route['user/simpan'] = "user/simpan";
$route['user/edit/(:num)'] = "user/edit/$1";
$route['user/ubah_data'] = "user/ubah_data";
$route['user/ubah_password'] = "user/ubah_password";
$route['user/hapus/(:num)'] = "user/hapus/$1";

// API Tokens Management
$route['admin/pengaturan/api_tokens'] = 'admin/pengaturan/Api_tokens/index';
$route['admin/pengaturan/api_tokens/tambah'] = 'admin/pengaturan/Api_tokens/tambah';
$route['admin/pengaturan/api_tokens/simpan'] = 'admin/pengaturan/Api_tokens/simpan';
$route['admin/pengaturan/api_tokens/edit/(:num)'] = 'admin/pengaturan/Api_tokens/edit/$1';
$route['admin/pengaturan/api_tokens/update'] = 'admin/pengaturan/Api_tokens/update';
$route['admin/pengaturan/api_tokens/hapus/(:num)'] = 'admin/pengaturan/Api_tokens/hapus/$1';
$route['admin/pengaturan/api_tokens/toggle/(:num)'] = 'admin/pengaturan/Api_tokens/toggle_status/$1';
$route['admin/pengaturan/api_tokens/generate_token'] = 'admin/pengaturan/Api_tokens/generate_token';
$route['admin/pengaturan/api_tokens/sinkronisasi/(:num)'] = 'admin/pengaturan/Api_tokens/sinkronisasi/$1';
$route['admin/pengaturan/api_tokens/sync_process/(:num)'] = 'admin/pengaturan/Api_tokens/sync_process/$1';
$route['admin/pengaturan/api_tokens/sync_start/(:num)'] = 'admin/pengaturan/Api_tokens/sync_start/$1';
$route['admin/pengaturan/api_tokens/sync_page/(:num)/(:num)'] = 'admin/pengaturan/Api_tokens/sync_page/$1/$2';
$route['admin/pengaturan/api_tokens/sync_finish/(:num)'] = 'admin/pengaturan/Api_tokens/sync_finish/$1';
$route['admin/pengaturan/api_tokens/cek_data/(:num)'] = 'admin/pengaturan/Api_tokens/cek_data/$1';
$route['admin/pengaturan/api_tokens/update_satu/(:num)/(:any)'] = 'admin/pengaturan/Api_tokens/update_satu/$1/$2';
$route['admin/pengaturan/api_tokens/tambah_prodi/(:num)/(:any)'] = 'admin/pengaturan/Api_tokens/tambah_prodi/$1/$2';
$route['admin/pengaturan/api_tokens/get_log_detail/(:num)'] = 'admin/pengaturan/Api_tokens/get_log_detail/$1';
$route['admin/pengaturan/api_tokens/get_logs'] = 'admin/pengaturan/Api_tokens/get_logs';
$route['admin/pengaturan/api_tokens/get_logs/(:num)'] = 'admin/pengaturan/Api_tokens/get_logs/$1';

// Feeder PDDIKTI
$route['admin/pengaturan/feeder'] = 'admin/pengaturan/Feeder/index';
$route['admin/pengaturan/feeder/simpan'] = 'admin/pengaturan/Feeder/simpan';
$route['admin/pengaturan/feeder/test_koneksi'] = 'admin/pengaturan/Feeder/test_koneksi';

$route['admin/pengaturan/distribusi_perwalian'] = 'admin/pengaturan/Distribusi_perwalian/index';
$route['admin/pengaturan/distribusi_perwalian/proses'] = 'admin/pengaturan/Distribusi_perwalian/proses';
$route['admin/pengaturan/distribusi_perwalian/preview'] = 'admin/pengaturan/Distribusi_perwalian/preview';
$route['admin/pengaturan/distribusi_perwalian/preview_hapus'] = 'admin/pengaturan/Distribusi_perwalian/preview_hapus';
$route['admin/pengaturan/distribusi_perwalian/view_data'] = 'admin/pengaturan/Distribusi_perwalian/view_data';
$route['admin/pengaturan/distribusi_perwalian/hapus'] = 'admin/pengaturan/Distribusi_perwalian/hapus';
$route['admin/pengaturan/distribusi_perwalian/manual_data'] = 'admin/pengaturan/Distribusi_perwalian/manual_data';
$route['admin/pengaturan/distribusi_perwalian/manual_proses'] = 'admin/pengaturan/Distribusi_perwalian/manual_proses';
$route['admin/pengaturan/distribusi_perwalian/duplikat_data'] = 'admin/pengaturan/Distribusi_perwalian/duplikat_data';
$route['admin/pengaturan/distribusi_perwalian/duplikat_resolusi'] = 'admin/pengaturan/Distribusi_perwalian/duplikat_resolusi';
$route['admin/pengaturan/distribusi_perwalian/duplikat_konsultasi_data'] = 'admin/pengaturan/Distribusi_perwalian/duplikat_konsultasi_data';
$route['admin/pengaturan/distribusi_perwalian/duplikat_konsultasi_detail'] = 'admin/pengaturan/Distribusi_perwalian/duplikat_konsultasi_detail';
$route['admin/pengaturan/distribusi_perwalian/duplikat_konsultasi_resolusi'] = 'admin/pengaturan/Distribusi_perwalian/duplikat_konsultasi_resolusi';
$route['admin/pengaturan/distribusi_perwalian/duplikat_konsultasi_resolusi_semua'] = 'admin/pengaturan/Distribusi_perwalian/duplikat_konsultasi_resolusi_semua';
$route['admin/pengaturan/distribusi_perwalian/sync_data'] = 'admin/pengaturan/Distribusi_perwalian/sync_data';
$route['admin/pengaturan/distribusi_perwalian/sync_proses'] = 'admin/pengaturan/Distribusi_perwalian/sync_proses';
$route['admin/pengaturan/distribusi_perwalian/buat_konsultasi_proses'] = 'admin/pengaturan/Distribusi_perwalian/buat_konsultasi_proses';
$route['admin/pengaturan/distribusi_perwalian/(:any)'] = 'admin/pengaturan/Distribusi_perwalian/$1';
$route['admin/pengaturan/backup_database'] = 'admin/pengaturan/Backup_database/index';
$route['admin/pengaturan/backup_database/export'] = 'admin/pengaturan/Backup_database/export';
$route['admin/pengaturan/backup_database/import'] = 'admin/pengaturan/Backup_database/import';

// Pembuatan NIM Baru & Transfer
$route['admin/pengaturan/pembuatan_nim_baru'] = 'admin/pengaturan/Pengaturan/pembuatan_nim_baru';
$route['admin/pengaturan/pembuatan_nim_baru/generate_nim'] = 'admin/pengaturan/Pengaturan/generate_nim_ajax';
$route['admin/pengaturan/pembuatan_nim_baru/simpan'] = 'admin/pengaturan/Pengaturan/simpan_nim_baru';

$route['admin/pengaturan/pembuatan_nim_transfer'] = 'admin/pengaturan/Pengaturan/pembuatan_nim_transfer';
$route['admin/pengaturan/pembuatan_nim_transfer/generate_nim'] = 'admin/pengaturan/Pengaturan/generate_nim_ajax';
$route['admin/pengaturan/pembuatan_nim_transfer/cari_transfer'] = 'admin/pengaturan/Pengaturan/cari_mahasiswa_transfer_ajax';
$route['admin/pengaturan/pembuatan_nim_transfer/simpan'] = 'admin/pengaturan/Pengaturan/simpan_nim_baru';

$route['admin/pengaturan/riwayat_pembuatan_nim'] = 'admin/pengaturan/Pengaturan/riwayat_pembuatan_nim';

// Audit Nilai
$route['admin/audit'] = 'admin/Audit/index';
$route['admin/audit/nilai_dosen_khs'] = 'admin/Audit/nilai_dosen_khs';
$route['admin/audit/nilai_dosen_khs/hasil'] = 'admin/Audit/hasil';
$route['admin/audit/kelas'] = 'admin/Audit_kelas/index';
$route['admin/audit/kelas/hasil'] = 'admin/Audit_kelas/hasil';
$route['admin/audit/kelas/get_matakuliah/(:any)/(:any)'] = 'admin/Audit_kelas/get_matakuliah/$1/$2';
$route['admin/audit/kelas/get_kelas/(:any)/(:any)/(:any)'] = 'admin/Audit_kelas/get_kelas/$1/$2/$3';
$route['admin/audit/kelas/kandidat_null_feeder'] = 'admin/Audit_kelas/kandidat_null_feeder';
$route['admin/audit/kelas/cek_null_siska'] = 'admin/Audit_kelas/cek_null_siska';
$route['admin/audit/kpat'] = 'admin/Audit_kpat/index';
$route['admin/audit/kpat/hasil'] = 'admin/Audit_kpat/hasil';
$route['admin/audit/kpat/get_matakuliah'] = 'admin/Audit_kpat/get_matakuliah';
$route['admin/audit/kpat/get_matakuliah/(:any)/(:any)'] = 'admin/Audit_kpat/get_matakuliah/$1/$2';
$route['admin/audit/kpat/get_kelas'] = 'admin/Audit_kpat/get_kelas';
$route['admin/audit/kpat/get_kelas/(:any)/(:any)/(:any)'] = 'admin/Audit_kpat/get_kelas/$1/$2/$3';
$route['admin/audit/kpat/kandidat_null_feeder'] = 'admin/Audit_kpat/kandidat_null_feeder';
$route['admin/audit/kpat/cek_null_siska'] = 'admin/Audit_kpat/cek_null_siska';
$route['admin/audit/petikan'] = 'admin/Audit_petikan/index';
$route['admin/audit/petikan/hasil'] = 'admin/Audit_petikan/hasil';
$route['admin/audit/petikan/cek_null_siska'] = 'admin/Audit_petikan/cek_null_siska';
$route['admin/audit/pure_feeder'] = 'admin/Pure_feeder/index';
$route['admin/audit/pure_feeder/hasil'] = 'admin/Pure_feeder/hasil';
$route['admin/audit/mahasiswa'] = 'admin/Audit_mahasiswa/index';
$route['admin/audit/mahasiswa/hasil'] = 'admin/Audit_mahasiswa/hasil';
$route['admin/audit/mahasiswa/detail_nim'] = 'admin/Audit_mahasiswa/detail_nim';
$route['admin/audit/mahasiswa/sinkron_feeder_ke_siska'] = 'admin/Audit_mahasiswa/sinkron_feeder_ke_siska';
$route['admin/audit/log'] = 'admin/Audit_log/index';
$route['admin/audit/log/(:num)'] = 'admin/Audit_log/index/$1';
$route['admin/audit/log/detail/(:num)'] = 'admin/Audit_log/detail/$1';
