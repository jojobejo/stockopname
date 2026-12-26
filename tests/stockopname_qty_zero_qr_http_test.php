<?php
require __DIR__ . '/stockopname_manual_qr_http_test.php';
try {
    foreach ([['SUPERADMIN','superadmin'], ['ADMIN_STOCKOPNAME','admin'], ['ADMIN_STOCKOPNAME_LOGISTIK','stockopname'], ['STOCKOPNAME','zero-inputer']] as [$role, $username]) {
        $user = mqSession($role, $username);
        [$status, $html] = mqHttp('/qty-zero', $user);
        mqHttpCheck($status === 200 && strpos($html, 'id="zeroQrTable"') !== false && strpos($html, 'id="zeroSelectedModal"') !== false, 'Halaman Qty 0 dan list tercentang tersedia untuk ' . $username);
        mqHttpCheck(strpos($html, 'assets/css/stockopname-stock-card-preview.css') !== false && strpos($html, 'id="zeroPreviewExpired"') !== false, 'Pratinjau memakai CSS dan susunan nama/QR/expired standar');
        mqHttpCheck(strpos($html, 'A PHP Error') === false && strpos($html, 'An uncaught Exception') === false, 'Render Qty 0 tanpa error PHP');
        mqHttpCheck(strpos($html, 'id="zeroAddItem"') !== false && strpos($html, 'id="zeroCreateForm"') !== false, 'Tombol tambah di header dan form stok Qty 0 tersedia');
        foreach (['create','delete'] as $action) {
            $response=json_decode(mqHttp('/qty-zero/'.$action,$user,[])[1],true);
            mqHttpCheck($response && !$response['status'] && strpos($response['message'],'token')!==false, 'Aksi '.$action.' membutuhkan token untuk '.$username);
            $response=json_decode(mqHttp('/qty-zero/'.$action,$user,['action_token'=>'manual-qr-http-token'])[1],true);
            mqHttpCheck($response && !$response['status'] && strpos($response['message'],'token')===false, 'User berizin mencapai validasi '.$action.' tanpa menulis data');
        }
        foreach ([['kode_barang'=>'A','nama_barang'=>'B','expired_date'=>'2027-02-29'], ['kode_barang'=>'A','nama_barang'=>'B','expired_date'=>'2028-01-01','qty'=>'1'], ['kode_barang'=>'A','nama_barang'=>'B','expired_date'=>'2028-01-01','dimensi'=>'-1']] as $invalid) {
            $response=json_decode(mqHttp('/qty-zero/create',$user,$invalid+['action_token'=>'manual-qr-http-token'])[1],true);
            mqHttpCheck($response && !$response['status'], 'Tanggal, stok nonnol, dan dimensi invalid ditolak sebelum penulisan');
        }
        [$status, $body] = mqHttp('/qty-zero/list', $user);
        $response = json_decode($body, true);
        mqHttpCheck($status === 200 && $response && $response['status'] && isset($response['data']['total'], $response['data']['pages']), 'Endpoint daftar Qty 0 dapat diakses oleh ' . $username);
        foreach ($response['data']['rows'] as $row) mqHttpCheck((float)$row['qty'] === 0.0, 'Daftar hanya memuat qty buku 0');
        $response = json_decode(mqHttp('/qty-zero/generate-qrcode', $user, ['id'=>'1'])[1], true);
        mqHttpCheck($response && !$response['status'] && strpos($response['message'], 'token') !== false, 'Generator Qty 0 memerlukan token');
        $response = json_decode(mqHttp('/qty-zero/generate-qrcode', $user, ['id'=>'0','action_token'=>'manual-qr-http-token'])[1], true);
        mqHttpCheck($response && !$response['status'] && strpos($response['message'], 'ID') !== false, 'ID generator Qty 0 divalidasi');
        mqHttpCheck(mqHttp('/qty-zero/print-selected', $user, ['selected_ids'=>'[]', 'print_mode'=>'cards', 'action_token'=>'manual-qr-http-token'])[0] === 400, 'Cetak tanpa pilihan ditolak');
        mqHttpCheck(mqHttp('/qty-zero/print-selected', $user, ['selected_ids'=>'["abc"]', 'print_mode'=>'cards', 'action_token'=>'manual-qr-http-token'])[0] === 400, 'Cetak ID malformed ditolak');
        mqHttpCheck(mqHttp('/qty-zero/print-selected', $user, ['selected_ids'=>'[2147483647]', 'print_mode'=>'cards', 'action_token'=>'manual-qr-http-token'])[0] === 409, 'Cetak ID yang hilang menolak seluruh permintaan');
        mqHttpCheck(mqHttp('/qty-zero/print-selected', $user, ['selected_ids'=>'[1]', 'print_mode'=>'cards'])[0] === 403, 'Cetak tanpa token ditolak');
        mqHttpCheck(mqHttp('/qty-zero/print-selected', $user)[0] === 403, 'GET cetak pilihan ditolak');
    }
    $user = mqSession('SUPERVISOR_OPNAME');
    mqHttpCheck(mqHttp('/qty-zero', $user)[0] === 403 && mqHttp('/qty-zero/list', $user)[0] === 403, 'Hak akses supervisor tetap dibatasi');
    mqHttpCheck(mqHttp('/qty-zero/create',$user,[])[0]===403 && mqHttp('/qty-zero/delete',$user,[])[0]===403, 'Supervisor tidak dapat tambah atau hapus item Qty 0');
} finally { foreach ($sessions as $path) if (is_file($path)) unlink($path); }
