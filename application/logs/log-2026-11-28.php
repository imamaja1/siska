<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

ERROR - 2026-11-28 07:16:28 --> Severity: Warning --> Undefined property: stdClass::$logo C:\laragon\www\siska\application\views\admin\jurusan\V_Institusi.php 32
ERROR - 2026-11-28 09:01:06 --> Query error: You have an error in your SQL syntax; check the manual that corresponds to your MySQL server version for the right syntax to use near 'ASC, -4 ASC, 4) ASC, `kur`.`kode_kurikulum` ASC' at line 7 - Invalid query: SELECT `kur`.*, `mak`.*
FROM `kurikulum` as `kur`
JOIN `matakuliah` as `mak` ON `kur`.`id_matakuliah`=`mak`.`id_matakuliah`
WHERE `kode_nama_kurikulum` = '41'
AND `semester` >= 1
AND `semester` <= 8
ORDER BY `semester` ASC, substr(mak.kode_matakuliah ASC, -4 ASC, 4) ASC, `kur`.`kode_kurikulum` ASC
ERROR - 2026-11-28 09:08:47 --> Severity: error --> Exception: Class "HelperService" not found C:\laragon\www\siska\application\controllers\Zzcmp.php 41
