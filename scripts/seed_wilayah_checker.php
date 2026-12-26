<?php
// CLI only. Generates a reviewable SQL artifact; --apply also backs up and applies.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
$config = $db['default'];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($config['hostname'], $config['username'], $config['password'], $config['database']);
$conn->set_charset('utf8mb4');
$quote = function ($value) use ($conn) { return "'" . $conn->real_escape_string($value) . "'"; };
$rows = json_decode(file_get_contents(__DIR__ . '/../database/seeds/wilayah_checker_20261216.json'), true, 512, JSON_THROW_ON_ERROR);
$queries = []; $accounts = []; $seen = [];
$usernameOverrides = json_decode(file_get_contents(__DIR__ . '/../database/seeds/opname_username_overrides.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($rows as $row) {
    [$id, $location, $one, $two] = $row;
    $queries[] = 'INSERT INTO tb_wilayah (id,nama_wilayah) VALUES (' . $id . ',' . $quote($location) . ') ON DUPLICATE KEY UPDATE nama_wilayah=VALUES(nama_wilayah)';
    foreach ([1 => $one, 2 => $two] as $team => $name) {
        $base = strtolower($name);
        $username = isset($seen[$base]) ? $base . '_w' . $id : $base;
        $username = $usernameOverrides[$id . ':' . $team] ?? $username;
        $seen[$base] = true;
        $accounts[] = ['username' => $username, 'nama' => $name, 'tim' => $team, 'wilayah' => $id, 'lokasi' => $location];
        $existing = $conn->query('SELECT * FROM tb_karyawan WHERE LOWER(username)=' . $quote($username))->fetch_all(MYSQLI_ASSOC);
        if ($existing && (count($existing) !== 1 || $existing[0]['jobdesk'] !== 'STOCKOPNAME'
            || $existing[0]['nm_karyawan'] !== $name || (int)$existing[0]['tim'] !== $team || (int)$existing[0]['wilayah'] !== $id)) {
            throw new RuntimeException('Username sudah digunakan oleh akun berbeda: ' . $username);
        }
        if ($conn->query("SHOW TABLES LIKE 'tb_users'")->num_rows && $conn->query('SELECT 1 FROM tb_users WHERE LOWER(username)=' . $quote($username))->num_rows) {
            throw new RuntimeException('Username bentrok dengan tb_users: ' . $username);
        }
        $nik = 'SO261216W' . str_pad($id, 2, '0', STR_PAD_LEFT) . 'T' . $team;
        if ($conn->query('SELECT 1 FROM tb_karyawan WHERE nik=' . $quote($nik) . ' AND LOWER(username)<>' . $quote($username))->num_rows) {
            throw new RuntimeException('NIK teknis sudah digunakan: ' . $nik);
        }
        $queries[] = 'INSERT INTO tb_karyawan (nik,nm_karyawan,departemen,jobdesk,username,password,tim,wilayah,akses_lv,status) SELECT '
            . implode(',', [$quote($nik), $quote($name), "'LOGISTIK'", "'STOCKOPNAME'", $quote($username), $quote(password_hash('1234', PASSWORD_DEFAULT)), $team, $id, 2, 1])
            . ' WHERE NOT EXISTS (SELECT 1 FROM tb_karyawan WHERE LOWER(username)=' . $quote($username) . ')';
    }
}
$sqlPath = __DIR__ . '/../database/sql/20261216_wilayah_checker.sql';
file_put_contents($sqlPath, "-- Generated from database/seeds/wilayah_checker_20261216.json.\n-- Prefer scripts/seed_wilayah_checker.php --apply for collision checks and backup.\n-- Existing account passwords are preserved on rerun. Legacy wilayah 16-17 are retained.\nSTART TRANSACTION;\n" . implode(";\n", $queries) . ";\nCOMMIT;\n");
$csv = fopen(__DIR__ . '/../docs/usage/akun-checker-20261216.csv', 'w');
fputcsv($csv, ['username', 'nama_checker', 'tim', 'wilayah', 'nama_lokasi']);
foreach ($accounts as $account) fputcsv($csv, array_values($account));
fclose($csv);
if (!in_array('--apply', $argv, true)) { echo "SQL dan daftar akun dibuat. Gunakan --apply untuk menerapkan.\n"; exit; }
foreach (['tb_karyawan', 'tb_wilayah'] as $table) {
    $status = $conn->query('SHOW TABLE STATUS WHERE Name=' . $quote($table))->fetch_assoc();
    if ($status['Engine'] !== 'InnoDB') throw new RuntimeException('Transaksi memerlukan InnoDB: ' . $table);
}
$backupDir = __DIR__ . '/../database/backups';
if (!is_dir($backupDir)) mkdir($backupDir, 0700, true);
if (file_put_contents($backupDir . '/.htaccess', "Require all denied\n") === false) throw new RuntimeException('Proteksi backup gagal.');
$backup = [];
foreach (['tb_wilayah', 'tb_karyawan'] as $table) $backup[$table] = $conn->query('SELECT * FROM ' . $table)->fetch_all(MYSQLI_ASSOC);
$backupPath = $backupDir . '/wilayah-checker-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
if (file_put_contents($backupPath, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) throw new RuntimeException('Backup gagal.');
$conn->begin_transaction();
try {
    foreach ($queries as $query) $conn->query($query);
    foreach ($accounts as $account) {
        $saved = $conn->query('SELECT * FROM tb_karyawan WHERE username=' . $quote($account['username']))->fetch_assoc();
        if (!$saved || (int)$saved['tim'] !== $account['tim'] || (int)$saved['wilayah'] !== $account['wilayah'] || $saved['jobdesk'] !== 'STOCKOPNAME') throw new RuntimeException('Verifikasi gagal.');
    }
    $conn->commit();
    echo "Berhasil: 15 lokasi disesuaikan, 30 penugasan checker tersedia. Backup: " . basename($backupPath) . "\n";
} catch (Throwable $error) { $conn->rollback(); throw $error; }
