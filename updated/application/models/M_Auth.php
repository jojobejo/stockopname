<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_Auth extends CI_Model
{
    private function fields($table)
    {
        static $cache = [];
        if (!isset($cache[$table])) {
            $cache[$table] = $this->db->table_exists($table) ? $this->db->list_fields($table) : [];
        }
        return $cache[$table];
    }

    private function has($table, $field)
    {
        return in_array($field, $this->fields($table), true);
    }

    function cek_username($username)
    {
        $this->db->where('username', $username);
        return $this->db->get('tb_karyawan');
    }

    function cek_password($username)
    {
        $this->db->where('username', $username);
        return $this->db->get('tb_karyawan')->result();
    }

    public function get_auth_user($username)
    {
        $candidates = $this->get_auth_candidates($username);
        return $candidates[0] ?? null;
    }

    public function get_auth_candidates($username)
    {
        $username = trim((string) $username);
        if ($username === '') {
            return [];
        }

        $candidates = [];
        $seen = [];

        $tbUsers = $this->get_tb_users_user($username);
        if ($tbUsers) {
            $key = $tbUsers->auth_source . ':' . $tbUsers->id;
            $candidates[] = $tbUsers;
            $seen[$key] = true;
        }

        $tbKaryawan = $this->get_tb_karyawan_user($username);
        if ($tbKaryawan) {
            $this->apply_tb_users_hrd_access($tbKaryawan);
            $key = $tbKaryawan->auth_source . ':' . $tbKaryawan->id;
            if (!isset($seen[$key])) {
                $candidates[] = $tbKaryawan;
                $seen[$key] = true;
            }
        }

        return $candidates;
    }

    public function get_tb_users_user($username)
    {
        if (!$this->db->table_exists('tb_users')) {
            return null;
        }

        $this->db->where('username', $username);
        $row = $this->db->get('tb_users')->row();
        if (!$row) {
            return null;
        }

        $row->auth_source = 'tb_users';
        return $row;
    }

    public function get_tb_karyawan_user($username)
    {
        $this->db->where('username', $username);
        $row = $this->db->get('tb_karyawan')->row();
        if (!$row) {
            return null;
        }

        $row->auth_source = 'tb_karyawan';
        return $row;
    }

    private function apply_tb_users_hrd_access($karyawan)
    {
        if (!$karyawan || !$this->db->table_exists('tb_users') || !$this->has('tb_users', 'jobdesk_hrd')) {
            return $karyawan;
        }

        $this->db->group_start();
        if (!empty($karyawan->username) && $this->has('tb_users', 'username')) {
            $this->db->or_where('username', $karyawan->username);
        }
        if (!empty($karyawan->nm_karyawan) && $this->has('tb_users', 'nama_lngkp')) {
            $this->db->or_where('nama_lngkp', $karyawan->nm_karyawan);
        }
        if (!empty($karyawan->nik) && $this->has('tb_users', 'nik')) {
            $this->db->or_where('nik', $karyawan->nik);
        }
        $this->db->group_end();

        $this->db->where('jobdesk_hrd', 'inputer_laporan');
        if ($this->has('tb_users', 'status')) {
            $this->db->where('status', 1);
        }

        $tbUsers = $this->db->get('tb_users')->row();
        if (!$tbUsers) {
            return $karyawan;
        }

        $karyawan->jobdesk_hrd = $tbUsers->jobdesk_hrd ?? 'inputer_laporan';
        $karyawan->default_redirect = $tbUsers->default_redirect ?? 'penilaian_lingkungan';
        $karyawan->tb_users_match_id = $tbUsers->id ?? null;

        return $karyawan;
    }

    public function verify_password($plainPassword, $storedPassword)
    {
        $plainPassword = (string) $plainPassword;
        $storedPassword = (string) $storedPassword;

        if ($storedPassword === '') {
            return false;
        }

        $info = password_get_info($storedPassword);
        if (!empty($info['algo'])) {
            return password_verify($plainPassword, $storedPassword);
        }

        return hash_equals($storedPassword, $plainPassword);
    }

    public function password_should_be_hashed($storedPassword)
    {
        $storedPassword = (string) $storedPassword;
        if ($storedPassword === '') {
            return false;
        }

        $info = password_get_info($storedPassword);
        if ((int) $info['algo'] === 0) {
            return true;
        }

        return password_needs_rehash($storedPassword, PASSWORD_DEFAULT);
    }

    public function update_password_hash($id, $table, $plainPassword)
    {
        if (!$id || !$this->has($table, 'password')) {
            return false;
        }

        return $this->db
            ->where('id', $id)
            ->update($table, ['password' => password_hash((string) $plainPassword, PASSWORD_DEFAULT)]);
    }

    public function update_last_login($id, $table = 'tb_karyawan')
    {
        if (!$this->has($table, 'last_login')) {
            return true;
        }
        return $this->db->where('id', $id)->update($table, ['last_login' => date('Y-m-d H:i:s')]);
    }

    public function log_login($user, $status, $message = null)
    {
        if (!$this->db->table_exists('tb_login_log')) {
            return true;
        }

        $payload = [
            'id_karyawan' => $user->id ?? null,
            'nik' => $user->nik ?? null,
            'username' => $user->username ?? null,
            'ip_address' => $this->input->ip_address(),
            'user_agent' => $this->input->user_agent(),
            'status' => $status,
            'message' => $message,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $payload = array_intersect_key($payload, array_flip($this->fields('tb_login_log')));
        return empty($payload) ? true : $this->db->insert('tb_login_log', $payload);
    }

    /**
     * Memastikan tabel mapping identitas SSO dan audit log SSO tersedia
     */
    public function ensure_sso_tables()
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $ensured = true;

        if (!$this->db->table_exists('stockopname_sso_identity_map')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `stockopname_sso_identity_map` (
                  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                  `provider` varchar(50) NOT NULL DEFAULT 'karisma_portal',
                  `auth_source` varchar(64) NOT NULL,
                  `external_sub` varchar(191) NOT NULL,
                  `portal_user_id` int(11) DEFAULT NULL,
                  `portal_username` varchar(191) DEFAULT NULL,
                  `portal_name` varchar(255) DEFAULT NULL,
                  `client_account_username` varchar(191) NOT NULL,
                  `local_user_table` varchar(64) NOT NULL DEFAULT 'tb_karyawan',
                  `local_user_id` int(11) NOT NULL,
                  `last_login_at` datetime DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_sso_provider_external_sub` (`provider`, `external_sub`),
                  KEY `idx_sso_local_user` (`local_user_table`, `local_user_id`),
                  KEY `idx_sso_client_account_username` (`client_account_username`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (!$this->db->table_exists('stockopname_sso_audit_log')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `stockopname_sso_audit_log` (
                  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                  `event_type` varchar(64) NOT NULL,
                  `status` varchar(32) NOT NULL,
                  `error_code` varchar(64) DEFAULT NULL,
                  `external_sub` varchar(191) DEFAULT NULL,
                  `portal_username` varchar(191) DEFAULT NULL,
                  `client_account_username` varchar(191) DEFAULT NULL,
                  `local_user_id` int(11) DEFAULT NULL,
                  `event_id` varchar(64) DEFAULT NULL,
                  `ip_address` varchar(64) DEFAULT NULL,
                  `user_agent` varchar(500) DEFAULT NULL,
                  `message` varchar(500) DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `idx_sso_audit_created_at` (`created_at`),
                  KEY `idx_sso_audit_sub` (`external_sub`),
                  KEY `idx_sso_audit_status` (`event_type`, `status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    /**
     * Mencari semua baris akun lokal yang username-nya cocok persis (exact match)
     * dengan client_account_username dari klaim Portal.
     * Tidak pernah memakai fallback username Portal atau membuat akun baru.
     */
    public function find_exact_local_accounts($clientAccountUsername)
    {
        $clientAccountUsername = trim((string)$clientAccountUsername);
        if ($clientAccountUsername === '') {
            return [];
        }

        $matches = [];

        if ($this->db->table_exists('tb_karyawan')) {
            $rows = $this->db->where('username', $clientAccountUsername)->get('tb_karyawan')->result();
            foreach ($rows as $row) {
                // Pastikan pencocokan persis (case-sensitive / byte-exact)
                if ((string)($row->username ?? '') === $clientAccountUsername) {
                    $row->auth_source = 'tb_karyawan';
                    $this->apply_tb_users_hrd_access($row);
                    $matches[] = $row;
                }
            }
        }

        if (empty($matches) && $this->db->table_exists('tb_users')) {
            $rows = $this->db->where('username', $clientAccountUsername)->get('tb_users')->result();
            foreach ($rows as $row) {
                if ((string)($row->username ?? '') === $clientAccountUsername) {
                    $row->auth_source = 'tb_users';
                    $matches[] = $row;
                }
            }
        }

        return $matches;
    }

    /**
     * Memeriksa apakah akun lokal aktif dan memiliki jobdesk / level akses yang sah
     */
    public function validate_local_account_eligibility($account)
    {
        if (!$account || empty($account->id)) {
            return [
                'valid'        => false,
                'error_code'   => 'local_account_not_found',
                'user_message' => 'Akun kerja lokal tidak ditemukan.',
            ];
        }

        // 1. Cek kolom status (1 = aktif)
        if (isset($account->status) && (int)$account->status !== 1) {
            return [
                'valid'        => false,
                'error_code'   => 'local_account_inactive',
                'user_message' => 'Akun kerja lokal berstatus nonaktif. Hubungi Administrator.',
            ];
        }

        // 2. Cek kolom status_karyawan jika tersedia
        if (isset($account->status_karyawan)) {
            $statusKaryawan = strtoupper(trim((string)$account->status_karyawan));
            if ($statusKaryawan !== '' && $statusKaryawan !== 'AKTIF') {
                return [
                    'valid'        => false,
                    'error_code'   => 'local_account_inactive',
                    'user_message' => 'Status karyawan pada akun lokal sudah tidak aktif. Hubungi Administrator.',
                ];
            }
        }

        // 3. Cek role / jobdesk dan akses_lv (Deny-by-default terhadap akun tanpa role sah)
        $jobdesk = strtoupper(trim((string)($account->jobdesk ?? $account->jabatan ?? '')));
        $jobdeskNormalized = str_replace(['-', ' '], '_', $jobdesk);
        $jobdeskHrd = strtolower(trim((string)($account->jobdesk_hrd ?? '')));
        $rawAksesLv = $account->akses_lv ?? $account->level ?? null;
        $hasAksesLv = ($rawAksesLv !== null && trim((string)$rawAksesLv) !== '');
        $aksesLv = $hasAksesLv ? (int)$rawAksesLv : 0;

        // Jobdesk kosong atau masih nilai placeholder 'PILIH' wajib ditolak
        if (($jobdesk === '' || $jobdesk === 'PILIH' || $jobdesk === '-') && $jobdeskHrd === '') {
            return [
                'valid'        => false,
                'error_code'   => 'invalid_local_role',
                'user_message' => 'Akun kerja lokal belum memiliki jobdesk atau role yang valid.',
            ];
        }

        $knownNullLevelRoles = [
            'SUPERVISIOR_OPNAME',
            'SUPERVISOR_OPNAME',
            'STOCKOPNAME',
            'ADMIN_STOCKOPNAME',
            'ADMIN_STOCKOPNAME_LOGISTIK',
            'SUPERADMIN',
            'ADMIN',
        ];

        // Jika akses_lv <= 0 dan bukan role resmi yang diizinkan tanpa angka akses_lv, tolak
        if ($aksesLv <= 0 && !in_array($jobdeskNormalized, $knownNullLevelRoles, true) && $jobdeskHrd === '') {
            return [
                'valid'        => false,
                'error_code'   => 'invalid_access_level',
                'user_message' => 'Level akses akun kerja lokal tidak sah untuk mengakses aplikasi.',
            ];
        }

        return [
            'valid'        => true,
            'error_code'   => null,
            'user_message' => null,
        ];
    }

    /**
     * Memetakan dan memvalidasi klaim SSO Portal terhadap akun lokal aplikasi klien,
     * serta menyelaraskan tabel stockopname_sso_identity_map secara terkontrol.
     */
    public function resolve_sso_local_account($clientAccountUsername, $externalSub, array $portalUser = [], $provider = 'karisma_portal')
    {
        $this->ensure_sso_tables();

        $clientAccountUsername = trim((string)$clientAccountUsername);
        $externalSub = trim((string)$externalSub);
        $provider = trim((string)$provider) ?: 'karisma_portal';

        if ($clientAccountUsername === '' || !preg_match('/^[a-zA-Z0-9_]+:[0-9]+$/', $externalSub)) {
            return [
                'ok'            => false,
                'error_code'    => 'invalid_identity_claims',
                'user_message'  => 'Klaim identitas akun dari Portal tidak lengkap atau tidak valid.',
                'audit_message' => 'client_account_username kosong atau format external_sub tidak valid.',
            ];
        }

        $matches = $this->find_exact_local_accounts($clientAccountUsername);
        $matchCount = count($matches);

        if ($matchCount === 0) {
            return [
                'ok'            => false,
                'error_code'    => 'local_account_not_found',
                'user_message'  => 'Akun kerja lokal yang ditetapkan pada Portal tidak ditemukan di database Stockopname. Hubungi Administrator.',
                'audit_message' => 'Akun lokal tidak ditemukan untuk username: ' . $clientAccountUsername,
            ];
        }

        if ($matchCount > 1) {
            return [
                'ok'            => false,
                'error_code'    => 'duplicate_local_account',
                'user_message'  => 'Ditemukan lebih dari satu akun lokal dengan username yang sama. Hubungi Administrator untuk penertiban akun.',
                'audit_message' => 'Ditolak karena ditemukan ' . $matchCount . ' akun lokal ganda untuk username: ' . $clientAccountUsername,
            ];
        }

        $localAccount = $matches[0];
        $eligibility = $this->validate_local_account_eligibility($localAccount);
        if (!$eligibility['valid']) {
            return [
                'ok'            => false,
                'error_code'    => $eligibility['error_code'],
                'user_message'  => $eligibility['user_message'],
                'audit_message' => 'Akun lokal ' . $clientAccountUsername . ' (id=' . $localAccount->id . ') ditolak: ' . $eligibility['error_code'],
                'local_user_id' => (int)$localAccount->id,
            ];
        }

        list($subSource, $subId) = explode(':', $externalSub, 2);
        $authSource = trim((string)($portalUser['auth_source'] ?? $subSource)) ?: 'tb_karyawan';
        $portalUserId = isset($portalUser['user_id']) ? (int)$portalUser['user_id'] : (int)$subId;
        $portalUsername = trim((string)($portalUser['username'] ?? ''));
        $portalName = trim((string)($portalUser['name'] ?? ''));
        $localTable = $localAccount->auth_source ?? 'tb_karyawan';
        $localUserId = (int)$localAccount->id;
        $now = date('Y-m-d H:i:s');

        $existingMap = $this->db
            ->where('provider', $provider)
            ->where('external_sub', $externalSub)
            ->get('stockopname_sso_identity_map')
            ->row();

        $realigned = false;
        $previousAccountInfo = null;

        if ($existingMap) {
            if ((int)$existingMap->local_user_id !== $localUserId || (string)$existingMap->client_account_username !== $clientAccountUsername) {
                $realigned = true;
                $previousAccountInfo = $existingMap->client_account_username . ' (id=' . $existingMap->local_user_id . ')';
            }

            $this->db
                ->where('id', (int)$existingMap->id)
                ->update('stockopname_sso_identity_map', [
                    'auth_source'             => $authSource,
                    'portal_user_id'          => $portalUserId,
                    'portal_username'         => $portalUsername !== '' ? $portalUsername : null,
                    'portal_name'             => $portalName !== '' ? $portalName : null,
                    'client_account_username' => $clientAccountUsername,
                    'local_user_table'        => $localTable,
                    'local_user_id'           => $localUserId,
                    'last_login_at'           => $now,
                    'updated_at'              => $now,
                ]);
        } else {
            $this->db->insert('stockopname_sso_identity_map', [
                'provider'                => $provider,
                'auth_source'             => $authSource,
                'external_sub'            => $externalSub,
                'portal_user_id'          => $portalUserId,
                'portal_username'         => $portalUsername !== '' ? $portalUsername : null,
                'portal_name'             => $portalName !== '' ? $portalName : null,
                'client_account_username' => $clientAccountUsername,
                'local_user_table'        => $localTable,
                'local_user_id'           => $localUserId,
                'last_login_at'           => $now,
                'created_at'              => $now,
                'updated_at'              => $now,
            ]);
        }

        return [
            'ok'                    => true,
            'account'               => $localAccount,
            'local_user_id'         => $localUserId,
            'local_user_table'      => $localTable,
            'realigned'             => $realigned,
            'previous_account_info' => $previousAccountInfo,
        ];
    }

    /**
     * Mencatat audit log autentikasi SSO tanpa menyimpan secret, code, verifier, atau payload sensitif
     */
    public function log_sso_audit(array $entry)
    {
        $this->ensure_sso_tables();
        if (!$this->db->table_exists('stockopname_sso_audit_log')) {
            return false;
        }

        $payload = [
            'event_type'              => substr(trim((string)($entry['event_type'] ?? 'sso_event')), 0, 64),
            'status'                  => substr(trim((string)($entry['status'] ?? 'info')), 0, 32),
            'error_code'              => isset($entry['error_code']) && $entry['error_code'] !== ''
                ? substr(trim((string)$entry['error_code']), 0, 64)
                : null,
            'external_sub'            => isset($entry['external_sub']) && $entry['external_sub'] !== ''
                ? substr(trim((string)$entry['external_sub']), 0, 191)
                : null,
            'portal_username'         => isset($entry['portal_username']) && $entry['portal_username'] !== ''
                ? substr(trim((string)$entry['portal_username']), 0, 191)
                : null,
            'client_account_username' => isset($entry['client_account_username']) && $entry['client_account_username'] !== ''
                ? substr(trim((string)$entry['client_account_username']), 0, 191)
                : null,
            'local_user_id'           => isset($entry['local_user_id']) && $entry['local_user_id'] !== null
                ? (int)$entry['local_user_id']
                : null,
            'event_id'                => isset($entry['event_id']) && $entry['event_id'] !== ''
                ? substr(trim((string)$entry['event_id']), 0, 64)
                : null,
            'ip_address'              => substr((string)($entry['ip_address'] ?? $this->input->ip_address()), 0, 64),
            'user_agent'              => substr((string)($entry['user_agent'] ?? $this->input->user_agent()), 0, 500),
            'message'                 => isset($entry['message']) && $entry['message'] !== ''
                ? substr(trim((string)$entry['message']), 0, 500)
                : null,
            'created_at'              => date('Y-m-d H:i:s'),
        ];

        return (bool)$this->db->insert('stockopname_sso_audit_log', $payload);
    }
}
