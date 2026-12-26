<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__); define('ENVIRONMENT','production'); require __DIR__.'/../../application/config/database.php';
$c=$db['default']; $d=new mysqli($c['hostname'],$c['username'],$c['password'],$c['database']); $d->set_charset('utf8mb4');
$rows=$d->query("SELECT username,nm_karyawan,jobdesk,tim,wilayah,wilayah_id,status,password FROM tb_karyawan WHERE jobdesk IN ('STOCKOPNAME','SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME') ORDER BY wilayah,username")->fetch_all(MYSQLI_ASSOC);
foreach($rows as &$r){$p=$r['password'];$info=password_get_info($p);$r['password']=!empty($info['algo'])?(password_verify('1234',$p)?'1234':'Tidak tersedia; hubungi admin'):$p;}
$private='C:/Users/bram/.codex/private-backups/stockopname';if(!is_dir($private))mkdir($private,0700,true);
file_put_contents($private.'/guide-account-snapshot.json',json_encode($rows,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo count($rows).' akun dibaca; tidak ada perubahan database.'.PHP_EOL;
