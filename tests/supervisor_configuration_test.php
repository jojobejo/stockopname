<?php
// Controller -> model -> actual DB, with every edit rolled back.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message, $code = 500) { throw new RuntimeException($message, $code); }
function redirect($url) { $GLOBALS['supervisor_redirect'] = $url; }
class CI_Model { public $db; }
class CI_Controller {}
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/master/M_Wilayah.php';
require APPPATH . 'models/admin/M_Stockopname.php';
require APPPATH . 'controllers/master/C_Wilayah.php';
require APPPATH . 'controllers/admin/C_Stockopname.php';
class CoverageConfigInput {
    public $values = [];
    public function method($upper) { return 'POST'; }
    public function post($key) { return $this->values[$key] ?? null; }
}
class CoverageConfigSession {
    public $id; public $flash = [];
    public function userdata($key) { return $key === 'wilayah_action_token' ? 'test-token' : ($key === 'id_karyawan' ? $this->id : null); }
    public function set_flashdata($key, $value) { $this->flash[$key] = $value; }
}
function coverageCheck($ok, $message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: ' . $message . PHP_EOL; }
$conn = DB($db['default'], true);
$model = new M_Wilayah(); $model->db = $conn;
$controller = (new ReflectionClass('C_Wilayah'))->newInstanceWithoutConstructor();
$controller->wilayahModel = $model;
$controller->input = new CoverageConfigInput();
$controller->session = new CoverageConfigSession();
$before = $conn->get_where('tb_karyawan', ['username' => 'supervisor6'])->row_array();
$id = (string)$before['id']; $original = (string)$before['wilayah_id'];
$other = $conn->get_where('tb_karyawan', ['username' => 'dewi'])->row_array();
$conn->trans_begin();
try {
    $controller->input->values = ['action_token' => 'test-token', 'supervisor_id' => $id, 'wilayah_ids' => ['15','13','15'], 'original_coverage' => $original];
    $controller->save_supervisor();
    $after = $conn->get_where('tb_karyawan', ['id' => $id])->row_array();
    coverageCheck($after['wilayah_id'] === '13,15' && isset($controller->session->flash['wilayah_success']) && $GLOBALS['supervisor_redirect'] === 'master/wilayah#cakupan-supervisor', 'Formulir menyimpan cakupan numerik, unik dan berurutan');
    foreach ($before as $key => $value) {
        if (!in_array($key, ['wilayah_id', 'updated_at'], true) && $after[$key] !== $value) throw new RuntimeException('Kolom lain berubah: ' . $key);
    }
    coverageCheck(true, 'Password, role dan atribut akun lain tetap');
    $profileModel = new M_Stockopname(); $profileModel->db = $conn;
    $supervisorController = (new ReflectionClass('C_Stockopname'))->newInstanceWithoutConstructor();
    $supervisorController->stockopname = $profileModel;
    $controller->session->id = (int)$id; $supervisorController->session = $controller->session;
    $method = new ReflectionMethod($supervisorController, 'supervisor_profile_and_wilayah_ids'); $method->setAccessible(true);
    coverageCheck($method->invoke($supervisorController)[1] === [13,15], 'Supervisi langsung membaca cakupan baru dari database');
    coverageCheck($model->save_supervisor($id, ['13','15'], '13,15') === null, 'Menyimpan ulang cakupan yang sama berhasil');
    coverageCheck($model->save_supervisor($id, ['1'], 'stale') !== null, 'Formulir lama tidak menimpa cakupan terbaru');
    foreach ([null, [], '13', ['0'], ['-1'], ['1.5'], ['999999999'], [['13']]] as $invalid) {
        coverageCheck($model->save_supervisor($id, $invalid, '13,15') !== null, 'Pilihan wilayah kosong atau tidak valid ditolak');
    }
    coverageCheck($model->save_supervisor((string)$other['id'], ['1'], (string)$other['wilayah_id']) !== null, 'Akun checker tidak bisa dijadikan target supervisor');
    coverageCheck($model->save_supervisor(['id'], ['1'], '') !== null && $model->save_supervisor('999999999', ['1'], '') !== null, 'ID supervisor tidak valid atau hilang ditolak');
    coverageCheck($model->save_supervisor($id, ['1'], []) !== null, 'Data cakupan awal tidak valid ditolak');
    $listing = array_values(array_filter($model->supervisors(), function($row) use ($id) { return (int)$row['id'] === (int)$id; }))[0];
    coverageCheck($listing['coverage_ids'] === [13,15], 'Daftar konfigurasi menampilkan pilihan yang tersimpan');
    coverageCheck($conn->get_where('tb_karyawan', ['id' => $id])->row_array()['wilayah_id'] === '13,15', 'Semua permintaan invalid mempertahankan data');
} finally { $conn->trans_rollback(); }
coverageCheck($conn->get_where('tb_karyawan', ['id' => $id])->row_array()['wilayah_id'] === $original, 'Perubahan uji di-rollback');
