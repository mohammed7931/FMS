<!doctype html>
<html lang="ar" dir="rtl" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FMS | نظام إدارة الوقود</title>
    @vite('resources/css/app.css')
    <link rel="stylesheet" href="{{ asset('fms/searchable-select.css') }}">
    <link rel="stylesheet" href="{{ asset('fms/date-picker.css') }}">
    <x-interface />
    @livewireStyles
</head>
<body>
@php
    $branding = app(\App\Services\SettingsService::class)->all();
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/u', trim($user->name)))->take(2)->map(fn($word) => mb_substr($word, 0, 1))->join('');
    $navigation = [
        'عمليات الوقود' => [
            ['الوقود الوارد','in','operations','receipt','fms.post'],
            ['الوقود المصروف','out','operations','issue','fms.post'],
            ['تصحيح العمليات','edit','operations','correction','fms.admin'],
        ],
        'المخزون' => [['المخزون والأرصدة','stock','inventory',null,'fms.view']],
        'البيانات الأساسية' => [
            ['النقاط والمواقع','pin','master','locations','fms.master'],
            ['السيارات','car','master','vehicles','fms.master'],
            ['المولدات','generator','master','generators','fms.master'],
            ['الجهات المانحة','donor','master','sources','fms.master'],
        ],
        'التقارير' => [['مركز التقارير','report','reports',null,'fms.view']],
        'الإدارة' => [
            ['المستخدمون','users','users',null,'fms.admin'],
            ['سجل التدقيق','audit','audit',null,'fms.audit'],
            ['الإعدادات','settings','settings',null,'fms.admin'],
        ],
    ];
@endphp
<header class="topbar">
    <div class="topbar-start">
        <button type="button" class="tool" id="sidebar-toggle" aria-label="القائمة الرئيسية" aria-controls="sidebar">
            <svg viewBox="0 0 24 24" class="icon" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18M3 12h13M3 18h18"/></svg>
        </button>
        <a class="topbar-org-block" href="{{ route('dashboard') }}">
            <x-brand/>
            <div class="org-copy">
                <div class="topbar-org-ar">{{ $branding['org_name_ar'] }}</div>
                <div class="topbar-org-en" dir="ltr">{{ $branding['org_name_en'] ?: 'Fuel Management System' }}</div>
            </div>
        </a>
    </div>
    <div class="tools">
        <time dir="ltr" class="today">{{ now(config('fms.business_timezone'))->toDateString() }}</time>
        <x-theme-toggle/>
        <a href="{{ route('inventory') }}" class="tool" title="متابعة المخزون والتنبيهات" aria-label="متابعة المخزون والتنبيهات"><x-icon name="alert"/></a>
        <details class="user-menu">
            <summary class="avatar avatar-round" aria-label="قائمة الحساب">{{ $initials }}</summary>
            <div class="account-panel panel">
                <strong>{{ $user->name }}</strong><small>{{ $user->role->name }}</small>
                @can('fms.admin')<a href="{{ route('settings') }}"><x-icon name="settings"/>الإعدادات</a>@endcan
                <button type="submit" form="fms-logout"><x-icon name="logout"/>تسجيل الخروج</button>
            </div>
        </details>
    </div>
</header>
<div class="app-shell">
    <button class="sidebar-backdrop" type="button" aria-label="إغلاق القائمة"></button>
    <aside class="sidebar" id="sidebar">
        <nav class="sidebar-nav" aria-label="القائمة الرئيسية">
            <a @class(['nav-item','active'=>request()->routeIs('dashboard')]) title="لوحة التحكم" aria-label="لوحة التحكم" href="{{ route('dashboard') }}">
                <x-icon name="dashboard" class="nav-icon"/><span class="nav-label">لوحة التحكم</span>
            </a>
            @foreach($navigation as $title => $links)
                @php($visible = array_filter($links, fn($link) => $user->can($link[4])))
                @continue(!$visible)
                <div class="nav-group">
                    <button class="nav-group-btn" type="button" aria-expanded="true">
                        {{ $title }}
                        <span class="chevron-wrap"><svg class="chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></span>
                    </button>
                    <div class="nav-group-collapse"><div class="nav-group-items">
                        @foreach($visible as [$label, $icon, $route, $parameter])
                            @php($active = request()->routeIs($route) && (!$parameter || request()->route('mode') === $parameter || request()->route('section') === $parameter))
                            <a @class(['nav-item','active'=>$active]) href="{{ route($route, $parameter ?? []) }}" title="{{ $label }}" aria-label="{{ $label }}" @if($active) aria-current="page" @endif>
                                <x-icon :name="$icon" class="nav-icon"/><span class="nav-label">{{ $label }}</span>
                            </a>
                        @endforeach
                    </div></div>
                </div>
            @endforeach
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <span class="avatar avatar-round">{{ $initials }}</span>
                <div class="sidebar-user-meta"><div class="sidebar-user-name">{{ $user->name }}</div><div class="sidebar-user-role">{{ $user->role->name }}</div></div>
            </div>
            <form id="fms-logout" action="{{ route('logout') }}" method="post">
                @csrf
                <button class="btn-sidebar-logout" aria-label="تسجيل الخروج" title="تسجيل الخروج"><x-icon name="logout"/><span class="logout-text">تسجيل الخروج</span></button>
            </form>
            <div class="sidebar-version">FMS v{{ config('fms.baseline') }}</div>
        </div>
    </aside>
    <main class="main-area"><div class="content">{{ $slot }}</div></main>
</div>
<script src="{{ asset('fms/searchable-select.js') }}"></script>
<script src="{{ asset('fms/date-picker.js') }}"></script>
<x-session-prompt />
@livewireScripts
</body>
</html>
