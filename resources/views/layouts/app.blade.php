<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'نظام إدارة المخزون')</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --brand: #1a237e; --page-bg: #f3f5f9; --card-radius: 14px; }
        * { font-family: 'Cairo', sans-serif; box-sizing: border-box; }

        /* ===== LAYOUT ===== */
        html, body { height: 100%; margin: 0; padding: 0; background: var(--page-bg); }

        .layout-wrapper { display: flex; min-height: 100vh; }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            flex-shrink: 0;
            background: linear-gradient(180deg, #1a237e 0%, #283593 100%);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 1040;
            transition: transform .3s ease, width .25s ease;
            overflow: hidden;
        }

        .sidebar-brand {
            padding: 18px 16px;
            border-bottom: 1px solid rgba(255,255,255,.1);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .sidebar-brand h5 { color: #fff; font-weight: 700; margin: 0; font-size: 1rem; }
        .sidebar-brand small { color: rgba(255,255,255,.55); font-size: .72rem; }
        .sidebar-brand-copy { min-width: 0; }
        .sidebar-control {
            color: rgba(255,255,255,.8);
            border: 0;
            background: transparent;
            border-radius: 8px;
            width: 34px;
            height: 34px;
            flex-shrink: 0;
        }
        .sidebar-control:hover { background: rgba(255,255,255,.15); color: #fff; }
        .sidebar-search { padding: 12px 10px 4px; }
        .sidebar-search .input-group { border-radius: 8px; overflow: hidden; }
        .sidebar-search .input-group-text,
        .sidebar-search .form-control { color: #fff; background: rgba(255,255,255,.1); border: 0; }
        .sidebar-search .input-group-text { color: rgba(255,255,255,.65); }
        .sidebar-search .form-control::placeholder { color: rgba(255,255,255,.6); }
        .sidebar-search .form-control:focus { box-shadow: inset 0 0 0 1px rgba(255,255,255,.4); }

        /* Scrollable nav area */
        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding-bottom: 8px;
        }
        .sidebar-nav [hidden] { display: none !important; }
        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.2); border-radius: 4px; }

        .nav-section {
            padding: 10px 16px 3px;
            font-size: .65rem;
            color: rgba(255,255,255,.38);
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-top: 4px;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.8);
            padding: 9px 14px;
            border-radius: 8px;
            margin: 1px 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: .88rem;
            transition: background .18s, color .18s;
            white-space: nowrap;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active { background: rgba(255,255,255,.15); color: #fff; }
        .sidebar .nav-link i { font-size: 1rem; width: 20px; text-align: center; flex-shrink: 0; }

        /* User info pinned at bottom */
        .sidebar-user {
            padding: 12px 14px;
            border-top: 1px solid rgba(255,255,255,.1);
            background: rgba(0,0,0,.15);
            flex-shrink: 0;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            margin-right: 260px;
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 100vh;
            transition: margin-right .25s ease;
        }
        body.sidebar-collapsed .sidebar { width: 76px; }
        body.sidebar-collapsed .main-content { margin-right: 76px; }
        body.sidebar-collapsed .sidebar-brand { justify-content: center; padding-inline: 8px; }
        body.sidebar-collapsed .sidebar-brand-copy,
        body.sidebar-collapsed .sidebar-search,
        body.sidebar-collapsed .sidebar .nav-section,
        body.sidebar-collapsed .sidebar .nav-link-label,
        body.sidebar-collapsed .sidebar-user-copy { display: none; }
        body.sidebar-collapsed .sidebar .nav-link { justify-content: center; padding-inline: 0; }
        body.sidebar-collapsed .sidebar .nav-link i { font-size: 1.15rem; }
        body.sidebar-collapsed .sidebar-user { padding-inline: 8px; }
        body.sidebar-collapsed .sidebar-user > .d-flex { justify-content: center; flex-wrap: wrap; }
        body.sidebar-collapsed .sidebar-user form { width: 100%; text-align: center; }
        body.sidebar-collapsed .sidebar-user .sidebar-user-copy { display: none; }
        body.sidebar-collapsed #sidebarToggle i { transform: rotate(180deg); }

        /* ===== TOPBAR ===== */
        .topbar {
            background: #fff;
            padding: 10px 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            flex-wrap: wrap;
            gap: 8px;
            flex-shrink: 0;
        }
        .topbar h6 { margin: 0; font-weight: 600; font-size: .95rem; }

        /* ===== PAGE CONTENT ===== */
        .page-content { padding: 20px; flex: 1; }

        /* ===== OVERLAY (mobile) ===== */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1039;
        }
        .sidebar-overlay.show { display: block; }

        /* ===== CARDS ===== */
        .card { border: 1px solid rgba(15,23,42,.035); box-shadow: 0 3px 12px rgba(15,23,42,.055); border-radius: var(--card-radius); }
        .card-header { background: transparent; border-bottom: 1px solid #f0f2f5; font-weight: 600; padding: 12px 16px; }

        /* ===== STAT CARDS ===== */
        .stat-card { border-radius: 14px; padding: 18px 20px; color: #fff; position: relative; overflow: hidden; }
        .stat-card .stat-icon { font-size: 2.4rem; opacity: .22; position: absolute; left: 14px; bottom: 10px; }
        .stat-card h3 { font-size: 1.8rem; font-weight: 700; margin: 0; }
        .stat-card p, .stat-card small { margin: 0; opacity: .85; font-size: .82rem; }

        /* ===== MISC ===== */
        .btn { border-radius: 8px; font-weight: 500; }
        .table th { font-weight: 600; font-size: .82rem; color: #6c757d; }
        .table td { vertical-align: middle; font-size: .88rem; }
        .alert { border-radius: 10px; border: none; }
        .form-control, .form-select { border-radius: 8px; font-size: .9rem; }
        .badge { font-size: .75rem; }
        .form-control:focus, .form-select:focus, .btn:focus-visible, .nav-link:focus-visible { box-shadow: 0 0 0 .2rem rgba(26,35,126,.18); outline: 0; }
        .table-responsive { border-radius: var(--card-radius); }
        .stat-card { min-height: 132px; }
        .sidebar .nav-link.active { box-shadow: inset -3px 0 #fff; }
        a.card:hover { transform: translateY(-2px); transition: transform .18s ease; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 991.98px) {
            .sidebar { width: min(86vw, 320px); transform: translateX(100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-right: 0; }
            body.sidebar-collapsed .sidebar { width: min(86vw, 320px); }
            body.sidebar-collapsed .main-content { margin-right: 0; }
            body.sidebar-collapsed .sidebar-brand { justify-content: space-between; padding: 18px 16px; }
            body.sidebar-collapsed .sidebar-brand-copy,
            body.sidebar-collapsed .sidebar-search,
            body.sidebar-collapsed .sidebar .nav-section,
            body.sidebar-collapsed .sidebar .nav-link-label,
            body.sidebar-collapsed .sidebar-user-copy { display: initial; }
            body.sidebar-collapsed .sidebar-search { display: block; }
            body.sidebar-collapsed .sidebar .nav-link { justify-content: flex-start; padding: 9px 14px; }
            body.sidebar-collapsed .sidebar-user > .d-flex { justify-content: initial; flex-wrap: nowrap; }
            body.sidebar-collapsed .sidebar-user form { width: auto; text-align: initial; }
            body.sidebar-collapsed #sidebarToggle { display: none; }
        }

        @media (max-width: 575.98px) {
            .page-content { padding: 12px; }
            .topbar { padding: 8px 12px; }
            .stat-card h3 { font-size: 1.5rem; }
            .topbar .attendance-btn span { display: none; }
        }
    </style>
    @stack('styles')
</head>
<body>

{{-- Overlay for mobile --}}
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()" aria-hidden="true"></div>

<div class="layout-wrapper">

    {{-- ===== SIDEBAR ===== --}}
    <aside class="sidebar" id="sidebar" aria-label="القائمة الرئيسية">

        <div class="sidebar-brand">
            <div class="sidebar-brand-copy">
                <h5><i class="bi bi-boxes me-2"></i>إدارة المخزون</h5>
                <small>نظام متكامل</small>
            </div>
            <button type="button" class="sidebar-control d-none d-lg-inline-flex align-items-center justify-content-center" id="sidebarToggle" onclick="toggleSidebar()" title="طي القائمة" aria-label="طي القائمة" aria-expanded="true">
                <i class="bi bi-chevron-double-right"></i>
            </button>
            <button type="button" class="sidebar-control d-lg-none d-inline-flex align-items-center justify-content-center" onclick="closeSidebar()" title="إغلاق القائمة" aria-label="إغلاق القائمة">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="sidebar-search">
            <label class="visually-hidden" for="sidebarSearch">البحث في القائمة</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" class="form-control" id="sidebarSearch" placeholder="ابحث في القائمة..." autocomplete="off">
            </div>
        </div>
        <div class="sidebar-nav" id="sidebarNav">
            <div class="px-3 py-3 small text-white-50" id="sidebarNoResults" hidden>لا توجد نتائج مطابقة.</div>
            <div class="nav-section">الرئيسية</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard','home') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i><span class="nav-link-label">لوحة التحكم</span>
            </a>

            @if(auth()->user()->can('view products') || auth()->user()->can('view categories') || auth()->user()->can('view purchases') || auth()->user()->can('view sales') || auth()->user()->can('view transfers') || auth()->user()->can('view stock'))
            <div class="nav-section">الأصناف والمخزون</div>
            @endif
            @can('view products')
            <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i><span class="nav-link-label">المنتجات</span>
            </a>
            @endcan
            @can('view categories')
            <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i><span class="nav-link-label">الأقسام</span>
            </a>
            @endcan
            @can('view purchases')
            <a href="{{ route('purchases.index') }}" class="nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                <i class="bi bi-box-arrow-in-down"></i><span class="nav-link-label">المخزون الوارد</span>
            </a>
            @endcan
            @can('view sales')
            <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <i class="bi bi-box-arrow-up"></i><span class="nav-link-label">المخزون الصادر</span>
            </a>
            @endcan
            @can('view transfers')
            <a href="{{ route('transfers.index') }}" class="nav-link {{ request()->routeIs('transfers.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-left-right"></i><span class="nav-link-label">التحويلات</span>
            </a>
            @endcan
            @can('view stock')
            <a href="{{ route('stock.adjustments') }}" class="nav-link {{ request()->routeIs('stock.adjustments') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i><span class="nav-link-label">التسويات</span>
            </a>
            <a href="{{ route('stock.index') }}" class="nav-link {{ request()->routeIs('stock.index') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i><span class="nav-link-label">حركة المخزون</span>
            </a>
            @endcan

            @if(auth()->user()->can('view suppliers') || auth()->user()->can('view distributors'))
            <div class="nav-section">الشركاء</div>
            @endif
            @can('view suppliers')
            <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i><span class="nav-link-label">الشركاء الموردين</span>
            </a>
            @endcan
            @can('view distributors')
            <a href="{{ route('distributors.index') }}" class="nav-link {{ request()->routeIs('distributors.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i><span class="nav-link-label">الشركاء الموزعين</span>
            </a>
            @endcan

            @if(auth()->user()->can('view warehouses') || auth()->user()->can('view reports') || auth()->user()->can('manage users'))
            <div class="nav-section">الإدارة</div>
            @endif
            @can('view warehouses')
            <a href="{{ route('warehouses.index') }}" class="nav-link {{ request()->routeIs('warehouses.*') ? 'active' : '' }}">
                <i class="bi bi-building"></i><span class="nav-link-label">المستودعات</span>
            </a>
            @endcan
            @can('view reports')
            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data"></i><span class="nav-link-label">التقارير</span>
            </a>
            @endcan
            @can('manage users')
            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i><span class="nav-link-label">المستخدمين</span>
            </a>
            @endcan

            @can('view attendance')
            <div class="nav-section">الموارد البشرية</div>
            <a href="{{ route('attendance.index') }}" class="nav-link {{ request()->routeIs('attendance.index') ? 'active' : '' }}">
                <i class="bi bi-calendar-check"></i><span class="nav-link-label">الحضور والانصراف</span>
            </a>
            <a href="{{ route('attendance.report') }}" class="nav-link {{ request()->routeIs('attendance.report') ? 'active' : '' }}">
                <i class="bi bi-file-bar-graph"></i><span class="nav-link-label">تقرير الحضور</span>
            </a>
            @endcan
        </div>

        {{-- User info - pinned bottom --}}
        <div class="sidebar-user">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-white bg-opacity-20 d-flex align-items-center justify-content-center flex-shrink-0" style="width:34px;height:34px">
                    <i class="bi bi-person-fill text-white small"></i>
                </div>
                <div class="flex-grow-1 overflow-hidden sidebar-user-copy">
                    <div class="text-white fw-600 small text-truncate">{{ auth()->user()->name }}</div>
                    <div class="text-white-50" style="font-size:.7rem">{{ auth()->user()->getRoleNames()->first() }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="flex-shrink-0">
                    @csrf
                    <button class="btn btn-sm btn-link text-white p-0" title="خروج" aria-label="تسجيل الخروج">
                        <i class="bi bi-box-arrow-right fs-5"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ===== MAIN ===== --}}
    <div class="main-content">

        {{-- Topbar --}}
        <div class="topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none" id="sidebarOpenButton" onclick="openSidebar()" title="فتح القائمة" aria-label="فتح القائمة" aria-controls="sidebar" aria-expanded="false">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h6>@yield('page-title', 'لوحة التحكم')</h6>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @php $todayAtt = auth()->user()->todayAttendance; @endphp
                @if(!$todayAtt || !$todayAtt->check_in)
                    <form action="{{ route('attendance.check-in') }}" method="POST" class="m-0">
                        @csrf
                        <button class="btn btn-success btn-sm attendance-btn">
                            <i class="bi bi-door-open"></i>
                            <span class="ms-1 d-none d-sm-inline">تسجيل حضور</span>
                        </button>
                    </form>
                @elseif(!$todayAtt->check_out)
                    <form action="{{ route('attendance.check-out') }}" method="POST" class="m-0">
                        @csrf
                        <button class="btn btn-warning btn-sm attendance-btn">
                            <i class="bi bi-door-closed"></i>
                            <span class="ms-1 d-none d-sm-inline">تسجيل انصراف</span>
                        </button>
                    </form>
                @else
                    <span class="badge bg-secondary fs-7">
                        <i class="bi bi-check-circle me-1"></i>
                        {{ $todayAtt->check_in }} - {{ $todayAtt->check_out }}
                    </span>
                @endif
                <small class="text-muted d-none d-md-inline">{{ now()->format('d/m/Y') }}</small>
            </div>
        </div>

        {{-- Alerts --}}
        <div class="page-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show py-2">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show py-2">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show py-2">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    @foreach($errors->all() as $e) {{ $e }}<br> @endforeach
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    var sidebar = document.getElementById('sidebar');
    var sidebarOverlay = document.getElementById('sidebarOverlay');
    var sidebarOpenButton = document.getElementById('sidebarOpenButton');
    var sidebarToggle = document.getElementById('sidebarToggle');
    var sidebarSearch = document.getElementById('sidebarSearch');

    try {
        if (localStorage.getItem('inventory-sidebar-collapsed') === 'true') {
            document.body.classList.add('sidebar-collapsed');
        }
    } catch (error) {
        // Keep the sidebar usable when browser storage is unavailable.
    }

    function updateSidebarToggle() {
        var collapsed = document.body.classList.contains('sidebar-collapsed');
        sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        sidebarToggle.setAttribute('aria-label', collapsed ? 'توسيع القائمة' : 'طي القائمة');
        sidebarToggle.setAttribute('title', collapsed ? 'توسيع القائمة' : 'طي القائمة');
    }

    function toggleSidebar() {
        document.body.classList.toggle('sidebar-collapsed');
        updateSidebarToggle();
        try {
            localStorage.setItem(
                'inventory-sidebar-collapsed',
                document.body.classList.contains('sidebar-collapsed') ? 'true' : 'false'
            );
        } catch (error) {
            // Collapsing remains available for the current page view.
        }
    }

    function openSidebar() {
        sidebar.classList.add('open');
        sidebarOverlay.classList.add('show');
        document.body.style.overflow = 'hidden';
        sidebarOpenButton.setAttribute('aria-expanded', 'true');
        sidebarSearch.focus();
    }
    function closeSidebar() {
        sidebar.classList.remove('open');
        sidebarOverlay.classList.remove('show');
        document.body.style.overflow = '';
        sidebarOpenButton.setAttribute('aria-expanded', 'false');
    }

    function filterSidebarLinks() {
        var query = sidebarSearch.value.trim().toLocaleLowerCase();
        var links = sidebar.querySelectorAll('.sidebar-nav .nav-link');
        var visibleCount = 0;

        links.forEach(function(link) {
            var matches = link.textContent.trim().toLocaleLowerCase().includes(query);
            link.hidden = !matches;
            if (matches) visibleCount++;
        });

        sidebar.querySelectorAll('.sidebar-nav .nav-section').forEach(function(section) {
            var next = section.nextElementSibling;
            var hasVisibleLink = false;
            while (next && !next.classList.contains('nav-section')) {
                if (next.classList.contains('nav-link') && !next.hidden) {
                    hasVisibleLink = true;
                    break;
                }
                next = next.nextElementSibling;
            }
            section.hidden = !hasVisibleLink;
        });

        document.getElementById('sidebarNoResults').hidden = visibleCount > 0;
    }

    updateSidebarToggle();
    sidebarSearch.addEventListener('input', filterSidebarLinks);
    sidebar.querySelectorAll('.nav-link').forEach(function(link) {
        link.title = link.textContent.trim();
    });

    // Close sidebar on link click (mobile)
    document.querySelectorAll('.sidebar .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth < 992) closeSidebar();
        });
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            closeSidebar();
            sidebarOpenButton.focus();
        }
    });

    window.addEventListener('resize', function() {
        if (window.innerWidth >= 992 && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    });

    // Highlight active nav link
    var path = window.location.pathname;
    document.querySelectorAll('.sidebar .nav-link').forEach(function(link) {
        if (link.getAttribute('href') === path) link.classList.add('active');
    });
</script>
@stack('scripts')
</body>
</html>
