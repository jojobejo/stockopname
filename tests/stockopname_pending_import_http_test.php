<?php
if (PHP_SAPI !== 'cli') exit;
// Read-only HTTP checks and invalid uploads: no application records are inserted.
$base = $argv[1] ?? 'http://localhost/stockopname'; $sessions = []; $tempFiles = [];
function pendingHttpCheck($ok, $message) {
    if (!$ok) throw new RuntimeException($message);
    echo 'PASS: ' . $message . PHP_EOL;
}
function pendingHttpSession($role) {
    global $sessions;
    $id = bin2hex(random_bytes(16));
    $path = rtrim(ini_get('session.save_path'), '/\\') . DIRECTORY_SEPARATOR . 'ci_session' . $id;
    $data = ['__ci_last_regenerate' => time(), 'logged_in' => true, 'username' => 'pending-http-test', 'nama' => 'Pending HTTP Test', 'jobdesk' => $role, 'lv' => 2];
    $serialized = ''; foreach ($data as $key => $value) { $serialized .= $key . '|' . serialize($value); }
    if (file_put_contents($path, $serialized) === false) throw new RuntimeException('Session fixture gagal.');
    $sessions[] = $path; return $id;
}
function pendingHttp($path, $session = null, $post = null) {
    global $base;
    $curl = curl_init($base . '/admin/stockopname/barang-pending' . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false]);
    if ($session) curl_setopt($curl, CURLOPT_COOKIE, 'ci_session=' . $session);
    if ($post !== null) { curl_setopt($curl, CURLOPT_POST, true); curl_setopt($curl, CURLOPT_POSTFIELDS, $post); }
    $body = curl_exec($curl); $status = curl_getinfo($curl, CURLINFO_HTTP_CODE); $type = curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    curl_close($curl); return [$status, $body, $type];
}
try {
    pendingHttpCheck(in_array(pendingHttp('/template')[0], [302, 303, 307], true), 'Template membutuhkan login');
    $checker = pendingHttpSession('STOCKOPNAME');
    pendingHttpCheck(pendingHttp('/template', $checker)[0] === 403, 'Checker tidak dapat mengunduh template admin');
    pendingHttpCheck(pendingHttp('/import', $checker, [])[0] === 403, 'Checker tidak dapat mengimpor data');
    $admin = pendingHttpSession('ADMIN_STOCKOPNAME');
    [$status, $html] = pendingHttp('', $admin);
    pendingHttpCheck($status === 200 && strpos($html, 'id="formImportPending"') !== false && strpos($html, 'Unduh Template Excel') !== false, 'Halaman admin menampilkan impor dan unduh template');
    pendingHttpCheck(strpos($html, 'Pilih nama barang') !== false && strpos($html, 'Kode barang (informasi)') !== false && strpos($html, 'Lot (informasi)') !== false, 'Input manual berpusat pada nama dengan kode dan lot sebagai informasi');
    pendingHttpCheck(strpos($html, 'A PHP Error') === false && strpos($html, 'An uncaught Exception') === false, 'Halaman dirender tanpa error PHP');
    [$status, $body, $type] = pendingHttp('/template', $admin);
    pendingHttpCheck($status === 200 && strpos($type, 'spreadsheetml.sheet') !== false && substr($body, 0, 2) === 'PK', 'Template diunduh sebagai XLSX melalui HTTP');
    $file = tempnam(sys_get_temp_dir(), 'pending_http_'); $tempFiles[] = $file; file_put_contents($file, $body);
    $zip = new ZipArchive(); pendingHttpCheck($zip->open($file) === true, 'Arsip template dapat dibuka');
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    pendingHttpCheck(substr_count($sheet, '<c ') === 8 && strpos($sheet, 'tgl_transksi') !== false && strpos($sheet, 'nama barang') !== false, 'Delapan header sesuai permintaan');
    pendingHttpCheck(strpos($sheet, 'style="1"') !== false && strpos($zip->getFromName('xl/styles.xml'), 'numFmtId="49"') !== false, 'Kolom template memakai format teks untuk menjaga nol awal');
    $zip->close();
    $response = json_decode(pendingHttp('/import', $admin, [])[1], true);
    pendingHttpCheck($response && !$response['status'], 'Unggahan kosong ditolak sebagai JSON');
    $response = json_decode(pendingHttp('/import', $admin, ['file' => new CURLFile($file, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'template.xlsx')])[1], true);
    pendingHttpCheck($response && !$response['status'] && strpos($response['message'], 'belum berisi data') !== false, 'Template kosong diproses parser dan ditolak sebelum penulisan: ' . json_encode($response));
    $response = json_decode(pendingHttp('/import', $admin, ['file' => new CURLFile($file, 'application/octet-stream', 'template.xls')])[1], true);
    pendingHttpCheck($response && !$response['status'] && strpos($response['message'], '.xlsx') !== false, 'Ekstensi selain XLSX ditolak');
} finally {
    foreach (array_merge($sessions, $tempFiles) as $path) { if (is_file($path)) unlink($path); }
}
