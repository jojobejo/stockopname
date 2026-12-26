<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
class CI_Model {}
require APPPATH . 'libraries/Zahir_snapshot_validator.php';
function dimCheck($ok, $message) {
    if (!$ok) throw new RuntimeException($message);
    echo 'PASS: ' . $message . PHP_EOL;
}
$validator = new Zahir_snapshot_validator();
$meta = ['source_instance' => 'dimensions-test', 'scope' => 'all', 'source_file' => 'dimensions.csv'];
$header = "kode_barang,nama_barang,expired_date,qty_lot,p,l,t,dimensi\n";
$validCsv = $header . "A1,Barang A,2028-01-01,12,2,3,4,24\n";
$valid = $validator->decode($validCsv, 'csv', $meta);
dimCheck(!$valid['errors'] && $valid['rows'][0]['p'] === 2 && $valid['rows'][0]['dimensi'] === 24, 'Delapan kolom menyimpan P/L/T dan dimensi');
$seven = $validator->decode("kode_barang,nama_barang,expired_date,qty_lot,p,l,t\nA1,Barang A,2028-01-01,12,2,3,4\n", 'csv', $meta);
dimCheck(!$seven['errors'] && $seven['rows'][0]['dimensi'] === 24, 'CSV tujuh kolom menghitung dimensi otomatis');
$blank = $validator->decode($header . "A1,Barang A,2028-01-01,12,,,,\n", 'csv', $meta);
dimCheck(!$blank['errors'] && $blank['rows'][0]['p'] === null && $blank['rows'][0]['dimensi'] === null, 'Ukuran kosong tidak menjadi nol');
$zero = $validator->decode($header . "A1,Barang A,2028-01-01,12,0,0,0,0\n", 'csv', $meta);
dimCheck(!$zero['errors'] && $zero['rows'][0]['dimensi'] === 0, 'Nol eksplisit adalah perubahan ukuran yang sah');
foreach (['-1,3,4,0', '2.5,3,4,30', 'abc,3,4,0', '2,,4,', ',,,24', '2,3,4,25', '2147483648,1,1,', '2147483647,2,1,', '2,3,4,-1'] as $dimensions) {
    $invalid = $validator->decode($header . 'A1,Barang A,2028-01-01,12,' . $dimensions . "\n", 'csv', $meta);
    dimCheck(count($invalid['errors']) === 1 && $invalid['errors'][0]['row'] === 1, 'Ukuran tidak sah ditolak pada baris data: ' . $dimensions);
}
$conflict = $validator->decode($validCsv . "A1,Barang A,2029-01-01,1,2,3,5,30\n", 'csv', $meta);
dimCheck(count($conflict['errors']) === 1, 'Satu kode dengan dimensi berbeda antar expired ditolak');
$lastBlank = $validCsv . "A1,Barang A,2029-01-01,1,,,,\n";
dimCheck(!$validator->decode($lastBlank, 'csv', $meta)['errors'], 'Ukuran di satu expired dan kosong di expired lain diterima');
$csvIndex = array_search('--csv', $argv, true);
if ($csvIndex !== false) {
    $provided = $validator->decode(file_get_contents($argv[$csvIndex + 1]), 'csv', $meta);
    dimCheck(!$provided['errors'], 'CSV referensi yang diberikan valid dengan ukuran: ' . $provided['valid_count'] . ' baris');
}
if (!in_array('--database', $argv, true)) exit;

require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/admin/M_Zahir_snapshot.php';
require APPPATH . 'libraries/Zahir_lot_catalog.php';
class DimensionsConfig {
    public function item($key) { return ['zahir_import_source_instance' => 'dimensions-test', 'zahir_import_scope' => 'all', 'zahir_compare_local' => true, 'zahir_catalog_mode' => 'imported'][$key] ?? null; }
}
class DimensionsLoader { public function library($name) {} public function config($name) {} public function model($name, $alias) {} }
class DimensionsSnapshot extends M_Zahir_snapshot { public $db, $config, $load, $zahir_lot_catalog; }
$ci = new stdClass();
function &get_instance() { global $ci; return $ci; }
$config = $db['default']; $config['db_debug'] = false;
$source = DB($config, true);
$databaseName = 'stockopname_dimensions_test_' . bin2hex(random_bytes(4));
if (!preg_match('/^stockopname_dimensions_test_[a-f0-9]{8}$/D', $databaseName)) throw new RuntimeException('Nama database uji tidak aman.');
dimCheck($source->query('CREATE DATABASE `' . $databaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci') !== false, 'Database uji terisolasi dibuat');
try {
    $config['database'] = $databaseName; $test = DB($config, true);
    dimCheck($test->query('CREATE TABLE tb_master_barang_all LIKE `' . $source->database . '`.tb_master_barang_all') !== false, 'Struktur master disalin tanpa data bisnis');
    foreach (explode(';', file_get_contents(__DIR__ . '/../database/sql/stockopname_zahir_snapshot.sql')) as $sql) {
        if (trim($sql)) dimCheck($test->query($sql) !== false, 'Skema snapshot pada database uji');
    }
    $model = new DimensionsSnapshot(); $model->db = $test; $model->config = new DimensionsConfig(); $model->load = new DimensionsLoader();
    $ci->config = $model->config; $ci->load = $model->load; $ci->zahir_snapshot = $model;
    $catalog = new Zahir_lot_catalog(); $model->zahir_lot_catalog = $catalog;
    $import = function ($csv) use ($validator, $meta, $model) {
        $v = $validator->decode($csv, 'csv', $meta); $checksum = hash('sha256', $csv); $preview = $model->preview($v, $checksum);
        $model->commitSnapshot($v, $checksum, $preview['fingerprint'], 'dimensions-test');
        return [$v, $preview];
    };
    $first = $validator->decode($lastBlank, 'csv', $meta);
    $preview = $model->preview($first, hash('sha256', $lastBlank));
    dimCheck($test->count_all('tb_master_barang_all') === 0 && $preview['new'][0]['values']['dimensi'] === 24, 'Preview ukuran baru tanpa penulisan; baris kosong terakhir tidak menimpa ukuran');
    $import($lastBlank);
    $master = $test->get('tb_master_barang_all')->row_array(); $masterId = $master['id'];
    dimCheck((int)$master['p'] === 2 && (int)$master['l'] === 3 && (int)$master['t'] === 4 && (int)$master['dimensi'] === 24, 'Master baru menyimpan ukuran CSV, tidak tertimpa default nol');
    $snapshotRows = $test->order_by('source_row')->get('stockopname_zahir_qrlotexp')->result_array();
    dimCheck((int)$snapshotRows[0]['dimensi'] === 24 && $snapshotRows[1]['dimensi'] === null, 'Snapshot menyimpan ukuran sumber dan membedakan ukuran yang kosong');
    $runtime = $catalog->rows(true);
    dimCheck($runtime['status'] && count($runtime['data']) === 2 && (int)$runtime['data'][0]['dimensi'] === 24, 'Katalog runtime membaca ukuran hasil impor master lokal');
    $changedCsv = $header . "A1,Barang A,2028-01-01,12,5,6,7,210\n";
    $changedV = $validator->decode($changedCsv, 'csv', $meta); $checksum = hash('sha256', $changedCsv);
    $changedPreview = $model->preview($changedV, $checksum);
    dimCheck($changedPreview['updates'][0]['changes']['dimensi'] === ['before' => '24', 'after' => 210], 'Preview melaporkan before/after dimensi existing');
    $test->where('id', $masterId)->update('tb_master_barang_all', ['p' => 9]);
    $denied = false;
    try { $model->commitSnapshot($changedV, $checksum, $changedPreview['fingerprint'], 'test'); } catch (RuntimeException $e) { $denied = true; }
    dimCheck($denied, 'Edit ukuran setelah preview membatalkan commit');
    $test->where('id', $masterId)->update('tb_master_barang_all', ['p' => 2]);
    $test->query("CREATE TRIGGER dimension_import_fail BEFORE INSERT ON stockopname_zahir_qrlotexp FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'");
    $denied = false;
    try { $import($changedCsv); } catch (RuntimeException $e) { $denied = true; }
    $test->query('DROP TRIGGER dimension_import_fail');
    dimCheck($denied && (int)$test->get('tb_master_barang_all')->row_array()['dimensi'] === 24 && $test->count_all('stockopname_zahir_batch') === 1, 'Kegagalan snapshot me-rollback pembaruan ukuran dan batch');
    [$changeDocument] = $import($changedCsv);
    $master = $test->get('tb_master_barang_all')->row_array();
    dimCheck($master['id'] === $masterId && (int)$master['dimensi'] === 210 && (int)$master['p'] === 5, 'Ukuran existing diperbarui dengan ID master tetap');
    $batch = $model->active(); $changes = json_decode($batch['master_changes'], true);
    dimCheck(isset($changes[0]['changes']['p'], $changes[0]['changes']['l'], $changes[0]['changes']['t'], $changes[0]['changes']['dimensi']), 'Audit batch mencatat keempat perubahan ukuran');
    $test->where('id', $masterId)->update('tb_master_barang_all', ['p' => 9]);
    $denied = false;
    try { $model->restorePrevious($changeDocument['document']['snapshot_id'], 'test'); } catch (RuntimeException $e) { $denied = true; }
    dimCheck($denied && (int)$test->get('tb_master_barang_all')->row_array()['p'] === 9, 'Pemulihan ditahan jika ukuran diedit setelah impor');
    $test->where('id', $masterId)->update('tb_master_barang_all', ['p' => 5]);
    $model->restorePrevious($changeDocument['document']['snapshot_id'], 'test');
    dimCheck((int)$test->get('tb_master_barang_all')->row_array()['dimensi'] === 24, 'Pemulihan batch mengembalikan ukuran existing');
    $legacyCsv = "kode_barang,nama_barang,expired_date,qty_lot\nA1,Barang A,2028-01-01,15\n";
    $import($legacyCsv);
    dimCheck((int)$test->get('tb_master_barang_all')->row_array()['dimensi'] === 24, 'CSV empat kolom mempertahankan ukuran existing');
    $import($header . "A1,Barang A,2028-01-01,16,,,,\n");
    dimCheck((int)$test->get('tb_master_barang_all')->row_array()['dimensi'] === 24, 'CSV delapan kolom dengan ukuran kosong mempertahankan ukuran existing');
    $autoCsv = "kode_barang,nama_barang,expired_date,qty_lot,p,l,t\nA1,Barang A,2028-01-01,17,3,4,5\n";
    $import($autoCsv);
    dimCheck((int)$test->get('tb_master_barang_all')->row_array()['dimensi'] === 60, 'CSV tujuh kolom memperbarui master dengan produk P/L/T');
    $test->where('id', $masterId)->update('tb_master_barang_all', ['p' => 2, 'l' => 3, 't' => 4, 'dimensi' => 24]);
    $import($autoCsv);
    dimCheck((int)$test->get('tb_master_barang_all')->row_array()['dimensi'] === 24, 'Impor ulang identik aktif tetap no-op dan mempertahankan edit lokal');
    $import($header . "A1,Barang A,2028-01-01,18,0,0,0,0\n");
    dimCheck((int)$test->get('tb_master_barang_all')->row_array()['dimensi'] === 0, 'Nol eksplisit memperbarui ukuran existing');
    $import($header . "A1,Barang A,2028-01-01,19,1,2,3,6\nNEW1,Barang Baru,2028-01-01,1,,,,\n");
    dimCheck((int)$test->where('kd_barang', 'NEW1')->get('tb_master_barang_all')->row_array()['dimensi'] === 0, 'Master baru tanpa ukuran tetap memakai default nol');
    echo "ALL ZAHIR DIMENSION TESTS PASSED\n";
} finally {
    if (isset($test)) $test->close();
    $source->query('DROP DATABASE `' . $databaseName . '`'); $source->close();
}
