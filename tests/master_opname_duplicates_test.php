<?php
if (PHP_SAPI !== 'cli') { exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
class CI_Model {}
require APPPATH . 'models/admin/M_Stockopname_duplicates.php';
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
$model = new M_Stockopname_duplicates();
$model->db = DB(array_merge($db['default'], ['db_debug' => false]), true);
$temp = 'test_master_duplicates';
$model->db->query("CREATE TEMPORARY TABLE $temp LIKE stockopname_master_item");
$property = new ReflectionProperty($model, 'table');
$property->setAccessible(true);
$property->setValue($model, $temp);
function check($ok, $label) { if (!$ok) { throw new RuntimeException($label); } echo "PASS: $label\n"; }
function insertRow($model, $id, $name = 'Barang A', $qty = 5, $date = '2028-01-01') {
    $model->db->insert('test_master_duplicates', ['id' => $id, 'kode_barang' => 'CODE-' . $id,
        'nama_barang' => $name, 'qty' => $qty, 'expired_date' => $date, 'no_lot' => 'LOT-' . $id]);
}
foreach ([1,2,3] as $id) { insertRow($model, $id); }
insertRow($model, 4, 'Barang A', 6);
insertRow($model, 5, 'Barang A', 5, '2029-01-01');
insertRow($model, 6, 'barang A');
insertRow($model, 7, 'Barang A ');
insertRow($model, 8, 'Zero', 0);
insertRow($model, 9, 'Zero', 0);
$list = $model->listing(99);
check($list['total'] === 2 && count($list['groups'][0]['members']) === 3 && $list['page'] === 1, 'Exact matching, zero qty, pagination clamp');
check(!$model->resolve(2, [1,2], 'tester')['status'] && $model->db->count_all($temp) === 9, 'Stale group rejected without deletion');
check(!$model->resolve(4, [1,2,3], 'tester')['status'], 'Keeper outside group rejected');
$result = $model->resolve(2, [1,2,3], 'tester');
check($result['status'] && $result['data']['deleted'] === 2, 'Three duplicates reduced to one');
$kept = $model->db->where('id', 2)->get($temp)->row_array();
check($kept['kode_barang'] === 'CODE-2' && (int)$kept['qty'] === 5, 'Selected keeper and qty preserved');
check($model->db->count_all($temp) === 7 && $model->listing()['total'] === 1, 'Different names, qty and expiry untouched');
check(!$model->resolve(2, [1,2,3], 'tester')['status'], 'Repeated deletion rejected');
for ($i = 20; $i < 44; $i++) { insertRow($model, $i, 'Group ' . (int)floor($i / 2)); }
$first = $model->listing(); $second = $model->listing(2);
check($first['total'] === 13 && count($first['groups']) === 10 && count($second['groups']) === 3, 'Group pagination');
$plan = $model->bulk_plan();
check($plan['groups'] === 13 && $plan['deleted'] === 13, 'Bulk preview counts all pages and zero qty');
insertRow($model, 50, 'Zero', 0);
check(!$model->resolve_all($plan['fingerprint'], 'tester')['status'] && $model->db->count_all($temp) === 32, 'Changed bulk count rejected without deletion');
$model->db->where('id', 50)->delete($temp);
$model->db->where('id', 4)->update($temp, ['nama_barang' => 'Changed unique']);
check(!$model->resolve_all($plan['fingerprint'], 'tester')['status'] && $model->db->count_all($temp) === 31, 'Master change with same duplicate count rejected');
$plan = $model->bulk_plan();
$result = $model->resolve_all($plan['fingerprint'], 'tester');
check($result['status'] && $result['data']['deleted'] === 13 && $result['data']['groups'] === 13, 'Bulk deletes exact preview count across pages');
check($model->bulk_plan()['deleted'] === 0 && $model->db->count_all($temp) === 18, 'Bulk leaves exactly one row per group');
$ids = array_map('intval', array_column($model->db->select('id')->get($temp)->result_array(), 'id'));
check(in_array(8, $ids, true) && !in_array(9, $ids, true) && in_array(20, $ids, true) && !in_array(21, $ids, true), 'Bulk keeps smallest IDs');
check(in_array(4, $ids, true) && in_array(5, $ids, true) && in_array(6, $ids, true) && in_array(7, $ids, true), 'Bulk preserves unique rows and case/space/qty/expiry differences');
check(!$model->resolve_all($plan['fingerprint'], 'tester')['status'], 'Bulk replay rejects old plan');
$empty = $model->bulk_plan();
check(!$model->resolve_all($empty['fingerprint'], 'tester')['status'], 'No duplicates is a safe no-op');
$batch = [];
for ($i = 100; $i < 1102; $i++) {
    $batch[] = ['id' => $i, 'kode_barang' => 'B-' . $i, 'nama_barang' => 'Batch ' . (int)floor($i / 2),
        'qty' => -2, 'expired_date' => '2029-01-01', 'no_lot' => ''];
}
$model->db->insert_batch($temp, $batch);
$plan = $model->bulk_plan();
class FailingBulkDatabase {
    private $db; private $deletes = 0;
    public function __construct($db) { $this->db = $db; }
    public function __call($name, $args) {
        if ($name === 'delete' && ++$this->deletes === 2) { return false; }
        $result = $this->db->$name(...$args);
        return $result === $this->db ? $this : $result;
    }
}
$realDb = $model->db; $model->db = new FailingBulkDatabase($realDb);
$failed = $model->resolve_all($plan['fingerprint'], 'tester'); $model->db = $realDb;
check(!$failed['status'] && $model->db->count_all($temp) === 1020 && $model->bulk_plan()['deleted'] === 501, 'Second delete chunk failure rolls back all earlier deletions');
$result = $model->resolve_all($plan['fingerprint'], 'tester');
check($result['status'] && $result['data']['deleted'] === 501 && $model->bulk_plan()['deleted'] === 0, 'Bulk handles multiple delete chunks and negative qty');
check($model->db->count_all($temp) === 519 && (int)$model->db->where('id', 100)->get($temp)->row()->qty === -2, 'Chunked bulk preserves keepers and quantities');
$model->db->query("DROP TEMPORARY TABLE $temp");
$model->db->close();

class CI_Controller {}
require APPPATH . 'controllers/admin/C_Stockopname.php';
class FakeDuplicateOutput {
    public $code = 200; public $body;
    public function set_status_header($code) { $this->code = $code; return $this; }
    public function set_content_type($value) { return $this; }
    public function set_output($value) { $this->body = json_decode($value, true); return $this; }
}
class FakeDuplicateSession {
    public $user = 'admin';
    public $values = [];
    public function userdata($key) { return $this->values[$key] ?? ['username' => $this->user, 'master_action_token' => 'valid-token'][$key] ?? ''; }
    public function set_userdata($key, $value) { $this->values[$key] = $value; }
    public function unset_userdata($key) { unset($this->values[$key]); }
}
class FakeDuplicateInput {
    public $verb = 'POST'; public $token = 'invalid-token';
    public $previewToken = '';
    public function method($upper) { return $this->verb; }
    public function post($key, $x = false) { return $key === 'preview_token' ? $this->previewToken : $this->token; }
}
$controller = (new ReflectionClass('C_Stockopname'))->newInstanceWithoutConstructor();
$controller->session = new FakeDuplicateSession();
$controller->input = new FakeDuplicateInput();
foreach (['ajax_master_duplicates_list', 'ajax_master_duplicates_resolve', 'ajax_master_duplicates_bulk_preview', 'ajax_master_duplicates_bulk_resolve'] as $method) {
    $controller->output = new FakeDuplicateOutput(); $controller->$method();
    check($controller->output->code === 403 && !$controller->output->body['status'], 'Non-superadmin denied: ' . $method);
}
$controller->session->user = 'superadmin';
foreach (['POST', 'GET'] as $verb) {
    $controller->input->verb = $verb; $controller->output = new FakeDuplicateOutput();
    $controller->input->token = $verb === 'GET' ? 'valid-token' : 'invalid-token';
    foreach (['ajax_master_duplicates_resolve', 'ajax_master_duplicates_bulk_resolve'] as $method) {
        $controller->$method();
        check($controller->output->code === 403, 'Invalid token or method denied: ' . $verb . '/' . $method);
    }
}
class FakeBulkLoader { public function model($name, $alias) {} }
class FakeBulkModel {
    public $calls = 0;
    public function bulk_plan() { return ['fingerprint' => 'snapshot', 'groups' => 2, 'deleted' => 3]; }
    public function resolve_all($fingerprint, $actor) { $this->calls++; return ['status' => $fingerprint === 'snapshot' && $actor === 'superadmin', 'message' => 'done']; }
}
$controller->load = new FakeBulkLoader(); $controller->duplicates = new FakeBulkModel();
$controller->input->verb = 'POST'; $controller->input->token = 'valid-token';
$controller->ajax_master_duplicates_bulk_resolve();
check(!$controller->output->body['status'] && !$controller->duplicates->calls, 'Bulk requires preview before deletion');
$controller->ajax_master_duplicates_bulk_preview();
check($controller->output->body['data']['deleted'] === 3 && $controller->output->body['data']['groups'] === 2, 'Controller preview returns exact confirmation counts');
$controller->input->previewToken = 'wrong'; $controller->ajax_master_duplicates_bulk_resolve();
check(!$controller->output->body['status'] && !$controller->duplicates->calls, 'Wrong preview token rejected');
$preview = $controller->session->values['master_duplicates_bulk'];
$controller->input->previewToken = $preview['token'];
$controller->session->values['master_duplicates_bulk']['expires'] = time() - 1;
$controller->ajax_master_duplicates_bulk_resolve();
check(!$controller->output->body['status'] && !$controller->duplicates->calls, 'Expired preview rejected');
$controller->session->values['master_duplicates_bulk'] = $preview;
$controller->ajax_master_duplicates_bulk_resolve();
check($controller->output->body['status'] && $controller->duplicates->calls === 1, 'Confirmed bulk executes and consumes preview');
$controller->ajax_master_duplicates_bulk_resolve();
check(!$controller->output->body['status'] && $controller->duplicates->calls === 1, 'Consumed confirmation cannot be replayed');
