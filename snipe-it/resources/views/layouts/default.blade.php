<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ Helper::determineLanguageDirection() }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>
        @section('title')
        @show
        :: {{ $snipeSettings->site_name }}
    </title>
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1" name="viewport">
    
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">


    @if (($snipeSettings) && ($snipeSettings->favicon != ''))
        <link rel="apple-touch-icon" href="{{ Storage::disk('public')->url(e($snipeSettings->favicon)) }}">
        <link rel="apple-touch-startup-image" href="{{ Storage::disk('public')->url(e($snipeSettings->favicon)) }}">
        <link rel="shortcut icon" type="image/ico" href="{{ Storage::disk('public')->url(e($snipeSettings->favicon)) }}">
    @else
        <link rel="icon" href="data:,">
    @endif


    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="language" content="{{ Helper::mapBackToLegacyLocale(app()->getLocale()) }}">
    <meta name="language-direction" content="{{ Helper::determineLanguageDirection() }}">
    <meta name="baseUrl" content="{{ config('app.url') }}/">
    <meta name="theme-color" content="{{ $snipeSettings->header_color ?? '#5fa4cc' }}">

    <script nonce="{{ csrf_token() }}">
        window.Laravel = {csrfToken: '{{ csrf_token() }}'};
    </script>

    @include('partials.theme-mode-preflight')

    {{-- stylesheets --}}
    <link rel="stylesheet" href="{{ url(mix('css/dist/all.css')) }}">

    {{-- page level css --}}
    @stack('css')


    @include('partials.theme-mode-tenant-vars')

    {{-- Custom CSS --}}
    @if (($snipeSettings) && ($snipeSettings->custom_css))
        <style>
            {!! $snipeSettings->show_custom_css() !!}
        </style>
    @endif


    <script nonce="{{ csrf_token() }}">
        window.snipeit = {
            settings: {
                "per_page": {{ $snipeSettings->per_page }},
                "first_day_of_week": {{ (int) $snipeSettings->week_start }}
            },
            i18n: {
                "processing": @json(trans('general.processing'))
            }
        };
    </script>

    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <script src="{{ url(asset('js/html5shiv.js')) }}" nonce="{{ csrf_token() }}"></script>
    <script src="{{ url(asset('js/respond.js')) }}" nonce="{{ csrf_token() }}"></script>


</head>

    <body class="sidebar-mini{{ (session('menu_state')!='open') ? ' sidebar-mini sidebar-collapse' : ''  }}">

        <a class="skip-main" href="#main">{{ trans('general.skip_to_main_content') }}</a>
        <div class="wrapper">

            <style>
                /* Minimalist Corporate Shell & Navbar */
                html, body {
                    overflow-x: hidden;
                }
                .main-header .navbar {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    padding: 0 16px 0 0;
                    min-height: 52px;
                }
                .main-header .navbar::before,
                .main-header .navbar::after {
                    display: none !important;
                }
                .main-header .logo,
                .main-header .navbar-brand {
                    background: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                    font-weight: 700 !important;
                    letter-spacing: 0.6px;
                }
                .itam-nav-left {
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    min-width: 0;
                }
                .main-header .navbar-custom-menu {
                    float: none !important;
                    margin-left: auto;
                }
                .main-header .navbar-custom-menu > .navbar-nav {
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    float: none !important;
                    margin: 0 !important;
                }
                .main-header .navbar-custom-menu > .navbar-nav > li {
                    float: none !important;
                }
                /* Page Header & Breadcrumb Polish */
                .content-header {
                    padding: 16px 20px 6px 20px !important;
                }
                .content-header h1.pagetitle {
                    font-size: 20px !important;
                    font-weight: 700 !important;
                    color: #0f172a;
                    margin: 0 !important;
                }
                .content-header .breadcrumb-item a {
                    color: #64748b;
                    font-weight: 500;
                }
                .content-header .breadcrumb-item .fa-angle-right {
                    color: #cbd5e1;
                    margin: 0 6px;
                    font-size: 14px;
                }

                /* Dark Mode Bootstrap-Table & Toolbar Contrast Fix */
                [data-theme="dark"] .content-header h1.pagetitle {
                    color: #f8fafc !important;
                }
                [data-theme="dark"] .fixed-table-container,
                [data-theme="dark"] .fixed-table-body,
                [data-theme="dark"] .fixed-table-header,
                [data-theme="dark"] .bootstrap-table .table,
                [data-theme="dark"] .bootstrap-table .table > thead > tr > th,
                [data-theme="dark"] .bootstrap-table .table > tbody > tr > td {
                    background-color: #1e293b !important;
                    color: #e2e8f0 !important;
                    border-color: #334155 !important;
                }
                [data-theme="dark"] .bootstrap-table .table > thead > tr > th {
                    background-color: #0f172a !important;
                    color: #f8fafc !important;
                }
                [data-theme="dark"] .bootstrap-table .table-striped > tbody > tr:nth-of-type(odd) > td {
                    background-color: #1e293b !important;
                }
                [data-theme="dark"] .bootstrap-table .table-striped > tbody > tr:nth-of-type(even) > td {
                    background-color: #162032 !important;
                }
                [data-theme="dark"] .bootstrap-table .table-hover > tbody > tr:hover > td {
                    background-color: #273549 !important;
                }
                [data-theme="dark"] .fixed-table-toolbar .btn-default,
                [data-theme="dark"] .fixed-table-pagination .btn-default,
                [data-theme="dark"] .box .btn-default {
                    background-color: #0f172a !important;
                    border-color: #334155 !important;
                    color: #e2e8f0 !important;
                }
                [data-theme="dark"] .fixed-table-toolbar .btn-default:hover,
                [data-theme="dark"] .box .btn-default:hover {
                    background-color: #334155 !important;
                    color: #ffffff !important;
                }
                [data-theme="dark"] .fixed-table-toolbar .dropdown-menu,
                [data-theme="dark"] .fixed-table-pagination .dropdown-menu {
                    background-color: #0f172a !important;
                    border-color: #334155 !important;
                    color: #e2e8f0 !important;
                }
                [data-theme="dark"] .fixed-table-toolbar .dropdown-menu > li > a,
                [data-theme="dark"] .fixed-table-toolbar .dropdown-menu label {
                    color: #e2e8f0 !important;
                }
                [data-theme="dark"] .fixed-table-toolbar .dropdown-menu > li > a:hover {
                    background-color: #1e293b !important;
                }
                [data-theme="dark"] .fixed-table-footer,
                [data-theme="dark"] .fixed-table-loading {
                    background-color: #0f172a !important;
                    color: #cbd5e1 !important;
                    border-color: #334155 !important;
                }

                @page {
                    size: A4;
                    margin: 12mm;
                }

                @media print {
                    html,
                    body,
                    [data-theme="dark"] body,
                    .wrapper,
                    .content-wrapper,
                    .content {
                        background: #ffffff !important;
                        color: #111827 !important;
                        margin-left: 0 !important;
                        padding: 0 !important;
                    }
                    .main-header,
                    .main-sidebar,
                    .main-footer,
                    .content-header .breadcrumb,
                    .hidden-print,
                    .no-print {
                        display: none !important;
                    }
                    .content-header h1.pagetitle,
                    [data-theme="dark"] .content-header h1.pagetitle {
                        color: #111827 !important;
                        font-size: 16px !important;
                    }
                    .box,
                    .dir-card,
                    .bast-card {
                        background: #ffffff !important;
                        border-color: #d1d5db !important;
                        box-shadow: none !important;
                    }
                    table th,
                    table td {
                        color: #111827 !important;
                        background: #ffffff !important;
                        border-color: #d1d5db !important;
                    }
                }
            </style>

            <header class="main-header">

                <!-- Header Navbar -->
                <nav class="navbar navbar-static-top" role="navigation">
                    <div class="itam-nav-left">
                        <!-- Sidebar toggle button -->
                        <a href="#" style="color: #e2e8f0;" class="sidebar-toggle btn btn-white" data-toggle="push-menu"
                           role="button">
                            <span class="sr-only">{{ trans('general.toggle_navigation') }}</span>
                        </a>
                        <div class="nav navbar-nav navbar-left" style="margin: 0;">
                            <div class="left-navblock">
                                @if ($snipeSettings->brand == '3')
                                    <a class="logo navbar-brand no-hover" href="{{ config('app.url') }}">
                                        @if ($snipeSettings->logo!='')
                                            <img class="navbar-brand-img"
                                                 src="{{ Storage::disk('public')->url($snipeSettings->logo) }}"
                                                 alt="{{ $snipeSettings->site_name }} logo">
                                        @endif
                                        {{ $snipeSettings->site_name }}
                                    </a>
                                @elseif ($snipeSettings->brand == '2')
                                    <a class="logo navbar-brand no-hover" href="{{ config('app.url') }}">
                                        @if ($snipeSettings->logo!='')
                                            <img class="navbar-brand-img"
                                                 src="{{ Storage::disk('public')->url($snipeSettings->logo) }}"
                                                 alt="{{ $snipeSettings->site_name }} logo">
                                        @endif
                                        <span class="sr-only">{{ $snipeSettings->site_name }}</span>
                                    </a>
                                @else
                                    <a class="logo navbar-brand no-hover" href="{{ config('app.url') }}">
                                        {{ $snipeSettings->site_name }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Navbar Right Menu -->
                    <div class="navbar-custom-menu">
                        <ul class="nav navbar-nav">
                            <li aria-hidden="true" class="visible-xs">
                                <a href="#" class="sidebar-toggle-mobile visible-xs hidden-lg hidden-md" data-toggle="push-menu"
                                   role="button">
                                    <span class="sr-only">{{ trans('general.toggle_navigation') }}</span>
                                    <x-icon type="nav-toggle" />
                                </a>
                            </li>

                            @can('admin')
                                @if ($snipeSettings->show_alerts_in_menu == '1')
                                    <livewire:alert-menu/>
                                @endif
                            @endcan
                        </ul>
                    </div>
                </nav>

                <!-- Sidebar toggle button-->
            </header>

            <!-- Left side column. contains the logo and sidebar -->
            <aside class="main-sidebar">
                <!-- sidebar: style can be found in sidebar.less -->
                <section class="sidebar">
                    <!-- sidebar menu: : style can be found in sidebar.less -->
                    <ul class="sidebar-menu" data-widget="tree" {{ \App\Helpers\Helper::determineLanguageDirection() == 'rtl' ? 'style="margin-right:12px' : '' }}>
                        @can('admin')
                            <li {!! (\request()->route()->getName()=='home' ? ' class="active" aria-current="page"' : '') !!} class="firstnav">
                                <a href="{{ route('home') }}">
                                    <x-icon type="dashboard" class="fa-fw" />
                                    <span>{{ trans('general.dashboard') }}</span>
                                </a>
                            </li>
                        @endcan
                        @can('index', \App\Models\Asset::class)
                            <li id="assets-sidenav-option"{!! ((request()->is('hardware*') || request()->is('licenses*') || request()->is('accessories*') || request()->is('consumables*') || request()->is('components*')) ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ url('hardware') }}">
                                    <x-icon type="assets" class="fa-fw" />
                                    <span>{{ trans('general.assets') }}</span>
                                </a>
                            </li>
                            <li id="directory-sidenav-option"{!! (request()->is('directory*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('directory.index') }}">
                                    <i class="fa-solid fa-address-book fa-fw" aria-hidden="true"></i>
                                    <span>Direktori Remote &amp; Ext</span>
                                </a>
                            </li>
                            <li id="bast-sidenav-option"{!! (request()->is('tools/bast*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('tools.bast.index') }}">
                                    <i class="fa-solid fa-file-contract fa-fw" aria-hidden="true"></i>
                                    <span>BAST (Serah Terima)</span>
                                </a>
                            </li>
                            <li id="generator-sidenav-option"{!! (request()->is('tools/generator*') ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('tools.generator') }}">
                                    <i class="fa-solid fa-qrcode fa-fw" aria-hidden="true"></i>
                                    <span>Generator QR &amp; Kode Aset</span>
                                </a>
                            </li>
                        @endcan
                            {{-- Dedicated Maintenances section. Treeview parent
                                 so "list all" and Maintenance Types share one
                                 visual home. The @if guard OR's the two
                                 governing permissions so a user with either
                                 can see the parent. --}}
                            @if (Gate::allows('view', \App\Models\Asset::class))
                                <li{!! (request()->is('maintenances*') ? ' class="active" aria-current="page"' : '') !!}>
                                    <a href="{{ route('maintenances.index') }}">
                                        <x-icon type="maintenances" class="fa-fw"/>
                                        <span>{{ trans('general.maintenances') }}</span>
                                    </a>
                                </li>
                            @endif

                        @can('backend.interact')
                            <li id="settings-sidenav-option"{!! ((request()->is('admin/settings*') || request()->is('maintenance-types*') || request()->is(App\Helpers\Helper::SettingUrls())) ? ' class="active" aria-current="page"' : '') !!}>
                                <a href="{{ route('settings.index') }}" id="settings">
                                    <x-icon type="settings" class="fa-fw" />
                                    <span>{{ trans('general.settings') }}</span>
                                </a>
                            </li>
                        @endcan

                        <li role="separator" style="border-top: 1px solid rgba(255,255,255,0.12); margin: 6px 12px;"></li>

                        <li>
                            <a href="{{ env('TOOLKIT_URL', 'http://127.0.0.1:8000') }}">
                                <i class="fa-solid fa-arrow-left fa-fw" aria-hidden="true"></i>
                                <span>IT Support Toolkit</span>
                            </a>
                        </li>



                    </ul>
                </section>
                <!-- /.sidebar -->
            </aside>

            <!-- Content Wrapper. Contains page content -->

            <div class="content-wrapper" role="main" id="setting-list">

                @if ($debug_in_production)
                    <div class="row" style="margin-bottom: 0px; background-color: red; color: white; font-size: 15px;">
                        <div class="col-md-12"
                             style="margin-bottom: 0px; background-color: #b50408 ; color: white; padding: 10px 20px 10px 30px; font-size: 16px;">
                            <x-icon type="warning" class="fa-3x pull-left"/>
                            <strong>{{ strtoupper(trans('general.debug_warning')) }}:</strong>
                            {!! trans('general.debug_warning_text') !!}
                        </div>
                    </div>
                @endif

                <!-- Content Header (Page header) -->
                <section class="content-header">


                    <div class="row">
                        <div class="col-md-12" style="margin-bottom: 0px;">

                        <style>
                            .breadcrumb-item {
                                display: inline;
                                list-style: none;
                            }
                        </style>

                            <h1 class="pull-left pagetitle" style="font-size: 22px; margin-top: 5px;">

                                @if (Breadcrumbs::has() && (Breadcrumbs::current()->count() > 1))
                                    <ul style="padding-left: 0;">

                                    @foreach (Breadcrumbs::current() as $crumbs)
                                        @if ($crumbs->url() && !$loop->last)
                                            <li class="breadcrumb-item">
                                                <a href="{{ $crumbs->url() }}">
                                                    @if ($loop->first)
                                                        <x-icon type="home" />
                                                    @else
                                                        {{ $crumbs->title() }}
                                                    @endif
                                                </a>
                                                <x-icon type="angle-right" />
                                            </li>
                                        @elseif (is_null($crumbs->url()) && !$loop->last)
                                            <li class="breadcrumb-item active">
                                                {{ $crumbs->title() }}
                                                <x-icon type="angle-right" />
                                            </li>
                                       @else
                                            <li class="breadcrumb-item active">
                                                {{ $crumbs->title() }}
                                            </li>
                                        @endif
                                    @endforeach

                                    </ul>
                                @else
                                    @yield('title')
                                @endif

                            </h1>

                                @if (isset($helpText))
                                    @include ('partials.more-info',
                                                           [
                                                               'helpText' => $helpText,
                                                               'helpPosition' => (isset($helpPosition)) ? $helpPosition : 'left'
                                                           ])
                                @endif
                                <div class="pull-right">
                                    @yield('header_right')
                                </div>

                        </div>
                    </div>
                </section>


                <section class="content" id="main" tabindex="-1" style="padding-top: 0px;">

                    <!-- Notifications -->
                    <div class="row">
                        @if (config('app.lock_passwords'))
                            <div class="col-md-12">
                                <x-callout type="info" role="status">
                                    {{ trans('general.some_features_disabled') }}
                                </x-callout>
                            </div>
                        @endif

                        <x-notifications />
                    </div>


                    <!-- Content -->
                    <div id="{!! (request()->is('*api*') ? 'app' : 'webui') !!}">
                        @yield('content')
                    </div>

                </section>

            </div><!-- /.content-wrapper -->
            @if ($snipeSettings->footer_text!='' || $snipeSettings->privacy_policy_link!='')
            <footer class="main-footer hidden-print" style="display:grid;flex-direction:column;">

                <div class="hidden-xs pull-left">
                    @if ($snipeSettings->footer_text!='')
                        <div class="pull-left">
                            {!!  Helper::parseEscapedMarkedown($snipeSettings->footer_text)  !!}
                        </div>
                    @endif
                    @if ($snipeSettings->privacy_policy_link!='')
                        <div class="pull-right">
                            <a target="_blank" class="label label-default" rel="noopener"
                               href="{{  $snipeSettings->privacy_policy_link }}"
                               target="_new">{{ trans('admin/settings/general.privacy_policy') }}</a>
                        </div>
                    @endif
                </div>
            </footer>
            @endif
        </div><!-- ./wrapper -->


        <!-- end main container -->

        <div class="modal modal-danger fade" id="dataConfirmModal" tabindex="-1" role="dialog" aria-labelledby="dataConfirmModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                        <h4 class="modal-title" id="dataConfirmModalLabel">
                            <span class="modal-header-icon"></span>&nbsp;
                        </h4>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer">
                        <form method="post" id="deleteForm" role="form" action="">
                            {{ csrf_field() }}
                            {{ method_field('DELETE') }}

                            <button type="button" class="btn btn-default pull-left"
                                    data-dismiss="modal">{{ trans('general.cancel') }}</button>
                            <button type="submit" class="btn btn-outline"
                                    id="dataConfirmOK">Ya, Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>


        <div class="modal modal-warning fade" id="restoreConfirmModal" tabindex="-1" role="dialog"
             aria-labelledby="confirmModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                        <h4 class="modal-title" id="confirmModalLabel">&nbsp;</h4>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer">
                        <form method="post" id="restoreForm" role="form">
                            {{ csrf_field() }}
                            {{ method_field('POST') }}

                            <button type="button" class="btn btn-default pull-left"
                                    data-dismiss="modal">{{ trans('general.cancel') }}</button>
                            <button type="submit" class="btn btn-outline"
                                    id="dataConfirmOK">Ya, Pulihkan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>



        {{-- Javascript files --}}
        <script src="{{ url(mix('js/dist/all.js')) }}" nonce="{{ csrf_token() }}"></script>
        <script src="{{ url('js/select2/i18n/'.Helper::mapBackToLegacyLocale(app()->getLocale()).'.js') }}"></script>

        {{-- Page level javascript --}}
        @stack('js')

        @section('moar_scripts')
        @show


        <script nonce="{{ csrf_token() }}">

            // Pick the active tab. URL hash wins so controllers can
            // redirect()->withFragment('tab-name') and the user lands
            // back on the tab they were working in. Fall back to the
            // first tab on the page when no hash is present or the
            // hash doesn't match a snipetab-pane.
            var hashTarget = window.location.hash && $('.snipetab-pane' + window.location.hash).length
                ? window.location.hash
                : null;

            if (hashTarget) {
                $('li.snipetab a[href="' + hashTarget + '"]').closest('li').addClass('active');
                $(hashTarget + '.snipetab-pane').addClass('in active');
            } else if ($('li.snipetab').is(':first-of-type')) {
                var hash = $('li.snipetab:first-of-type').children().attr('href');
                $('li.snipetab:first-of-type').addClass('active');
                $('div'+hash+'.snipetab-pane').addClass('in active');
            }


            //color picker with addon
            $(".color").colorpicker();


            var clipboard = new ClipboardJS('.js-copy-link');

            clipboard.on('success', function(e) {
                e.text = e.text.replace(/^\s/, '').trim();
                var clickedElement = $(e.trigger);
                clickedElement.tooltip('hide').attr('data-original-title', '{{ trans('general.copied') }}').tooltip('show');
            });


            // Reference: https://jqueryvalidation.org/validate/
            //
            // A handful of form-ids get the same validator: `create-form` is
            // the default id emitted by the form blade component, `checkout_form`
            // is the anti-double-submit id used by the six checkout flows, and
            // the sync-adapter tabs each render their own form as
            // `adapter-form-<slug>`. Everyone needs the same error styling +
            // select2 error placement, so we init in a loop instead of
            // duplicating the options block.
            var snipeValidatorOptions = {
                ignore: 'input[type=hidden]',
                errorClass: 'alert-msg',
                errorElement: 'div',
                errorPlacement: function(error, element) {
                    // Screen readers only announce inserted error text when the
                    // error element carries role=alert (aria-live=assertive is
                    // implied, but set explicitly for older AT compatibility).
                    // The X icon is applied via the .alert-msg::before CSS rule
                    // (see resources/assets/less/app.less); prepending it here
                    // would be wiped on re-validation, when jQuery Validate
                    // calls label.html(msg) on the existing element.
                    error.attr('role', 'alert');
                    error.attr('aria-live', 'assertive');

                    if ($(element).hasClass('select2') || $(element).hasClass('js-data-ajax')) {
                        // If the element is a select2 then append the error to the parent div,
                        // unless that parent is an input-group (select2 paired with a sibling
                        // action button, like the sync-adapter refresh widget). Appending into
                        // an input-group makes the error a display:table-cell sibling that
                        // steals width from the select2. Insert after the group instead.
                        var $parent = element.parent('div');
                        if ($parent.hasClass('input-group')) {
                            error.insertAfter($parent);
                        } else {
                            $parent.append(error);
                        }

                     } else if ($(element).parent().hasClass('input-group')) {
                        var end_input_group = $(element).next('.input-group-addon').parent();
                        error.insertAfter(end_input_group);
                    } else {
                        error.insertAfter(element);
                    }

                },
                highlight: function(inputElement) {
                    // Put the error-state class on the enclosing .form-group
                    // so both the input AND its <label class="control-label">
                    // get Bootstrap 3's has-error decoration (the label goes
                    // red via .has-error .control-label). .closest() walks up
                    // regardless of nesting, so this works for plain inputs,
                    // input-groups (input + addon), and select2-wrapped selects
                    // without a per-shape branch.
                    var $group = $(inputElement).closest('.form-group');
                    $group.addClass('has-error');
                    // Blow away any inline help block that would collide with
                    // the newly-inserted error text.
                    $group.find('.help-block').remove();
                },
                unhighlight: function(inputElement) {
                    $(inputElement).closest('.form-group').removeClass('has-error');
                },

            };

            $('#create-form, #checkout_form, #userForm, #adjustQuantityForm, form[id^="adapter-form-"]').each(function () {
                $(this).validate(snipeValidatorOptions);
            });

            $.extend($.validator.messages, {
                required: "{{ trans('validation.generic.required') }}",
                email: "{{ trans('validation.generic.email') }}"
            });

            $.validator.addMethod('pattern', function(value, element, param) {
                if (this.optional(element)) {
                    return true;
                }
                if (typeof param === 'string') {
                    param = new RegExp('^(?:' + param + ')$');
                }
                return param.test(value);
            }, '{{ trans('validation.generic.invalid_value_in_field') }}');

            // Generic radio-toggles-required-select handler. Any form pattern
            // where a radio group hides/shows sibling <select>s (checkout-to
            // type in checkout forms today; any future similar toggle) can
            // opt in by giving the radios a `data-required-select` attribute
            // whose value is a CSS selector for the field the checked radio
            // should mark required. Radios that don't set the attribute are
            // ignored; selects that only appear as data-required-select
            // targets get their required attribute cleared when a different
            // radio in the same group is chosen. Runs once on ready + on
            // every change so page-refresh state and interactive toggles
            // both stay in sync.
            //
            // The visibility check is critical for asset create/edit, where
            // the checkout-selector partial is rendered hidden and only
            // revealed after a deployable status is picked. Without it, the
            // browser tries to enforce required on an invisible select and
            // silently blocks the save.
            var applyRadioRequiredSelects = function () {
                // Group opted-in radios by name, collecting the list of CSS
                // selectors each group can point at. Reading via .attr()
                // rather than .data() because .data() caches on first access
                // and can miss late-changing values in select2 / Bootstrap
                // data-toggle="buttons" environments. Only VISIBLE radios
                // count — a hidden checkout-selector on asset create/edit
                // is inert and shouldn't be pinning required on anything.
                var groups = {};
                $('input[type=radio][data-required-select]:visible').each(function () {
                    var name = this.name;
                    var target = this.getAttribute('data-required-select');
                    if (!name || !target) return;
                    if (!groups[name]) groups[name] = [];
                    if (groups[name].indexOf(target) === -1) groups[name].push(target);
                });

                // For each group, pin required on the currently-checked
                // radio's target and clear it from every sibling target.
                // If the target select itself is hidden (e.g., the "user"
                // form-group is display:none because a non-deployable status
                // was picked), don't set required on it — the browser would
                // block form submit on an invisible element.
                Object.keys(groups).forEach(function (name) {
                    var $checked = $('input[name="' + name + '"]:checked');
                    var checkedTarget = $checked.length ? $checked[0].getAttribute('data-required-select') : null;
                    groups[name].forEach(function (selector) {
                        var $target = $(selector);
                        var shouldBeRequired = selector === checkedTarget && $target.is(':visible');
                        $target.prop('required', shouldBeRequired);
                    });
                });
            };
            $(document).on('change', 'input[type=radio][data-required-select]', applyRadioRequiredSelects);
            $(document).ready(applyRadioRequiredSelects);


            function showHideEncValue(e) {
                // Use element id to find the text element to hide / show
                var targetElement = e.id+"-to-show";
                var hiddenElement = e.id+"-to-hide";
                var targetEl = document.getElementById(targetElement);
                var isMarkdown = targetEl && targetEl.dataset.markdown;
                var audio = new Audio('{{ config('app.url') }}/sounds/lock.mp3');
                if($(e).hasClass('fa-lock')) {
                    @if ((isset($user)) && ($user->enable_sounds))
                        audio.play()
                    @endif
                    $(e).removeClass('fa-lock').addClass('fa-unlock');
                    // Show the encrypted custom value and hide the element with asterisks
                    if (isMarkdown) {
                        targetEl.style.display = "block";
                    } else {
                        targetEl.style.fontSize = "100%";
                    }
                    document.getElementById(hiddenElement).style.display = "none";

                } else {
                    @if ((isset($user)) && ($user->enable_sounds))
                        audio.play()
                    @endif
                    $(e).removeClass('fa-unlock').addClass('fa-lock');
                    // ClipboardJS can't copy display:none elements so use a trick to hide the value
                    if (isMarkdown) {
                        targetEl.style.display = "none";
                    } else {
                        // ClipboardJS can't copy display:none elements so use a trick to hide the value
                        targetEl.style.fontSize = "0px";
                    }
                    document.getElementById(hiddenElement).style.display = "";

                 }
             }




            function checkInfoSidePanel() {
                var side_panel_state = localStorage.getItem("side_panel_state");

                // Open side info panel
                if (side_panel_state == 'collapsed') {
                    collapseInfoSidePanel();

                // Collapse side info panel
                } else {
                    expandInfoSidePanel();
                }

            }

            function toggleInfoSidePanel() {
                var side_panel_state = localStorage.getItem("side_panel_state");

                if (side_panel_state == 'expanded') {
                    localStorage.setItem("side_panel_state", 'collapsed');
                } else {
                    localStorage.setItem("side_panel_state", 'expanded');
                }

                checkInfoSidePanel();
            }

            function collapseInfoSidePanel() {
                $('.side-box').removeClass('expanded').hide();
                $('.main-panel').removeClass('col-md-9').addClass('col-md-12');
                $("#expand-info-panel-button").addClass('fa-square-caret-left').removeClass('fa-square-caret-right');
            }

            function expandInfoSidePanel() {
                $('.side-box').fadeIn("fast").addClass('expanded');
                $('.main-panel').removeClass('col-md-12').addClass('col-md-9');
                $("#expand-info-panel-button").addClass('fa-square-caret-right').removeClass('fa-square-caret-left');
            }


            $(document).ready(function () {
                checkInfoSidePanel();

                // Handle the info-panel
                $("#expand-info-panel-button").click(function () {
                    toggleInfoSidePanel();
                });



                // This handles the show/hide for cloned items
                $('#use_cloned_image').click(function() {
                    if ($('#use_cloned_image').is(':checked')) {
                        $('#image_delete').prop('checked', false);
                        $('#image-upload').hide();
                        $('#existing-image').show();
                    } else {
                        $('#image-upload').show();
                        $('#existing-image').hide();
                    }
                    //$('#image-upload').hide();
                });

                // Invoke Bootstrap 3's tooltip
                $('[data-tooltip="true"]').tooltip({
                    container: 'body',
                    animation: true,
                });

                $('[data-toggle="popover"]').popover();
                $('.select2 span').addClass('needsclick');
                $('.select2 span').removeAttr('title');

                // This javascript handles saving the state of the menu (expanded or not)
                $('body').bind('expanded.pushMenu', function () {
                    $.ajax({
                        type: 'GET',
                        url: "{{ route('account.menuprefs', ['state'=>'open']) }}",
                        _token: "{{ csrf_token() }}"
                    });

                });

                $('body').bind('collapsed.pushMenu', function () {
                    $.ajax({
                        type: 'GET',
                        url: "{{ route('account.menuprefs', ['state'=>'close']) }}",
                        _token: "{{ csrf_token() }}"
                    });
                });

            });

            // Initiate the ekko lightbox
            $(document).on('click', '[data-toggle="lightbox"]', function (event) {
                event.preventDefault();
                $(this).ekkoLightbox();
            });
            // Anti-double-click on checkout forms is handled by the
            // global double-submit guard in snipeit.js

            // Select encrypted custom fields to hide them in the asset list
            $(document).ready(function() {
                // Selector for elements with css-padlock class
                var selector = 'td.css-padlock';

                // Function to add original value to elements
                function addValue($element) {
                    var originalHtml = $element.html().trim();
                    var originalText = $element.text().trim();
                    var hasHtmlContent = originalHtml !== '' && originalHtml !== originalText;

                    // Show asterisks only for non-empty values
                    if (originalText !== '') {
                        var asterisks = '*'.repeat(11);
                        // Avoid reprocessing already-asterisked elements
                        if (originalText !== asterisks) {
                            if (hasHtmlContent) {
                                $element.data('encrypted-html', originalHtml);
                            }
                            $element.attr('value', originalText);
                        }

                        // Hide the original value and show a fixed-length asterisk placeholder
                        $element.text(asterisks);

                        // Add click event to show original value
                        $element.click(function() {
                            var $this = $(this);
                            if ($this.text().trim() === asterisks) {
                                var savedHtml = $this.data('encrypted-html');
                                if (savedHtml) {
                                    $this.html(savedHtml);
                                } else {
                                    $this.text($this.attr('value'));
                                }
                            } else {
                                $this.text(asterisks);
                            }
                        });
                    }
                }
                // Add value to existing elements
                $(selector).each(function() {
                    addValue($(this));
                });

                // Function to handle mutations in the DOM because content is generated dynamically
                var observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        // Check if new nodes have been inserted
                        if (mutation.type === 'childList') {
                            mutation.addedNodes.forEach(function(node) {
                                if ($(node).is(selector)) {
                                    addValue($(node));
                                } else {
                                    $(node).find(selector).each(function() {
                                        addValue($(this));
                                    });
                                }
                            });
                        }
                    });
                });

                // Configure the observer to observe changes in the DOM
                var config = { childList: true, subtree: true };
                observer.observe(document.body, config);
            });


        </script>

        @if ((session()->get('topsearch')=='true') || (request()->is('/')))
            <script nonce="{{ csrf_token() }}">
                $("#tagSearch").focus();
            </script>
        @endif

        @include('partials.theme-mode-toggle')

        </body>
</html>
