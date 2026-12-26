<?php
require __DIR__ . '/stockopname_pending_import_test.php';
if (empty($argv[2])) { throw new RuntimeException('Usage: --database path.xlsx'); }
$excelRows = $parser->parse($argv[2]);
$name = 'Spontan 400 SL 12 X 1 ltr';
$target = array_values(array_filter($excelRows, function($r) use ($name) { return $r['nama_barang'] === $name; }));
pendingCheck(count($target) === 9 && array_sum(array_column($target, 'qty')) === 4968, 'Excel asli: 9 baris Spontan total 4968');
$conn = DB($config, true); $model = new PendingImportTestModel(); $model->db = $conn;
foreach (['stockopname_pending'=>'pending_exact_test', 'stockopname_master_item'=>'master_exact_test'] as $original=>$temp) {
    $conn->query('CREATE TEMPORARY TABLE ' . $temp . ' LIKE ' . $original);
}
foreach (['pendingTable'=>'pending_exact_test', 'masterTable'=>'master_exact_test'] as $property=>$table) {
    $r = new ReflectionProperty('M_Stockopname', $property); $r->setAccessible(true); $r->setValue($model, $table);
}
$expected = ['2029-09-01'=>2040, '2030-04-01'=>624, '2030-06-01'=>2136, '2030-07-01'=>168];
foreach ($expected as $date=>$qty) {
    foreach (['MASTER-A','MASTER-B'] as $code) $conn->insert('master_exact_test', ['kode_barang'=>$code, 'nama_barang'=>$name, 'expired_date'=>$date, 'no_lot'=>'-', 'qty'=>100]);
}
// Reproduce the four rows retained by the previous importer, in temporary tables only.
$seed = [$target[0],$target[2],$target[5],$target[8]];
$model->import_pending($seed, 'test');
$result = $model->import_pending($target, 'test');
pendingCheck($result['status'] && $result['data']['imported'] === 5 && $result['data']['skipped'] === 4, 'Impor ulang memperbaiki kondisi lama: 5 masuk, 4 identik dilewati');
$stored = $conn->query('SELECT SUM(qty) AS qty, COUNT(*) AS rows_count FROM pending_exact_test')->row_array();
pendingCheck((int)$stored['qty'] === 4968 && (int)$stored['rows_count'] === 9, 'Total tersimpan 4968 pada 9 baris');
$result = $model->import_pending($target, 'test');
pendingCheck($result['data']['imported'] === 0 && $result['data']['skipped'] === 9, 'Unggah ulang tidak menggandakan 9 baris identik');
foreach (['base_query'=>'qty_sistem', 'monitoring_master_lot_subquery'=>'qty_buku'] as $method=>$field) {
    $r = new ReflectionMethod('M_Stockopname', $method); $r->setAccessible(true);
    $rows = $conn->query('SELECT * FROM (' . $r->invoke($model) . ') x WHERE nama_barang = ?', [$name])->result_array();
    pendingCheck(count($rows) === 4, $method . ': empat kelompok expired tanpa penggandaan kode');
    foreach ($rows as $row) pendingCheck((int)$row[$field] === 200 + $expected[$row['expired_date']], $method . ': buku 200 + pending ' . $expected[$row['expired_date']]);
}
$variant = $target[0]; $variant['kode_barang'] = 'OTHER';
$dateVariant = $target[0]; $dateVariant['tgl_transaksi'] = '2026-12-25';
$nameVariant = $target[0]; $nameVariant['nama_barang'] = strtoupper($name);
$result = $model->import_pending([$variant, $dateVariant, $nameVariant, $variant], 'test');
pendingCheck($result['data']['imported'] === 3 && $result['data']['skipped'] === 1, 'Kode/tanggal/nama sumber berbeda bukan baris identik; duplikat persis dalam file dilewati');
$conn->query('DELETE FROM pending_exact_test');
$result = $model->import_pending($excelRows, 'test');
pendingCheck($result['status'], 'Seluruh 287 baris file asli dapat diproses');
$stored = $conn->query('SELECT SUM(qty) AS qty FROM pending_exact_test WHERE nama_barang = ?', [$name])->row_array();
pendingCheck((int)$stored['qty'] === 4968, 'Impor file lengkap mempertahankan qty Spontan 4968');
echo 'FILE RESULT: ' . json_encode($result['data']) . PHP_EOL;
$conn->close();
