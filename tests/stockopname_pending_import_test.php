<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message, $code = 500) { throw new RuntimeException($message, $code); }
class CI_Model { public $db; }
require APPPATH . 'libraries/Stockopname_pending_excel.php';
require APPPATH . 'libraries/Stockopname_qty_zero_excel.php';
function pendingCheck($ok, $label) {
    if (!$ok) { throw new RuntimeException($label); }
    echo 'PASS: ' . $label . PHP_EOL;
}
$parser = new Stockopname_pending_excel();
$writer = new Stockopname_qty_zero_excel();
$values = ['000123', '2026-12-26', '00001', 'Barang uji', '2028-02-29', '12', '2', '1'];
function pendingFile(array $values, $edit = null, $headers = null) {
    global $parser, $writer;
    $headers = $headers ?: $parser->headers;
    $path = $writer->create($headers, [array_combine($headers, $values)], 'Pending Opname');
    if ($edit) { $zip = new ZipArchive(); $zip->open($path); $edit($zip); $zip->close(); }
    return $path;
}
function pendingParse(array $values, $edit = null, $headers = null) {
    global $parser;
    $path = pendingFile($values, $edit, $headers);
    try { return $parser->parse($path); } finally { unlink($path); }
}
$parsed = pendingParse($values);
pendingCheck($parsed[0]['kd_do'] === '000123' && $parsed[0]['kode_barang'] === '00001', 'Nol awal kode dan faktur terjaga');
pendingCheck($parsed[0]['tgl_transaksi'] === '2026-12-26' && $parsed[0]['expired_date'] === '2028-02-29', 'Header tanggal dipetakan, tanggal kabisat valid');
$local = $values; $local[1] = '26/12/2026'; $local[4] = '29/02/2028';
pendingCheck(pendingParse($local)[0]['expired_date'] === '2028-02-29', 'Tanggal Indonesia diterima');
$serial = $values; $serial[1] = '46022';
pendingCheck(pendingParse($serial)[0]['tgl_transaksi'] === '2025-12-31', 'Tanggal serial Excel dikonversi');
pendingCheck(pendingParse($serial, function ($zip) {
    $xml = $zip->getFromName('xl/workbook.xml');
    $zip->addFromString('xl/workbook.xml', str_replace('<sheets>', '<workbookPr date1904="1"/><sheets>', $xml));
})[0]['tgl_transaksi'] === '2030-01-01', 'Kalender Excel 1904 dikonversi');
$headers = $parser->headers; $headers[1] = 'tgl_transaksi'; $headers[3] = 'nama_barang'; $headers[4] = 'expired_date';
pendingCheck(pendingParse($values, null, $headers)[0]['nama_barang'] === 'Barang uji', 'Alias header database diterima');
foreach ([ [1, '2027-02-29'], [4, '31/04/2028'], [5, '-1'], [0, ''], [2, str_repeat('A', 51)], [5, '0']] as $invalid) {
    $row = $values; $row[$invalid[0]] = $invalid[1]; $denied = false;
    try { pendingParse($row); } catch (InvalidArgumentException $e) { $denied = strpos($e->getMessage(), 'Baris 2:') !== false; }
    pendingCheck($denied, 'Nilai tidak valid ditolak dengan nomor baris: ' . $invalid[0] . '=' . $invalid[1]);
}
$otherInvoice = $values; $otherInvoice[0] = '000124';
$path = $writer->create($parser->headers, [array_combine($parser->headers, $values), array_combine($parser->headers, $values), array_combine($parser->headers, $otherInvoice)], 'Pending Opname');
try { pendingCheck(count($parser->parse($path)) === 3, 'Parser meneruskan duplikat dan faktur berbeda untuk pemeriksaan model'); } finally { unlink($path); }
$ignored = $values; $ignored[6] = ''; $ignored[7] = 'diabaikan';
pendingCheck(pendingParse($ignored)[0]['qty'] === 12, 'Kolom PCS dan Box Excel tidak memengaruhi qty');
$mutations = [
    'Formula ditolak' => function ($xml) { return str_replace('<is><t xml:space="preserve">12</t></is>', '<f>6+6</f><v>12</v>', $xml); },
    'Kolom tambahan ditolak' => function ($xml) { return str_replace('</row>', '<c r="I2" t="inlineStr"><is><t>Extra</t></is></c></row>', $xml); },
];
foreach ($mutations as $label => $mutation) {
    $denied = false;
    try { pendingParse($values, function ($zip) use ($mutation) { $zip->addFromString('xl/worksheets/sheet1.xml', $mutation($zip->getFromName('xl/worksheets/sheet1.xml'))); }); }
    catch (InvalidArgumentException $e) { $denied = true; }
    pendingCheck($denied, $label);
}
pendingCheck(pendingParse($values, function ($zip) {
    $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $xml = str_replace('r="A2" t="inlineStr"><is><t xml:space="preserve">000123</t></is>', 'r="A2" t="s"><v>0</v>', $xml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
    $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>000123</t></si></sst>');
})[0]['kd_do'] === '000123', 'Shared strings dari Excel diterima');
$template = $writer->create($parser->headers, [], 'Pending Opname');
try {
    $zip = new ZipArchive(); $zip->open($template);
    pendingCheck(strpos($zip->getFromName('xl/worksheets/sheet1.xml'), 'A1:H1') !== false, 'Template berisi tepat delapan kolom');
    $zip->close(); $denied = false;
    try { $parser->parse($template); } catch (InvalidArgumentException $e) { $denied = true; }
    pendingCheck($denied, 'Template kosong ditolak tanpa penyimpanan');
} finally { unlink($template); }
$defaultExport = $writer->create(['kode_barang', 'nama_barang', 'expired_date', 'qty_lot', 'p', 'l', 't'], []);
try {
    $zip = new ZipArchive(); $zip->open($defaultExport);
    pendingCheck(strpos($zip->getFromName('xl/workbook.xml'), 'Master Opname Qty 0') !== false && strpos($zip->getFromName('xl/worksheets/sheet1.xml'), 'A1:G1') !== false, 'Writer default ekspor Qty 0 tetap kompatibel');
    $zip->close();
} finally { unlink($defaultExport); }

if (!in_array('--database', $argv, true)) exit;
require APPPATH . 'models/admin/M_Stockopname.php';
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
$config = $db['default']; $config['db_debug'] = false; $conn = DB($config, true);
// DDL is deliberately disabled to keep every test fixture inside the rollback.
class PendingImportTestModel extends M_Stockopname {
    public function ensure_pending_tables() { return true; }
}
foreach (['stockopname_pending', 'stockopname_master_item'] as $table) {
    $status = $conn->query('SHOW TABLE STATUS WHERE Name = ?', [$table])->row_array();
    pendingCheck($status && $status['Engine'] === 'InnoDB', 'Tabel mendukung rollback: ' . $table);
}
pendingCheck($conn->field_exists('tgl_transaksi', 'stockopname_pending'), 'Kolom tanggal transaksi tersedia');
$model = new PendingImportTestModel(); $model->db = $conn;
$code = '__PI_' . bin2hex(random_bytes(5)); $invoice = $code . '_FAKTUR';
$input = $parsed[0]; $input['kode_barang'] = $code; $input['kd_do'] = $invoice; $input['nama_barang'] = 'Pending ' . $code;
$conn->trans_begin();
try {
    pendingCheck($conn->insert('stockopname_master_item', ['kode_barang' => $code, 'nama_barang' => $input['nama_barang'], 'expired_date' => $input['expired_date'], 'no_lot' => 'LOT-TEST', 'dimensi' => 10, 'qty' => 100]), 'Fixture master tersedia');
    $result = $model->import_pending([$input], 'pending-import-test');
    pendingCheck($result['status'] && $result['data']['imported'] === 1 && $result['data']['unmatched'] === 0, 'Impor cocok dengan master');
    $stored = $conn->where('kd_do', $invoice)->get('stockopname_pending')->row_array();
    pendingCheck($stored['tgl_transaksi'] === '2026-12-26' && $stored['no_lot'] === '-' && (int)$stored['qty'] === 12 && $stored['created_by'] === 'pending-import-test', 'Tanggal, lot informasi, kuantitas, dan aktor tersimpan');
    pendingCheck($stored['kd_faktur'] === $invoice && $stored['exp_date'] === $input['expired_date'], 'Kolom legacy tetap sinkron');
    $bad = $input; $bad['kd_do'] .= '_BAD'; $bad['qty'] = 13;
    $accepted = $model->import_pending([$bad], 'test');
    pendingCheck($accepted['status'], 'Qty tidak dihitung ulang dari box dan pcs');
    $savedQty = $conn->where('kd_do', $bad['kd_do'])->get('stockopname_pending')->row_array();
    pendingCheck((int)$savedQty['qty'] === 13 && (int)$savedQty['qty_pcs'] === 0 && (int)$savedQty['qty_box'] === 0, 'Hanya qty disimpan; kolom legacy nol');
    $new = $input; $new['kd_do'] .= '_NEW';
    $mixed = $model->import_pending([$new, $input, $new], 'test');
    pendingCheck($mixed['status'] && $mixed['data']['imported'] === 1 && $mixed['data']['skipped'] === 2, 'Faktur berbeda masuk; duplikat database dan file diabaikan');
    pendingCheck($conn->where('kd_do', $new['kd_do'])->count_all_results('stockopname_pending') === 1, 'Faktur berbeda tersimpan meskipun nama dan expired sama');
    $unknown = $input; $unknown['nama_barang'] .= ' UNKNOWN'; $unknown['kd_do'] .= '_UNKNOWN';
    $result = $model->import_pending([$unknown], 'test');
    pendingCheck($result['status'] && $result['data']['unmatched'] === 1, 'Data belum cocok master diimpor untuk pemetaan admin');
    $conn->insert('stockopname_master_item', ['kode_barang' => $code, 'nama_barang' => $input['nama_barang'], 'expired_date' => $input['expired_date'], 'no_lot' => 'LOT-OTHER', 'dimensi' => 10, 'qty' => 100]);
    $new['kd_do'] .= '_LOT';
    pendingCheck($model->import_pending([$new], 'test')['status'], 'Beberapa lot dengan nama dan expired sama diterima sebagai satu kelompok');
    pendingCheck($conn->trans_status(), 'Transaksi pengujian sehat');
} finally { $conn->trans_rollback(); }
pendingCheck($conn->where('kd_do', $invoice)->count_all_results('stockopname_pending') === 0, 'Fixture impor dibatalkan dengan rollback');
pendingCheck($conn->where('kode_barang', $code)->count_all_results('stockopname_master_item') === 0, 'Fixture master dibatalkan dengan rollback');
$conn->close();
