<?php
// Integration against configured database; all fixtures and changes are rolled back. No DDL.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message, $code = 500) { throw new RuntimeException($message, $code); }
class CI_Model { public $db; public $input; }
class CI_Controller {}
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/admin/M_Stockopname.php';
require APPPATH . 'controllers/admin/C_Stockopname.php';
class DimensiTestInput {
    public $values = [];
    public function post($key = null, $filter = true) { return $key === null ? $this->values : ($this->values[$key] ?? null); }
    public function ip_address() { return '127.0.0.1'; }
    public function user_agent() { return 'Dimensi integration test'; }
}
class DimensiTestSession {
    public function userdata($key) { return ['nama' => 'Dimensi test actor'][$key] ?? null; }
}
class DimensiTestOutput {
    public $result;
    public function set_content_type($type) { return $this; }
    public function set_output($value) { $this->result = json_decode($value, true); return $this; }
}
function dimensiCheck($ok, $message) {
    if (!$ok) throw new RuntimeException($message);
    echo 'PASS: ' . $message . PHP_EOL;
}
$config = $db['default'];
$config['db_debug'] = false;
$conn = DB($config, true);
$tables = ['stockopname_master_item', 'stockopname_opname', 'stockopname_master_manual_item', 'stockopname_manual_input', 'stockopname_opname_log'];
foreach ($tables as $table) {
    $status = $conn->query('SHOW TABLE STATUS WHERE Name = ?', [$table])->row_array();
    dimensiCheck($status && $status['Engine'] === 'InnoDB', 'Rollback tersedia: ' . $table);
}
// Ensure the production log helper cannot issue DDL inside this test transaction.
foreach (['nama_barang','expired_date','no_lot','action_type','old_value','new_value','description','created_by','created_at','before_qty','after_qty','before_qty_box','after_qty_box','before_qty_pcs','after_qty_pcs'] as $field) {
    if (!$conn->field_exists($field, 'stockopname_opname_log')) throw new RuntimeException('Siapkan skema log dahulu: ' . $field);
}
dimensiCheck($conn->field_exists('dimensi', 'stockopname_master_item'), 'Kolom dimensi tersedia tanpa migrasi');
$model = new M_Stockopname();
$model->db = $conn;
$model->input = new DimensiTestInput();
$controller = (new ReflectionClass('C_Stockopname'))->newInstanceWithoutConstructor();
$controller->stockopname = $model;
$controller->input = $model->input;
$controller->session = new DimensiTestSession();
$controller->output = new DimensiTestOutput();
$code = '__DIM_' . bin2hex(random_bytes(5));
$other = $code . '_OTHER';
$now = date('Y-m-d H:i:s');
$conn->trans_begin();
try {
    foreach ([$code, $other] as $fixtureCode) {
        foreach (['2028-01-01', '2028-02-01'] as $date) {
            $master = ['kode_barang' => $fixtureCode, 'nama_barang' => 'Dimensi ' . $fixtureCode, 'expired_date' => $date, 'no_lot' => 'TEST', 'dimensi' => 12, 'qty' => 100];
            dimensiCheck($conn->insert('stockopname_master_item', $master), 'Fixture master');
            $masterId = $conn->insert_id();
            foreach ([1, 2] as $team) {
                $row = ['source_id' => $masterId, 'kode_barang' => $fixtureCode, 'nama_barang' => $master['nama_barang'], 'expired_date' => $date, 'no_lot' => 'TEST', 'qty_box' => $team === 1 ? 2 : 0, 'qty_pcs' => 3, 'qty' => $team === 1 ? 27 : 3, 'wilayah' => $team, 'tim_opname' => $team, 'input_by' => 'dimensi-test', 'input_at' => $now];
                dimensiCheck($conn->insert('stockopname_opname', $row), 'Fixture input dua tim');
                $manual = $row;
                $manual['manual_master_id'] = 0;
                dimensiCheck($conn->insert('stockopname_manual_input', $manual), 'Fixture salinan manual');
                unset($row['input_by'], $row['input_at']);
                $row += ['dimensi' => 12, 'status' => 'Request Master Item', 'requested_by' => 'dimensi-test', 'requested_at' => $now];
                dimensiCheck($conn->insert('stockopname_master_manual_item', $row), 'Fixture request');
            }
        }
    }
    foreach ([24, 6, 0, 0] as $dimension) {
        $controller->input->values = ['kode_barang' => $code, 'dimensi' => (string)$dimension];
        $controller->ajax_update_detail_dimensi();
        dimensiCheck($controller->output->result['status'], 'Controller menyimpan dimensi ' . $dimension);
        foreach (array_slice($tables, 1, 3) as $table) {
            $rows = $conn->where('kode_barang', $code)->get($table)->result_array();
            foreach ($rows as $row) {
                dimensiCheck((int)$row['qty'] === (int)$row['qty_box'] * $dimension + (int)$row['qty_pcs'], 'Qty sesuai dimensi ' . $dimension . ': ' . $table);
                dimensiCheck((int)$row['qty_pcs'] === 3 && in_array((int)$row['qty_box'], [0, 2], true), 'Box dan pcs tetap');
                if (isset($row['dimensi'])) dimensiCheck((int)$row['dimensi'] === $dimension, 'Dimensi request diperbarui');
            }
            $unrelated = $conn->where('kode_barang', $other)->get($table)->result_array();
            foreach ($unrelated as $row) dimensiCheck((int)$row['qty'] === ((int)$row['qty_box'] * 12 + 3), 'Kode barang lain tetap');
        }
        foreach ($conn->where('kode_barang', $code)->get('stockopname_master_item')->result_array() as $row) {
            dimensiCheck((int)$row['dimensi'] === $dimension && (int)$row['qty'] === 100, 'Dimensi master berubah, saldo buku tetap');
        }
    }
    $logs = $conn->where('kode_barang', $code)->where('action_type', 'UPDATE_DIMENSI')->get('stockopname_opname_log')->result_array();
    dimensiCheck(count($logs) === 6 && $logs[0]['created_by'] === 'Dimensi test actor', 'Audit perubahan Qty menyimpan aktor dan tidak menduplikasi perubahan identik');
    dimensiCheck((int)$logs[0]['before_qty'] === 27 && (int)$logs[0]['after_qty'] === 51, 'Audit mencatat Qty sebelum dan sesudah');
    $controller->input->values = ['kode_barang' => $code, 'dimensi' => '2147483647'];
    $controller->ajax_update_detail_dimensi();
    dimensiCheck(!$controller->output->result['status'], 'Qty yang melampaui batas ditolak');
    $master = $conn->where('kode_barang', $code)->get('stockopname_master_item')->row_array();
    dimensiCheck((int)$master['dimensi'] === 0, 'Penolakan overflow tidak mengubah master');
    dimensiCheck(!$model->update_dimensi_by_kode_barang($code . '_MISSING', 12), 'Kode barang tidak ditemukan ditolak');
    dimensiCheck($conn->trans_status(), 'Seluruh transaksi uji sehat');
} finally {
    $conn->trans_rollback();
}
foreach ($tables as $table) dimensiCheck(!$conn->where('kode_barang', $code)->get($table)->num_rows(), 'Fixture di-rollback: ' . $table);
$conn->close();
