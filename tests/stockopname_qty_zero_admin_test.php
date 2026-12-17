<?php
// Extends real controller/database request verification with qty-zero admin list coverage.
require __DIR__.'/stockopname_request_integration_test.php';
require APPPATH.'models/admin/M_Stockopname_qty_zero.php';
class QtyZeroAdminInput extends RequestIntegrationInput {
    public $query=[];
    public function get($key,$filter=true) { return $this->query[$key] ?? null; }
}
class QtyZeroAdminSession {
    public $role='SUPERADMIN';
    public function userdata($key) { return ['logged_in'=>true,'jobdesk'=>$this->role,'username'=>$this->role==='SUPERADMIN' ? 'superadmin' : 'tester'][$key] ?? null; }
}
class QtyZeroAdminLoader { public function model($name,$alias) {} }
$conn=DB($config,true);
$zero=new M_Stockopname_qty_zero(); $zero->db=$conn;
$controller->qty_zero=$zero;
$controller->load=new QtyZeroAdminLoader();
$controller->input=new QtyZeroAdminInput();
$controller->session=new QtyZeroAdminSession();
$code='__Q0_ADMIN_'.bin2hex(random_bytes(5));
$rows=[];
for ($i=0;$i<52;$i++) $rows[]=['kode_barang'=>$code,'nama_barang'=>'Pagination '.$code,'expired_date'=>(new DateTime('2030-01-01'))->modify('+'.$i.' days')->format('Y-m-d'),'p'=>2,'l'=>3,'t'=>4];
$conn->trans_begin();
try {
    requestCheck($zero->import_rows($rows,'admin-test'),'Fixture 52 baris berhasil diimpor');
    $controller->input->query=['q'=>$code,'page'=>1];
    $controller->ajax_qty_zero_list(); $first=$controller->output->result;
    requestCheck($first['status'] && count($first['data']['rows'])===50 && $first['data']['more'] && $first['data']['page']===1,'Daftar Superadmin menampilkan 50 baris dan tombol halaman berikutnya');
    $controller->input->query['page']=2;
    $controller->ajax_qty_zero_list(); $second=$controller->output->result;
    requestCheck($second['status'] && count($second['data']['rows'])===2 && !$second['data']['more'],'Halaman kedua menampilkan sisa 2 baris');
    requestCheck(count(array_unique(array_merge(array_column($first['data']['rows'],'id'),array_column($second['data']['rows'],'id'))))===52,'Pagination tidak mengulang atau melewatkan baris');
    requestCheck(count($zero->rows($code))===52,'Sumber export memuat seluruh hasil pencarian tanpa batas halaman');
    $controller->input->query=['q'=>$code.'-tidak-ada','page'=>1];
    $controller->ajax_qty_zero_list();
    requestCheck($controller->output->result['status'] && !$controller->output->result['data']['rows'],'Pencarian tanpa hasil mengembalikan daftar kosong');
    foreach (['ADMIN_STOCKOPNAME','STOCKOPNAME','SUPERVISOR_OPNAME'] as $role) {
        $controller->session->role=$role;
        foreach (['ajax_qty_zero_list','ajax_qty_zero_import','qty_zero_template','qty_zero_export'] as $method) {
            $denied=false; try { $controller->$method(); } catch (RuntimeException $e) { $denied=$e->getCode()===403; }
            requestCheck($denied,'Akses '.$method.' ditolak untuk '.$role);
        }
    }
} finally { $conn->trans_rollback(); }
requestCheck(!$zero->rows($code),'Seluruh fixture admin qty 0 sudah di-rollback');
$conn->close();
