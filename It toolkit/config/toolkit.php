<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application Identity & User Placeholder (Phase 1)
    |--------------------------------------------------------------------------
    |
    | Nama pengguna sementara digunakan untuk sapaan di header sebelum sistem
    | autentikasi dibangun pada fase selanjutnya. Nilai dapat diubah melalui
    | variabel lingkungan TOOLKIT_USER_NAME di file .env.
    |
    */
    'app_name' => env('APP_NAME', 'IT Support Toolkit'),

    'user_name' => env('TOOLKIT_USER_NAME', 'Pengguna'),

    /*
    |--------------------------------------------------------------------------
    | IT Asset Management (ITAM) Connection Placeholder
    |--------------------------------------------------------------------------
    |
    | ITAM sudah tersedia sebagai aplikasi terpisah. URL dibiarkan kosong
    | secara default agar Toolkit tidak mengarang alamat aplikasi sendiri.
    | Status ketersediaan aplikasi ITAM dibedakan dari status koneksinya.
    |
    */
    'itam' => [
        'url' => env('TOOLKIT_ITAM_URL'),
        'sso_secret' => env('ITAM_SSO_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Launcher Modules
    |--------------------------------------------------------------------------
    |
    | Daftar enam modul utama IT Support Toolkit yang ditampilkan pada
    | Dashboard Application Launcher.
    |
    */
    'modules' => [
        [
            'key' => 'itam',
            'name' => 'IT Asset Management',
            'icon' => 'server',
            'app_status' => 'available',
            'is_external' => false,
            'route' => 'itam.index',
            'permission' => 'itam.view',
        ],
        [
            'key' => 'operations',
            'name' => 'IT Operations & Diagnostic Tools',
            'icon' => 'terminal',
            'app_status' => 'available',
            'is_external' => false,
            'route' => 'operations.index',
            'permission' => 'scripts.view',
        ],
        [
            'key' => 'documentation',
            'name' => 'Documentation & Reporting',
            'icon' => 'file-text',
            'app_status' => 'available',
            'is_external' => false,
            'route' => 'documentation.index',
            'permission' => 'docs.view',
        ],
        [
            'key' => 'utilities',
            'name' => 'IT Utilities',
            'icon' => 'wrench',
            'app_status' => 'available',
            'is_external' => false,
            'route' => 'utilities.index',
            'permission' => 'utilities.view',
        ],
        [
            'key' => 'procurement',
            'name' => 'Procurement Management',
            'icon' => 'shopping-bag',
            'app_status' => 'available',
            'is_external' => false,
            'route' => 'procurement.index',
            'permission' => 'procurement.view',
        ],
        [
            'key' => 'administration',
            'name' => 'System Configuration & Administration',
            'icon' => 'sliders',
            'app_status' => 'available',
            'is_external' => false,
            'route' => 'admin.index',
            'permission' => 'admin.access',
        ],
    ],
];
