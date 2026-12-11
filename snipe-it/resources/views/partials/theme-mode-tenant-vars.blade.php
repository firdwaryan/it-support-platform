{{-- Unified Theme Engine: Harmonis, Padu & Modern (Light & Dark Mode) --}}
<style>
    /* ==========================================================================
       1. GLOBAL RESET & BASE RULES
       ========================================================================== */
    :root {
        --main-theme-color: #1e293b;
        --nav-primary-text-color: #ffffff;
        --radius-sm: 6px;
        --radius-md: 8px;
    }

    /* Konsistensi Tombol & Input Radius */
    .btn, .form-control, select, textarea, .select2-selection {
        border-radius: var(--radius-sm) !important;
        transition: all 0.15s ease-in-out;
    }

    /* Penanda Field Wajib (Required) yang Elegan & Rapi */
    div.required .form-control,
    div.required select,
    div.required .select2-selection {
        border-right: 3px solid #f59e0b !important;
    }

    /* Submenu Sidebar: Hilangkan ikon bullet, lingkaran, dan silang agar bersih & profesional */
    .sidebar-menu .treeview-menu > li > a > i,
    .sidebar-menu .treeview-menu > li > a > svg,
    .sidebar-menu .treeview-menu > li > a > x-icon,
    .sidebar-menu .treeview-menu > li > a > .fa,
    .sidebar-menu .treeview-menu > li > a > .fas,
    .sidebar-menu .treeview-menu > li > a > .far {
        display: none !important;
        visibility: hidden !important;
        width: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .sidebar-menu .treeview-menu > li > a {
        padding-left: 20px !important;
        padding-right: 15px !important;
        font-size: 13px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
    }

    .sidebar-menu .treeview-menu > li > a > .badge {
        margin-left: auto !important;
        background-color: rgba(255, 255, 255, 0.15) !important;
        color: inherit !important;
        font-weight: 500 !important;
        border-radius: 10px !important;
        padding: 2px 7px !important;
    }

    /* ==========================================================================
       2. LIGHT MODE (MODE TERANG / WHITE): BERSIH, MODERN & PROFESIONAL
       ========================================================================== */
    [data-theme="light"] {
        --link-color: #2563eb;
    }

    /* Top Header Navbar */
    [data-theme="light"] .main-header,
    [data-theme="light"] .main-header .navbar,
    [data-theme="light"] .main-header .logo {
        background-color: #1e293b !important; /* Deep Navy Slate yang wibawa & adem */
        border-bottom: 2px solid #334155 !important;
        color: #ffffff !important;
    }
    [data-theme="light"] .main-header .navbar .nav > li > a {
        color: #e2e8f0 !important;
    }
    [data-theme="light"] .main-header .navbar .nav > li > a:hover {
        background-color: #0f172a !important;
        color: #ffffff !important;
    }

    /* Search Bar Header */
    [data-theme="light"] .main-header .navbar-form input[type="text"],
    [data-theme="light"] #searchinput {
        background-color: #0f172a !important;
        border: 1px solid #334155 !important;
        color: #ffffff !important;
    }
    [data-theme="light"] .main-header .navbar-form input[type="text"]::placeholder,
    [data-theme="light"] #searchinput::placeholder {
        color: #94a3b8 !important;
    }

    /* Sidebar Kiri */
    [data-theme="light"] .main-sidebar,
    [data-theme="light"] .left-side,
    [data-theme="light"] .sidebar {
        background-color: #0f172a !important;
        border-right: 1px solid #1e293b !important;
    }
    [data-theme="light"] .sidebar-menu > li > a {
        color: #94a3b8 !important;
        border-left: 3px solid transparent !important;
    }
    [data-theme="light"] .sidebar-menu > li:hover > a,
    [data-theme="light"] .sidebar-menu > li.active > a {
        background-color: #1e293b !important;
        color: #38bdf8 !important;
        border-left-color: #38bdf8 !important;
    }
    [data-theme="light"] .sidebar-menu .treeview-menu {
        background-color: #090d16 !important;
    }
    [data-theme="light"] .sidebar-menu .treeview-menu > li > a {
        color: #94a3b8 !important;
    }
    [data-theme="light"] .sidebar-menu .treeview-menu > li.active > a,
    [data-theme="light"] .sidebar-menu .treeview-menu > li > a:hover {
        color: #38bdf8 !important;
    }

    /* Konten Body & Background */
    [data-theme="light"] body,
    [data-theme="light"] .content-wrapper,
    [data-theme="light"] .wrapper {
        background-color: #f1f5f9 !important; /* Soft Slate 100 */
        color: #0f172a !important;
    }

    /* Kartu / Box Form */
    [data-theme="light"] .box,
    [data-theme="light"] .box-default,
    [data-theme="light"] .box-solid {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: var(--radius-md) !important;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px -1px rgba(0, 0, 0, 0.05) !important;
    }
    [data-theme="light"] .box-header {
        border-bottom: 1px solid #f1f5f9 !important;
    }
    [data-theme="light"] .box-header .box-title {
        color: #0f172a !important;
        font-weight: 700;
    }
    [data-theme="light"] .box-footer {
        background-color: #f8fafc !important;
        border-top: 1px solid #e2e8f0 !important;
    }

    /* Form Inputs */
    [data-theme="light"] .form-control,
    [data-theme="light"] input[type="text"],
    [data-theme="light"] textarea,
    [data-theme="light"] select,
    [data-theme="light"] .select2-selection--single,
    [data-theme="light"] .select2-selection--multiple {
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
    }
    [data-theme="light"] .form-control:focus,
    [data-theme="light"] .select2-selection--single:focus {
        border-color: #2563eb !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
    }
    [data-theme="light"] label,
    [data-theme="light"] .control-label {
        color: #334155 !important;
        font-weight: 600;
    }
    [data-theme="light"] .help-block,
    [data-theme="light"] .text-muted {
        color: #64748b !important;
    }

    /* Tombol Tambah (+) - Biru Senada (Bukan Merah) */
    [data-theme="light"] .input-group-btn .btn,
    [data-theme="light"] .input-group-btn .btn-primary,
    [data-theme="light"] .input-group .btn-primary {
        background-color: #2563eb !important;
        border-color: #1d4ed8 !important;
        color: #ffffff !important;
    }
    [data-theme="light"] .input-group-btn .btn:hover {
        background-color: #1d4ed8 !important;
    }

    /* Tombol Simpan - Hijau Emerald Segar */
    [data-theme="light"] .btn-success {
        background-color: #10b981 !important;
        border-color: #059669 !important;
        color: #ffffff !important;
        font-weight: 600;
    }
    [data-theme="light"] .btn-success:hover {
        background-color: #059669 !important;
    }

    /* ==========================================================================
       3. DARK MODE (MODE MALAM): ELEGAN, MATT, KONTRAST TINGGI & SEJUK
       ========================================================================== */
    [data-theme="dark"] {
        --link-color: #60a5fa !important;
    }

    /* Top Header Navbar */
    [data-theme="dark"] .main-header,
    [data-theme="dark"] .main-header .navbar,
    [data-theme="dark"] .main-header .logo {
        background-color: #0f172a !important; /* Deep Slate 900 */
        border-bottom: 2px solid #1e293b !important;
        color: #f8fafc !important;
    }
    [data-theme="dark"] .main-header .navbar .nav > li > a {
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] .main-header .navbar .nav > li > a:hover {
        background-color: #1e293b !important;
        color: #ffffff !important;
    }

    /* Search Bar Header */
    [data-theme="dark"] .main-header .navbar-form input[type="text"],
    [data-theme="dark"] #searchinput,
    [data-theme="dark"] .search input {
        background-color: #1e293b !important;
        border: 1px solid #334155 !important;
        color: #f8fafc !important;
    }
    [data-theme="dark"] .main-header .navbar-form input[type="text"]::placeholder,
    [data-theme="dark"] #searchinput::placeholder {
        color: #64748b !important;
    }

    /* Sidebar Kiri */
    [data-theme="dark"] .main-sidebar,
    [data-theme="dark"] .left-side,
    [data-theme="dark"] .sidebar {
        background-color: #090d16 !important; /* Gelap kontras */
        border-right: 1px solid #1e293b !important;
    }
    [data-theme="dark"] .sidebar-menu > li > a {
        color: #94a3b8 !important;
        border-left: 3px solid transparent !important;
    }
    [data-theme="dark"] .sidebar-menu > li:hover > a,
    [data-theme="dark"] .sidebar-menu > li.active > a {
        background-color: #131d2e !important;
        color: #60a5fa !important;
        border-left-color: #3b82f6 !important;
    }
    [data-theme="dark"] .sidebar-menu .treeview-menu {
        background-color: #0d131f !important;
    }
    [data-theme="dark"] .sidebar-menu .treeview-menu > li > a {
        color: #94a3b8 !important;
    }
    [data-theme="dark"] .sidebar-menu .treeview-menu > li.active > a,
    [data-theme="dark"] .sidebar-menu .treeview-menu > li > a:hover {
        color: #38bdf8 !important;
    }

    /* Konten Body & Background */
    [data-theme="dark"] body,
    [data-theme="dark"] .content-wrapper,
    [data-theme="dark"] .wrapper {
        background-color: #0b0f19 !important; /* Rich Midnight Dark */
        color: #e2e8f0 !important;
    }

    /* Kartu / Box Form */
    [data-theme="dark"] .box,
    [data-theme="dark"] .box-default,
    [data-theme="dark"] .box-solid {
        background-color: #151c2c !important; /* Soft Slate 800 */
        border: 1px solid #1e293b !important;
        border-radius: var(--radius-md) !important;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.4) !important;
    }
    [data-theme="dark"] .box-header {
        border-bottom: 1px solid #1e293b !important;
    }
    [data-theme="dark"] .box-header .box-title {
        color: #f8fafc !important;
        font-weight: 700;
    }
    [data-theme="dark"] .box-footer {
        background-color: #131a29 !important;
        border-top: 1px solid #1e293b !important;
    }

    /* Form Inputs */
    [data-theme="dark"] .form-control,
    [data-theme="dark"] input[type="text"],
    [data-theme="dark"] input[type="search"],
    [data-theme="dark"] input[type="number"],
    [data-theme="dark"] input[type="password"],
    [data-theme="dark"] textarea,
    [data-theme="dark"] select,
    [data-theme="dark"] .select2-selection--single,
    [data-theme="dark"] .select2-selection--multiple {
        background-color: #0f172a !important;
        border: 1px solid #334155 !important;
        color: #f8fafc !important;
    }
    [data-theme="dark"] .form-control:focus,
    [data-theme="dark"] .select2-selection--single:focus {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25) !important;
    }
    [data-theme="dark"] .select2-dropdown {
        background-color: #0f172a !important;
        border: 1px solid #334155 !important;
        color: #f8fafc !important;
    }
    [data-theme="dark"] .select2-results__option--highlighted {
        background-color: #2563eb !important;
        color: #ffffff !important;
    }
    [data-theme="dark"] .select2-selection__rendered {
        color: #f8fafc !important;
    }
    [data-theme="dark"] label,
    [data-theme="dark"] .control-label {
        color: #cbd5e1 !important;
        font-weight: 600;
    }
    [data-theme="dark"] .help-block,
    [data-theme="dark"] .text-muted {
        color: #94a3b8 !important;
    }

    /* Tombol Tambah (+) - Biru Modern Serasi (Bukan Merah) */
    [data-theme="dark"] .input-group-btn .btn,
    [data-theme="dark"] .input-group-btn .btn-primary,
    [data-theme="dark"] .input-group .btn-primary {
        background-color: #3b82f6 !important;
        border-color: #2563eb !important;
        color: #ffffff !important;
    }
    [data-theme="dark"] .input-group-btn .btn:hover {
        background-color: #2563eb !important;
    }

    /* Tombol Simpan - Hijau Emerald Elegan */
    [data-theme="dark"] .btn-success {
        background-color: #10b981 !important;
        border-color: #059669 !important;
        color: #ffffff !important;
        font-weight: 600;
    }
    [data-theme="dark"] .btn-success:hover {
        background-color: #059669 !important;
    }

    /* Tombol Default / Cancel */
    [data-theme="dark"] .btn-default {
        background-color: #1e293b !important;
        border-color: #334155 !important;
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] .btn-default:hover {
        background-color: #334155 !important;
        color: #ffffff !important;
    }

    /* Breadcrumbs */
    .breadcrumb {
        background-color: transparent !important;
    }
    [data-theme="light"] .breadcrumb > li,
    [data-theme="light"] .breadcrumb > li > a {
        color: #64748b !important;
    }
    [data-theme="light"] .breadcrumb > li.active {
        color: #0f172a !important;
        font-weight: 600;
    }
    [data-theme="dark"] .breadcrumb > li,
    [data-theme="dark"] .breadcrumb > li > a {
        color: #94a3b8 !important;
    }
    [data-theme="dark"] .breadcrumb > li.active {
        color: #f8fafc !important;
        font-weight: 600;
    }

    /* Alert & Banner yang Tenang (selaras dengan IT Support Toolkit) */
    .alert {
        border-radius: 8px !important;
        border: 1px solid #e2e8f0 !important;
        border-left-width: 3px !important;
        box-shadow: none !important;
    }
    [data-theme="light"] .alert-success,
    [data-theme="light"] .alert-info {
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
        border-left-color: #1e293b !important;
        color: #0f172a !important;
    }
    [data-theme="light"] .alert-warning {
        background-color: #fffbeb !important;
        border-color: #fde68a !important;
        border-left-color: #d97706 !important;
        color: #78350f !important;
    }
    [data-theme="light"] .alert-danger {
        background-color: #fef2f2 !important;
        border-color: #fecaca !important;
        border-left-color: #dc2626 !important;
        color: #7f1d1d !important;
    }
    [data-theme="dark"] .alert-success,
    [data-theme="dark"] .alert-info {
        background-color: #1e293b !important;
        border-color: #334155 !important;
        border-left-color: #94a3b8 !important;
        color: #f8fafc !important;
    }
    [data-theme="dark"] .alert-warning {
        background-color: #1e293b !important;
        border-color: #475569 !important;
        border-left-color: #f59e0b !important;
        color: #fef3c7 !important;
    }
    [data-theme="dark"] .alert-danger {
        background-color: #1e293b !important;
        border-color: #7f1d1d !important;
        border-left-color: #ef4444 !important;
        color: #fecaca !important;
    }
    .alert .close {
        color: inherit !important;
        opacity: 0.65 !important;
    }
    .btn-primary {
        background-color: #1e293b !important;
        border-color: #1e293b !important;
        color: #ffffff !important;
    }
    .btn-primary:hover,
    .btn-primary:focus {
        background-color: #0f172a !important;
        border-color: #0f172a !important;
    }
</style>
