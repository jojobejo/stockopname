<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message, $code = 500) { throw new RuntimeException($message, $code); }
function redirect($url) { $GLOBALS['checker_redirect'] = $url; }
class CI_Model { public $db; }
class CI_Controller {}
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/master/M_Wilayah.php';
require APPPATH . 'models/M_Auth.php';
require APPPATH . 'controllers/master/C_Wilayah.php';
require APPPATH . 'controllers/Auth.php';
class CheckerConfigInput {
    public $values = [];
    public function method($upper) { return 'POST'; }
    public function post($key) { return $this->values[$key] ?? null; }
}
class CheckerConfigSession {
    public $flash = [];
    public function userdata($key) { return $key === 'wilayah_action_token' ? 'checker-test-token' : null; }
    public function set_flashdata($key, $value) { $this->flash[$key] = $value; }
}
function checkerCheck($ok, $message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: ' . $message . PHP_EOL; }
$conn = DB($db['default'], true);
$model = new M_Wilayah(); $model->db = $conn;
$controller = (new ReflectionClass('C_Wilayah'))->newInstanceWithoutConstructor();
$controller->wilayahModel = $model; $controller->input = new CheckerConfigInput(); $controller->session = new CheckerConfigSession();
$before = $conn->get_where('tb_karyawan', ['username' => 'dewi'])->row_array();
$supervisor = $conn->get_where('tb_karyawan', ['username' => 'supervisor6'])->row_array();
$id = (string)$before['id'];
$team = (int)$before['tim'] === 1 ? 2 : 1;
$location = (int)$before['wilayah'] === 15 ? 14 : 15;
$conn->trans_begin();
try {
    $controller->input->values = ['action_token' => 'checker-test-token', 'checker_id' => $id, 'tim' => (string)$team, 'wilayah' => (string)$location, 'original_tim' => $before['tim'], 'original_wilayah' => $before['wilayah'], 'jobdesk' => 'SUPERADMIN', 'password' => 'must-be-ignored'];
    $controller->save_checker();
    $after = $conn->get_where('tb_karyawan', ['id' => $id])->row_array();
    checkerCheck((int)$after['tim'] === $team && (int)$after['wilayah'] === $location && isset($controller->session->flash['wilayah_success']) && $GLOBALS['checker_redirect'] === 'master/wilayah#penugasan-checker', 'Controller menyimpan tim dan wilayah checker');
    foreach ($before as $field => $value) {
        if (!in_array($field, ['tim','wilayah','updated_at'], true) && $after[$field] !== $value) throw new RuntimeException('Kolom lain berubah: ' . $field);
    }
    checkerCheck(true, 'Password, username, role dan data akun lain tidak berubah');
    $rows = $model->all();
    $target = array_values(array_filter($rows, function($row) use ($location) { return (int)$row['id'] === $location; }))[0];
    checkerCheck(in_array('dewi', array_column($target['tim_' . $team], 'username'), true), 'Tabel lokasi dan checker mengikuti penugasan terbaru');
    $authModel = new M_Auth(); $authModel->db = $conn;
    $user = $authModel->get_tb_karyawan_user('dewi');
    $authController = (new ReflectionClass('Auth'))->newInstanceWithoutConstructor();
    $sessionMethod = new ReflectionMethod($authController, 'build_session_payload'); $sessionMethod->setAccessible(true);
    $session = $sessionMethod->invoke($authController, $user);
    checkerCheck((int)$session['tim'] === $team && (int)$session['wilayah'] === $location, 'Login baru memakai tim dan wilayah terbaru');
    checkerCheck($model->save_checker($id, $team, $location, $team, $location) === null, 'Simpan ulang penugasan yang sama berhasil');
    checkerCheck($model->save_checker($id, 1, 1, $before['tim'], $before['wilayah']) !== null, 'Formulir usang tidak menimpa penugasan baru');
    foreach ([null, [], '0', '3', '-1', '1.5', true] as $invalid) checkerCheck($model->save_checker($id, $invalid, $location, $team, $location) !== null, 'Tim invalid ditolak');
    foreach ([null, [], '0', '-1', '999999999', '1.5'] as $invalid) checkerCheck($model->save_checker($id, $team, $invalid, $team, $location) !== null, 'Wilayah invalid atau tidak ditemukan ditolak');
    checkerCheck($model->save_checker((string)$supervisor['id'], 1, 1, $supervisor['tim'], $supervisor['wilayah']) !== null, 'Akun supervisor tidak bisa diubah sebagai checker');
    checkerCheck($model->save_checker('999999999', 1, 1, 0, 0) !== null && $model->save_checker([], 1, 1, 0, 0) !== null, 'ID checker salah atau tidak ditemukan ditolak');
    checkerCheck($model->save_checker($id, $team, $location, null, $location) !== null, 'Data penugasan awal wajib valid');
    $saved = $conn->get_where('tb_karyawan', ['id' => $id])->row_array();
    checkerCheck((int)$saved['tim'] === $team && (int)$saved['wilayah'] === $location, 'Permintaan invalid tidak mengubah penugasan');
    $newUsername = 'ck_test_' . bin2hex(random_bytes(6));
    $controller->input->values = ['action_token' => 'checker-test-token', 'nm_karyawan' => 'Checker Test', 'username' => strtoupper($newUsername), 'tim' => '2', 'wilayah' => '15', 'password' => 'injected', 'jobdesk' => 'SUPERADMIN', 'akses_lv' => 1];
    $controller->create_checker();
    $newUser = $conn->get_where('tb_karyawan', ['username' => $newUsername])->row_array();
    checkerCheck($newUser && $newUser['username'] === $newUsername && password_verify('1234', $newUser['password']) && !password_verify('injected', $newUser['password']), 'Tambah akun menormalkan username dan memakai hash password default 1234');
    checkerCheck($newUser['jobdesk'] === 'STOCKOPNAME' && (int)$newUser['akses_lv'] === 2 && (int)$newUser['status'] === 1 && (int)$newUser['tim'] === 2 && (int)$newUser['wilayah'] === 15 && strlen($newUser['nik']) <= 25, 'Role, status dan penugasan akun baru sesuai batas server');
    $authenticated = $authModel->get_tb_karyawan_user($newUsername);
    checkerCheck($authModel->validate_local_account_eligibility($authenticated)['valid'], 'Akun baru memenuhi persyaratan login aplikasi');
    $payload = ['nm_karyawan' => 'Checker Test', 'username' => strtoupper($newUsername), 'tim' => '2', 'wilayah' => '15'];
    checkerCheck($model->create_checker($payload)['error'] !== null, 'Username duplikat beda kapital ditolak');
    $accountCount = $conn->count_all('tb_karyawan');
    foreach ([['username','bad name'], ['username',''], ['username',str_repeat('x',51)], ['nm_karyawan',''], ['nm_karyawan',[]], ['tim','3'], ['tim',true], ['wilayah','999999999'], ['wilayah',[]]] as [$key,$value]) {
        $invalid = $payload; $invalid['username'] = $newUsername . '_new'; $invalid[$key] = $value;
        checkerCheck($model->create_checker($invalid)['error'] !== null, 'Tambah akun menolak isian invalid: ' . $key);
    }
    checkerCheck($conn->count_all('tb_karyawan') === $accountCount, 'Payload invalid tidak membuat akun');
    $controller->input->values = ['action_token' => 'checker-test-token', 'nm_karyawan' => 'Draft Tetap', 'username' => $newUsername, 'tim' => '1', 'wilayah' => '1'];
    $controller->create_checker();
    checkerCheck(isset($controller->session->flash['checker_draft']) && $controller->session->flash['checker_draft']['nm_karyawan'] === 'Draft Tetap', 'Isian dipertahankan saat tambah akun gagal');
} finally { $conn->trans_rollback(); }
$restored = $conn->get_where('tb_karyawan', ['id' => $id])->row_array();
checkerCheck($restored === $before, 'Semua perubahan uji di-rollback');
checkerCheck($conn->get_where('tb_karyawan', ['username' => $newUsername])->num_rows() === 0, 'Akun uji baru di-rollback');
