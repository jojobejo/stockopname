<?php
require __DIR__ . '/stockopname_pending_import_test.php';
$conn = DB($config, true); $model = new PendingImportTestModel(); $model->db = $conn;
$marker = '__PC_' . bin2hex(random_bytes(5)); $name = 'Pending ' . $marker;
function codeSql($model, $method) { $r = new ReflectionMethod('M_Stockopname', $method); $r->setAccessible(true); return $r->invoke($model); }
$conn->trans_begin();
try {
    foreach (['A', 'B'] as $suffix) {
        $conn->insert('stockopname_master_item', ['kode_barang' => $marker.$suffix, 'nama_barang' => $name, 'expired_date' => '2028-02-29', 'no_lot' => '-', 'dimensi' => 10, 'qty' => 100]);
    }
    $row = ['source_row'=>2, 'kd_do'=>$marker.'F1', 'tgl_transaksi'=>'2026-12-26', 'kode_barang'=>$marker.'A', 'nama_barang'=>$name, 'expired_date'=>'2028-02-29', 'qty'=>12];
    $second = $row; $second['kd_do'] .= '2'; $second['qty'] = 8;
    $other = $row; $other['kode_barang'] = $marker.'B'; $other['qty'] = 7; $other['kd_do'] .= 'B';
    $unknown = $row; $unknown['kode_barang'] = $marker.'X'; $unknown['qty'] = 99; $unknown['kd_do'] .= 'X';
    $result = $model->import_pending([$row, $second, $other, $unknown], 'test');
    pendingCheck($result['status'] && $result['data']['imported'] === 4 && $result['data']['unmatched'] === 0, 'Kode berbeda tetap cocok berdasarkan nama dan expired');
    foreach (['base_query'=>'qty_sistem', 'monitoring_master_lot_subquery'=>'qty_buku'] as $method=>$field) {
        $rows = $conn->query('SELECT * FROM (' . codeSql($model,$method) . ') x WHERE nama_barang = ? ORDER BY kode_barang', [$name])->result_array();
        pendingCheck(count($rows) === 1 && (int)$rows[0][$field] === 326, $method . ': buku 200 + pending 126, kode diabaikan');
    }
    $rows = $model->pending_rows($marker,100);
    foreach ($rows as $r) pendingCheck((bool)$r['master_id'], 'Status pending cocok walaupun kode berbeda: '.$r['kode_barang']);
    $masters = $conn->where('nama_barang',$name)->get('stockopname_master_item')->result_array();
    foreach ($masters as &$m) $m['catalog_id'] = 0; unset($m);
    $r = new ReflectionMethod('M_Stockopname','enrich_master_barang_rows'); $r->setAccessible(true); $r->invokeArgs($model,[&$masters]);
    foreach ($masters as $m) pendingCheck((int)$m['pending_qty'] === 126, 'Detail master menampilkan total kelompok nama dan expired');
} finally { $conn->trans_rollback(); $conn->close(); }
