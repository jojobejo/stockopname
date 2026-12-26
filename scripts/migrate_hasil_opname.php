<?php
// CLI only: add the three result tables to the application's configured database.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'development');
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$config = $db['default'];
$connection = new mysqli($config['hostname'], $config['username'], $config['password'], $config['database']);
$connection->set_charset('utf8mb4');
$sql = file_get_contents(__DIR__ . '/../database/sql/20261226_hasil_opname.sql');
$connection->multi_query($sql);
do { if ($result = $connection->store_result()) $result->free(); } while ($connection->more_results() && $connection->next_result());
foreach (['stockopname_hasil_batch', 'hasill_opname_awal', 'hasil_opname_adj'] as $table) {
    $result = $connection->query("SHOW TABLE STATUS WHERE Name = '$table'")->fetch_assoc();
    if (!$result || $result['Engine'] !== 'InnoDB') throw new RuntimeException('Tabel tidak siap: '.$table);
    echo 'READY: '.$table.' (InnoDB)'.PHP_EOL;
}
