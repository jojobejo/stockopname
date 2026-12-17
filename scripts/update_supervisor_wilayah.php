<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$config = $db['default'];
$conn = new mysqli($config['hostname'], $config['username'], $config['password'], $config['database']);
$conn->set_charset('utf8mb4');
$expected = [
    'supervisor1' => '1,2', 'supervisor2' => '3,4', 'supervisor3' => '5,6,7',
    'supervisor4' => '8,9', 'supervisor5' => '10,11,12', 'supervisor6' => '13',
    'supervisor7' => '14,15', 'supervisor' => implode(',', range(1, 15)),
];
if ($conn->query("SHOW TABLE STATUS WHERE Name='tb_karyawan'")->fetch_assoc()['Engine'] !== 'InnoDB') throw new RuntimeException('InnoDB diperlukan.');
foreach (range(1, 15) as $id) {
    if ($conn->query('SELECT id FROM tb_wilayah WHERE id=' . $id)->num_rows !== 1) throw new RuntimeException('Lokasi belum tersedia: ' . $id);
}
// A transaction and row locks keep the snapshot consistent with the update.
$conn->begin_transaction();
try {
    $backup = [];
    foreach ($expected as $username => $coverage) {
        $rows = $conn->query("SELECT id,username,nm_karyawan,jobdesk,wilayah_id FROM tb_karyawan WHERE username='" . $username . "' FOR UPDATE")->fetch_all(MYSQLI_ASSOC);
        if (count($rows) !== 1 || !in_array($rows[0]['jobdesk'], ['SUPERVISIOR_OPNAME', 'SUPERVISOR_OPNAME'], true)) throw new RuntimeException('Akun supervisor tidak valid: ' . $username);
        $backup[] = $rows[0];
        echo $username . ': ' . $rows[0]['wilayah_id'] . ' -> ' . $coverage . PHP_EOL;
    }
    if (!in_array('--apply', $argv, true)) { $conn->rollback(); echo "Pratinjau saja. Gunakan --apply untuk menerapkan.\n"; exit; }
    $dir = __DIR__ . '/../database/backups';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Folder backup gagal dibuat.');
    if (file_put_contents($dir . '/.htaccess', "Require all denied\n") === false) throw new RuntimeException('Proteksi backup gagal.');
    $path = $dir . '/supervisor-wilayah-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
    if (file_put_contents($path, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) throw new RuntimeException('Backup gagal.');
    $sql = file_get_contents(__DIR__ . '/../database/sql/20261216_supervisor_wilayah.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (explode(';', $sql) as $query) {
        $query = trim($query);
        if ($query === '' || in_array(strtoupper($query), ['START TRANSACTION', 'COMMIT'], true)) continue;
        $conn->query($query);
    }
    foreach ($expected as $username => $coverage) {
        $saved = $conn->query("SELECT wilayah_id FROM tb_karyawan WHERE username='" . $username . "'")->fetch_assoc();
        if ($saved['wilayah_id'] !== $coverage) throw new RuntimeException('Verifikasi gagal: ' . $username);
    }
    $conn->commit();
    echo 'Berhasil. Backup: ' . basename($path) . PHP_EOL;
} catch (Throwable $error) { $conn->rollback(); throw $error; }
