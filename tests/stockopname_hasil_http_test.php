<?php
if (PHP_SAPI !== 'cli') exit;
$base = $argv[1] ?? 'http://localhost/stockopname'; $sessions = [];
function hasilHttpCheck($ok, $message) { if (!$ok) throw new RuntimeException($message); echo 'PASS: '.$message.PHP_EOL; }
function hasilSession($role) {
    global $sessions;
    $id = bin2hex(random_bytes(16));
    $file = rtrim(ini_get('session.save_path'), '/\\').DIRECTORY_SEPARATOR.'ci_session'.$id;
    $data = ['__ci_last_regenerate'=>time(),'logged_in'=>true,'username'=>'hasil-http-test','nama'=>'Hasil Test','jobdesk'=>$role,'lv'=>2];
    $body = ''; foreach ($data as $key=>$value) $body .= $key.'|'.serialize($value);
    file_put_contents($file,$body); $sessions[] = $file; return $id;
}
function hasilHttp($path, $session = null, $data = null) {
    global $base;
    $curl = curl_init($base.'/admin/stockopname/'.$path);
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>false]);
    if ($session) curl_setopt($curl,CURLOPT_COOKIE,'ci_session='.$session);
    if ($data !== null) { curl_setopt($curl,CURLOPT_POST,true); curl_setopt($curl,CURLOPT_POSTFIELDS,$data); }
    $body = curl_exec($curl); $code = curl_getinfo($curl,CURLINFO_HTTP_CODE);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    curl_close($curl); return [$code,$body];
}
try {
    hasilHttpCheck(in_array(hasilHttp('adjustment-opname')[0], [302,303,307], true), 'Modul membutuhkan login');
    foreach (['ADMIN_STOCKOPNAME','ADMIN_STOCKOPNAME_LOGISTIK','STOCKOPNAME','SUPERVISOR_OPNAME'] as $role) {
        $session = hasilSession($role);
        foreach (['adjustment-opname','adjustment-opname/template','hasil/batches','hasil/result','hasil/rows','hasil/save','adjustment-opname/import'] as $path) {
            hasilHttpCheck(hasilHttp($path,$session)[0] === 403, $role.' ditolak: '.$path);
        }
    }
    $session = hasilSession('SUPERADMIN');
    [$code,$html] = hasilHttp('adjustment-opname',$session);
    hasilHttpCheck($code === 200 && strpos($html,'hasilImportForm') !== false && strpos($html,'hasilInputTable') !== false && strpos($html,'A PHP Error') === false, 'Halaman superadmin menampilkan import dan DataTables tanpa error PHP');
    preg_match('/data-token="([a-f0-9]+)"/',$html,$match); $token = $match[1] ?? '';
    hasilHttpCheck(strlen($token) === 64, 'Token tindakan tersedia');
    [$code,$html] = hasilHttp('monitoring',$session);
    hasilHttpCheck($code === 200 && strpos($html,'btnSimpanHasilOpname') !== false && strpos($html,'hasilOpnamePanel') !== false, 'Monitoring memuat tombol simpan dan pilihan result');
    [$code,$body] = hasilHttp('hasil/batches',$session);
    hasilHttpCheck($code === 200 && json_decode($body,true)['status'], 'Endpoint daftar hasil mengembalikan JSON valid');
    hasilHttpCheck(hasilHttp('hasil/save',$session, ['nama'=>'invalid'])[0] === 403, 'Simpan tanpa token ditolak');
    hasilHttpCheck(!json_decode(hasilHttp('hasil/save',$session, ['nama'=>'','action_token'=>$token])[1],true)['status'], 'Nama hasil kosong ditolak');
    hasilHttpCheck(!json_decode(hasilHttp('adjustment-opname/import',$session,['action_token'=>$token])[1],true)['status'], 'Upload kosong ditolak');
    [$code,$body] = hasilHttp('adjustment-opname/template',$session);
    hasilHttpCheck($code === 200 && substr($body,0,2) === 'PK', 'Template Excel dapat diunduh');
} finally { foreach ($sessions as $file) if (is_file($file)) unlink($file); }
