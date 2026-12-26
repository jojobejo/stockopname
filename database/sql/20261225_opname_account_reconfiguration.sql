-- Referensi perubahan 25 Desember 2026.
-- Utamakan scripts/reconfigure_opname_accounts_20261225.php --apply:
-- CLI memeriksa bentrok username, role/tim/wilayah, membuat backup privat dan memverifikasi tiap kolom.
START TRANSACTION;
UPDATE tb_karyawan SET wilayah_id='1,2,3,4' WHERE username='supervisor1' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='5,6,7' WHERE username='supervisor2' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='8,9,10' WHERE username='supervisor3' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='11,12,13' WHERE username='supervisor4' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='' WHERE username IN ('supervisor5','supervisor6') AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET username='nila14' WHERE username='nia' AND wilayah=14 AND tim=1 AND jobdesk='STOCKOPNAME';
UPDATE tb_karyawan SET username='ahmad14' WHERE username='ahmad_w14' AND wilayah=14 AND tim=2 AND jobdesk='STOCKOPNAME';
UPDATE tb_karyawan SET username='anam15' WHERE username='anam_w15' AND wilayah=15 AND tim=1 AND jobdesk='STOCKOPNAME';
UPDATE tb_karyawan SET username='lia15' WHERE username='lia_w15' AND wilayah=15 AND tim=2 AND jobdesk='STOCKOPNAME';
COMMIT;
