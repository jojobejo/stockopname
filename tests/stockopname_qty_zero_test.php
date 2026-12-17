<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__.'/../system/');
define('APPPATH', __DIR__.'/../application/');
define('ENVIRONMENT','testing');
function log_message($level,$message) {}
function is_php($version) { return version_compare(PHP_VERSION,$version,'>='); }
class CI_Model { public $db; }
require APPPATH.'libraries/Stockopname_qty_zero_csv.php';
require APPPATH.'libraries/Stockopname_qty_zero_excel.php';
require APPPATH.'models/admin/M_Stockopname_qty_zero.php';
require APPPATH.'models/admin/M_Stockopname.php';
require APPPATH.'config/database.php';
require BASEPATH.'database/DB.php';
function checkZero($ok,$message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: '.$message.PHP_EOL; }
function parseZero($csv) { $f=fopen('php://temp','w+'); fwrite($f,$csv); rewind($f); try {return (new Stockopname_qty_zero_csv())->parse($f);} finally {fclose($f);} }
$header="kode_barang,nama_barang,expired_date,qty_lot,p,l,t\n";
$rows=parseZero($header."000-TEST,Barang Uji,2028-02-29,0,2,3,4\n");
checkZero($rows[0]['kode_barang']==='000-TEST','Kode dengan nol awal dipertahankan');
checkZero(parseZero("\xEF\xBB\xBF".str_replace(',',';',$header."A;B;28/02/2027;0;0;0;0\n"))[0]['expired_date']==='2027-02-28','CSV BOM, delimiter Excel, tanggal lokal diterima');
foreach (["A,B,2027-02-29,0,1,1,1", "A,B,2027-02-28,1,1,1,1", "A,B,2027-02-28,0,-1,1,1", "A,B,2027-02-28,0,1.5,1,1", "A,B,2027-02-28,0,2147483647,2,1", "A,,2027-02-28,0,1,1,1", "A,B,2027-02-28,0,1,1,1\nA,B,2027-02-28,0,1,1,1"] as $invalid) {
    $denied=false; try { parseZero($header.$invalid."\n"); } catch (InvalidArgumentException $e) { $denied=true; }
    checkZero($denied,'CSV tidak valid ditolak sebelum penulisan');
}
$boundary=parseZero($header.str_repeat('K',50).",Barang Batas,2028-01-01,0,1,1,1\n");
checkZero(strlen($boundary[0]['kode_barang'])===50,'Kode 50 karakter diterima sesuai tabel hasil opname');
$denied=false;
try { parseZero($header.str_repeat('K',51).",Barang Panjang,2028-01-01,0,1,1,1\n"); }
catch (InvalidArgumentException $e) { $denied=true; }
checkZero($denied,'Kode lebih dari 50 karakter ditolak agar tidak terpotong saat input opname');
$file=(new Stockopname_qty_zero_excel())->create((new Stockopname_qty_zero_csv())->headers, $rows);
try {
    $zip=new ZipArchive(); checkZero($zip->open($file)===true,'Export menghasilkan arsip XLSX');
    for ($i=0;$i<$zip->numFiles;$i++) checkZero(simplexml_load_string($zip->getFromIndex($i))!==false,'XML XLSX valid: '.$zip->getNameIndex($i));
    $xml=$zip->getFromName('xl/worksheets/sheet1.xml');
    checkZero(strpos($xml,'000-TEST')!==false && strpos($xml,'<f>')===false,'Excel menjaga kode sebagai teks tanpa formula');
    $zip->close();
} finally { unlink($file); }
$config=$db['default']; $config['db_debug']=false;
$conn=DB($config,true);
if (in_array('--migrate',$argv,true)) {
    checkZero($conn->query(file_get_contents(__DIR__.'/../database/sql/20261215_master_opname_qty_zero.sql'))!==false,'Migrasi tabel terpisah berhasil');
}
$model=new M_Stockopname_qty_zero(); $model->db=$conn;
checkZero($model->ready(),'Tabel master qty 0 tersedia');
$conn->trans_begin();
try {
    $code='__Q0_TEST_'.bin2hex(random_bytes(5)); $rows[0]['kode_barang']=$code; $rows[0]['nama_barang']='Barang '.$code;
    checkZero($model->import_rows($rows,'automated-test'),'Impor transaksi berhasil');
    $item=$model->item($code,'2028-02-29');
    checkZero($item && $item['id']===0 && $item['dimensi']===24,'Dimensi benar dan ID tidak merujuk master lama');
    $rows[0]['p']=3;
    checkZero($model->import_rows($rows,'automated-test') && $model->item($code,'2028-02-29')['dimensi']===36,'Impor ulang memperbarui pasangan kode dan tanggal');
    checkZero(count($model->rows($code))===1,'Impor ulang tidak menduplikasi data');
    $stock=new M_Stockopname(); $stock->db=$conn;
    $options=$stock->manual_barang_options($code,1,20,true);
    checkZero(count($options['results'])===1 && strpos($options['results'][0]['id'],'MN|')===0,'Dropdown manual memuat master tambahan dengan identitas sumber');
    checkZero(!$stock->manual_barang_options($code,1,20,false)['results'],'Lookup katalog lama tetap tersedia untuk kompatibilitas');
    $selection = $options['results'][0]['id'];
    $requestZero = $stock->manual_combined_request_item($selection);
    checkZero($requestZero && $requestZero['source_priority']==1 && $requestZero['dimensi']===36, 'Request menerima nama yang hanya tersedia pada master qty 0');
    checkZero($options['results'][0]['text']===$options['results'][0]['nama_barang'] && $options['results'][0]['dimensi']===36, 'Sajian hanya nama barang dan dimensi request sesuai sumber');
    $name = $rows[0]['nama_barang'];
    // Same name, multiple source codes, duplicate expiry across masters and lots.
    foreach ([['-OLD','2028-02-29','LOT-A',48],['-OLD','2028-02-29','LOT-B',48],['-OTHER','2028-04-01','LOT-C',60]] as $fixture) {
        checkZero($conn->insert('stockopname_master_item', ['kode_barang'=>$code.$fixture[0],'nama_barang'=>'  '.strtoupper($name).'*  ','expired_date'=>$fixture[1],'dimensi'=>$fixture[3],'no_lot'=>$fixture[2]]) !== false, 'Fixture master opname berhasil');
    }
    $new = $rows[0]; $new['expired_date']='2028-03-01';
    checkZero($model->import_rows([$new],'automated-test'), 'Expired tambahan diimpor');
    $options=$stock->manual_barang_options($code,1,1,true);
    checkZero(count($options['results'])===1 && !$options['pagination']['more'], 'Nama sama lintas kode, sumber dan lot hanya satu sebelum pagination');
    $requestPrimary = $stock->manual_combined_request_item($selection);
    checkZero($requestPrimary && $requestPrimary['source_priority']==0 && $requestPrimary['dimensi']===48 && $options['results'][0]['dimensi']===48, 'Request dan dropdown memilih dimensi master opname yang sama');
    checkZero(!$stock->manual_combined_request_item('MN|invalid!'), 'Request menolak identitas nama tidak valid');
    checkZero(!$stock->manual_barang_options($code,2,1,true)['results'], 'Duplikat tidak bocor ke halaman kedua');
    $dates=$stock->manual_combined_expired_options($selection);
    checkZero(array_column($dates,'expired_date')===['2028-02-29','2028-03-01','2028-04-01'], 'Expired kedua master disatukan, unik dan berurutan');
    $primary=$stock->manual_combined_item($selection,'2028-02-29');
    checkZero($primary && $primary['source_priority']==0 && $primary['dimensi']===48 && $dates[0]['dimensi']===48, 'Tanggal tumpang tindih memakai master opname secara konsisten');
    $zero=$stock->manual_combined_item($selection,'2028-03-01');
    checkZero($zero && $zero['id']==0 && $zero['source_priority']==1 && $zero['dimensi']===36 && $dates[1]['dimensi']===36, 'Tanggal khusus qty 0 memakai kode/dimensi sumber tambahan');
    checkZero(!$stock->manual_combined_item($selection,'2029-01-01') && !$stock->manual_combined_expired_options('MN|invalid!'), 'Identitas atau tanggal yang tidak terdaftar ditolak');
} finally { $conn->trans_rollback(); }
checkZero(!$model->rows($code),'Data pengujian dibatalkan seluruhnya');
$conn->close();
