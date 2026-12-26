<?php
require __DIR__ . '/stockopname_manual_qr_database_test.php';
$conn = DB(array_merge($db['default'], ['db_debug'=>false]), true);
$conn->query('CREATE TEMPORARY TABLE zero_manage_master LIKE stockopname_master_item');
$references = ['zero_manage_opname','zero_manage_manual','zero_manage_request','zero_manage_pending'];
foreach ($references as $table) $conn->query('CREATE TEMPORARY TABLE '.$table.' (source_id INT, kode_barang VARCHAR(50), expired_date DATE, no_lot VARCHAR(100)) ENGINE=InnoDB');
$conn->query('CREATE TEMPORARY TABLE stockopname_zahir_qrlotexp (master_id INT) ENGINE=InnoDB');
$conn->query('CREATE TEMPORARY TABLE stockopname_recyclebin_input (original_source_id INT) ENGINE=InnoDB');
class CI_Controller {}
function show_error($message,$code=500,$title='') { throw new RuntimeException($message,$code); }
require APPPATH.'controllers/admin/C_Stockopname.php';
class ZeroManageModel extends M_Stockopname {
    public function ensure_qrcode_columns() { return ['success'=>true]; }
}
class ZeroManageInput {
    public $values=[];
    public function post($key=null,$filter=true) { return $key===null ? $this->values : ($this->values[$key]??null); }
    public function method($upper=false) { return 'POST'; }
}
class ZeroManageSession {
    public function userdata($key) { return ['jobdesk'=>'STOCKOPNAME','username'=>'zero-manage-test','master_action_token'=>'manage-token'][$key]??null; }
}
class ZeroManageOutput {
    public $result;
    public function set_content_type($type) { return $this; }
    public function set_output($value) { $this->result=json_decode($value,true); return $this; }
}
class ZeroManageDatabase {
    private $connection;
    public function __construct($connection) { $this->connection=$connection; }
    public function __get($name) { return $this->connection->$name; }
    public function __call($method,$args) { return $this->connection->$method(...$args); }
    public function table_exists($table) { return in_array($table,['zero_manage_master','zero_manage_opname','zero_manage_manual','zero_manage_request','zero_manage_pending','stockopname_zahir_qrlotexp','stockopname_recyclebin_input'],true); }
}
$model = new ZeroManageModel(); $model->db=new ZeroManageDatabase($conn);
foreach (['masterTable'=>'zero_manage_master','opnameTable'=>'zero_manage_opname','manualOpnameTable'=>'zero_manage_manual','manualMasterTable'=>'zero_manage_request','pendingTable'=>'zero_manage_pending'] as $property=>$table) {
    $reflection=new ReflectionProperty(M_Stockopname::class,$property); $reflection->setAccessible(true); $reflection->setValue($model,$table);
}
$input=['kode_barang'=>'000NEW','nama_barang'=>'Barang Tambah','expired_date'=>'2028-02-29','no_lot'=>'0','dimensi'=>24];
try {
    $created=$model->create_qty_zero_master($input+['qty'=>999]);
    manualQrCheck($created['status'], 'Tambah master stok Qty 0 berhasil');
    $id=(int)$created['data']['id'];
    $row=$conn->where('id',$id)->get('zero_manage_master')->row_array();
    manualQrCheck($row['kode_barang']==='000NEW' && (int)$row['qty']===0 && (int)$row['qty_box']===0 && (int)$row['qty_pcs']===0 && (int)$row['dimensi']===24 && $row['qrcode_status']==='PENDING', 'Kode nol awal dan dimensi tersimpan, seluruh stok buku dipaksa nol, QR pending');
    manualQrCheck(!$model->create_qty_zero_master($input)['status'] && $conn->count_all('zero_manage_master')===1, 'Duplikasi kode, expired, dan lot ditolak tanpa mengubah master');
    $qr=$model->generate_qty_zero_master_qr($id,$generate);
    manualQrCheck($qr['status'], 'Master tambahan dapat langsung dibuatkan QR standar Qty 0');
    $value=$qr['data']['qrcode_value'];
    foreach ($references as $table) {
        $conn->insert($table,['source_id'=>$id]);
        manualQrCheck(!$model->delete_qty_zero_master($id)['status'], 'Hapus ditolak jika source_id dirujuk pada '.$table);
        $conn->where('source_id',$id)->delete($table);
        $conn->insert($table,['source_id'=>0,'kode_barang'=>$input['kode_barang'],'expired_date'=>$input['expired_date'],'no_lot'=>$input['no_lot']]);
        manualQrCheck(!$model->delete_qty_zero_master($id)['status'], 'Hapus ditolak jika identitas barang dipakai pada '.$table);
        $conn->where('kode_barang',$input['kode_barang'])->delete($table);
    }
    foreach (['stockopname_zahir_qrlotexp'=>'master_id','stockopname_recyclebin_input'=>'original_source_id'] as $table=>$field) {
        $conn->insert($table,[$field=>$id]);
        manualQrCheck(!$model->delete_qty_zero_master($id)['status'], 'Referensi snapshot atau recycle bin menghalangi hapus: '.$table);
        $conn->where($field,$id)->delete($table);
    }
    $conn->where('id',$id)->update('zero_manage_master',['qty'=>1]);
    manualQrCheck(!$model->delete_qty_zero_master($id)['status'], 'Hapus menolak master yang qty-nya berubah positif');
    $conn->where('id',$id)->update('zero_manage_master',['qty'=>0]);
    manualQrCheck($model->delete_qty_zero_master($id)['status'] && $conn->where('id',$id)->count_all_results('zero_manage_master')===0, 'Hapus item Qty 0 yang belum dipakai hanya menghapus master terpilih');
    manualQrCheck(!$model->qty_zero_qr_item($value), 'QR item yang dihapus tidak dapat dipindai lagi');
    manualQrCheck(!$model->delete_qty_zero_master($id)['status'], 'Hapus ulang ID hilang ditolak');
    $controller=(new ReflectionClass(C_Stockopname::class))->newInstanceWithoutConstructor();
    $controller->stockopname=$model; $controller->input=new ZeroManageInput(); $controller->session=new ZeroManageSession(); $controller->output=new ZeroManageOutput();
    $controller->input->values=['kode_barang'=>'000CONTROLLER','nama_barang'=>'Barang Controller','expired_date'=>'2028-01-01','action_token'=>'manage-token'];
    $controller->ajax_create_qty_zero_item();
    $result=$controller->output->result;
    manualQrCheck($result['status'] && $result['data']['no_lot']==='0' && $result['data']['dimensi']===0 && $result['data']['qty']===0, 'User STOCKOPNAME dapat tambah melalui controller; lot/dimensi default dan qty nol benar');
    $controller->input->values=['id'=>(string)$result['data']['id'],'action_token'=>'manage-token'];
    $controller->ajax_delete_qty_zero_item();
    manualQrCheck($controller->output->result['status'], 'User STOCKOPNAME dapat hapus item belum dipakai melalui controller dan model');
} finally {
    $conn->close();
    foreach (glob(FCPATH . 'assets/qrcode/stockopname/*') ?: [] as $file) unlink($file);
    foreach (['assets/qrcode/stockopname','assets/qrcode','assets',''] as $dir) if(is_dir(FCPATH.$dir)) rmdir(FCPATH.$dir);
}
