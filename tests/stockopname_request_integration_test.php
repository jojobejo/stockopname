<?php
// Actual controller -> model -> database request writes, always rolled back. No DDL.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__.'/../system/');
define('APPPATH', __DIR__.'/../application/');
define('ENVIRONMENT', 'testing');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message, $code = 500) { throw new RuntimeException($message, $code); }
class CI_Model { public $db; }
class CI_Controller {}
require APPPATH.'config/database.php';
require BASEPATH.'database/DB.php';
require APPPATH.'models/admin/M_Stockopname.php';
require APPPATH.'controllers/admin/C_Stockopname.php';
class RequestIntegrationModel extends M_Stockopname {
    public function ensure_master_code_columns() { return true; }
    public function ensure_manual_tables() { return true; }
    public function wilayah_by_id($id) { return $id===7 ? ['id'=>7] : null; }
}
class RequestIntegrationInput {
    public $values=[];
    public function post($key=null, $filter=true) { return $key===null ? $this->values : ($this->values[$key] ?? null); }
}
class RequestIntegrationSession {
    public function userdata($key) { return ['logged_in'=>true,'jobdesk'=>'STOCKOPNAME','tim'=>1,'wilayah'=>7,'nama'=>'Request integration test'][$key] ?? null; }
}
class RequestIntegrationOutput {
    public $result;
    public function set_content_type($type) { return $this; }
    public function set_output($value) { $this->result=json_decode($value,true); return $this; }
}
function requestCheck($ok,$message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: '.$message.PHP_EOL; }
$config=$db['default']; $config['db_debug']=false;
$conn=DB($config,true);
foreach (['stockopname_master_item','stockopname_master_qty_zero','stockopname_master_manual_item'] as $table) {
    $status=$conn->query('SHOW TABLE STATUS WHERE Name = ?',[$table])->row_array();
    requestCheck($status && $status['Engine']==='InnoDB','Rollback tersedia untuk '.$table);
}
$model=new RequestIntegrationModel(); $model->db=$conn;
$controller=(new ReflectionClass('C_Stockopname'))->newInstanceWithoutConstructor();
$controller->stockopname=$model;
$controller->input=new RequestIntegrationInput();
$controller->session=new RequestIntegrationSession();
$controller->output=new RequestIntegrationOutput();
$code='__REQ_'.bin2hex(random_bytes(5)); $name='Request Test '.$code;
$insertedIds=[];
$conn->trans_begin();
try {
    foreach ([['2028-01-01','LOT-A'],['2028-01-01','LOT-B']] as $fixture) {
        requestCheck($conn->insert('stockopname_master_item',['kode_barang'=>$code,'nama_barang'=>$name,'expired_date'=>$fixture[0],'no_lot'=>$fixture[1],'dimensi'=>24])!==false,'Fixture master utama');
    }
    foreach (['2028-01-01','2028-02-01'] as $date) {
        requestCheck($conn->insert('stockopname_master_qty_zero',['kode_barang'=>$code.'Z','nama_barang'=>$name,'expired_date'=>$date,'qty_lot'=>0,'p'=>2,'l'=>3,'t'=>3,'created_by'=>'request-test','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')])!==false,'Fixture master qty 0');
    }
    $options=$model->manual_combined_barang_options($code);
    requestCheck(count($options['results'])===1,'Pilihan nama gabungan tidak duplikat');
    $selection=$options['results'][0]['id'];
    $controller->input->values=['kode_barang'=>$selection];
    $controller->ajax_manual_expired();
    $dates=array_column($controller->output->result['data'],'expired_date');
    requestCheck($controller->output->result['status'] && $dates===['2028-01-01','2028-02-01'],'Endpoint expired date menghapus duplikat lintas lot dan kedua master');
    foreach ([['01/01/2028',null,'2028-01-01',$code,24],['01/02/2028','MANIPULASI','2028-02-01',$code.'Z',18],['15/03/2029',null,'2029-03-15',$code,24]] as $fixture) {
        $controller->input->values=['request_kode_barang'=>$selection,'request_expired_date'=>$fixture[0],'qty_box'=>'2','qty_pcs'=>'3'];
        if ($fixture[1]!==null) $controller->input->values['request_no_lot']=$fixture[1];
        $controller->ajax_request_save();
        requestCheck($controller->output->result['status'],'Controller menyimpan request tanggal '.$fixture[0]);
        $id=(int)$controller->output->result['data']['id']; $insertedIds[]=$id;
        $saved=$conn->where('id',$id)->get('stockopname_master_manual_item')->row_array();
        requestCheck($saved && $saved['expired_date']===$fixture[2] && $saved['no_lot']==='0' && $saved['status']==='Request Master Item','Database menyimpan tanggal benar, antrean request, lot otomatis 0');
        requestCheck($saved['kode_barang']===$fixture[3] && (int)$saved['dimensi']===$fixture[4] && (int)$saved['qty']===(2*$fixture[4]+3),'Kode, dimensi dan jumlah tersimpan sesuai sumber');
    }
    $controller->input->values=['request_kode_barang'=>$selection,'request_expired_date'=>'31/02/2029','qty_box'=>'1','qty_pcs'=>'0'];
    $controller->ajax_request_save();
    requestCheck(!$controller->output->result['status'],'Tanggal kalender tidak valid ditolak');
} finally { $conn->trans_rollback(); }
foreach ($insertedIds as $id) requestCheck(!$conn->where('id',$id)->get('stockopname_master_manual_item')->row_array(),'Data antrean uji sudah di-rollback');
requestCheck(!$conn->like('kode_barang',$code,'after')->get('stockopname_master_item')->result_array(),'Fixture master utama sudah di-rollback');
requestCheck(!$conn->like('kode_barang',$code,'after')->get('stockopname_master_qty_zero')->result_array(),'Fixture master qty 0 sudah di-rollback');
$conn->close();
