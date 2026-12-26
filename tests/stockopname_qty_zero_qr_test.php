<?php
// Extends the temporary-database suite; operational records are never changed.
require __DIR__ . '/stockopname_manual_qr_database_test.php';
$conn = DB(array_merge($db['default'], ['db_debug'=>false]), true);
$conn->query('CREATE TEMPORARY TABLE zero_qr_test_master LIKE stockopname_master_item');
$model = new M_Stockopname(); $model->db = $conn;
$property = new ReflectionProperty(M_Stockopname::class, 'masterTable');
$property->setAccessible(true); $property->setValue($model, 'zero_qr_test_master');
try {
    for ($i = 1; $i <= 23; $i++) {
        $conn->insert('zero_qr_test_master', ['kode_barang'=>sprintf('000%02d', $i), 'nama_barang'=>'Qty Zero ' . sprintf('%02d', $i), 'expired_date'=>'2028-02-29', 'no_lot'=>'LOT'.$i, 'qty'=>0, 'qty_box'=>0, 'qty_pcs'=>0, 'dimensi'=>24]);
    }
    $conn->insert('zero_qr_test_master', ['kode_barang'=>'POSITIVE', 'nama_barang'=>'Positive', 'expired_date'=>'2028-02-29', 'no_lot'=>'LOT', 'qty'=>1, 'dimensi'=>24]);
    $first = $model->qty_zero_master_page('', 1);
    $second = $model->qty_zero_master_page('', 2);
    manualQrCheck(count($first['rows']) === 20 && count($second['rows']) === 3 && $first['filtered'] === 23, 'Daftar Qty 0 mempunyai pencarian dan pagination tanpa barang positif');
    manualQrCheck($model->qty_zero_master_page('00001')['filtered'] === 1, 'Pencarian kode menjaga nol awal');
    $saved = $model->generate_qty_zero_master_qr(1, $generate);
    manualQrCheck($saved['status'] && strpos($saved['data']['qrcode_value'], 'QZ|1|') === 0, 'Generate QR dari master Qty 0 tanpa katalog Zahir');
    $row = $saved['data']; $value = $row['qrcode_value']; $path = FCPATH . $row['qrcode_file'];
    manualQrCheck(is_file($path) && getimagesize($path)[2] === IMAGETYPE_PNG, 'Gambar QR Qty 0 valid');
    $scan = $model->qty_zero_qr_item($value);
    manualQrCheck($scan && $scan['kode_barang'] === '00001' && (int)$scan['dimensi'] === 24 && (int)$scan['qty'] === 0, 'Scan QR Qty 0 memakai identitas dan dimensi master');
    $again = $model->generate_qty_zero_master_qr(1, function () { throw new RuntimeException('Must reuse existing QR'); });
    manualQrCheck($again['status'] && $again['data']['qrcode_value'] === $value, 'Generate ulang mempertahankan QR dan label tercetak');
    unlink($path);
    manualQrCheck($model->generate_qty_zero_master_qr(1, $generate)['status'] && is_file($path), 'File QR hilang dapat dibuat kembali');
    manualQrCheck(!$model->generate_qty_zero_master_qr(24, $generate)['status'], 'Generator menolak barang yang qty-nya positif');
    manualQrCheck(!$model->generate_qty_zero_master_qr(999, $generate)['status'], 'Generator menolak ID tidak ditemukan');
    manualQrCheck(!$model->qty_zero_qr_item(str_replace('2028-02-29', '2029-02-28', $value)), 'Manipulasi expired date QR ditolak');
    $conn->where('id', 1)->update('zero_qr_test_master', ['nama_barang'=>'Nama Berubah']);
    manualQrCheck(!$model->qty_zero_qr_item($value), 'QR lama ditolak setelah identitas master berubah');
    $reissued = $model->generate_qty_zero_master_qr(1, $generate);
    manualQrCheck($reissued['status'] && $reissued['data']['qrcode_value'] !== $value && $reissued['data']['qrcode_file'] !== $row['qrcode_file'], 'Generate setelah perubahan identitas menghasilkan QR dan file baru');
    manualQrCheck(!$model->generate_qty_zero_master_qr(2, function () { return false; })['status'], 'Kegagalan generator dilaporkan');
    $failed = $conn->where('id', 2)->get('zero_qr_test_master')->row_array();
    manualQrCheck(empty($failed['qrcode_value']) && (int)$failed['qty'] === 0, 'Kegagalan generator tidak mengubah master dan metadata QR');
    $conn->where('id', 3)->update('zero_qr_test_master', ['qrcode_value'=>'MQ|3|2028-02-29|' . substr(hash('sha256', '00003' . "\n" . 'Qty Zero 03'), 0, 16), 'qrcode_file'=>'assets/qrcode/stockopname/MQ_3.png']);
    $manual = $model->generate_qty_zero_master_qr(3, $generate);
    manualQrCheck($manual['status'] && strpos($manual['data']['qrcode_value'], 'MQ|3|') === 0, 'QR Manual yang sudah ada tetap dipertahankan');
} finally {
    $conn->close();
    foreach (glob(FCPATH . 'assets/qrcode/stockopname/*') ?: [] as $file) unlink($file);
    foreach (['assets/qrcode/stockopname', 'assets/qrcode', 'assets', ''] as $dir) if (is_dir(FCPATH . $dir)) rmdir(FCPATH . $dir);
}
