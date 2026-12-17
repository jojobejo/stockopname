<?php
// Includes the established scan/manual regression suite and adds zero-master contracts.
require __DIR__.'/stockopname_input_test.php';
class ZeroLoaderFixture extends LoaderFixture { public function model($name,$alias) {} }
class ZeroMasterFixture {
    public $available = true;
    public function item($code,$date) {
        if (!$this->available || $code!=='ZERO' || $date!=='2028-01-01') return null;
        return ['id'=>0,'kode_barang'=>'ZERO','nama_barang'=>'Barang Qty Nol','expired_date'=>'2028-01-01','no_lot'=>'-','dimensi'=>12,'qty'=>0,'qty_box'=>0,'qty_pcs'=>0];
    }
    public function expired_options($code) { return $code==='ZERO' ? [['id'=>'2028-01-01','expired_date'=>'2028-01-01','dimensi'=>12]] : []; }
}
$controller->load = new ZeroLoaderFixture();
$controller->qty_zero = new ZeroMasterFixture();
$controller->session->values['jobdesk']='STOCKOPNAME';
$controller->router->method='ajax_manual_save';
$controller->input->values=['manual_kode_barang'=>'Q0|ZERO','manual_expired_id'=>'2028-01-01','qty_box'=>'2','qty_pcs'=>'3'];
$controller->ajax_manual_save();
$write=end($controller->stockopname->writes);
checkInput($controller->output->result['status'] && $write[1]['kode_barang']==='ZERO' && $write[1]['dimensi']===12 && $write[1]['id']===0,'Manual qty 0 memakai kode asli, dimensi tabel tambahan dan source ID aman');
checkInput(strpos($write[1]['scan_code'],'MANUAL|Q0|')===0,'Jejak sumber master qty 0 disimpan pada scan code');
$controller->ajax_manual_expired();
// ajax_manual_expired expects kode_barang rather than manual_kode_barang.
$controller->input->values=['kode_barang'=>'Q0|ZERO'];
$controller->ajax_manual_expired();
checkInput($controller->output->result['status'] && $controller->output->result['data'][0]['expired_date']==='2028-01-01','Expired date master tambahan disajikan tanpa ketergantungan Zahir');
foreach ([['manual_expired_id'=>'2028-02-01'],['manual_kode_barang'=>'Q0|UNKNOWN']] as $invalid) {
    $controller->input->values=array_merge(['manual_kode_barang'=>'Q0|ZERO','manual_expired_id'=>'2028-01-01','qty_box'=>'2','qty_pcs'=>'3'],$invalid);
    $before=count($controller->stockopname->writes); $controller->ajax_manual_save();
    checkInput(!$controller->output->result['status'] && count($controller->stockopname->writes)===$before,'Kode/tanggal master tambahan yang dipalsukan ditolak');
}
$controller->session->values['jobdesk']='ADMIN_STOCKOPNAME';
$controller->session->values['username']='admin';
$denied=false;
try { $controller->ajax_qty_zero_list(); } catch (RuntimeException $e) { $denied=$e->getCode()===403; }
checkInput($denied,'Pengelolaan master tambahan hanya untuk superadmin');

// Unified name selection contracts: no local catalog or Zahir lookup is required.
class CombinedStockFixture extends StockFixture {
    public function manual_combined_expired_options($selection) {
        return $selection==='MN|dW5pa2E=' ? [['id'=>'2028-01-01','expired_date'=>'2028-01-01','dimensi'=>18]] : [];
    }
    public function manual_combined_item($selection,$date) {
        if ($selection!=='MN|dW5pa2E=' || $date!=='2028-01-01') return null;
        return ['id'=>0,'kode_barang'=>'GABUNGAN','nama_barang'=>'Unika','expired_date'=>$date,'dimensi'=>18,'no_lot'=>'-','manual_combined_master'=>true,'scan_code'=>'MANUAL|Q0|GABUNGAN|'.$date];
    }
}
$controller->stockopname = new CombinedStockFixture();
$controller->session->values['jobdesk']='STOCKOPNAME';
$controller->input->values=['kode_barang'=>'MN|dW5pa2E='];
$controller->ajax_manual_expired();
checkInput($controller->output->result['status'] && $controller->output->result['data'][0]['dimensi']===18, 'Selector nama gabungan memuat tanggal dan dimensi dari model gabungan');
$controller->input->values=['manual_kode_barang'=>'MN|dW5pa2E=','manual_expired_id'=>'2028-01-01','qty_box'=>'2','qty_pcs'=>'1'];
$controller->ajax_manual_save();
$write=end($controller->stockopname->writes);
checkInput($controller->output->result['status'] && $write[1]['kode_barang']==='GABUNGAN' && $write[1]['dimensi']===18,'Penyimpanan gabungan memakai kode dan dimensi pasangan yang dipilih');
$controller->input->values['manual_expired_id']='2029-01-01';
$before=count($controller->stockopname->writes);
$controller->ajax_manual_save();
checkInput(!$controller->output->result['status'] && count($controller->stockopname->writes)===$before,'Simpan menolak tanggal di luar nama gabungan yang dipilih');

class CombinedRequestStockFixture extends CombinedStockFixture {
    public function manual_combined_request_item($selection) {
        return $this->manual_combined_item($selection, '2028-01-01');
    }
}
$controller->stockopname = new CombinedRequestStockFixture();
$controller->router->method='ajax_request_save';
$request=['request_kode_barang'=>'MN|dW5pa2E=','request_expired_date'=>'15/03/2029','qty_box'=>'2','qty_pcs'=>'1'];
foreach (['STOCKOPNAME','SUPERVISOR_OPNAME'] as $role) {
    $controller->session->values['jobdesk']=$role;
    $controller->input->values=$request;
    $controller->ajax_request_save();
    $write=end($controller->stockopname->writes);
    checkInput($controller->output->result['status'] && $write[0]==='queue' && $write[1]['kode_barang']==='GABUNGAN' && $write[1]['dimensi']===18 && $write[1]['id']===0 && $write[2]['expired_date']==='2029-03-15' && $write[2]['no_lot']==='0' && $write[3]==='Request Master Item', 'Request tanpa isian lot masuk antrean dengan lot otomatis 0 untuk '.$role);
}
$before=count($controller->stockopname->writes);
$controller->input->values=array_merge($request,['request_kode_barang'=>'MN|invalid!']);
$controller->ajax_request_save();
checkInput(!$controller->output->result['status'] && count($controller->stockopname->writes)===$before, 'Request dengan identitas nama palsu ditolak tanpa menulis antrean');

class RequestExpiredStockFixture extends CombinedRequestStockFixture {
    public function manual_combined_item($selection, $date) {
        $row = parent::manual_combined_item($selection, $date);
        if ($row) { $row['dimensi']=30; $row['kode_barang']='TANGGAL-TERPILIH'; }
        return $row;
    }
}
$controller->stockopname=new RequestExpiredStockFixture();
$controller->input->values=array_merge($request,['request_expired_date'=>'01/01/2028']);
$controller->ajax_request_save();
$write=end($controller->stockopname->writes);
checkInput($controller->output->result['status'] && $write[1]['kode_barang']==='TANGGAL-TERPILIH' && $write[1]['dimensi']===30 && $write[2]['expired_date']==='2028-01-01' && $write[2]['no_lot']==='0','Request tanggal master memakai kode/dimensi tanggal terpilih dan lot otomatis 0');
$controller->input->values=array_merge($request,['request_expired_date'=>'31/02/2029']);
$before=count($controller->stockopname->writes);
$controller->ajax_request_save();
checkInput(!$controller->output->result['status'] && count($controller->stockopname->writes)===$before,'Request menolak tanggal kalender yang tidak valid');
