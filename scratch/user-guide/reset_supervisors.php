<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__); define('ENVIRONMENT','production'); require __DIR__.'/../../application/config/database.php';
$c=$db['default'];$d=new mysqli($c['hostname'],$c['username'],$c['password'],$c['database']);$d->set_charset('utf8mb4');
$names=['supervisor','supervisor1','supervisor2','supervisor3','supervisor4','supervisor5','supervisor6','supervisor7'];
$d->begin_transaction();
try {
 $rows=$d->query("SELECT id,username,password FROM tb_karyawan WHERE username IN ('".implode("','",$names)."') AND jobdesk IN ('SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME') FOR UPDATE")->fetch_all(MYSQLI_ASSOC);
 if(count($rows)!==8)throw new Exception('Delapan akun supervisor harus tersedia.');
 $backup='C:/Users/bram/.codex/private-backups/stockopname';if(!is_dir($backup))mkdir($backup,0700,true);
 file_put_contents($backup.'/supervisor-password-'.date('Ymd-His').'.json',json_encode($rows,JSON_PRETTY_PRINT));
 $s=$d->prepare('UPDATE tb_karyawan SET password=? WHERE id=?');
 foreach($rows as $r){$hash=password_hash('1234',PASSWORD_DEFAULT);$id=(int)$r['id'];$s->bind_param('si',$hash,$id);if(!$s->execute())throw new Exception($s->error);}
 $check=$d->query("SELECT username,password FROM tb_karyawan WHERE username IN ('".implode("','",$names)."')")->fetch_all(MYSQLI_ASSOC);
 foreach($check as $r){if(!password_verify('1234',$r['password']))throw new Exception('Verifikasi gagal');}
 $d->commit();echo 'Password 8 supervisor diperbarui dan diverifikasi. Backup privat tersedia di '.$backup.PHP_EOL;
}catch(Throwable $e){$d->rollback();throw $e;}
