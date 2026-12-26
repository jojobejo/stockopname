<?php
// All database fixtures are rolled back by the surrounding transaction.
require __DIR__ . '/stockopname_pending_import_test.php';
// The required suite closes its connection after its own verification.
$conn = DB($config, true); $model = new PendingImportTestModel(); $model->db = $conn;
class CI_Controller {}
require APPPATH . 'controllers/admin/C_Stockopname.php';
class PendingNameInput {
    public $values;
    public function post($key = null, $filter = true) { return $key === null ? $this->values : ($this->values[$key] ?? null); }
}
class PendingNameOutput {
    public $result;
    public function set_content_type($type) { return $this; }
    public function set_output($value) { $this->result = json_decode($value, true); return $this; }
}
class PendingNameSession { public function userdata($key) { return 'pending-name-test'; } }
function pendingPrivate($model, $method, array $args = []) {
    $reflection = new ReflectionMethod('M_Stockopname', $method); $reflection->setAccessible(true);
    return $reflection->invokeArgs($model, $args);
}
$marker = '__PN_' . bin2hex(random_bytes(5)); $name = 'Pending Name ' . $marker; $date = '2028-02-29';
$baseline = $model->pending_summary();
$controller = (new ReflectionClass('C_Stockopname'))->newInstanceWithoutConstructor();
$controller->stockopname = $model; $controller->input = new PendingNameInput();
$controller->output = new PendingNameOutput(); $controller->session = new PendingNameSession();
$conn->trans_begin();
try {
    $ids = [];
    foreach ([[$marker . 'A', 'LOT-A'], [$marker . 'B', 'LOT-B']] as $info) {
        pendingCheck($conn->insert('stockopname_master_item', ['kode_barang' => $info[0], 'nama_barang' => $name, 'expired_date' => $date, 'no_lot' => $info[1], 'dimensi' => 10, 'qty' => 100]), 'Master berbeda kode dan lot tersedia');
        $ids[] = (int)$conn->insert_id();
    }
    $row = ['source_row' => 2, 'kd_do' => $marker . 'F1', 'tgl_transaksi' => '2026-12-26', 'kode_barang' => 'DIFFERENT-CODE', 'nama_barang' => '  ' . strtolower($name) . '*  ', 'expired_date' => $date, 'no_lot' => 'INFO-LOT', 'qty' => 12, 'qty_pcs' => 2, 'qty_box' => 1];
    $result = $model->import_pending([$row], 'test');
    pendingCheck($result['status'] && $result['data']['unmatched'] === 0, 'Impor cocok nama ternormalisasi meskipun kode dan lot berbeda');
    $stored = $conn->where('kd_do', $row['kd_do'])->get('stockopname_pending')->row_array();
    pendingCheck($stored['kode_barang'] === 'DIFFERENT-CODE' && $stored['no_lot'] === 'INFO-LOT' && $stored['nama_barang'] === $row['nama_barang'], 'Kode, lot, dan nama sumber tetap disimpan');
    $duplicate = $row;
    pendingCheck($model->import_pending([$duplicate], 'test')['data']['skipped'] === 1, 'Baris persis sama di database dilewati');
    $fileA = $row; $fileA['kd_do'] .= 'FILE';
    $fileB = $fileA;
    pendingCheck($model->import_pending([$fileA, $fileB], 'test')['data']['skipped'] === 1, 'Baris persis sama dalam file dilewati');
    pendingCheck($conn->where('kd_do', $fileA['kd_do'])->count_all_results('stockopname_pending') === 1, 'Duplikat file menyimpan satu baris pertama');
    $conn->where('kd_do', $fileA['kd_do'])->delete('stockopname_pending');
    $unmatched = $row; $unmatched['kd_do'] = $marker . 'U1'; $unmatched['kode_barang'] = $marker . 'A'; $unmatched['nama_barang'] = $name . ' Different';
    $result = $model->import_pending([$unmatched], 'test');
    pendingCheck($result['status'] && $result['data']['unmatched'] === 1, 'Kode sama tidak mencocokkan nama yang berbeda');
    $wrongDate = $row; $wrongDate['kd_do'] = $marker . 'U2'; $wrongDate['expired_date'] = '2028-03-01';
    $result = $model->import_pending([$wrongDate], 'test');
    pendingCheck($result['status'] && $result['data']['unmatched'] === 1, 'Nama sama dengan expired berbeda belum cocok');
    $second = $row; $second['kd_do'] = $marker . 'F2'; $second['kode_barang'] = 'YET-ANOTHER'; $second['no_lot'] = 'LOT-C'; $second['nama_barang'] = $name;
    pendingCheck($model->import_pending([$second], 'test')['status'], 'Pending dari faktur lain ditambahkan ke kelompok yang sama');
    $controller->input->values = ['kd_do' => $marker . 'MANUAL', 'nama_barang' => $name, 'expired_date' => $date, 'kode_barang' => 'MANUAL-INFO', 'no_lot' => 'MANUAL-LOT', 'qty' => '12', 'qty_pcs' => '999', 'qty_box' => '999'];
    $controller->ajax_save_barang_pending();
    pendingCheck($controller->output->result['status'], 'Input manual cocok berdasarkan nama dan expired');
    $manual = $conn->where('kd_do', $marker . 'MANUAL')->get('stockopname_pending')->row_array();
    pendingCheck($manual['kode_barang'] === 'MANUAL-INFO' && $manual['no_lot'] === 'MANUAL-LOT', 'Input manual mempertahankan kode dan lot informasi');
    $summary = $model->pending_summary();
    pendingCheck($summary['unmatched_count'] === $baseline['unmatched_count'] + 2, 'Ringkasan belum cocok konsisten dengan hasil impor');
    pendingCheck($model->pending_count($marker, 'unmatched') === 2, 'Filter perlu dipetakan hanya menghitung nama/expired tanpa pasangan');
    $unmappedRows = $model->pending_rows($marker, 100, 0, 'unmatched');
    pendingCheck(count($unmappedRows) === 2 && !array_filter($unmappedRows, function($r) { return (int)$r['master_id'] > 0; }), 'Daftar filter perlu dipetakan konsisten dengan hitungan');
    $matchedCount = $model->pending_count($marker, 'matched');
    pendingCheck($matchedCount + 2 === $model->pending_count($marker), 'Semua status terbagi menjadi cocok dan perlu dipetakan tanpa duplikasi');
    pendingCheck(count($model->pending_rows($marker, 1, 1, 'unmatched')) === 1, 'Pagination diterapkan setelah filter status');
    pendingCheck($model->pending_count($marker . 'U1', 'unmatched') === 1 && $model->pending_count($marker . 'U1', 'matched') === 0, 'Pencarian dan status digabungkan dengan AND');
    pendingCheck($model->pending_count($marker, 'invalid') === $model->pending_count($marker), 'Status tidak dikenal memakai semua status');
    $list = $model->pending_rows($marker, 100);
    foreach ($list as $item) {
        $expectedMatch = in_array($item['kd_do'], [$row['kd_do'], $second['kd_do'], $marker . 'MANUAL'], true);
        pendingCheck(((int)$item['master_id'] > 0) === $expectedMatch, 'Status daftar konsisten dengan nama + expired: ' . $item['kd_do']);
    }
    $totals = $model->pending_totals_by_name($name);
    pendingCheck((int)$totals[$date]['qty'] === 36, 'Detail nama menjumlah semua kode/lot pada expired yang sama');
    $baseSql = pendingPrivate($model, 'base_query');
    $dashboard = $conn->query('SELECT * FROM (' . $baseSql . ') d WHERE d.nama_barang = ?', [$name])->result_array();
    pendingCheck(count($dashboard) === 1 && (int)$dashboard[0]['qty_pending'] === 36 && (int)$dashboard[0]['qty_sistem'] === 236, 'Dashboard menjumlah master 200 + pending 36 tepat sekali');
    $monitorSql = pendingPrivate($model, 'monitoring_master_lot_subquery');
    $monitor = $conn->query('SELECT * FROM (' . $monitorSql . ') d WHERE d.nama_barang = ?', [$name])->result_array();
    pendingCheck(count($monitor) === 1 && (int)$monitor[0]['qty_buku'] === 236, 'Monitoring sama dengan dashboard tanpa hitung ganda antar lot');
    $pageRows = $conn->where_in('id', $ids)->get('stockopname_master_item')->result_array();
    foreach ($pageRows as &$pageRow) $pageRow['catalog_id'] = 0; unset($pageRow);
    $enrich = new ReflectionMethod('M_Stockopname', 'enrich_master_barang_rows'); $enrich->setAccessible(true); $enrich->invokeArgs($model, [&$pageRows]);
    pendingCheck((int)$pageRows[0]['pending_qty'] === 36 && (int)$pageRows[1]['pending_qty'] === 36, 'Daftar Master Opname menampilkan total pending kelompok yang sama');
    pendingPrivate($model, 'master_barang_select', [true]);
    $heavy = $conn->where_in('id', $ids)->get()->result_array();
    pendingCheck(count($heavy) === 2 && (int)$heavy[0]['pending_qty'] === 36 && (int)$heavy[1]['pending_qty'] === 36, 'Query ekspor/detail Master Opname memakai total nama + expired');
    $conn->where('id', $ids[1])->update('stockopname_master_item', ['dimensi' => 20]);
    $conflict = $row; $conflict['kd_do'] = $marker . 'CONFLICT';
    pendingCheck($model->import_pending([$conflict], 'test')['status'], 'Qty diterima tanpa konversi dimensi kelompok');
    $conflict['qty_box'] = 0; $conflict['qty_pcs'] = $conflict['qty'];
    pendingCheck($model->import_pending([$conflict], 'test')['status'], 'PCS tetap dapat diimpor saat dimensi belum seragam');
    pendingCheck($conn->trans_status(), 'Transaksi uji konsistensi sehat');
} finally { $conn->trans_rollback(); }
pendingCheck($conn->like('kd_do', $marker)->count_all_results('stockopname_pending') === 0, 'Seluruh pending uji di-rollback');
pendingCheck($conn->like('nama_barang', $marker)->count_all_results('stockopname_master_item') === 0, 'Seluruh master uji di-rollback');
$conn->close();
