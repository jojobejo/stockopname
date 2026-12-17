-- Match supervisor coverage to the 15 new locations; preserve other account fields.
-- Run with scripts/update_supervisor_wilayah.php --apply for validation and backup.
START TRANSACTION;
UPDATE tb_karyawan SET wilayah_id='1,2' WHERE username='supervisor1' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='3,4' WHERE username='supervisor2' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='5,6,7' WHERE username='supervisor3' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='8,9' WHERE username='supervisor4' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='10,11,12' WHERE username='supervisor5' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='13' WHERE username='supervisor6' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='14,15' WHERE username='supervisor7' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
UPDATE tb_karyawan SET wilayah_id='1,2,3,4,5,6,7,8,9,10,11,12,13,14,15' WHERE username='supervisor' AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME');
COMMIT;
