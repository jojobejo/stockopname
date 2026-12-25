<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Konfigurasi Integrasi SSO Portal Karisma ERP untuk aplikasi Stockopname.
 * Mendukung pembacaan dari environment server (PORTAL_*) dengan fallback nilai konfigurasi aplikasi.
 */

$portalEnv = function ($key, $default = '') {
    $val = getenv($key);
    if ($val !== false && trim((string)$val) !== '') {
        return trim((string)$val);
    }
    if (isset($_SERVER[$key]) && trim((string)$_SERVER[$key]) !== '') {
        return trim((string)$_SERVER[$key]);
    }
    if (isset($_ENV[$key]) && trim((string)$_ENV[$key]) !== '') {
        return trim((string)$_ENV[$key]);
    }
    return $default;
};

$portalBaseUrl = rtrim($portalEnv('PORTAL_BASE_URL', 'https://portal.karismaerp.com'), '/');

$config['portal_sso'] = [
    // Identitas Klien & Endpoint Portal
    'portal_base_url'      => $portalBaseUrl,
    'client_id'            => $portalEnv('PORTAL_CLIENT_ID', 'stockopname'),
    'client_secret'        => $portalEnv(
        'PORTAL_CLIENT_SECRET',
        '862b02949a701fe08e535fbd6bf01cf41a4096a1d4ffccd4c0fd3fd7afd03569'
    ),

    // URL Peluncuran & Callback HTTPS Terdaftar (harus cocok persis dengan registrasi Portal)
    'launch_url'           => $portalEnv('PORTAL_LAUNCH_URL', 'https://stockopname.karismaerp.com/sso/login'),
    'callback_url'         => $portalEnv('PORTAL_CALLBACK_URL', 'https://stockopname.karismaerp.com/sso/callback'),

    // Endpoint SSO Portal
    'authorize_endpoint'   => $portalBaseUrl . '/sso/authorize',
    'token_endpoint'       => $portalBaseUrl . '/api/sso/token',
    'check_endpoint'       => $portalBaseUrl . '/api/sso/check',
    'login_event_endpoint' => $portalBaseUrl . '/api/sso/login-event',
    'modules_endpoint'     => $portalBaseUrl . '/api/client/modules',

    // Parameter Keamanan PKCE & HTTP Client TLS
    'code_challenge_method' => 'S256',
    'state_ttl_seconds'     => (int)$portalEnv('PORTAL_STATE_TTL', 120),
    'http_timeout_seconds'  => (int)$portalEnv('PORTAL_HTTP_TIMEOUT', 15),
    'connect_timeout_seconds' => (int)$portalEnv('PORTAL_CONNECT_TIMEOUT', 10),
    'verify_ssl'            => filter_var($portalEnv('PORTAL_VERIFY_SSL', 'true'), FILTER_VALIDATE_BOOLEAN),
    'ca_bundle_path'        => $portalEnv('PORTAL_CA_BUNDLE', ''),
    'provider_name'         => 'karisma_portal',

    // Katalog Modul Default Aplikasi Klien (Stockopname) untuk /api/client/modules
    'default_modules'       => [
        [
            'module_code' => 'stockopname_dashboard',
            'module_name' => 'Dashboard Stockopname',
            'description' => 'Ringkasan utama dan kontrol operasional Stock Opname.',
            'module_url'  => 'https://stockopname.karismaerp.com/admin/stockopname',
            'sort_order'  => 1,
            'is_active'   => true,
        ],
        [
            'module_code' => 'stockopname_monitoring',
            'module_name' => 'Monitoring Stockopname',
            'description' => 'Pemantauan progres opname, komparasi stok, pending, dan afirmasi.',
            'module_url'  => 'https://stockopname.karismaerp.com/admin/stockopname/monitoring',
            'sort_order'  => 2,
            'is_active'   => true,
        ],
        [
            'module_code' => 'stockopname_input',
            'module_name' => 'Input Stockopname',
            'description' => 'Input hasil perhitungan fisik stok opname lapangan dan scan QR.',
            'module_url'  => 'https://stockopname.karismaerp.com/admin/stockopname/input',
            'sort_order'  => 3,
            'is_active'   => true,
        ],
        [
            'module_code' => 'stockopname_supervisi',
            'module_name' => 'Supervisi Opname',
            'description' => 'Verifikasi, tracking tim, dan afirmasi request opname supervisor.',
            'module_url'  => 'https://stockopname.karismaerp.com/supervisi-opname',
            'sort_order'  => 4,
            'is_active'   => true,
        ],
        [
            'module_code' => 'stockopname_master_opname',
            'module_name' => 'Master Opname',
            'description' => 'Pengelolaan daftar item opname, lot/expired, dan sinkronisasi.',
            'module_url'  => 'https://stockopname.karismaerp.com/admin/stockopname/master_opname',
            'sort_order'  => 5,
            'is_active'   => true,
        ],
        [
            'module_code' => 'stockopname_master_barang',
            'module_name' => 'Katalog Master Barang & QR',
            'description' => 'Katalog master barang, pembuatan QR code kartu stok, dan antrian cetak.',
            'module_url'  => 'https://stockopname.karismaerp.com/admin/stockopname/master_barang/catalog',
            'sort_order'  => 6,
            'is_active'   => true,
        ],
    ],
];

// Izinkan override lokal jika file portal_sso.local.php tersedia di server
$localOverrideFile = __DIR__ . '/portal_sso.local.php';
if (is_file($localOverrideFile)) {
    include $localOverrideFile;
}
