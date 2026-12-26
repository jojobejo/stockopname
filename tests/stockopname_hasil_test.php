<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__.'/../system/');
define('APPPATH', __DIR__.'/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message, $code = 500) { throw new RuntimeException($message, $code); }
class CI_Model { public $db; }
require APPPATH.'libraries/Stockopname_adjustment_excel.php';
require APPPATH.'libraries/Stockopname_qty_zero_excel.php';
require APPPATH.'models/admin/M_Stockopname_hasil.php';
function hasilCheck($ok, $message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: '.$message.PHP_EOL; }
$parser = new Stockopname_adjustment_excel(); $writer = new Stockopname_qty_zero_excel();
function hasilParse($values, $headers = null, $mutator = null) {
    global $parser, $writer;
    $headers = $headers ?: $parser->headers;
    $file = $writer->create($headers, [array_combine($headers, $values)], 'Adjustment');
    try {
        if ($mutator) { $zip = new ZipArchive(); $zip->open($file); $mutator($zip); $zip->close(); }
        return $parser->parse($file);
    } finally { unlink($file); }
}
$values = ['000123', 'Barang Uji', '29/02/2028', '12', '2', '1', 'tester', 'Wilayah 1', 'Tim 1'];
$rows = hasilParse($values);
hasilCheck($rows[0]['kode_barang'] === '000123' && $rows[0]['expired_date'] === '2028-02-29' && $rows[0]['tim_opname'] === 1, 'Sembilan header, nol awal, tanggal lokal dan Tim 1');
$zero = $values; $zero[3] = $zero[4] = $zero[5] = '0';
hasilCheck(hasilParse($zero)[0]['qty'] === 0, 'Hasil hitung nol diizinkan');
$serial = $values; $serial[2] = '46022';
hasilCheck(hasilParse($serial)[0]['expired_date'] === '2025-12-31', 'Tanggal serial Excel');
foreach ([[2,'2027-02-29'],[3,'-1'],[4,'1.5'],[5,'2147483648'],[6,''],[7,''],[8,'3'],[3,'1'],[0,'']] as $invalid) {
    $input = $values; $input[$invalid[0]] = $invalid[1]; $denied = false;
    try { hasilParse($input); } catch (InvalidArgumentException $e) { $denied = strpos($e->getMessage(), 'Baris 2:') !== false; }
    hasilCheck($denied, 'Nilai invalid ditolak dengan nomor baris: kolom '.$invalid[0]);
}
$denied = false; $headers = $parser->headers; $headers[0] = 'Salah';
try { hasilParse($values, $headers); } catch (InvalidArgumentException $e) { $denied = true; }
hasilCheck($denied, 'Header salah ditolak');
$denied = false;
try { hasilParse($values, null, function ($zip) {
    $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('<is><t xml:space="preserve">12</t></is>', '<f>6+6</f><v>12</v>', $xml));
}); } catch (InvalidArgumentException $e) { $denied = true; }
hasilCheck($denied, 'Formula Excel ditolak');
$model = new M_Stockopname_hasil();
$data = [
 ['qty_buku'=>10,'qty_tim_1'=>10,'qty_tim_2'=>8,'input_tim_1'=>1,'input_tim_2'=>1],
 ['qty_buku'=>0,'qty_tim_1'=>0,'qty_tim_2'=>0,'input_tim_1'=>0,'input_tim_2'=>1],
 ['qty_buku'=>5,'qty_tim_1'=>0,'qty_tim_2'=>0,'input_tim_1'=>0,'input_tim_2'=>0]
];
$summary = $model->summarize($data, $data);
hasilCheck($summary['overall']['compare_all']['match'] === 2 && $summary['team_1']['compare_all']['match'] === 1 && $summary['team_2']['compare_all']['match'] === 1, 'Overall menggunakan Tim 1 ATAU Tim 2; belum input nol bukan match');
hasilCheck($summary['team_1']['progress_input']['input'] === 1 && $summary['team_2']['progress_input']['input'] === 2, 'Progress menghitung barang unik dengan input tiap tim');
hasilCheck($model->summarize([], [])['overall']['compare_all']['persen_match'] === 0, 'Dataset kosong tidak membagi nol');
if (!in_array('--database', $argv, true)) exit;
require APPPATH.'config/database.php'; require BASEPATH.'database/DB.php';
$config = $db['default']; $config['db_debug'] = false; $conn = DB($config, true); $model->db = $conn;
hasilCheck($model->ready(), 'Migration tersedia');
// Rollback all persistent fixtures, including nested import transactions.
$conn->trans_begin();
try {
    $conn->insert('stockopname_hasil_batch', ['jenis'=>'awal','nama'=>'__hasil_test__','created_by'=>'test','created_at'=>date('Y-m-d H:i:s')]);
    $id = (int)$conn->insert_id();
    foreach ([['Café*', '2028-02-29', 12], ['Barang Nol','2028-02-29',0], ['Belum Input','2028-02-29',5]] as $book) {
        hasilCheck($conn->insert('hasill_opname_awal', ['batch_id'=>$id,'jenis'=>'buku','kode_barang'=>'000123','nama_barang'=>$book[0],'expired_date'=>$book[1],'qty'=>$book[2],'payload'=>'{}']), 'Fixture buku tersimpan');
    }
    $input = $rows[0]; $input['nama_barang'] = 'CAFE';
    $second = $input; $second['nama_barang'] = 'Barang Nol'; $second['qty'] = $second['qty_pcs'] = $second['qty_box'] = 0; $second['tim_opname'] = 2; $second['source_row'] = 3;
    $third = $input; $third['nama_barang'] = 'Tambahan'; $third['qty'] = 2; $third['qty_pcs'] = 2; $third['qty_box'] = 0; $third['source_row'] = 4;
    $import = $model->importAdjustment($id, [$input,$second,$third], 'fixture.xlsx', 'test');
    $result = $model->result($import['id']);
    hasilCheck($result['summary']['overall']['compare_all']['total'] === 4 && $result['summary']['overall']['compare_all']['match'] === 2, 'SQL collation nama, pending beku, barang tambahan dan nol');
    $list = $model->datatable($import['id'], ['search'=>['value'=>'CAF'], 'length'=>10]);
    hasilCheck($list['recordsTotal'] === 3 && $list['recordsFiltered'] === 1 && $list['data'][0]['kode_barang'] === '000123', 'DataTables paging dan pencarian dari batch tepat');
    $again = $model->importAdjustment($id, [$input,$second,$third], 'fixture.xlsx', 'test');
    hasilCheck($again['id'] !== $import['id'] && $model->result($again['id'])['summary'] === $result['summary'], 'Impor ulang menjadi batch baru tanpa penjumlahan ganda');
    $denied = false;
    try { $model->importAdjustment($import['id'], [$input], 'invalid.xlsx', 'test'); } catch (InvalidArgumentException $e) { $denied = true; }
    hasilCheck($denied, 'Adjustment tidak boleh dijadikan baseline hasil awal');
    hasilCheck($conn->trans_status(), 'Transaksi database sehat');
} finally { $conn->trans_rollback(); }
hasilCheck((int)$conn->query('SELECT COUNT(*) AS n FROM stockopname_hasil_batch WHERE nama=?', ['__hasil_test__'])->row()->n === 0, 'Seluruh fixture database di-rollback');

// Connection-local temporary tables shadow the application tables for the snapshot round trip.
// No live input/master/pending records are edited and temporary tables disappear on disconnect.
require APPPATH.'models/admin/M_Stockopname.php';
foreach (['stockopname_master_item','stockopname_opname','stockopname_pending','stockopname_hasil_batch','hasill_opname_awal','hasil_opname_adj'] as $table) {
    hasilCheck($conn->query("CREATE TEMPORARY TABLE __hasil_shadow LIKE $table") !== false &&
        $conn->query("ALTER TABLE __hasil_shadow RENAME TO $table") !== false, 'Isolasi tabel sementara: '.$table);
}
$stock = new M_Stockopname(); $stock->db = $conn;
hasilCheck($conn->insert('stockopname_master_item', ['kode_barang'=>'000123','nama_barang'=>'Snapshot Uji','expired_date'=>'2028-02-29','no_lot'=>'L1','qty'=>12,'pending_qty'=>2,'qty_box'=>1,'qty_pcs'=>2]), 'Fixture master snapshot');
hasilCheck($conn->insert('stockopname_pending', ['kd_do'=>'TEST','kd_faktur'=>'TEST','tgl_transaksi'=>'2026-12-26','nama_barang'=>'Snapshot Uji','qty'=>2,'qty_pcs'=>2,'qty_box'=>0,'no_lot'=>'L1','exp_date'=>'2028-02-29','expired_date'=>'2028-02-29']), 'Fixture pending snapshot');
hasilCheck($conn->insert('stockopname_opname', ['source_id'=>1,'kode_barang'=>'000123','nama_barang'=>'Snapshot Uji','expired_date'=>'2028-02-29','no_lot'=>'L1','qty'=>12,'qty_pcs'=>2,'qty_box'=>1,'input_by'=>'test','input_at'=>date('Y-m-d H:i:s'),'wilayah'=>1,'tim_opname'=>1]), 'Fixture input snapshot');
$saved = $model->saveAwal('__snapshot_test__', 'test', $stock);
hasilCheck($saved['counts'] === ['input'=>1,'master'=>1,'pending'=>1], 'Snapshot menyimpan ketiga sumber lengkap');
$snapshot = $model->result($saved['id']);
hasilCheck($snapshot['summary']['team_1']['compare_all']['match'] === 1, 'Stok buku snapshot menghitung pending sekali');
$raw = $conn->where(['batch_id'=>$saved['id'],'jenis'=>'master'])->get('hasill_opname_awal')->row_array();
hasilCheck(json_decode($raw['payload'], true)['no_lot'] === 'L1', 'Payload menyimpan seluruh kolom sumber termasuk lot');
$conn->where('nama_barang','Snapshot Uji')->update('stockopname_master_item', ['qty'=>999]);
$conn->where('nama_barang','Snapshot Uji')->update('stockopname_pending', ['qty'=>999]);
hasilCheck($model->calculate($saved['id'],$saved['id'],false) == $snapshot['summary'], 'Perubahan master dan pending sesudah simpan tidak mengubah hasil beku');
$before = (int)$conn->count_all('stockopname_hasil_batch');
$bad = $rows[0]; $bad['source_row'] = null; $denied = false;
try { $model->importAdjustment($saved['id'], [$bad], 'bad.xlsx', 'test'); } catch (RuntimeException $e) { $denied = true; }
hasilCheck($denied && (int)$conn->count_all('stockopname_hasil_batch') === $before && (int)$conn->count_all('hasil_opname_adj') === 0, 'Kegagalan insert me-rollback batch dan seluruh baris adjustment');
