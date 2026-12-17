<?php
// Exercises the real dashboard controller without connecting to the stock database.
define('BASEPATH', __DIR__);
class CI_Controller {}
require __DIR__ . '/../application/controllers/admin/C_Stockopname.php';
class PalletSession {
    public $values;
    public function userdata($key) { return $this->values[$key] ?? null; }
}
class PalletLoader {
    public $dashboard;
    public function view($view, $data = []) {
        if ($view === 'content/admin/stockopname_dashboard.php') $this->dashboard = $data;
    }
}
class PalletStock {
    public function pending_summary() { return []; }
}
$controller = (new ReflectionClass('C_Stockopname'))->newInstanceWithoutConstructor();
$controller->session = new PalletSession();
$controller->load = new PalletLoader();
$controller->stockopname = new PalletStock();
$cases = [
    ['admin', 'ADMIN', true],
    ['superadmin', '', true],
    ['tester', 'SUPERADMIN', true],
    ['tester', 'ADMIN_STOCKOPNAME', true],
    ['tester', 'admin stockopname', true],
    ['admin1', 'ADMIN', false],
    ['stockopname', 'ADMIN_STOCKOPNAME_LOGISTIK', false],
    ['admin', 'ADMIN_STOCKOPNAME_LOGISTIK', false],
    ['tester', 'STOCKOPNAME', false],
    ['tester', 'SUPERVISOR_OPNAME', false],
    ['tester', 'ADMIN', false],
];
foreach ($cases as [$username, $role, $allowed]) {
    $controller->session->values = ['username' => $username, 'jobdesk' => $role];
    $controller->index();
    if ($controller->load->dashboard['can_view_pallet_3d'] !== $allowed) {
        throw new RuntimeException('Unexpected pallet visibility: ' . $username . '/' . $role);
    }
    echo 'PASS ' . $username . '/' . $role . ': ' . ($allowed ? 'visible' : 'hidden') . PHP_EOL;
}
// Verify that the flag actually gates the private view, not only its controls.
$dashboard = file_get_contents(__DIR__ . '/../application/views/content/admin/stockopname_dashboard.php');
if (!preg_match('/if \(!empty\(\$can_view_pallet_3d\)\).*?stockopname_pallet_3d.*?endif/s', $dashboard)) {
    throw new RuntimeException('Missing server-side gate for the pallet view');
}
echo 'PASS server-side gate for entire pallet panel' . PHP_EOL;
