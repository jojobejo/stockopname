<?php
if (PHP_SAPI !== 'cli') exit;
$base = $argv[1] ?? 'http://localhost/stockopname';
$sessions = [];
function mqHttpCheck($ok, $label) { if (!$ok) throw new RuntimeException($label); echo 'PASS: ' . $label . PHP_EOL; }
function mqSession($role, $username = 'manual-qr-http-test') {
    global $sessions;
    $id = bin2hex(random_bytes(16));
    $path = rtrim(ini_get('session.save_path'), '/\\') . DIRECTORY_SEPARATOR . 'ci_session' . $id;
    $data = ['__ci_last_regenerate'=>time(), 'logged_in'=>true, 'username'=>$username, 'nama'=>'Manual QR Test', 'jobdesk'=>$role, 'lv'=>2, 'master_action_token'=>'manual-qr-http-token'];
    $serialized = ''; foreach ($data as $key=>$value) $serialized .= $key . '|' . serialize($value);
    file_put_contents($path, $serialized); $sessions[] = $path; return $id;
}
function mqHttp($path, $session, $post = null) {
    global $base;
    $curl = curl_init($base . '/admin/stockopname/master_opname' . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>30, CURLOPT_FOLLOWLOCATION=>false]);
    if ($session) curl_setopt($curl, CURLOPT_COOKIE, 'ci_session=' . $session);
    if ($post !== null) { curl_setopt($curl, CURLOPT_POST, true); curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $body = curl_exec($curl); $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    curl_close($curl); return [$status, $body];
}
try {
    mqHttpCheck(in_array(mqHttp('/manual-qr', null, [])[0], [302, 303, 307], true), 'Endpoint membutuhkan login');
    foreach ([['STOCKOPNAME', 'manual-qr-inputer'], ['ADMIN_STOCKOPNAME_LOGISTIK', 'stockopname']] as [$role, $username]) {
        $user = mqSession($role, $username);
        [$status, $userHtml] = mqHttp('', $user);
        mqHttpCheck($status === 200 && strpos($userHtml, 'id="formManualQr"') !== false, 'Form QR manual tersedia untuk ' . $username);
        mqHttpCheck(strpos($userHtml, 'var masterActionToken = "manual-qr-http-token"') !== false && strpos($userHtml, 'A PHP Error') === false, 'Form user memuat token sesi dan dirender tanpa error');
        mqHttpCheck(strpos($userHtml, 'id="btnTambahMaster"') === false, 'Hak Tambah Master biasa tidak ikut dibuka untuk ' . $username);
        $json = json_decode(mqHttp('/manual-qr', $user, ['action_token'=>'manual-qr-http-token'])[1], true);
        mqHttpCheck($json && !$json['status'] && strpos($json['message'], 'expired date') !== false, 'User melewati otorisasi dan mencapai validasi QR manual: ' . $username);
        $json = json_decode(mqHttp('/manual-qr', $user, [])[1], true);
        mqHttpCheck($json && !$json['status'] && strpos($json['message'], 'token') !== false, 'Token tetap wajib untuk ' . $username);
        mqHttpCheck(mqHttp('/print-qrcode/0', $user)[0] === 403, 'User tidak dapat mencetak QR master biasa atau ID tidak valid');
        $denied = mqHttp('/update', $user, ['id'=>'0']);
        $json = json_decode($denied[1], true);
        mqHttpCheck($denied[0] === 403 || ($json && strpos($json['message'], 'Akses ditolak') !== false), 'Hak update master tetap ditolak untuk ' . $username);
    }
    $supervisor = mqSession('SUPERVISOR_OPNAME');
    mqHttpCheck(mqHttp('/manual-qr', $supervisor, [])[0] === 403, 'Supervisor tetap tidak mempunyai hak pembuatan QR manual');
    $admin = mqSession('ADMIN_STOCKOPNAME');
    [$status, $html] = mqHttp('', $admin);
    mqHttpCheck($status === 200 && strpos($html, 'id="formManualQr"') !== false && strpos($html, 'Simpan &amp; Buat QR') !== false, 'Halaman master menampilkan form QR manual');
    mqHttpCheck(strpos($html, 'A PHP Error') === false && strpos($html, 'An uncaught Exception') === false, 'Halaman dirender tanpa error PHP');
    $response = json_decode(mqHttp('/manual-qr', $admin, [])[1], true);
    mqHttpCheck($response && !$response['status'] && strpos($response['message'], 'token') !== false, 'POST tanpa token ditolak');
    $response = json_decode(mqHttp('/manual-qr', $admin)[1], true);
    mqHttpCheck($response && !$response['status'], 'GET ditolak untuk pembuatan master');
    foreach ([[], ['kode_barang'=>'A', 'nama_barang'=>'Barang', 'expired_date'=>'2027-02-29'], ['kode_barang'=>str_repeat('A',51), 'nama_barang'=>'Barang', 'expired_date'=>'2028-01-01']] as $input) {
        $input['action_token'] = 'manual-qr-http-token';
        $response = json_decode(mqHttp('/manual-qr', $admin, $input)[1], true);
        mqHttpCheck($response && !$response['status'] && strpos($response['message'], 'expired date') !== false, 'Isian tidak valid ditolak sebelum penyimpanan');
    }
    if (isset($argv[2])) file_put_contents($argv[2], $html);
} finally { foreach ($sessions as $path) if (is_file($path)) unlink($path); }
