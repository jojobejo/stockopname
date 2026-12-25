<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Adapter SSO Portal Karisma ERP (Authorization Code + PKCE S256)
 * Mengelola PKCE state/verifier, pertukaran token backend, cek prasyarat SSO,
 * pencatatan login-event, serta manajemen katalog modul aplikasi klien.
 */
class Portal_sso
{
    /** @var CI_Controller */
    protected $CI;

    /** @var array */
    protected $config = [];

    /** @var callable|null */
    protected $httpTransport = null;

    public function __construct($params = [])
    {
        $this->CI = &get_instance();
        $this->CI->config->load('portal_sso', true);
        $loaded = $this->CI->config->item('portal_sso', 'portal_sso');
        if (!is_array($loaded)) {
            $loaded = $this->CI->config->item('portal_sso') ?: [];
        }
        $this->config = array_merge($this->default_config(), $loaded, is_array($params) ? $params : []);
    }

    /**
     * Nilai default konfigurasi SSO
     */
    protected function default_config()
    {
        $baseUrl = 'https://portal.karismaerp.com';
        return [
            'portal_base_url'         => $baseUrl,
            'client_id'               => 'stockopname',
            'client_secret'           => '862b02949a701fe08e535fbd6bf01cf41a4096a1d4ffccd4c0fd3fd7afd03569',
            'launch_url'              => 'https://stockopname.karismaerp.com/sso/login',
            'callback_url'            => 'https://stockopname.karismaerp.com/sso/callback',
            'authorize_endpoint'      => $baseUrl . '/sso/authorize',
            'token_endpoint'          => $baseUrl . '/api/sso/token',
            'check_endpoint'          => $baseUrl . '/api/sso/check',
            'login_event_endpoint'    => $baseUrl . '/api/sso/login-event',
            'modules_endpoint'        => $baseUrl . '/api/client/modules',
            'code_challenge_method'   => 'S256',
            'state_ttl_seconds'       => 120,
            'http_timeout_seconds'    => 15,
            'connect_timeout_seconds' => 10,
            'verify_ssl'              => true,
            'ca_bundle_path'          => '',
            'provider_name'           => 'karisma_portal',
            'default_modules'         => [],
        ];
    }

    /**
     * Memungkinkan injeksi custom HTTP transport (untuk pengujian otomatis)
     */
    public function set_http_transport(?callable $transport)
    {
        $this->httpTransport = $transport;
    }

    /**
     * Mengambil informasi konfigurasi publik (tanpa client_secret)
     */
    public function public_config()
    {
        return [
            'portal_base_url'       => $this->config['portal_base_url'],
            'client_id'             => $this->config['client_id'],
            'launch_url'            => $this->config['launch_url'],
            'callback_url'          => $this->config['callback_url'],
            'authorize_endpoint'    => $this->config['authorize_endpoint'],
            'token_endpoint'        => $this->config['token_endpoint'],
            'check_endpoint'        => $this->config['check_endpoint'],
            'login_event_endpoint'  => $this->config['login_event_endpoint'],
            'modules_endpoint'      => $this->config['modules_endpoint'],
            'code_challenge_method' => $this->config['code_challenge_method'],
            'state_ttl_seconds'     => (int)$this->config['state_ttl_seconds'],
            'provider_name'         => $this->config['provider_name'],
            'has_secret_configured' => trim((string)$this->config['client_secret']) !== '',
        ];
    }

    /**
     * Encode nilai biner ke Base64URL tanpa padding (=)
     */
    public function base64url_encode($binaryValue)
    {
        return rtrim(strtr(base64_encode((string)$binaryValue), '+/', '-_'), '=');
    }

    /**
     * Membuat pasangan state, code_verifier, dan code_challenge (PKCE S256)
     */
    public function generate_pkce_pair()
    {
        $state = $this->base64url_encode(random_bytes(32));
        $codeVerifier = $this->base64url_encode(random_bytes(32));
        $codeChallenge = $this->base64url_encode(hash('sha256', $codeVerifier, true));

        return [
            'state'                 => $state,
            'code_verifier'         => $codeVerifier,
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];
    }

    /**
     * Memulai transaksi SSO baru, menyimpan state & verifier di session server,
     * dan mengembalikan URL redirect authorize Portal.
     */
    public function begin_authorization_flow()
    {
        $pkce = $this->generate_pkce_pair();
        $now = time();
        $ttl = max(30, (int)($this->config['state_ttl_seconds'] ?? 120));

        $transaction = [
            'state'         => $pkce['state'],
            'code_verifier' => $pkce['code_verifier'],
            'issued_at'     => $now,
            'expires_at'    => $now + $ttl,
            'consumed'      => false,
        ];

        $this->CI->session->set_userdata('portal_sso', $transaction);
        $_SESSION['portal_sso'] = $transaction;

        $query = http_build_query([
            'client_id'             => (string)$this->config['client_id'],
            'redirect_uri'          => (string)$this->config['callback_url'],
            'state'                 => $pkce['state'],
            'code_challenge'        => $pkce['code_challenge'],
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        return [
            'authorize_url'         => $this->config['authorize_endpoint'] . '?' . $query,
            'state'                 => $pkce['state'],
            'code_challenge'        => $pkce['code_challenge'],
            'code_challenge_method' => 'S256',
            'expires_at'            => $transaction['expires_at'],
        ];
    }

    /**
     * Mengonsumsi transaksi SSO dari session sekali pakai (sebelum menukar code)
     * dan memvalidasi state serta masa berlaku secara waktu-konstan.
     */
    public function consume_callback_transaction($incomingState)
    {
        $transaction = $this->CI->session->userdata('portal_sso');
        if (!is_array($transaction) && isset($_SESSION['portal_sso']) && is_array($_SESSION['portal_sso'])) {
            $transaction = $_SESSION['portal_sso'];
        }

        // Konsumsi transaksi segera agar tidak dapat di-replay
        $this->CI->session->unset_userdata('portal_sso');
        unset($_SESSION['portal_sso']);

        $incomingState = trim((string)$incomingState);
        $stateLen = strlen($incomingState);
        if ($stateLen < 16 || $stateLen > 512) {
            return [
                'valid'      => false,
                'error_code' => 'invalid_state_format',
                'message'    => 'Parameter state SSO tidak valid.',
            ];
        }

        if (!is_array($transaction) || empty($transaction['state']) || empty($transaction['code_verifier'])) {
            return [
                'valid'      => false,
                'error_code' => 'missing_sso_transaction',
                'message'    => 'Sesi permintaan login SSO tidak ditemukan atau sudah digunakan. Silakan ulangi login dari Portal.',
            ];
        }

        if (!empty($transaction['consumed'])) {
            return [
                'valid'      => false,
                'error_code' => 'transaction_already_consumed',
                'message'    => 'Transaksi SSO ini sudah pernah diproses. Silakan mulai ulang login SSO.',
            ];
        }

        $now = time();
        $expiresAt = (int)($transaction['expires_at'] ?? 0);
        if ($expiresAt <= 0 || $now > $expiresAt) {
            return [
                'valid'      => false,
                'error_code' => 'sso_transaction_expired',
                'message'    => 'Batas waktu autentikasi SSO (120 detik) telah habis. Silakan ulangi login dari Portal.',
            ];
        }

        if (!hash_equals((string)$transaction['state'], $incomingState)) {
            return [
                'valid'      => false,
                'error_code' => 'state_mismatch',
                'message'    => 'Verifikasi keamanan state SSO tidak cocok. Permintaan login ditolak.',
            ];
        }

        return [
            'valid'         => true,
            'state'         => (string)$transaction['state'],
            'code_verifier' => (string)$transaction['code_verifier'],
            'issued_at'     => (int)($transaction['issued_at'] ?? $now),
            'expires_at'    => $expiresAt,
        ];
    }

    /**
     * Menukar authorization code ke endpoint POST /api/sso/token Portal
     * dan memvalidasi klaim identitas yang dikembalikan.
     */
    public function exchange_authorization_code($code, $codeVerifier, $expectedState)
    {
        $code = trim((string)$code);
        $codeVerifier = trim((string)$codeVerifier);
        $expectedState = trim((string)$expectedState);

        if ($code === '' || $codeVerifier === '' || $expectedState === '') {
            return [
                'ok'           => false,
                'http_code'    => 400,
                'error_code'   => 'invalid_request',
                'user_message' => 'Parameter otorisasi SSO tidak lengkap.',
            ];
        }

        $formParams = [
            'client_id'     => (string)$this->config['client_id'],
            'client_secret' => (string)$this->config['client_secret'],
            'code'          => $code,
            'redirect_uri'  => (string)$this->config['callback_url'],
            'code_verifier' => $codeVerifier,
        ];

        $response = $this->send_form_post($this->config['token_endpoint'], $formParams);

        if (!$response['transport_ok']) {
            return [
                'ok'           => false,
                'http_code'    => 503,
                'error_code'   => 'temporarily_unavailable',
                'user_message' => 'Gagal menghubungi server SSO Portal. Silakan coba beberapa saat lagi.',
                'audit_detail' => 'Transport error saat menghubungi endpoint token Portal.',
            ];
        }

        $httpCode = (int)$response['http_code'];
        $body = is_array($response['json']) ? $response['json'] : [];

        if ($httpCode !== 200 || empty($body['success']) || !is_array($body['data'] ?? null)) {
            $portalError = $this->extract_error_code($body, $httpCode);
            return [
                'ok'           => false,
                'http_code'    => $httpCode ?: 400,
                'error_code'   => $portalError,
                'user_message' => $this->friendly_error_message($portalError, $httpCode),
                'audit_detail' => 'Pertukaran token ditolak oleh Portal dengan kode: ' . $portalError . ' (HTTP ' . $httpCode . ')',
            ];
        }

        $data = $body['data'];
        $returnedAppCode = trim((string)($data['app_code'] ?? ''));
        $returnedState = trim((string)($data['state'] ?? ''));
        $clientAccountUsername = trim((string)($data['client_account_username'] ?? ''));
        $userClaim = is_array($data['user'] ?? null) ? $data['user'] : [];
        $sub = trim((string)($userClaim['sub'] ?? ''));

        if ($returnedAppCode === '' || !hash_equals((string)$this->config['client_id'], $returnedAppCode)) {
            return [
                'ok'           => false,
                'http_code'    => 400,
                'error_code'   => 'app_code_mismatch',
                'user_message' => 'Klaim aplikasi SSO tidak sesuai dengan aplikasi tujuan.',
                'audit_detail' => 'app_code dari token (' . $returnedAppCode . ') tidak cocok dengan ' . $this->config['client_id'],
            ];
        }

        if ($returnedState === '' || !hash_equals($expectedState, $returnedState)) {
            return [
                'ok'           => false,
                'http_code'    => 400,
                'error_code'   => 'token_state_mismatch',
                'user_message' => 'Klaim state dari respons token Portal tidak cocok.',
                'audit_detail' => 'State pada klaim token tidak cocok dengan state sesi klien.',
            ];
        }

        if (!$this->is_valid_sub($sub)) {
            return [
                'ok'           => false,
                'http_code'    => 400,
                'error_code'   => 'invalid_sub_claim',
                'user_message' => 'Identitas pengguna (sub) dari Portal tidak valid.',
                'audit_detail' => 'Format klaim user.sub tidak valid.',
            ];
        }

        if ($clientAccountUsername === '') {
            return [
                'ok'           => false,
                'http_code'    => 403,
                'error_code'   => 'account_not_assigned',
                'user_message' => 'Akun kerja untuk aplikasi Stockopname belum ditetapkan pada Portal. Hubungi Administrator.',
                'audit_detail' => 'client_account_username kosong pada klaim token.',
            ];
        }

        list($subSource, $subId) = explode(':', $sub, 2);
        $authSource = trim((string)($userClaim['auth_source'] ?? $subSource));

        return [
            'ok'                      => true,
            'http_code'               => 200,
            'app_code'                => $returnedAppCode,
            'state'                   => $returnedState,
            'client_account_username' => $clientAccountUsername,
            'user'                    => [
                'sub'         => $sub,
                'user_id'     => isset($userClaim['user_id']) ? (int)$userClaim['user_id'] : (int)$subId,
                'auth_source' => $authSource,
                'username'    => trim((string)($userClaim['username'] ?? '')),
                'name'        => trim((string)($userClaim['name'] ?? '')),
            ],
        ];
    }

    /**
     * Mengirim konfirmasi login ke POST /api/sso/login-event setelah akun & role lokal valid
     */
    public function send_login_event($sub, $accountUsername, $sourceIp = null, $userAgent = null, $eventId = null)
    {
        $sub = trim((string)$sub);
        $accountUsername = trim((string)$accountUsername);
        $eventId = $eventId && preg_match('/^[a-f0-9]{64}$/i', (string)$eventId)
            ? strtolower((string)$eventId)
            : bin2hex(random_bytes(32));

        $formParams = [
            'client_id'        => (string)$this->config['client_id'],
            'client_secret'    => (string)$this->config['client_secret'],
            'sub'              => $sub,
            'account_username' => $accountUsername,
            'event_id'         => $eventId,
        ];

        if ($sourceIp !== null && trim((string)$sourceIp) !== '') {
            $formParams['source_ip'] = trim((string)$sourceIp);
        }
        if ($userAgent !== null && trim((string)$userAgent) !== '') {
            $formParams['user_agent'] = substr(trim((string)$userAgent), 0, 500);
        }

        $response = $this->send_form_post($this->config['login_event_endpoint'], $formParams);
        $httpCode = (int)$response['http_code'];
        $body = is_array($response['json']) ? $response['json'] : [];
        $ok = $response['transport_ok'] && $httpCode === 200 && !empty($body['success']);

        $errorCode = !$ok ? $this->extract_error_code($body, $httpCode) : null;

        return [
            'ok'         => $ok,
            'http_code'  => $httpCode,
            'event_id'   => $eventId,
            'error_code' => $errorCode,
            'message'    => $ok
                ? 'Konfirmasi login-event berhasil dicatat oleh Portal.'
                : 'Gagal mencatat login-event ke Portal (' . ($errorCode ?: 'HTTP ' . $httpCode) . ').',
        ];
    }

    /**
     * Memeriksa kesiapan konfigurasi klien & prasyarat SSO pada Portal (POST /api/sso/check)
     * Tanpa membuat session atau authorization code.
     */
    public function check_sso_readiness($sub)
    {
        $sub = trim((string)$sub);
        if (!$this->is_valid_sub($sub)) {
            return [
                'ok'           => false,
                'http_code'    => 400,
                'error_code'   => 'invalid_request',
                'portal_ready' => false,
                'message'      => 'Parameter sub wajib berformat sumber:id (contoh: tb_karyawan:123).',
            ];
        }

        $formParams = [
            'client_id'     => (string)$this->config['client_id'],
            'client_secret' => (string)$this->config['client_secret'],
            'sub'           => $sub,
            'redirect_uri'  => (string)$this->config['callback_url'],
        ];

        $response = $this->send_form_post($this->config['check_endpoint'], $formParams);
        if (!$response['transport_ok']) {
            return [
                'ok'           => false,
                'http_code'    => 503,
                'error_code'   => 'temporarily_unavailable',
                'portal_ready' => false,
                'message'      => 'Tidak dapat terhubung ke endpoint /api/sso/check Portal.',
            ];
        }

        $httpCode = (int)$response['http_code'];
        $body = is_array($response['json']) ? $response['json'] : [];
        if ($httpCode !== 200 || empty($body['success']) || !is_array($body['data'] ?? null)) {
            $err = $this->extract_error_code($body, $httpCode);
            return [
                'ok'           => false,
                'http_code'    => $httpCode ?: 400,
                'error_code'   => $err,
                'portal_ready' => false,
                'message'      => $this->friendly_error_message($err, $httpCode),
            ];
        }

        $data = $body['data'];
        $checks = is_array($data['checks'] ?? null) ? $data['checks'] : [];
        $allChecksPassed = !empty($data['portal_ready']);
        foreach ($checks as $check) {
            if (isset($check['status']) && strtolower((string)$check['status']) !== 'pass') {
                $allChecksPassed = false;
            }
        }

        return [
            'ok'                      => true,
            'http_code'               => 200,
            'app_code'                => $data['app_code'] ?? $this->config['client_id'],
            'sub'                     => $data['sub'] ?? $sub,
            'portal_ready'            => $allChecksPassed,
            'client_account_username' => $data['client_account_username'] ?? null,
            'checks'                  => $checks,
            'client_session_verified' => (bool)($data['client_session_verified'] ?? false),
            'next_step'               => $data['next_step'] ?? '',
        ];
    }

    /**
     * Daftar modul klien di Portal (GET /api/client/modules) dengan HTTP Basic Auth
     */
    public function list_modules()
    {
        return $this->send_module_request('GET', '');
    }

    /**
     * Detail modul klien di Portal (GET /api/client/modules/{module_code})
     */
    public function get_module($moduleCode)
    {
        $moduleCode = rawurlencode(trim((string)$moduleCode));
        return $this->send_module_request('GET', '/' . $moduleCode);
    }

    /**
     * Tambah modul klien di Portal (POST /api/client/modules)
     */
    public function create_module(array $payload)
    {
        return $this->send_module_request('POST', '', $this->sanitize_module_payload($payload));
    }

    /**
     * Ubah modul klien di Portal (PUT / PATCH /api/client/modules/{module_code})
     */
    public function update_module($moduleCode, array $payload, $method = 'PUT')
    {
        $method = strtoupper(trim((string)$method));
        if (!in_array($method, ['PUT', 'PATCH'], true)) {
            $method = 'PUT';
        }
        $moduleCode = rawurlencode(trim((string)$moduleCode));
        return $this->send_module_request($method, '/' . $moduleCode, $this->sanitize_module_payload($payload));
    }

    /**
     * Hapus modul klien di Portal (DELETE /api/client/modules/{module_code})
     */
    public function delete_module($moduleCode)
    {
        $moduleCode = rawurlencode(trim((string)$moduleCode));
        return $this->send_module_request('DELETE', '/' . $moduleCode);
    }

    /**
     * Sinkronisasi daftar modul default Stockopname ke katalog modul Portal
     */
    public function sync_default_modules()
    {
        $modules = is_array($this->config['default_modules'] ?? null) ? $this->config['default_modules'] : [];
        $results = [];

        foreach ($modules as $mod) {
            $code = trim((string)($mod['module_code'] ?? ''));
            if ($code === '') {
                continue;
            }
            $existing = $this->get_module($code);
            if ($existing['ok'] && (int)$existing['http_code'] === 200) {
                $res = $this->update_module($code, $mod, 'PUT');
                $results[$code] = ['action' => 'updated', 'result' => $res];
            } else {
                $res = $this->create_module($mod);
                $results[$code] = ['action' => 'created', 'result' => $res];
            }
        }

        return $results;
    }

    /**
     * Memvalidasi format klaim sub (misal tb_karyawan:123 atau tb_users:45)
     */
    public function is_valid_sub($sub)
    {
        return (bool)preg_match('/^[a-zA-Z0-9_]+:[0-9]+$/', trim((string)$sub));
    }

    /**
     * Menerjemahkan kode error SSO Portal menjadi pesan yang aman untuk pengguna
     */
    public function friendly_error_message($errorCode, $httpCode = 400)
    {
        $errorCode = strtolower(trim((string)$errorCode));
        $messages = [
            'invalid_request'         => 'Permintaan autentikasi SSO tidak valid atau parameter tidak lengkap (400).',
            'invalid_grant'           => 'Kode otorisasi SSO tidak valid, sudah kedaluwarsa (lebih dari 120 detik), atau sudah pernah digunakan (400). Silakan ulangi login dari Portal.',
            'invalid_client'          => 'Kredensial klien SSO tidak valid atau aplikasi sedang dinonaktifkan pada Portal (401).',
            'account_not_assigned'    => 'Akun kerja lokal untuk aplikasi Stockopname belum ditetapkan pada identitas Portal Anda (403). Silakan hubungi Administrator.',
            'access_denied'           => 'Anda tidak memiliki izin akses ke aplikasi Stockopname pada Portal Karisma ERP (403).',
            'login_event_rejected'    => 'Pencatatan histori login SSO ditolak oleh Portal karena ketidaksesuaian assignment akun (409).',
            'method_not_allowed'      => 'Metode HTTP untuk endpoint SSO tidak diizinkan (405).',
            'temporarily_unavailable' => 'Layanan SSO Portal sedang tidak tersedia sementara waktu (503). Silakan coba kembali.',
        ];

        if (isset($messages[$errorCode])) {
            return $messages[$errorCode];
        }

        if ((int)$httpCode === 403) {
            return $messages['access_denied'];
        }
        if ((int)$httpCode === 401) {
            return $messages['invalid_client'];
        }
        if ((int)$httpCode >= 500) {
            return $messages['temporarily_unavailable'];
        }

        return 'Autentikasi SSO gagal diproses. Silakan ulangi login melalui Portal Karisma ERP.';
    }

    /**
     * Mengekstrak kode error standar dari body JSON Portal
     */
    protected function extract_error_code(array $body, $httpCode)
    {
        foreach (['error', 'error_code', 'code'] as $key) {
            if (!empty($body[$key]) && is_string($body[$key])) {
                return strtolower(trim($body[$key]));
            }
        }
        if (isset($body['data']) && is_array($body['data'])) {
            foreach (['error', 'error_code', 'code'] as $key) {
                if (!empty($body['data'][$key]) && is_string($body['data'][$key])) {
                    return strtolower(trim($body['data'][$key]));
                }
            }
        }

        $map = [
            400 => 'invalid_grant',
            401 => 'invalid_client',
            403 => 'access_denied',
            405 => 'method_not_allowed',
            409 => 'login_event_rejected',
            503 => 'temporarily_unavailable',
        ];

        return $map[(int)$httpCode] ?? 'sso_error';
    }

    /**
     * Filter field yang diizinkan untuk body JSON /api/client/modules
     */
    protected function sanitize_module_payload(array $payload)
    {
        $allowed = ['module_code', 'module_name', 'description', 'module_url', 'sort_order', 'is_active'];
        $clean = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $payload)) {
                if ($field === 'sort_order') {
                    $clean[$field] = (int)$payload[$field];
                } elseif ($field === 'is_active') {
                    $clean[$field] = (bool)$payload[$field];
                } else {
                    $clean[$field] = trim((string)$payload[$field]);
                }
            }
        }
        return $clean;
    }

    /**
     * Mengirim request POST application/x-www-form-urlencoded ke Portal
     */
    protected function send_form_post($url, array $formParams)
    {
        $headers = [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
        ];
        $body = http_build_query($formParams, '', '&');
        return $this->execute_http('POST', $url, $headers, $body);
    }

    /**
     * Mengirim request JSON dengan HTTP Basic Auth ke /api/client/modules
     */
    protected function send_module_request($method, $pathSuffix = '', ?array $jsonPayload = null)
    {
        $url = rtrim((string)$this->config['modules_endpoint'], '/') . $pathSuffix;
        $basicCredentials = base64_encode($this->config['client_id'] . ':' . $this->config['client_secret']);
        $headers = [
            'Authorization: Basic ' . $basicCredentials,
            'Accept: application/json',
        ];
        $body = null;
        if ($jsonPayload !== null) {
            $headers[] = 'Content-Type: application/json';
            $body = json_encode($jsonPayload);
        }

        $res = $this->execute_http($method, $url, $headers, $body);
        $httpCode = (int)$res['http_code'];
        $json = is_array($res['json']) ? $res['json'] : [];
        $ok = $res['transport_ok'] && $httpCode >= 200 && $httpCode < 300;

        return [
            'ok'         => $ok,
            'http_code'  => $httpCode,
            'data'       => $json['data'] ?? $json,
            'error_code' => !$ok ? $this->extract_error_code($json, $httpCode) : null,
        ];
    }

    /**
     * Eksekusi HTTP request via cURL dengan verifikasi sertifikat TLS
     */
    protected function execute_http($method, $url, array $headers = [], $body = null)
    {
        if (is_callable($this->httpTransport)) {
            return call_user_func($this->httpTransport, $method, $url, $headers, $body);
        }

        if (!function_exists('curl_init')) {
            return [
                'transport_ok' => false,
                'http_code'    => 0,
                'raw_body'     => '',
                'json'         => null,
                'error'        => 'Ekstensi PHP cURL tidak tersedia.',
            ];
        }

        $ch = curl_init();
        $timeout = max(5, (int)($this->config['http_timeout_seconds'] ?? 15));
        $connectTimeout = max(3, (int)($this->config['connect_timeout_seconds'] ?? 10));
        $verifySsl = (bool)($this->config['verify_ssl'] ?? true);

        $options = [
            CURLOPT_URL            => $url,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ];

        $caBundle = trim((string)($this->config['ca_bundle_path'] ?? ''));
        if ($caBundle !== '' && is_file($caBundle)) {
            $options[CURLOPT_CAINFO] = $caBundle;
        }

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($ch, $options);
        $rawBody = curl_exec($ch);
        $curlErrNo = curl_errno($ch);
        $curlError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawBody === false || $curlErrNo !== 0) {
            return [
                'transport_ok' => false,
                'http_code'    => $httpCode,
                'raw_body'     => '',
                'json'         => null,
                'error'        => $curlError ?: 'cURL error ' . $curlErrNo,
            ];
        }

        $decoded = json_decode((string)$rawBody, true);

        return [
            'transport_ok' => true,
            'http_code'    => $httpCode,
            'raw_body'     => (string)$rawBody,
            'json'         => is_array($decoded) ? $decoded : null,
            'error'        => null,
        ];
    }
}
