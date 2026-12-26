<?php
require __DIR__ . '/stockopname_input_test.php';
define('FCPATH', sys_get_temp_dir() . '/zero_print_' . bin2hex(random_bytes(5)) . '/');
function base_url($path) { return 'http://test.invalid/' . $path; }
function html_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
class ZeroPrintInput extends InputFixture { public function method($upper = false) { return 'POST'; } }
class ZeroPrintLoader {
    public $views = [];
    public function view($path, $data) { $this->views[] = [$path, $data]; }
}
class ZeroPrintStock extends StockFixture {
    public $rows = [];
    public function __construct() {
        foreach ([1,2] as $id) $this->rows[$id] = ['id'=>$id, 'kode_barang'=>'000'.$id, 'nama_barang'=>'Barang <uji> '.$id, 'expired_date'=>'2028-01-01', 'no_lot'=>'LOT'.$id, 'qty'=>0, 'qrcode_value'=>'QZ|'.$id.'|2028-01-01|test', 'qrcode_file'=>$id.'.png'];
    }
    public function get_master_barang_by_ids(array $ids, $mode = 'positive') {
        if ($mode !== 'zero') throw new RuntimeException('Wrong quantity filter');
        return array_values(array_filter(array_map(function ($id) { return $this->rows[$id] ?? null; }, $ids), function ($row) { return $row && $row['qty'] === 0; }));
    }
    public function qty_zero_qr_item($value) {
        foreach ($this->rows as $row) if ($row['qrcode_value'] === $value) return $row;
        return null;
    }
}
$controller->stockopname = new ZeroPrintStock();
$controller->input = new ZeroPrintInput();
$controller->load = new ZeroPrintLoader();
$controller->session->values = array_merge($controller->session->values, ['jobdesk'=>'STOCKOPNAME', 'master_action_token'=>'print-token']);
mkdir(FCPATH); file_put_contents(FCPATH.'1.png', 'test-image'); file_put_contents(FCPATH.'2.png', 'test-image');
$valid = ['selected_ids'=>'["2","1"]', 'print_mode'=>'cards', 'action_token'=>'print-token'];
try {
    $controller->input->values=$valid; $controller->print_qty_zero_selected();
    [$path,$data]=end($controller->load->views);
    checkInput($path === 'content/admin/stockopname_catalog_stock_cards' && array_column($data['items'],'id') === [2,1] && $data['auto_print'] === false, 'Cetak Qty 0 memakai template QR biasa dengan urutan centang yang sama');
    extract($data); ob_start(); include __DIR__.'/../application/views/content/admin/stockopname_catalog_stock_cards.php'; $cards=ob_get_clean();
    checkInput(substr_count($cards,'<article class="stock-card">') === 2 && strpos($cards,'Barang &lt;uji&gt;') !== false && strpos($cards,'window.setTimeout') === false, 'View kartu standar mengandung QR terpilih, teks aman, dan tidak otomatis print');
    checkInput(strpos($cards,'size:A4 portrait') !== false && strpos($cards,'maksimal 15 kartu per halaman') !== false && strpos($cards,'max-width:48mm') !== false, 'Ukuran cetak mengikuti standar A4, 15 kartu, QR maksimal 48mm');
    $controller->print_qrcode_qty_zero('2');
    [$singlePath, $singleData]=end($controller->load->views);
    checkInput($singlePath === $path && count($singleData['items']) === 1 && $singleData['items'][0]['id'] === 2, 'Cetak satu barang memakai template QR biasa yang sama dengan cetak tercentang');
    $controller->input->values['print_mode']='list'; $controller->print_qty_zero_selected();
    [$path,$data]=end($controller->load->views);
    extract($data); ob_start(); include __DIR__.'/../application/views/content/admin/stockopname_qty_zero_print_list.php'; $list=ob_get_clean();
    checkInput(substr_count($list,'<img src=') === 2 && strpos($list,'Barang &lt;uji&gt;') !== false && strpos($list,'window.print()') !== false, 'View daftar tercentang memuat QR, identitas aman, dan tombol Print');
    foreach ([['selected_ids'=>'[]'], ['selected_ids'=>json_encode(range(1,201))], ['selected_ids'=>'["1oops"]'], ['print_mode'=>'invalid'], ['action_token'=>'wrong']] as $invalid) {
        $controller->input->values=array_merge($valid,$invalid); $before=count($controller->load->views); $denied=false;
        try { $controller->print_qty_zero_selected(); } catch (RuntimeException $e) { $denied=in_array($e->getCode(),[400,403],true); }
        checkInput($denied && count($controller->load->views)===$before, 'Pilihan kosong, berlebih, malformed, mode/token invalid ditolak');
    }
    $controller->input->values=$valid; $controller->stockopname->rows[1]['qty']=1;
    $denied=false; try { $controller->print_qty_zero_selected(); } catch (RuntimeException $e) { $denied=$e->getCode()===409; }
    checkInput($denied, 'Qty berubah menolak seluruh pratinjau agar barang tidak terlewat diam-diam');
    $controller->stockopname->rows[1]['qty']=0; unlink(FCPATH.'1.png');
    $denied=false; try { $controller->print_qty_zero_selected(); } catch (RuntimeException $e) { $denied=$e->getCode()===409; }
    checkInput($denied, 'QR belum tersedia menolak cetak daripada menghasilkan kartu kosong');
} finally {
    foreach (glob(FCPATH.'*') ?: [] as $file) unlink($file);
    rmdir(FCPATH);
}
