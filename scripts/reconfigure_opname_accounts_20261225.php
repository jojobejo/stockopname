<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$c=$db['default']; $d=new mysqli($c['hostname'],$c['username'],$c['password'],$c['database']);$d->set_charset('utf8mb4');
$coverage=['supervisor1'=>'1,2,3,4','supervisor2'=>'5,6,7','supervisor3'=>'8,9,10','supervisor4'=>'11,12,13','supervisor5'=>'','supervisor6'=>''];
$renames=['nia'=>['nila14',14,1],'ahmad_w14'=>['ahmad14',14,2],'anam_w15'=>['anam15',15,1],'lia_w15'=>['lia15',15,2]];
$quote=function($s)use($d){return "'".$d->real_escape_string($s)."'";};
if(($d->query("SHOW TABLE STATUS WHERE Name='tb_karyawan'")->fetch_assoc()['Engine']??'')!=='InnoDB')throw new RuntimeException('Transaksi memerlukan InnoDB.');
$d->begin_transaction();
try{
 $before=[];$changes=[];
 foreach($coverage as $user=>$scope){
  $rows=$d->query('SELECT * FROM tb_karyawan WHERE username='.$quote($user).' FOR UPDATE')->fetch_all(MYSQLI_ASSOC);
  if(count($rows)!==1||!in_array($rows[0]['jobdesk'],['SUPERVISIOR_OPNAME','SUPERVISOR_OPNAME'],true))throw new RuntimeException('Profil supervisor tidak valid: '.$user);
  $r=$rows[0];$before[]=$r;$changes[]=['id'=>$r['id'],'field'=>'wilayah_id','value'=>$scope];
  echo $user.': wilayah '.$r['wilayah_id'].' -> '.$scope.PHP_EOL;
 }
 foreach($renames as $old=>[$new,$region,$team]){
  $rows=$d->query('SELECT * FROM tb_karyawan WHERE username IN ('.$quote($old).','.$quote($new).') FOR UPDATE')->fetch_all(MYSQLI_ASSOC);
  if(count($rows)!==1)throw new RuntimeException('Akun asal/tujuan bentrok atau tidak ditemukan: '.$old);
  $r=$rows[0];if($r['jobdesk']!=='STOCKOPNAME'||(int)$r['wilayah']!==$region||(int)$r['tim']!==$team)throw new RuntimeException('Wilayah/tim tidak sesuai: '.$old);
  if($d->query("SHOW TABLES LIKE 'tb_users'")->num_rows&&$d->query('SELECT 1 FROM tb_users WHERE LOWER(username)=LOWER('.$quote($new).')')->num_rows)throw new RuntimeException('Username bentrok dengan tb_users: '.$new);
  $before[]=$r;$changes[]=['id'=>$r['id'],'field'=>'username','value'=>$new];echo $r['username'].' -> '.$new.'; wilayah '.$region.', tim '.$team.PHP_EOL;
 }
 if(!in_array('--apply',$argv,true)){$d->rollback();echo "Pratinjau; gunakan --apply untuk menerapkan.\n";exit;}
 $dir='C:/Users/bram/.codex/private-backups/stockopname';if(!is_dir($dir))mkdir($dir,0700,true);
 $path=$dir.'/account-reconfiguration-'.date('Ymd-His').'.json';
 if(file_put_contents($path,json_encode($before,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX)===false)throw new RuntimeException('Backup gagal.');
 foreach($changes as $change){$d->query('UPDATE tb_karyawan SET '.$change['field'].'='.$quote($change['value']).' WHERE id='.(int)$change['id']);}
 foreach($before as $r){
  $saved=$d->query('SELECT * FROM tb_karyawan WHERE id='.(int)$r['id'])->fetch_assoc();
  $change=current(array_filter($changes,function($x)use($r){return $x['id']===$r['id'];}));
  foreach($r as $field=>$value){if($field==='updated_at')continue;$expected=$field===$change['field']?$change['value']:$value;if($saved[$field]!==$expected)throw new RuntimeException('Verifikasi gagal: '.$r['username'].'.'.$field);}
 }
 $d->commit();echo 'Berhasil. 6 cakupan supervisor dan 4 username diverifikasi; ID, password, nama, tim dan data lainnya tetap. Backup privat: '.$path.PHP_EOL;
}catch(Throwable $e){$d->rollback();throw $e;}
