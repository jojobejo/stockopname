<?php
require __DIR__ . '/stockopname_input_test.php';
class ManualQrStockFixture extends StockFixture {
    public function qty_zero_qr_item($value) {
        if ($value !== 'QZ|20|2028-02-29|1234567890abcdef') return null;
        return array_merge($this->manual_qr_item('MQ|20|2028-02-29|1234567890abcdef'), ['dimensi'=>24]);
    }
    public function manual_qr_item($value) {
        return $value === 'MQ|20|2028-02-29|1234567890abcdef'
            ? ['id'=>20,'kode_barang'=>'000123','nama_barang'=>'Barang Manual','expired_date'=>'2028-02-29','dimensi'=>0,'no_lot'=>'0','qty'=>0,'qty_box'=>0,'qty_pcs'=>0] : null;
    }
    public function catalog_item($id = 0, $code = '') { throw new RuntimeException('Manual QR must resolve without catalog'); }
}
$controller->stockopname = new ManualQrStockFixture();
$controller->session->values['tim'] = 1;
$controller->session->values['jobdesk'] = 'STOCKOPNAME';
$valid = ['scan_value'=>'MQ|20|2028-02-29|1234567890abcdef', 'qty_box'=>'0', 'qty_pcs'=>'7'];
$controller->input->values = $valid;
$controller->ajax_input_lookup();
checkInput($controller->output->result['status'] && $controller->output->result['data']['manual_qr_master'], 'Lookup QR manual memakai master opname tanpa katalog');
$controller->ajax_input_save();
$write = end($controller->stockopname->writes);
checkInput($controller->output->result['status'] && $write[1]['id'] === 20 && $write[1]['kode_barang'] === '000123' && $write[2]['qty_pcs'] === 7, 'Scan QR manual masuk hasil opname dengan source ID master');
foreach ([['qty_box'=>'1'], ['scan_value'=>'MQ|999|2028-02-29|1234567890abcdef']] as $invalid) {
    $controller->input->values = array_merge($valid, $invalid);
    $before = count($controller->stockopname->writes); $controller->ajax_input_save();
    checkInput(!$controller->output->result['status'] && count($controller->stockopname->writes) === $before, 'Box tanpa dimensi atau QR palsu ditolak sebelum penyimpanan');
}
$controller->input->values = ['scan_value'=>'QZ|20|2028-02-29|1234567890abcdef', 'qty_box'=>'2', 'qty_pcs'=>'7'];
$controller->ajax_input_lookup();
checkInput($controller->output->result['status'] && $controller->output->result['data']['qty_zero_master'], 'Lookup QZ memuat master Qty 0 tanpa katalog');
$controller->ajax_input_save();
$write = end($controller->stockopname->writes);
checkInput($controller->output->result['status'] && $write[1]['dimensi'] === 24 && $write[2]['qty_box'] === 2, 'QR Qty 0 dapat dipindai dan disimpan dengan box sesuai dimensi master');
