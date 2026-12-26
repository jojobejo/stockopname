<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
$fixtureDir = sys_get_temp_dir() . '/manual_qr_' . bin2hex(random_bytes(5)) . '/';
define('FCPATH', $fixtureDir);
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
class CI_Model { public $db; }
require APPPATH . 'models/admin/M_Stockopname.php';
require APPPATH . 'libraries/Karisma_code_generator.php';
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
$conn = DB(array_merge($db['default'], ['db_debug' => false]), true);
function manualQrCheck($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo 'PASS: ' . $label . PHP_EOL;
}
class ManualQrTemporaryDatabase {
    private $connection;
    public function __construct($connection) { $this->connection = $connection; }
    public function __get($key) { return $this->connection->$key; }
    public function __call($method, $args) { return $this->connection->$method(...$args); }
    public function table_exists($table) { return $table === 'manual_qr_test_master' || $this->connection->table_exists($table); }
}
$model = new M_Stockopname(); $model->db = new ManualQrTemporaryDatabase($conn);
// Temporary table is connection-local and never writes to operational masters.
$conn->query('CREATE TEMPORARY TABLE manual_qr_test_master LIKE stockopname_master_item');
$property = new ReflectionProperty(M_Stockopname::class, 'masterTable');
$property->setAccessible(true); $property->setValue($model, 'manual_qr_test_master');
$generator = new Karisma_code_generator();
$generate = function ($value, $path) use ($generator) { return $generator->qrcode($value, FCPATH . $path); };
try {
    $saved = $model->create_manual_qr_master('000123', 'Barang Manual', '2028-02-29', $generate);
    manualQrCheck(!empty($saved['status']), 'Master manual dan QR tersimpan: ' . ($saved['message'] ?? ''));
    $row = $saved['data']; $value = $row['qrcode_value'];
    manualQrCheck(is_file(FCPATH . $row['qrcode_file']) && getimagesize(FCPATH . $row['qrcode_file'])[2] === IMAGETYPE_PNG, 'QR berupa PNG lokal');
    $found = $model->manual_qr_item($value);
    manualQrCheck($found['kode_barang'] === '000123' && $found['nama_barang'] === 'Barang Manual' && $found['expired_date'] === '2028-02-29', 'Scan memuat kode dengan nol awal, nama, dan expired dari master');
    manualQrCheck((int)$found['qty'] === 0 && (int)$found['dimensi'] === 0 && $found['no_lot'] === '0', 'Stok buku nol dan dimensi tidak direkayasa');
    $again = $model->create_manual_qr_master('000123', 'Barang Manual', '2028-02-29', $generate);
    manualQrCheck($again['status'] && (int)$again['data']['id'] === (int)$row['id'] && $conn->count_all('manual_qr_test_master') === 1, 'Kirim ulang menggunakan QR sama tanpa duplikasi');
    manualQrCheck(!$model->create_manual_qr_master('000123', 'Nama Berbeda', '2028-02-29', $generate)['status'], 'Kode dan expired sama dengan nama berbeda ditolak');
    manualQrCheck(!$model->manual_qr_item(str_replace('2028-02-29', '2028-03-01', $value)), 'Manipulasi tanggal QR ditolak');
    $page = $model->get_master_barang_datatable(['length'=>10, 'search'=>['value'=>'000123']], 'positive', null);
    manualQrCheck(count($page['data']) === 1 && $page['data'][0]['sync_status'] === 'manual_ready', 'Master manual stok nol terlihat pada daftar utama dengan status manual');
    $page = $model->get_master_barang_datatable(['length'=>10, 'qrcode_status'=>'generated', 'search'=>['value'=>'000123']], 'positive', null);
    manualQrCheck(count($page['data']) === 1, 'Filter QR siap menyertakan QR manual');
    $conn->where('id', $row['id'])->update('manual_qr_test_master', ['nama_barang'=>'Berubah']);
    manualQrCheck(!$model->manual_qr_item($value), 'QR dengan nama master berubah ditolak');
    $failed = $model->create_manual_qr_master('FAIL', 'Gagal', '2028-01-01', function () { return false; });
    manualQrCheck(!$failed['status'] && $conn->where('kode_barang', 'FAIL')->count_all_results('manual_qr_test_master') === 0, 'Kegagalan generator membatalkan penyimpanan master');
} finally {
    $conn->close();
    foreach (glob(FCPATH . 'assets/qrcode/stockopname/*') ?: [] as $file) { unlink($file); }
    foreach (['assets/qrcode/stockopname', 'assets/qrcode', 'assets', ''] as $dir) { if (is_dir(FCPATH . $dir)) rmdir(FCPATH . $dir); }
}
