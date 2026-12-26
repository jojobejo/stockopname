<?php
// Integration test using connection-local temporary tables only.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
class CI_Model { public $db; }
require APPPATH . 'models/admin/M_Stockopname.php';
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
$conn = DB(array_merge($db['default'], ['db_debug'=>false]), true);
$tables = ['masterTable'=>'delete_test_master', 'opnameTable'=>'delete_test_opname', 'manualOpnameTable'=>'delete_test_manual', 'manualMasterTable'=>'delete_test_request', 'pendingTable'=>'delete_test_pending'];
$conn->query('CREATE TEMPORARY TABLE delete_test_master LIKE stockopname_master_item');
foreach (array_slice($tables, 1) as $table) {
    $conn->query('CREATE TEMPORARY TABLE ' . $table . ' (source_id INT, kode_barang VARCHAR(50), expired_date DATE, no_lot VARCHAR(100)) ENGINE=InnoDB');
}
$conn->query('CREATE TEMPORARY TABLE stockopname_zahir_qrlotexp (master_id INT) ENGINE=InnoDB');
$conn->query('CREATE TEMPORARY TABLE stockopname_recyclebin_input (original_source_id INT) ENGINE=InnoDB');
class DeleteItemTestDatabase {
    private $connection;
    public function __construct($connection) { $this->connection=$connection; }
    public function __get($key) { return $this->connection->$key; }
    public function __call($method, $args) { return $this->connection->$method(...$args); }
    public function table_exists($table) { return true; } // All queried tables above are temporary.
}
function deleteItemCheck($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo 'PASS: ' . $label . PHP_EOL;
}
$model = new M_Stockopname(); $model->db = new DeleteItemTestDatabase($conn);
foreach ($tables as $property=>$table) {
    $ref = new ReflectionProperty(M_Stockopname::class, $property);
    $ref->setAccessible(true); $ref->setValue($model, $table);
}
try {
    $row = ['kode_barang'=>'000DELETE', 'nama_barang'=>'Uji Hapus', 'expired_date'=>'2028-01-01', 'no_lot'=>'', 'qty'=>51, 'qty_box'=>2, 'qty_pcs'=>3, 'dimensi'=>24];
    deleteItemCheck($conn->insert('delete_test_master', $row), 'Fixture stok positif dengan lot opsional');
    $id = (int)$conn->insert_id();
    $conn->insert('delete_test_master', $row);
    $otherId = (int)$conn->insert_id();
    foreach (array_slice($tables, 1) as $table) {
        $conn->insert($table, ['source_id'=>$id]);
        deleteItemCheck(!$model->delete_master_barang_item($id)['status'], 'Menolak referensi source_id pada ' . $table);
        $conn->where('source_id', $id)->delete($table);
        $conn->insert($table, ['kode_barang'=>$row['kode_barang'], 'expired_date'=>$row['expired_date'], 'no_lot'=>'']);
        deleteItemCheck(!$model->delete_master_barang_item($id)['status'], 'Menolak referensi identitas dan lot kosong pada ' . $table);
        $conn->where('kode_barang', $row['kode_barang'])->delete($table);
    }
    foreach (['stockopname_zahir_qrlotexp'=>'master_id', 'stockopname_recyclebin_input'=>'original_source_id'] as $table=>$column) {
        $conn->insert($table, [$column=>$id]);
        deleteItemCheck(!$model->delete_master_barang_item($id)['status'], 'Menolak referensi snapshot atau histori: ' . $table);
        $conn->where($column, $id)->delete($table);
    }
    deleteItemCheck(!$model->delete_qty_zero_master($id)['status'], 'Endpoint Qty 0 tetap menolak stok positif');
    deleteItemCheck($model->delete_master_barang_item($id)['status'], 'Hapus stok positif yang belum digunakan berhasil');
    deleteItemCheck($conn->where('id', $id)->count_all_results('delete_test_master') === 0, 'ID terpilih terhapus');
    deleteItemCheck($conn->where('id', $otherId)->count_all_results('delete_test_master') === 1, 'ID lain dengan identitas sama tetap utuh');
    deleteItemCheck(!$model->delete_master_barang_item($id)['status'], 'Hapus ulang ID yang hilang ditolak');
    $conn->where('id', $otherId)->update('delete_test_master', ['qty'=>0]);
    deleteItemCheck($model->delete_qty_zero_master($otherId)['status'], 'Fungsi Qty 0 tetap berhasil untuk item tanpa relasi');
} finally { $conn->close(); }
