<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_Auth');
        $this->load->library('Portal_sso', null, 'portal_sso');
    }

    public function index()
    {
        $data = [
            'sso_login_url' => site_url('sso/login'),
        ];
        $this->load->view("partial/login/header", $data);
        $this->load->view("content/login/body", $data);
        $this->load->view("partial/login/footer", $data);
    }

    /**
     * Login lokal menggunakan username & password
     */
    public function process()
    {
        $username = trim((string) $this->input->post('user_isi'));
        $password = (string) $this->input->post('pass_isi');
        $auth_candidates = method_exists($this->M_Auth, 'get_auth_candidates')
            ? $this->M_Auth->get_auth_candidates($username)
            : array_filter([$this->M_Auth->get_auth_user($username)]);
        $key = null;

        if (empty($auth_candidates)) {
            $this->M_Auth->log_login((object)['username' => $username], 'failed', 'Username tidak ditemukan');
            $this->session->set_flashdata("gagal", "username salah");
            redirect('Auth');
            return;
        }

        foreach ($auth_candidates as $candidate) {
            if ($this->M_Auth->verify_password($password, $candidate->password ?? '')) {
                $key = $candidate;
                break;
            }
        }

        if (!$key) {
            $this->M_Auth->log_login($auth_candidates[0], 'failed', 'Password salah');
            $this->session->set_flashdata("gagal", "username / password salah!!!");
            redirect('Auth');
            return;
        }

        $eligibility = $this->M_Auth->validate_local_account_eligibility($key);
        if (!$eligibility['valid']) {
            $this->M_Auth->log_login($key, 'blocked', $eligibility['error_code'] ?? 'User tidak memenuhi syarat akses');
            $this->session->set_flashdata("gagal", $eligibility['user_message'] ?: "User nonaktif. Hubungi administrator.");
            redirect('Auth');
            return;
        }

        $this->clear_local_identity_session();
        $this->rotate_session_id();

        $auth_source = $key->auth_source ?? 'tb_karyawan';
        $data_session = $this->build_session_payload($key, [
            'auth_method'       => 'local_password',
            'sso_authenticated' => false,
            'sso_sub'           => null,
        ]);

        $this->session->set_userdata($data_session);
        if ($this->M_Auth->password_should_be_hashed($key->password ?? '')) {
            $this->M_Auth->update_password_hash($key->id, $auth_source, $password);
        }
        $this->M_Auth->update_last_login($key->id, $auth_source);
        $this->M_Auth->log_login($key, 'success', 'Login berhasil');

        $this->redirect_by_user_role($key);
    }

    /**
     * Route Peluncuran SSO: GET /sso/login (alias: /auth/sso/start, /sso/start)
     * Membuang identitas session lokal lama, membuat state + PKCE S256, lalu redirect ke Portal.
     */
    public function sso_login()
    {
        if (strtoupper((string)$this->input->method(true)) !== 'GET') {
            $this->output
                ->set_status_header(405)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => 'method_not_allowed',
                    'message' => 'Gunakan metode GET untuk memulai alur SSO.',
                ]));
            return;
        }

        // Buang identitas lokal lama sebelum menerbitkan transaksi SSO baru (mencegah kebocoran session antar user)
        $this->clear_local_identity_session();
        $this->rotate_session_id();

        $flow = $this->portal_sso->begin_authorization_flow();

        $this->M_Auth->log_sso_audit([
            'event_type' => 'sso_start',
            'status'     => 'initiated',
            'message'    => 'Memulai alur SSO Authorization Code + PKCE S256 ke Portal.',
        ]);

        redirect($flow['authorize_url'], 'location', 302);
    }

    /**
     * Route Callback Terdaftar SSO: GET /sso/callback (alias: /auth/sso/callback)
     * Memvalidasi state secara konstan, menukar code dari backend, memvalidasi tepat satu akun lokal,
     * merotasi session, mencatat login-event ke Portal, lalu mengarahkan ke dashboard sesuai role.
     */
    public function sso_callback()
    {
        if (strtoupper((string)$this->input->method(true)) !== 'GET') {
            $this->output
                ->set_status_header(405)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => 'method_not_allowed',
                    'message' => 'Gunakan metode GET untuk callback SSO.',
                ]));
            return;
        }

        // Pastikan identitas lokal lama selalu dibersihkan sebelum memproses callback
        $this->clear_local_identity_session();

        $portalError = trim((string)$this->input->get('error', true));
        if ($portalError !== '') {
            // Konsumsi transaksi SSO yang sedang berjalan
            $this->session->unset_userdata('portal_sso');
            unset($_SESSION['portal_sso']);

            $friendlyMessage = $this->portal_sso->friendly_error_message($portalError, 403);
            $this->M_Auth->log_sso_audit([
                'event_type' => 'sso_callback',
                'status'     => 'failed',
                'error_code' => $portalError,
                'message'    => 'Portal mengembalikan error pada callback: ' . $portalError,
            ]);

            $this->session->set_flashdata('gagal', $friendlyMessage);
            redirect('Auth');
            return;
        }

        $code = trim((string)$this->input->get('code', false));
        $state = trim((string)$this->input->get('state', false));

        if ($code === '' || $state === '') {
            $this->session->unset_userdata('portal_sso');
            unset($_SESSION['portal_sso']);

            $this->M_Auth->log_sso_audit([
                'event_type' => 'sso_callback',
                'status'     => 'rejected',
                'error_code' => 'invalid_request',
                'message'    => 'Callback SSO ditolak karena parameter code atau state kosong.',
            ]);

            $this->session->set_flashdata('gagal', 'Parameter otorisasi SSO tidak lengkap. Silakan masuk ulang melalui Portal.');
            redirect('Auth');
            return;
        }

        // Konsumsi transaksi SSO sekali pakai sebelum menukar code ke Portal
        $tx = $this->portal_sso->consume_callback_transaction($state);
        if (!$tx['valid']) {
            $this->M_Auth->log_sso_audit([
                'event_type' => 'sso_callback',
                'status'     => 'rejected',
                'error_code' => $tx['error_code'],
                'message'    => $tx['message'],
            ]);

            $this->session->set_flashdata('gagal', $tx['message']);
            redirect('Auth');
            return;
        }

        // Tukar authorization code dengan klaim identitas melalui backend HTTPS
        $tokenResult = $this->portal_sso->exchange_authorization_code($code, $tx['code_verifier'], $tx['state']);
        if (!$tokenResult['ok']) {
            $this->M_Auth->log_sso_audit([
                'event_type' => 'token_exchange',
                'status'     => 'failed',
                'error_code' => $tokenResult['error_code'],
                'message'    => $tokenResult['audit_detail'] ?? $tokenResult['user_message'],
            ]);

            $this->session->set_flashdata('gagal', $tokenResult['user_message']);
            redirect('Auth');
            return;
        }

        $portalUser = $tokenResult['user'];
        $externalSub = (string)$portalUser['sub'];
        $portalUsername = (string)($portalUser['username'] ?? '');
        $clientAccountUsername = (string)$tokenResult['client_account_username'];

        // Cari tepat satu akun lokal sesuai client_account_username dan validasi status & role lokal
        $mapping = $this->M_Auth->resolve_sso_local_account(
            $clientAccountUsername,
            $externalSub,
            $portalUser
        );

        if (!$mapping['ok']) {
            $this->M_Auth->log_sso_audit([
                'event_type'              => 'identity_mapping',
                'status'                  => 'rejected',
                'error_code'              => $mapping['error_code'],
                'external_sub'            => $externalSub,
                'portal_username'         => $portalUsername,
                'client_account_username' => $clientAccountUsername,
                'local_user_id'           => $mapping['local_user_id'] ?? null,
                'message'                 => $mapping['audit_message'] ?? $mapping['user_message'],
            ]);

            $this->M_Auth->log_login(
                (object)[
                    'id'       => $mapping['local_user_id'] ?? null,
                    'username' => $clientAccountUsername,
                ],
                'blocked',
                'SSO ditolak: ' . ($mapping['error_code'] ?? 'invalid_account')
            );

            $this->clear_local_identity_session();
            $this->session->set_flashdata('gagal', $mapping['user_message']);
            redirect('Auth');
            return;
        }

        $localAccount = $mapping['account'];
        $authSource = $localAccount->auth_source ?? 'tb_karyawan';

        if (!empty($mapping['realigned'])) {
            $this->M_Auth->log_sso_audit([
                'event_type'              => 'identity_mapping_realigned',
                'status'                  => 'success',
                'external_sub'            => $externalSub,
                'portal_username'         => $portalUsername,
                'client_account_username' => $clientAccountUsername,
                'local_user_id'           => (int)$localAccount->id,
                'message'                 => 'Mapping sub diselaraskan dari ' . $mapping['previous_account_info'] . ' ke ' . $clientAccountUsername . ' (id=' . $localAccount->id . ').',
            ]);
        }

        // Rotasi ID session sebelum menetapkan identitas login baru
        $this->rotate_session_id();

        $sessionPayload = $this->build_session_payload($localAccount, [
            'auth_method'         => 'portal_sso',
            'sso_authenticated'   => true,
            'sso_sub'             => $externalSub,
            'sso_portal_username' => $portalUsername,
            'sso_portal_name'     => (string)($portalUser['name'] ?? ''),
            'sso_login_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->session->set_userdata($sessionPayload);
        $this->M_Auth->update_last_login($localAccount->id, $authSource);
        $this->M_Auth->log_login($localAccount, 'success', 'Login SSO Portal berhasil (' . $externalSub . ')');

        // Kirim konfirmasi login-event ke Portal setelah akun lokal & role tervalidasi
        $loginEvent = $this->portal_sso->send_login_event(
            $externalSub,
            $clientAccountUsername,
            $this->input->ip_address(),
            $this->input->user_agent()
        );

        $this->M_Auth->log_sso_audit([
            'event_type'              => 'login_event',
            'status'                  => $loginEvent['ok'] ? 'success' : 'warning',
            'error_code'              => $loginEvent['error_code'],
            'external_sub'            => $externalSub,
            'portal_username'         => $portalUsername,
            'client_account_username' => $clientAccountUsername,
            'local_user_id'           => (int)$localAccount->id,
            'event_id'                => $loginEvent['event_id'],
            'message'                 => $loginEvent['message'],
        ]);

        $this->redirect_by_user_role($localAccount);
    }

    /**
     * Endpoint Status Session Lokal: GET /api/session
     * Mengembalikan profil session lokal tanpa mengungkap secret/token Portal.
     */
    public function api_session()
    {
        if (strtoupper((string)$this->input->method(true)) !== 'GET') {
            $this->output
                ->set_status_header(405)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => 'method_not_allowed',
                ]));
            return;
        }

        $loggedIn = (bool)$this->session->userdata('logged_in');
        if (!$loggedIn) {
            $this->output
                ->set_status_header(200)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => true,
                    'data'    => [
                        'authenticated' => false,
                        'user'          => null,
                    ],
                ]));
            return;
        }

        $this->output
            ->set_status_header(200)
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data'    => [
                    'authenticated' => true,
                    'auth_method'   => $this->session->userdata('auth_method') ?: 'local_password',
                    'user'          => [
                        'id'                 => (int)$this->session->userdata('id'),
                        'username'           => (string)$this->session->userdata('username'),
                        'nama'               => (string)$this->session->userdata('nama'),
                        'nik'                => $this->session->userdata('nik'),
                        'departemen'         => $this->session->userdata('departemen'),
                        'jobdesk'            => (string)$this->session->userdata('jobdesk'),
                        'akses_lv'           => (int)$this->session->userdata('akses_lv'),
                        'wilayah'            => $this->session->userdata('wilayah'),
                        'tim'                => $this->session->userdata('tim'),
                        'is_admin_dashboard' => (bool)$this->session->userdata('is_admin_dashboard'),
                    ],
                    'sso'           => [
                        'authenticated'   => (bool)$this->session->userdata('sso_authenticated'),
                        'sub'             => $this->session->userdata('sso_sub'),
                        'portal_username' => $this->session->userdata('sso_portal_username'),
                        'login_at'        => $this->session->userdata('sso_login_at'),
                    ],
                ],
            ]));
    }

    /**
     * Endpoint Diagnostik Kesiapan SSO Klien: POST /sso/check
     * Hanya dapat diakses oleh Superadmin / Admin Stockopname yang sedang login.
     */
    public function sso_check()
    {
        if (strtoupper((string)$this->input->method(true)) !== 'POST') {
            $this->output
                ->set_status_header(405)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => 'method_not_allowed',
                ]));
            return;
        }

        if (!$this->is_current_session_admin()) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => 'access_denied',
                    'message' => 'Hanya Administrator yang diizinkan menjalankan pemeriksaan kesiapan SSO.',
                ]));
            return;
        }

        $sub = trim((string)$this->input->post('sub', true));
        if ($sub === '') {
            $sub = (string)($this->session->userdata('sso_sub') ?: ('tb_karyawan:' . (int)$this->session->userdata('id')));
        }

        $portalCheck = $this->portal_sso->check_sso_readiness($sub);
        $localCheck = null;

        if (!empty($portalCheck['client_account_username'])) {
            $matches = $this->M_Auth->find_exact_local_accounts($portalCheck['client_account_username']);
            $count = count($matches);
            if ($count === 1) {
                $elig = $this->M_Auth->validate_local_account_eligibility($matches[0]);
                $localCheck = [
                    'found'         => true,
                    'exact_single'  => true,
                    'eligible'      => $elig['valid'],
                    'local_user_id' => (int)$matches[0]->id,
                    'jobdesk'       => $matches[0]->jobdesk ?? null,
                    'error_code'    => $elig['error_code'],
                ];
            } else {
                $localCheck = [
                    'found'        => $count > 0,
                    'exact_single' => false,
                    'match_count'  => $count,
                    'eligible'     => false,
                    'error_code'   => $count === 0 ? 'local_account_not_found' : 'duplicate_local_account',
                ];
            }
        }

        $this->M_Auth->log_sso_audit([
            'event_type'              => 'sso_check',
            'status'                  => !empty($portalCheck['portal_ready']) ? 'ready' : 'not_ready',
            'error_code'              => $portalCheck['error_code'] ?? null,
            'external_sub'            => $sub,
            'client_account_username' => $portalCheck['client_account_username'] ?? null,
            'local_user_id'           => (int)$this->session->userdata('id'),
            'message'                 => 'Pemeriksaan prasyarat SSO dijalankan oleh admin.',
        ]);

        $this->output
            ->set_status_header($portalCheck['http_code'] ?: 200)
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => (bool)$portalCheck['ok'],
                'data'    => [
                    'portal' => $portalCheck,
                    'local'  => $localCheck,
                ],
            ]));
    }

    /**
     * Endpoint Sinkronisasi Katalog Modul Klien ke Portal: POST /sso/modules/sync
     * Hanya dapat diakses oleh Superadmin / Admin Stockopname.
     */
    public function sso_sync_modules()
    {
        if (strtoupper((string)$this->input->method(true)) !== 'POST') {
            $this->output
                ->set_status_header(405)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => 'method_not_allowed',
                ]));
            return;
        }

        if (!$this->is_current_session_admin()) {
            $this->output
                ->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'error'   => 'access_denied',
                    'message' => 'Hanya Administrator yang diizinkan mengelola katalog modul Portal.',
                ]));
            return;
        }

        $syncResults = $this->portal_sso->sync_default_modules();
        $this->output
            ->set_status_header(200)
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data'    => $syncResults,
            ]));
    }

    /**
     * Logout Lokal: GET /logout, POST /auth/logout, GET /auth/logout
     * Menghapus session lokal dan merotasi session ID. Logout aplikasi klien tidak mengakhiri session Portal.
     */
    public function logout()
    {
        $wasLoggedIn = (bool)$this->session->userdata('logged_in');
        $ssoSub = $this->session->userdata('sso_sub');
        $username = $this->session->userdata('username');
        $userId = $this->session->userdata('id');

        if ($wasLoggedIn) {
            $this->M_Auth->log_sso_audit([
                'event_type'              => 'logout',
                'status'                  => 'success',
                'external_sub'            => $ssoSub ?: null,
                'client_account_username' => $username ?: null,
                'local_user_id'           => $userId ? (int)$userId : null,
                'message'                 => 'Logout session lokal aplikasi Stockopname.',
            ]);
        }

        $this->clear_local_identity_session();
        $this->rotate_session_id();

        if ($this->input->is_ajax_request() || strpos((string)$this->input->get_request_header('Accept', true), 'application/json') !== false) {
            $this->output
                ->set_status_header(200)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success'      => true,
                    'message'      => 'Berhasil Log Out dari aplikasi Stockopname.',
                    'redirect_url' => site_url('Auth'),
                ]));
            return;
        }

        $this->session->set_flashdata("logout", "Berhasil Log Out");
        redirect('Auth');
    }

    /**
     * Membangun array session standar aplikasi dari objek user lokal
     */
    private function build_session_payload($key, array $extra = [])
    {
        $auth_source = $key->auth_source ?? 'tb_karyawan';
        $akses_lv = (int)($key->akses_lv ?? $key->level ?? 0);
        $jobdesk_hrd = strtolower(trim((string)($key->jobdesk_hrd ?? '')));
        $jobdesk = strtoupper(trim((string)($key->jobdesk ?? $key->jabatan ?? '')));
        $username_login = strtolower(trim((string)($key->username ?? '')));
        $is_admin_dashboard = in_array($username_login, ['admin', 'admin1', 'superadmin', 'stockopname'], true)
            || in_array($jobdesk, ['SUPERADMIN', 'ADMIN_STOCKOPNAME', 'ADMIN_STOCKOPNAME_LOGISTIK'], true)
            || ($akses_lv === 1 && $jobdesk === 'ADMIN');
        $nama = $key->nm_karyawan ?? $key->nama_lngkp ?? $key->nama_user ?? $key->username;
        $departemen = $key->departemen ?? $key->departement ?? null;

        return array_merge([
            'id'                  => $key->id,
            'id_karyawan'         => $auth_source === 'tb_karyawan' ? $key->id : null,
            'auth_source'         => $auth_source,
            'nik'                 => $key->nik ?? null,
            'username'            => $key->username,
            'departemen'          => $departemen,
            'lv'                  => $akses_lv,
            'akses_lv'            => $akses_lv,
            'akses_lv_id'         => $key->akses_lv_id ?? $akses_lv,
            'jobdesk'             => $jobdesk,
            'jobdesk_hrd'         => $jobdesk_hrd,
            'jobdesk_id'          => $key->jobdesk_id ?? null,
            'nama'                => $nama,
            'nama_user'           => $nama,
            'tim'                 => $key->tim ?? null,
            'wilayah'             => $key->wilayah ?? null,
            'is_admin_dashboard'  => $is_admin_dashboard,
            'logged_in'           => true,
        ], $extra);
    }

    /**
     * Mengarahkan user yang sudah terautentikasi ke halaman sesuai role / jobdesk lokal
     */
    private function redirect_by_user_role($key)
    {
        $auth_source = $key->auth_source ?? 'tb_karyawan';
        $akses_lv = (int)($key->akses_lv ?? $key->level ?? 0);
        $jobdesk_hrd = strtolower(trim((string)($key->jobdesk_hrd ?? '')));
        $jobdesk = strtoupper(trim((string)($key->jobdesk ?? $key->jabatan ?? '')));
        $username_login = strtolower(trim((string)($key->username ?? '')));
        $is_admin_dashboard = in_array($username_login, ['admin', 'admin1', 'superadmin', 'stockopname'], true)
            || in_array($jobdesk, ['SUPERADMIN', 'ADMIN_STOCKOPNAME', 'ADMIN_STOCKOPNAME_LOGISTIK'], true)
            || ($akses_lv === 1 && $jobdesk === 'ADMIN');

        if ($jobdesk === 'STOCKOPNAME') {
            redirect('admin/stockopname/input');
        } elseif (in_array($username_login, ['superadmin', 'admin', 'admin1', 'stockopname'], true) || in_array($jobdesk, ['SUPERADMIN', 'ADMIN_STOCKOPNAME', 'ADMIN_STOCKOPNAME_LOGISTIK'], true)) {
            redirect('admin/stockopname');
        } elseif ($jobdesk_hrd === 'inputer_laporan') {
            redirect('penilaian_lingkungan');
        } elseif ($auth_source === 'tb_users' && !empty($key->default_redirect)) {
            redirect($key->default_redirect);
        } elseif ($is_admin_dashboard) {
            redirect('admin/stockopname');
        } elseif ($jobdesk == 'LOGISTIK') {
            redirect('logistik');
        } elseif ($jobdesk == 'ADMINICS') {
            redirect('ics/ics_diffrent');
        } elseif ($jobdesk == 'ADMINKEU') {
            redirect('keuangan');
        } elseif ($jobdesk == 'ADMINPURCHASING') {
            redirect('keuangan');
        } elseif ($jobdesk == 'DIREKTUR') {
            redirect('dashboard');
        } elseif ($jobdesk == 'ADMINGA') {
            redirect('schedule_direktur');
        } elseif ($jobdesk == 'ADMINKEUTC') {
            redirect('keuangan');
        } elseif ($jobdesk == 'SUPERVISIOR_OPNAME' || $jobdesk == 'SUPERVISOR_OPNAME') {
            redirect('supervisi-opname');
        } elseif ($jobdesk == 'SALESONLINE') {
            redirect('stock');
        } elseif ($jobdesk == 'SALESCOUNTER') {
            redirect('sales_report');
        } elseif ($jobdesk == 'SALES') {
            redirect('kiu_katalog');
        } elseif ($jobdesk == 'DISTRIBUSI') {
            redirect('logistik/distibusi');
        } elseif ($jobdesk == 'ADMINLOGLPB') {
            redirect('ics/icspo');
        } elseif ($jobdesk == 'ADMIN PO') {
            redirect('ics/icspo');
        } elseif ($jobdesk == 'ADMLOG') {
            redirect('checker');
        } elseif ($jobdesk == 'CHECKER') {
            redirect('checker');
        } elseif ($jobdesk == 'MANAGERWH') {
            redirect('checker');
        } elseif ($jobdesk == 'SALESCK') {
            redirect('checker');
        } elseif ($jobdesk == 'DIREKTURCK') {
            redirect('checker/dashboard');
        } elseif ($jobdesk == 'MANAGERCK') {
            redirect('checker');
        } elseif ($jobdesk == 'SC') {
            redirect('sales_order');
        } elseif ($jobdesk == 'KARYAWAN') {
            redirect('mobile-erp');
        } else {
            redirect('dashboard');
        }
    }

    /**
     * Membersihkan seluruh data identitas pada session lokal tanpa meninggalkan residu user sebelumnya
     */
    private function clear_local_identity_session()
    {
        $identityKeys = [
            'id',
            'id_karyawan',
            'auth_source',
            'nik',
            'username',
            'departemen',
            'lv',
            'akses_lv',
            'akses_lv_id',
            'jobdesk',
            'jobdesk_hrd',
            'jobdesk_id',
            'nama',
            'nama_user',
            'tim',
            'wilayah',
            'is_admin_dashboard',
            'logged_in',
            'auth_method',
            'sso_authenticated',
            'sso_sub',
            'sso_portal_username',
            'sso_portal_name',
            'sso_login_at',
            'master_action_token',
        ];

        $this->session->unset_userdata($identityKeys);
        foreach ($identityKeys as $k) {
            unset($_SESSION[$k]);
        }
    }

    /**
     * Merotasi ID session aktif untuk mencegah session fixation
     */
    private function rotate_session_id()
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            $this->session->sess_regenerate(true);
        }
    }

    /**
     * Memeriksa apakah session saat ini adalah Superadmin / Admin Stockopname
     */
    private function is_current_session_admin()
    {
        if (!$this->session->userdata('logged_in')) {
            return false;
        }
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $lv = (int)$this->session->userdata('lv');

        return (bool)$this->session->userdata('is_admin_dashboard')
            || in_array($username, ['superadmin', 'admin', 'admin1', 'stockopname'], true)
            || in_array($jobdesk, ['SUPERADMIN', 'ADMIN_STOCKOPNAME', 'ADMIN_STOCKOPNAME_LOGISTIK'], true)
            || ($lv === 1 && $jobdesk === 'ADMIN');
    }
}
