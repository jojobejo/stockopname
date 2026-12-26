<?php
require __DIR__ . '/stockopname_pending_import_test.php';
$conn = DB($config, true); $model = new PendingImportTestModel(); $model->db = $conn;
$conn->query('CREATE TEMPORARY TABLE pending_delete_test LIKE stockopname_pending');
$conn->query('CREATE TEMPORARY TABLE master_delete_test LIKE stockopname_master_item');
function deleteTable($model, $property, $value) { $r = new ReflectionProperty('M_Stockopname', $property); $r->setAccessible(true); $r->setValue($model, $value); }
deleteTable($model, 'pendingTable', 'pending_delete_test');
deleteTable($model, 'masterTable', 'master_delete_test');
$fixture = ['kd_do'=>'TEST', 'kode_barang'=>'A', 'nama_barang'=>'Barang', 'expired_date'=>'2028-02-29', 'qty'=>12];
$conn->insert('pending_delete_test', $fixture);
$conn->insert('pending_delete_test', array_merge($fixture,['kd_do'=>'OTHER','kode_barang'=>'B']));
$conn->insert('master_delete_test', ['kode_barang'=>'A','nama_barang'=>'Barang','expired_date'=>'2028-02-29','qty'=>112,'qty_box'=>2,'qty_pcs'=>2,'pending_qty'=>12,'pending_qty_box'=>1,'pending_qty_pcs'=>2]);
$result = $model->delete_all_pending('test');
pendingCheck($result['status'] && $result['data']['deleted'] === 2, 'Semua pending lintas faktur dan kode dihapus');
pendingCheck($conn->count_all('pending_delete_test') === 0, 'Tabel pending kosong');
$master = $conn->get('master_delete_test')->row_array();
pendingCheck((int)$master['qty'] === 100 && (int)$master['pending_qty'] === 0 && (int)$master['qty_box'] === 1 && (int)$master['qty_pcs'] === 0, 'Saldo dasar master dipertahankan dan marker legacy dibersihkan');
pendingCheck($model->delete_all_pending('test')['data']['deleted'] === 0, 'Penghapusan ulang tabel kosong berhasil tanpa mengubah saldo');
$conn->insert('pending_delete_test', $fixture);
deleteTable($model, 'masterTable', '__missing_pending_delete_test');
pendingCheck(!$model->delete_all_pending('test')['status'], 'Kegagalan sinkronisasi dilaporkan');
pendingCheck($conn->count_all('pending_delete_test') === 1, 'Delete di-rollback ketika sinkronisasi gagal');
$conn->close();
