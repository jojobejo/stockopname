<?php
if (PHP_SAPI !== 'cli') exit;
// Local HTTP smoke tests with isolated sessions; never modify application records.
$base = $argv[1] ?? 'http://localhost/stockopname';
$files = [];
function httpCheck($ok, $message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: ' . $message . PHP_EOL; }
function fixtureSession($values) {
    global $files;
    $id = bin2hex(random_bytes(16));
    $path = rtrim(ini_get('session.save_path'), '/\\') . DIRECTORY_SEPARATOR . 'ci_session' . $id;
    $values['__ci_last_regenerate'] = time();
    $serialized = '';
    foreach ($values as $key => $value) $serialized .= $key . '|' . serialize($value);
    if (file_put_contents($path, $serialized) === false) throw new RuntimeException('Session fixture gagal');
    $files[] = $path;
    return $id;
}
function requestWilayah($path, $session = null, $post = null) {
    global $base;
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false]);
    if ($session) curl_setopt($curl, CURLOPT_COOKIE, 'ci_session=' . $session);
    if ($post !== null) { curl_setopt($curl, CURLOPT_POST, true); curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $body = curl_exec($curl); $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    curl_close($curl); return [$status, $body];
}
try {
    [$anonymousStatus, $anonymousBody] = requestWilayah('/master/wilayah');
    httpCheck(in_array($anonymousStatus, [302, 303, 307], true), 'Tanpa login dialihkan (HTTP ' . $anonymousStatus . ')');
    $checker = fixtureSession(['logged_in' => true, 'username' => 'dewi', 'jobdesk' => 'STOCKOPNAME', 'lv' => 2]);
    httpCheck(requestWilayah('/master/wilayah', $checker)[0] === 403, 'Checker ditolak pada halaman konfigurasi');
    httpCheck(requestWilayah('/master/wilayah/save', $checker, ['nama_wilayah' => 'Forbidden'])[0] === 403, 'Checker ditolak pada endpoint simpan');
    httpCheck(requestWilayah('/master/wilayah/supervisor/save', $checker, ['supervisor_id' => 113, 'wilayah_ids' => [1]])[0] === 403, 'Checker ditolak pada endpoint cakupan supervisor');
    httpCheck(requestWilayah('/master/wilayah/checker/save', $checker, ['checker_id' => 127, 'tim' => 2, 'wilayah' => 15])[0] === 403, 'Checker ditolak pada endpoint penugasan checker');
    httpCheck(requestWilayah('/master/wilayah/checker/create', $checker, ['username' => 'forbidden'])[0] === 403, 'Checker ditolak pada endpoint tambah akun');
    $admin = fixtureSession(['logged_in' => true, 'username' => 'superadmin', 'jobdesk' => 'SUPERADMIN', 'lv' => 1, 'nama' => 'Uji Superadmin', 'wilayah_action_token' => bin2hex(random_bytes(32))]);
    [$status, $body] = requestWilayah('/master/wilayah', $admin);
    httpCheck($status === 200 && strpos($body, 'Daftar lokasi dan checker') !== false && strpos($body, 'ahmad_w14') !== false, 'Superadmin dapat membuka halaman dan melihat akun checker');
    httpCheck(strpos($body, 'An uncaught Exception') === false && strpos($body, 'A PHP Error') === false, 'Halaman dirender tanpa error PHP');
    httpCheck(strpos($body, 'Cakupan wilayah supervisor') !== false && strpos($body, 'Simpan cakupan supervisor6') !== false && strpos($body, 'name="wilayah_ids[]"') !== false, 'Formulir checkbox cakupan supervisor tersedia');
    httpCheck(strpos($body, 'Pengaturan tim dan wilayah checker') !== false && strpos($body, 'name="checker_id"') !== false && strpos($body, 'Simpan penugasan dewi') !== false, 'Formulir tim dan wilayah checker tersedia');
    httpCheck(strpos($body, 'id="create-checker-form"') !== false && strpos($body, 'data-wa-tab="penugasan-checker"') !== false && strpos($body, 'wilayah-admin.js') !== false, 'Form tambah akun dan tampilan tab tersedia');
    httpCheck(requestWilayah('/master/wilayah/checker/create', $admin)[0] === 405, 'Tambah akun menolak GET');
    httpCheck(requestWilayah('/master/wilayah/checker/create', $admin, ['action_token' => 'invalid'])[0] === 403, 'Tambah akun menolak token invalid');
    httpCheck(requestWilayah('/master/wilayah/checker/save', $admin)[0] === 405, 'Penugasan checker menolak GET');
    httpCheck(requestWilayah('/master/wilayah/checker/save', $admin, ['action_token' => 'invalid'])[0] === 403, 'Penugasan checker menolak token invalid');
    httpCheck(requestWilayah('/master/wilayah/supervisor/save', $admin)[0] === 405, 'Cakupan supervisor menolak GET');
    httpCheck(requestWilayah('/master/wilayah/supervisor/save', $admin, ['action_token' => 'invalid'])[0] === 403, 'Cakupan supervisor menolak token invalid');
    httpCheck(requestWilayah('/master/wilayah/save', $admin)[0] === 405, 'Simpan menolak GET');
    httpCheck(requestWilayah('/master/wilayah/save', $admin, ['action_token' => 'invalid', 'nama_wilayah' => 'Forbidden'])[0] === 403, 'Simpan menolak token tidak valid');
    [$status, $body] = requestWilayah('/master/user-management', $admin);
    httpCheck($status === 200 && strpos($body, 'Wilayah / Lokasi') !== false && strpos($body, 'Barang Promosi (H-1)') !== false, 'Pilihan lokasi terhubung dengan User Management');
} finally { foreach ($files as $file) if (is_file($file)) unlink($file); }
