<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH',__DIR__);define('ENVIRONMENT','production');require __DIR__.'/../../application/config/database.php';$c=$db['default'];$d=new mysqli($c['hostname'],$c['username'],$c['password'],$c['database']);
$r=$d->query("SELECT qrcode_value FROM stockopname_catalog_qrcode WHERE expired_date='2031-03-01' LIMIT 1")->fetch_assoc();echo json_encode($r);
