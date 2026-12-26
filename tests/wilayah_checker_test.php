<?php
// Real model/database integration; temporary edits are always rolled back.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message, $code = 500) { throw new RuntimeException($message, $code); }
class CI_Model { public $db; }
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/master/M_Wilayah.php';
require APPPATH . 'models/M_Auth.php';
function wilayahCheck($ok, $message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: ' . $message . PHP_EOL; }
$connection = DB($db['default'], true);
$model = new M_Wilayah(); $model->db = $connection;
$auth = new M_Auth(); $auth->db = $connection;
$roster = json_decode(file_get_contents(__DIR__ . '/../database/seeds/wilayah_checker_20261216.json'), true);
$seen = []; $count = 0;
$usernameOverrides = json_decode(file_get_contents(__DIR__ . '/../database/seeds/opname_username_overrides.json'), true);
foreach ($roster as [$id, $location, $one, $two]) {
    $saved = $connection->get_where('tb_wilayah', ['id' => $id])->row_array();
    wilayahCheck($saved['nama_wilayah'] === $location, 'Nama lokasi #' . $id);
    foreach ([1 => $one, 2 => $two] as $team => $name) {
        $base = strtolower($name); $username = isset($seen[$base]) ? $base . '_w' . $id : $base; $seen[$base] = true;
        $username = $usernameOverrides[$id . ':' . $team] ?? $username;
        $candidates = $auth->get_auth_candidates($username);
        $user = $candidates[0] ?? null;
        wilayahCheck(count($candidates) === 1 && $user && $auth->verify_password('1234', $user->password)
            && !$auth->verify_password('wrong', $user->password) && $user->password !== '1234'
            && $auth->validate_local_account_eligibility($user)['valid'] && $user->jobdesk === 'STOCKOPNAME'
            && (int)$user->tim === $team && (int)$user->wilayah === $id && $user->username === strtolower($user->username), 'Akun, password, role, tim dan wilayah: ' . $username);
        $count++;
    }
}
wilayahCheck($count === 30, '30 penugasan sesuai gambar');
$connection->trans_begin();
try {
    wilayahCheck($model->save('1', 'Lokasi Uji ' . bin2hex(random_bytes(6))) === null, 'Ubah nama lokasi');
    wilayahCheck($model->save('1', $roster[1][1]) !== null, 'Tolak nama lokasi duplikat');
    wilayahCheck($model->save('-1', 'Invalid') !== null && $model->save('999999999', 'Invalid') !== null, 'Tolak ID tidak valid dan tidak ditemukan');
    wilayahCheck($model->save('1', '') !== null && $model->save('1', str_repeat('a', 101)) !== null, 'Tolak nama kosong dan terlalu panjang');
    $name = '__WILAYAH_TEST_' . bin2hex(random_bytes(6));
    wilayahCheck($model->save('', $name) === null, 'Tambah lokasi baru');
    wilayahCheck($model->save('', strtolower($name)) !== null, 'Tolak duplikat tanpa membedakan kapital');
    $rows = $model->all();
    $wilayah15 = array_values(array_filter($rows, function($r) { return (int)$r['id'] === 15; }))[0];
    wilayahCheck(in_array('anam15', array_column($wilayah15['tim_1'], 'username')) && in_array('lia15', array_column($wilayah15['tim_2'], 'username')), 'Daftar checker dikelompokkan menurut tim dan lokasi');
} finally { $connection->trans_rollback(); }
echo "Selesai; perubahan uji di-rollback.\n";
