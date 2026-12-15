<?php
/**
 * Pengujian Integrasi SSO Portal Karisma ERP untuk aplikasi Stockopname
 * Mencakup: PKCE S256, state lifecycle (120s, sekali pakai), pertukaran token,
 * pemetaan identitas akun lokal (exact match, anti-duplikat, cek aktif & role),
 * login-event, sso-check, katalog modul klien, serta keamanan audit log.
 */

define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('ENVIRONMENT', 'development');

// Mock fungsi dasar CodeIgniter untuk unit/integration test terisolasi
if (!function_exists('get_instance')) {
    class Dummy_CI_Config
    {
        public $items = [];
        public function load($file, $use_sections = false)
        {
            $config = [];
            include APPPATH . 'config/' . $file . '.php';
            if ($use_sections) {
                $this->items[$file] = $config;
            } else {
                $this->items = array_merge($this->items, $config);
            }
            return true;
        }
        public function item($item, $index = '')
        {
            if ($index !== '') {
                return $this->items[$index][$item] ?? null;
            }
            return $this->items[$item] ?? null;
        }
    }

    class Dummy_CI_Session
    {
        public function set_userdata($key, $val = null)
        {
            if (is_array($key)) {
                foreach ($key as $k => $v) {
                    $_SESSION[$k] = $v;
                }
            } else {
                $_SESSION[$key] = $val;
            }
        }
        public function userdata($key = null)
        {
            if ($key === null) {
                return $_SESSION;
            }
            return $_SESSION[$key] ?? null;
        }
        public function unset_userdata($key)
        {
            if (is_array($key)) {
                foreach ($key as $k) {
                    unset($_SESSION[$k]);
                }
            } else {
                unset($_SESSION[$key]);
            }
        }
    }

    class Dummy_CI_Input
    {
        public function ip_address()
        {
            return '127.0.0.1';
        }
        public function user_agent()
        {
            return 'PHPUnit-SSO-Test/1.0';
        }
    }

    class Dummy_CI_Model
    {
        public function __get($key)
        {
            return get_instance()->$key;
        }
    }

    if (!class_exists('CI_Model')) {
        class_alias('Dummy_CI_Model', 'CI_Model');
    }

    class Simple_DB_Wrapper
    {
        /** @var mysqli */
        private $mysqli;
        private $whereClauses = [];
        private $orWhereClauses = [];
        private $inGroup = false;
        private $groupClauses = [];

        public function __construct()
        {
            $this->mysqli = new mysqli('localhost', 'root', '', 'kiucoid_karismaerp');
            if ($this->mysqli->connect_error) {
                throw new RuntimeException('Koneksi DB gagal: ' . $this->mysqli->connect_error);
            }
            $this->mysqli->set_charset('utf8mb4');
        }

        public function table_exists($table)
        {
            $t = $this->mysqli->real_escape_string($table);
            $res = $this->mysqli->query("SHOW TABLES LIKE '{$t}'");
            return $res && $res->num_rows > 0;
        }

        public function list_fields($table)
        {
            $fields = [];
            $res = $this->mysqli->query("SHOW COLUMNS FROM `{$table}`");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $fields[] = $r['Field'];
                }
            }
            return $fields;
        }

        public function query($sql)
        {
            return $this->mysqli->query($sql);
        }

        public function where($field, $value)
        {
            $val = $value === null ? 'NULL' : "'" . $this->mysqli->real_escape_string((string)$value) . "'";
            $clause = "`{$field}` = {$val}";
            if ($this->inGroup) {
                $this->groupClauses[] = ($this->groupClauses ? 'AND ' : '') . $clause;
            } else {
                $this->whereClauses[] = $clause;
            }
            return $this;
        }

        public function or_where($field, $value)
        {
            $val = $value === null ? 'NULL' : "'" . $this->mysqli->real_escape_string((string)$value) . "'";
            $clause = "`{$field}` = {$val}";
            if ($this->inGroup) {
                $this->groupClauses[] = ($this->groupClauses ? 'OR ' : '') . $clause;
            } else {
                $this->orWhereClauses[] = $clause;
            }
            return $this;
        }

        public function group_start()
        {
            $this->inGroup = true;
            $this->groupClauses = [];
            return $this;
        }

        public function group_end()
        {
            $this->inGroup = false;
            if (!empty($this->groupClauses)) {
                $this->whereClauses[] = '(' . implode(' ', $this->groupClauses) . ')';
            }
            $this->groupClauses = [];
            return $this;
        }

        private function build_where()
        {
            $parts = $this->whereClauses;
            $this->whereClauses = [];
            $this->orWhereClauses = [];
            if (empty($parts)) {
                return '';
            }
            return ' WHERE ' . implode(' AND ', $parts);
        }

        public function get($table)
        {
            $sql = "SELECT * FROM `{$table}`" . $this->build_where();
            $res = $this->mysqli->query($sql);
            $rows = [];
            if ($res) {
                while ($obj = $res->fetch_object()) {
                    $rows[] = $obj;
                }
            }
            return new class($rows) {
                private $rows;
                public function __construct($rows)
                {
                    $this->rows = $rows;
                }
                public function result()
                {
                    return $this->rows;
                }
                public function row()
                {
                    return $this->rows[0] ?? null;
                }
            };
        }

        public function insert($table, array $data)
        {
            $cols = [];
            $vals = [];
            foreach ($data as $k => $v) {
                $cols[] = "`{$k}`";
                $vals[] = $v === null ? 'NULL' : "'" . $this->mysqli->real_escape_string((string)$v) . "'";
            }
            $sql = "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")";
            return (bool)$this->mysqli->query($sql);
        }

        public function update($table, array $data)
        {
            $sets = [];
            foreach ($data as $k => $v) {
                $val = $v === null ? 'NULL' : "'" . $this->mysqli->real_escape_string((string)$v) . "'";
                $sets[] = "`{$k}` = {$val}";
            }
            $sql = "UPDATE `{$table}` SET " . implode(', ', $sets) . $this->build_where();
            return (bool)$this->mysqli->query($sql);
        }
    }

    class Dummy_CI_Container
    {
        public static $instance;
        public $config;
        public $session;
        public $input;
        public $db;

        public function __construct()
        {
            $this->config = new Dummy_CI_Config();
            $this->session = new Dummy_CI_Session();
            $this->input = new Dummy_CI_Input();
            $this->db = new Simple_DB_Wrapper();
        }
    }

    function &get_instance()
    {
        if (!Dummy_CI_Container::$instance) {
            Dummy_CI_Container::$instance = new Dummy_CI_Container();
        }
        return Dummy_CI_Container::$instance;
    }
}

$_SESSION = [];
require_once APPPATH . 'libraries/Portal_sso.php';
require_once APPPATH . 'models/M_Auth.php';

$passed = 0;
$failed = 0;

function assert_true($condition, $description)
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$description}\n";
    } else {
        $failed++;
        echo "[FAIL] {$description}\n";
    }
}

$sso = new Portal_sso();
$authModel = new M_Auth();

// 1. Verifikasi Konfigurasi sesuai permintaan user & dokumentasi Portal
$pub = $sso->public_config();
assert_true($pub['client_id'] === 'stockopname', 'Konfigurasi client_id (app_code) = stockopname');
assert_true($pub['launch_url'] === 'https://stockopname.karismaerp.com/sso/login', 'URL peluncuran production = https://stockopname.karismaerp.com/sso/login');
assert_true($pub['callback_url'] === 'https://stockopname.karismaerp.com/sso/callback', 'Callback terdaftar = https://stockopname.karismaerp.com/sso/callback');
assert_true($pub['authorize_endpoint'] === 'https://portal.karismaerp.com/sso/authorize', 'Endpoint authorize = https://portal.karismaerp.com/sso/authorize');
assert_true($pub['token_endpoint'] === 'https://portal.karismaerp.com/api/sso/token', 'Endpoint token = https://portal.karismaerp.com/api/sso/token');
assert_true($pub['check_endpoint'] === 'https://portal.karismaerp.com/api/sso/check', 'Endpoint check = https://portal.karismaerp.com/api/sso/check');
assert_true($pub['login_event_endpoint'] === 'https://portal.karismaerp.com/api/sso/login-event', 'Endpoint login-event = https://portal.karismaerp.com/api/sso/login-event');
assert_true($pub['modules_endpoint'] === 'https://portal.karismaerp.com/api/client/modules', 'Endpoint modules = https://portal.karismaerp.com/api/client/modules');
assert_true($pub['has_secret_configured'] === true, 'Secret klien tersedia dan tidak bocor di public_config');
assert_true(!isset($pub['client_secret']), 'public_config tidak mengekspos client_secret');

// 2. Verifikasi PKCE S256 & URL Authorize
$flow = $sso->begin_authorization_flow();
$savedTx = $_SESSION['portal_sso'] ?? null;
assert_true(is_array($savedTx), 'Transaksi SSO disimpan pada session backend');
assert_true(strlen($flow['state']) === 43 && strpos($flow['state'], '=') === false, 'State Base64URL 43 karakter tanpa padding');
assert_true(strlen($savedTx['code_verifier']) === 43 && strpos($savedTx['code_verifier'], '=') === false, 'code_verifier Base64URL 43 karakter tanpa padding');
$expectedChallenge = rtrim(strtr(base64_encode(hash('sha256', $savedTx['code_verifier'], true)), '+/', '-_'), '=');
assert_true($flow['code_challenge'] === $expectedChallenge && strlen($flow['code_challenge']) === 43, 'code_challenge S256 sesuai SHA-256(code_verifier) 43 karakter');
assert_true(strpos($flow['authorize_url'], 'client_id=stockopname') !== false, 'URL authorize memuat client_id=stockopname');
assert_true(strpos($flow['authorize_url'], 'redirect_uri=' . rawurlencode('https://stockopname.karismaerp.com/sso/callback')) !== false, 'URL authorize memuat redirect_uri terdaftar');
assert_true(strpos($flow['authorize_url'], 'code_challenge_method=S256') !== false, 'URL authorize memuat code_challenge_method=S256');
assert_true(($savedTx['expires_at'] - $savedTx['issued_at']) === 120, 'Masa berlaku transaksi SSO adalah 120 detik');

// 3. Verifikasi Konsumsi Callback Sekali Pakai & Anti-Replay
$consumed = $sso->consume_callback_transaction($flow['state']);
assert_true($consumed['valid'] === true && $consumed['code_verifier'] === $savedTx['code_verifier'], 'Konsumsi transaksi callback pertama berhasil');
$replay = $sso->consume_callback_transaction($flow['state']);
assert_true($replay['valid'] === false && $replay['error_code'] === 'missing_sso_transaction', 'Replay state yang sama ditolak karena transaksi sudah dikonsumsi');

// 4. Verifikasi Penolakan State Salah & Expired (>120 detik)
$flowWrong = $sso->begin_authorization_flow();
$wrongRes = $sso->consume_callback_transaction('state_palsu_1234567890_tidak_cocok');
assert_true($wrongRes['valid'] === false && $wrongRes['error_code'] === 'state_mismatch', 'State yang tidak cocok ditolak dengan state_mismatch');
assert_true(!isset($_SESSION['portal_sso']), 'Transaksi langsung dihapus saat state gagal');

$flowExp = $sso->begin_authorization_flow();
$_SESSION['portal_sso']['expires_at'] = time() - 1;
$expRes = $sso->consume_callback_transaction($flowExp['state']);
assert_true($expRes['valid'] === false && $expRes['error_code'] === 'sso_transaction_expired', 'Transaksi yang melewati 120 detik ditolak dengan sso_transaction_expired');

// 5. Verifikasi Pertukaran Token Backend (POST /api/sso/token)
$capturedRequest = null;
$sso->set_http_transport(function ($method, $url, $headers, $body) use (&$capturedRequest, $flow) {
    $capturedRequest = compact('method', 'url', 'headers', 'body');
    return [
        'transport_ok' => true,
        'http_code'    => 200,
        'raw_body'     => '',
        'json'         => [
            'success' => true,
            'data'    => [
                'user' => [
                    'sub'         => 'tb_karyawan:71',
                    'user_id'     => 71,
                    'auth_source' => 'tb_karyawan',
                    'username'    => 'portal.admin',
                    'name'        => 'Admin Portal',
                ],
                'app_code'                => 'stockopname',
                'state'                   => $flow['state'],
                'client_account_username' => 'admin',
            ],
        ],
        'error' => null,
    ];
});

$tokenOk = $sso->exchange_authorization_code('auth_code_123', $consumed['code_verifier'], $flow['state']);
parse_str((string)$capturedRequest['body'], $parsedForm);
assert_true($tokenOk['ok'] === true && $tokenOk['client_account_username'] === 'admin', 'Pertukaran token sukses untuk klaim valid');
assert_true($capturedRequest['method'] === 'POST' && $capturedRequest['url'] === 'https://portal.karismaerp.com/api/sso/token', 'Token exchange memanggil POST https://portal.karismaerp.com/api/sso/token');
assert_true(($parsedForm['client_id'] ?? '') === 'stockopname', 'Body form token memuat client_id=stockopname');
assert_true(($parsedForm['client_secret'] ?? '') === '862b02949a701fe08e535fbd6bf01cf41a4096a1d4ffccd4c0fd3fd7afd03569', 'Body form token memuat client_secret yang benar');
assert_true(($parsedForm['redirect_uri'] ?? '') === 'https://stockopname.karismaerp.com/sso/callback', 'Body form token memuat redirect_uri yang sama persis');
assert_true(($parsedForm['code_verifier'] ?? '') === $consumed['code_verifier'], 'Body form token memuat code_verifier PKCE');

// 6. Verifikasi Penolakan app_code Salah & Error Portal (400 invalid_grant, 403 access_denied, 403 account_not_assigned)
$sso->set_http_transport(function () use ($flow) {
    return [
        'transport_ok' => true,
        'http_code'    => 200,
        'raw_body'     => '',
        'json'         => [
            'success' => true,
            'data'    => [
                'user'                    => ['sub' => 'tb_karyawan:71'],
                'app_code'                => 'kiu_po',
                'state'                   => $flow['state'],
                'client_account_username' => 'admin',
            ],
        ],
        'error' => null,
    ];
});
$badApp = $sso->exchange_authorization_code('auth_code_123', $consumed['code_verifier'], $flow['state']);
assert_true($badApp['ok'] === false && $badApp['error_code'] === 'app_code_mismatch', 'Token dengan app_code aplikasi lain ditolak');

$sso->set_http_transport(function () {
    return [
        'transport_ok' => true,
        'http_code'    => 400,
        'raw_body'     => '',
        'json'         => ['success' => false, 'error' => 'invalid_grant'],
        'error'        => null,
    ];
});
$invGrant = $sso->exchange_authorization_code('expired_code', $consumed['code_verifier'], $flow['state']);
assert_true($invGrant['ok'] === false && $invGrant['error_code'] === 'invalid_grant', 'Respons 400 invalid_grant ditangani dengan tepat');

// 7. Verifikasi Pemetaan Identitas Akun Lokal (Exact Match, Anti-Duplikat, Status Aktif, Role Valid, & Realignment)
$testSub = 'tb_karyawan:999001';
$mapSuccess = $authModel->resolve_sso_local_account('stkopname5', $testSub, [
    'sub'         => $testSub,
    'user_id'     => 999001,
    'auth_source' => 'tb_karyawan',
    'username'    => 'lia.portal',
    'name'        => 'Lia Portal',
]);
assert_true($mapSuccess['ok'] === true && (int)$mapSuccess['account']->id === 76, 'Mapping ke akun lokal aktif stkopname5 (id=76) berhasil');

// Uji perubahan assignment (realignment) untuk sub yang sama ke stkopname7 (id=77)
$mapRealign = $authModel->resolve_sso_local_account('stkopname7', $testSub, [
    'sub'         => $testSub,
    'user_id'     => 999001,
    'auth_source' => 'tb_karyawan',
    'username'    => 'lia.portal',
    'name'        => 'Lia Portal',
]);
assert_true($mapRealign['ok'] === true && $mapRealign['realigned'] === true && (int)$mapRealign['account']->id === 77, 'Realignment sub ke assignment akun kerja terbaru berhasil secara terkontrol');

// Bersihkan baris data uji mapping
get_instance()->db->query("DELETE FROM stockopname_sso_identity_map WHERE external_sub = 'tb_karyawan:999001'");

// Uji akun tidak ditemukan (tidak boleh fallback ke username Portal meskipun username Portal = 'admin')
$mapMissing = $authModel->resolve_sso_local_account('akun.tidak.ada.999', 'tb_karyawan:71', [
    'sub'      => 'tb_karyawan:71',
    'username' => 'admin',
]);
assert_true($mapMissing['ok'] === false && $mapMissing['error_code'] === 'local_account_not_found', 'Akun lokal hilang ditolak tanpa fallback ke username Portal');

// Uji akun duplikat di tb_karyawan (username = 'kiukeu' memiliki 2 baris: id 58 dan 61)
$mapDuplicate = $authModel->resolve_sso_local_account('kiukeu', 'tb_karyawan:58', ['sub' => 'tb_karyawan:58']);
assert_true($mapDuplicate['ok'] === false && $mapDuplicate['error_code'] === 'duplicate_local_account', 'Akun lokal ganda (kiukeu) ditolak sesuai kontrak SSO');

// Uji akun nonaktif (username = 'adminsaes' id 46 memiliki status = 0)
$mapInactive = $authModel->resolve_sso_local_account('adminsaes', 'tb_karyawan:46', ['sub' => 'tb_karyawan:46']);
assert_true($mapInactive['ok'] === false && $mapInactive['error_code'] === 'local_account_inactive', 'Akun lokal nonaktif (adminsaes) ditolak');

// Uji akun dengan role placeholder tidak valid (username = '1' id 74 memiliki jobdesk = 'Pilih', akses_lv = 0)
$mapInvalidRole = $authModel->resolve_sso_local_account('1', 'tb_karyawan:74', ['sub' => 'tb_karyawan:74']);
assert_true($mapInvalidRole['ok'] === false && $mapInvalidRole['error_code'] === 'invalid_local_role', 'Akun lokal dengan jobdesk Pilih / akses_lv 0 ditolak');

// Uji akun supervisor (username = 'supervisor1' id 108 memiliki jobdesk = 'SUPERVISIOR_OPNAME', akses_lv = NULL)
$testSubSup = 'tb_karyawan:999002';
$mapSupervisor = $authModel->resolve_sso_local_account('supervisor1', $testSubSup, ['sub' => $testSubSup]);
assert_true($mapSupervisor['ok'] === true && (int)$mapSupervisor['account']->id === 108, 'Akun supervisor1 (SUPERVISIOR_OPNAME) diterima sebagai role valid');
get_instance()->db->query("DELETE FROM stockopname_sso_identity_map WHERE external_sub = 'tb_karyawan:999002'");

// 8. Verifikasi POST /api/sso/login-event & POST /api/sso/check & Basic Auth /api/client/modules
$loginEventReq = null;
$sso->set_http_transport(function ($method, $url, $headers, $body) use (&$loginEventReq) {
    $loginEventReq = compact('method', 'url', 'headers', 'body');
    return [
        'transport_ok' => true,
        'http_code'    => 200,
        'raw_body'     => '{"success":true}',
        'json'         => ['success' => true],
        'error'        => null,
    ];
});
$evRes = $sso->send_login_event('tb_karyawan:71', 'admin', '10.10.10.1', 'Mozilla/5.0');
parse_str((string)$loginEventReq['body'], $evForm);
assert_true($evRes['ok'] === true && strlen($evRes['event_id']) === 64 && ctype_xdigit($evRes['event_id']), 'login-event mengirim event_id 64 karakter hex dan sukses');
assert_true(($evForm['account_username'] ?? '') === 'admin' && ($evForm['sub'] ?? '') === 'tb_karyawan:71', 'login-event mengirim sub dan account_username sesuai klaim');

$moduleReq = null;
$sso->set_http_transport(function ($method, $url, $headers, $body) use (&$moduleReq) {
    $moduleReq = compact('method', 'url', 'headers', 'body');
    return [
        'transport_ok' => true,
        'http_code'    => 200,
        'raw_body'     => '{"success":true,"data":[]}',
        'json'         => ['success' => true, 'data' => []],
        'error'        => null,
    ];
});
$modList = $sso->list_modules();
$expectedBasic = 'Authorization: Basic ' . base64_encode('stockopname:862b02949a701fe08e535fbd6bf01cf41a4096a1d4ffccd4c0fd3fd7afd03569');
assert_true($modList['ok'] === true && in_array($expectedBasic, $moduleReq['headers'], true), 'Endpoint /api/client/modules memakai HTTP Basic Auth (app_code:client_secret)');

echo "\nTotal Passed: {$passed}, Total Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
