<?php
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
class CI_Model { public $db; }
class CI_Controller {}
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/admin/M_Stockopname.php';
require APPPATH . 'controllers/admin/C_Stockopname.php';
class SupervisorCoverageSession {
    public $id;
    public function userdata($key) { return $key === 'id_karyawan' ? $this->id : null; }
}
$conn = DB($db['default'], true);
$model = new M_Stockopname(); $model->db = $conn;
$controller = (new ReflectionClass('C_Stockopname'))->newInstanceWithoutConstructor();
$controller->stockopname = $model;
$controller->session = new SupervisorCoverageSession();
$method = new ReflectionMethod($controller, 'supervisor_profile_and_wilayah_ids');
$method->setAccessible(true);
$scopes = [[1,2,3,4], [5,6,7], [8,9,10], [11,12,13], [], [], [14,15]];
$covered = [];
foreach (array_merge($scopes, [range(1,15)]) as $index => $expected) {
    $username = $index < 7 ? 'supervisor' . ($index + 1) : 'supervisor';
    $user = $conn->get_where('tb_karyawan', ['username' => $username])->row_array();
    if (!$user) throw new RuntimeException('Akun tidak ditemukan: ' . $username);
    $controller->session->id = (int)$user['id'];
    [$profile, $actual] = $method->invoke($controller);
    if ($actual !== $expected || count($model->wilayah_by_ids($actual)) !== count($expected)) throw new RuntimeException('Cakupan salah: ' . $username);
    if (array_intersect($actual, [16,17])) throw new RuntimeException('Lokasi lama masih tercakup');
    if ($index < 7) $covered = array_merge($covered, $actual);
    echo 'PASS: ' . $username . ' -> ' . implode(',', $actual) . PHP_EOL;
}
sort($covered);
if ($covered !== range(1,15)) throw new RuntimeException('Ada lokasi terlewat atau bertumpuk');
echo "PASS: 15 lokasi tercakup tepat satu supervisor area; admin mencakup semuanya.\n";
