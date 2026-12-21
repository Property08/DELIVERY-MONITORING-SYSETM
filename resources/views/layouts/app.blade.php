<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Delivery Monitoring System')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        // Apply saved sidebar state before paint (iwas flicker)
        try {
            if (localStorage.getItem('sidebarCollapsed') === '1') {
                document.documentElement.classList.add('nav-collapsed');
            }
        } catch (e) {}
    </script>

    <style>
        :root {
            --sidebar-w: 272px;
            --topbar-h: 60px;
            --bg: #f4f6fb;
            --surface: #ffffff;
            --border: #e5e9f2;
            --text: #1e293b;
            --text-strong: #0f172a;
            --muted: #64748b;
            --primary: #0b3a63;          /* navy, tugma sa dashboard at settings */
            --primary-dark: #082d4d;
            --navy-1: #081a30;
            --navy-2: #0b3a63;
            --accent: #38bdf8;
            --radius: 14px;
            --shadow-sm: 0 1px 2px rgba(15, 23, 42, .04), 0 1px 3px rgba(15, 23, 42, .04);
            --shadow-md: 0 8px 24px rgba(15, 23, 42, .08);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', system-ui, sans-serif; }
        html { -webkit-text-size-adjust: 100%; }
        body { background: var(--bg); color: var(--text); min-height: 100vh; overflow-x: hidden; }

        /* ---------- Sidebar ---------- */
        .sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            height: 100dvh;
            position: fixed;
            inset: 0 auto 0 0;
            background: linear-gradient(175deg, var(--navy-1) 0%, #0a2746 60%, var(--navy-2) 100%);
            color: #a9bbd3;
            z-index: 200;
            display: flex;
            flex-direction: column;
            transition: transform .28s ease, width .22s ease;
        }

        .brand {
            display: flex; align-items: center; gap: 12px;
            margin: 16px 14px 6px;
            padding: 12px;
            background: rgba(255, 255, 255, .06);
            border: 1px solid rgba(255, 255, 255, .09);
            border-radius: var(--radius);
        }
        .brand-logo { width: 44px; height: 44px; object-fit: contain; flex-shrink: 0; }
        .brand-text { min-width: 0; flex: 1; }
        .brand-text span { display: block; color: #fff; font-weight: 700; font-size: 13px; line-height: 1.35; letter-spacing: .4px; }
        .brand-text small { display: block; font-size: 11px; color: #8ea3c0; margin-top: 3px; }

        .sidebar-close {
            display: none;
            width: 32px; height: 32px; flex-shrink: 0;
            border: none; border-radius: 8px; cursor: pointer;
            background: rgba(255, 255, 255, .08); color: #fff;
        }

        .menu { flex: 1; overflow-y: auto; overflow-x: hidden; padding: 4px 14px 12px; }
        .menu-label {
            color: #6f87a8; font-size: 10.5px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1.2px;
            margin: 20px 10px 8px; white-space: nowrap;
        }
        .menu a {
            position: relative;
            display: flex; align-items: center; gap: 12px;
            color: #b4c4da; text-decoration: none;
            padding: 7px 8px; border-radius: 12px; margin-bottom: 4px;
            font-size: 13.5px; font-weight: 500; line-height: 1.3;
            transition: background .2s, color .2s;
        }
        .menu a i {
            width: 34px; height: 34px; flex-shrink: 0;
            display: grid; place-items: center;
            border-radius: 9px; font-size: 14px;
            background: rgba(255, 255, 255, .06);
            transition: background .2s, color .2s;
        }
        .menu a:hover { background: rgba(255, 255, 255, .07); color: #fff; }
        .menu a:hover i { background: rgba(255, 255, 255, .12); }
        .menu a.active { background: #fff; color: var(--primary); font-weight: 600; box-shadow: 0 8px 20px rgba(0, 0, 0, .22); }
        .menu a.active i { background: var(--primary); color: #fff; }
        .menu a.active::after {
            content: ''; width: 6px; height: 6px; border-radius: 50%;
            background: var(--accent); margin-left: auto; margin-right: 4px; flex-shrink: 0;
        }
        .menu a:focus-visible, .collapse-btn:focus-visible, .sidebar-close:focus-visible {
            outline: 2px solid var(--accent); outline-offset: 2px;
        }

        .sidebar-footer { padding: 12px 14px 16px; border-top: 1px solid rgba(255, 255, 255, .08); }
        .collapse-btn {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            width: 100%; padding: 10px; cursor: pointer;
            background: rgba(255, 255, 255, .06); color: #b4c4da;
            border: 1px solid rgba(255, 255, 255, .09); border-radius: 10px;
            font-size: 12.5px; font-weight: 600;
        }
        .collapse-btn:hover { background: rgba(255, 255, 255, .12); color: #fff; }
        .collapse-btn i { transition: transform .2s; }
        .copyright { margin-top: 10px; text-align: center; font-size: 10.5px; color: #6f87a8; }

        .sidebar-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(10, 25, 47, .55); backdrop-filter: blur(2px);
            z-index: 150; opacity: 0; transition: opacity .25s;
        }

        /* ---------- Collapsed sidebar (desktop only) ---------- */
        @media (min-width: 1025px) {
            html.nav-collapsed { --sidebar-w: 80px; }
            .nav-collapsed .brand { justify-content: center; padding: 8px 0; margin: 16px 12px 6px; }
            .nav-collapsed .brand-text,
            .nav-collapsed .menu a span,
            .nav-collapsed .collapse-btn span,
            .nav-collapsed .copyright { display: none; }
            .nav-collapsed .menu { padding: 4px 12px 12px; }
            .nav-collapsed .menu-label {
                font-size: 0; height: 1px; margin: 14px 8px;
                background: rgba(255, 255, 255, .12);
            }
            .nav-collapsed .menu a { justify-content: center; padding: 7px 0; }
            .nav-collapsed .menu a.active::after { display: none; }
            .nav-collapsed .sidebar-footer { padding: 12px; }
            .nav-collapsed .collapse-btn i { transform: rotate(180deg); }
        }

        /* ---------- Topbar (mobile / tablet only) ---------- */
        .topbar {
            display: none;
            position: sticky; top: 0; z-index: 100;
            height: var(--topbar-h);
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            padding: 0 16px;
            align-items: center; gap: 12px;
        }
        .menu-toggle {
            width: 40px; height: 40px; border: 1px solid var(--border);
            background: var(--surface); border-radius: 10px;
            color: var(--text-strong); font-size: 16px; cursor: pointer;
        }
        .topbar-title { font-weight: 700; font-size: 15px; color: var(--text-strong); }
        .topbar-title small { display: block; font-size: 10.5px; font-weight: 500; color: var(--muted); }

        /* ---------- Main ---------- */
        .main {
            margin-left: var(--sidebar-w);
            padding: 32px 36px 48px;
            min-height: 100vh;
            max-width: calc(1500px + var(--sidebar-w));
            transition: margin-left .22s ease;
        }

        /* ---------- Buttons ---------- */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 18px; border: none; border-radius: 10px;
            cursor: pointer; text-decoration: none;
            font-size: 13px; font-weight: 600;
            transition: all .2s;
        }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 10px rgba(11, 58, 99, .25); }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
        .btn-secondary { background: var(--surface); color: #334155; border: 1px solid var(--border); }
        .btn-secondary:hover { background: #f1f5f9; }

        /* ---------- Tables ---------- */
        .table-wrap { overflow-x: auto; margin-top: 12px; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; min-width: 750px; }
        th, td { padding: 14px 16px; text-align: left; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        th {
            background: #f8fafc; color: #475569; font-weight: 600;
            text-transform: uppercase; font-size: 11px; letter-spacing: .5px;
        }
        tbody tr { transition: background .15s; }
        tbody tr:hover { background: #f8fafc; }

        /* ---------- Badges ---------- */
        .badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 11px; border-radius: 999px;
            font-size: 11px; font-weight: 600; white-space: nowrap;
        }
        .badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .badge-awaiting   { background: #fef3c7; color: #b45309; }
        .badge-inspection { background: #e0f2fe; color: #0369a1; }
        .badge-payment    { background: #fee2e2; color: #b91c1c; }
        .badge-success    { background: #dcfce7; color: #15803d; }
        .badge-default    { background: #f1f5f9; color: #475569; }

        /* ---------- Responsive ---------- */
        @media (max-width: 1024px) {
            .topbar { display: flex; }
            .sidebar { transform: translateX(-100%); visibility: hidden; transition: transform .28s ease, visibility .28s; }
            body.nav-open .sidebar { transform: translateX(0); visibility: visible; box-shadow: 12px 0 40px rgba(0, 0, 0, .3); }
            body.nav-open .sidebar-overlay { display: block; opacity: 1; }
            body.nav-open { overflow: hidden; }
            .sidebar-close { display: block; }
            .collapse-btn { display: none; }
            .copyright { margin-top: 0; }
            .main { margin-left: 0; padding: 24px 22px 40px; max-width: none; }
        }

        @media (max-width: 600px) {
            .main { padding: 18px 14px 32px; }
            .btn { padding: 12px 16px; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <img class="brand-logo" src="{{ asset('images/' . rawurlencode('(PAGASA)_logo.png')) }}" alt="PAGASA Logo">
        <div class="brand-text">
            <span>DELIVERY MONITORING</span>
            <small>Government Office System</small>
        </div>
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close navigation">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <nav class="menu">
        <div class="menu-label">Main Menu</div>
        <a href="{{ route('dashboard') }}" title="Dashboard" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-chart-pie"></i> <span>Dashboard</span>
        </a>
        <a href="{{ route('deliveries.index') }}" title="Delivery Records" class="{{ request()->routeIs('deliveries.index', 'deliveries.create', 'deliveries.edit', 'deliveries.show') ? 'active' : '' }}">
            <i class="fa-solid fa-truck-ramp-box"></i> <span>Delivery Records</span>
        </a>
        <a href="{{ route('suppliers.index') }}" title="Suppliers" class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <i class="fa-solid fa-building-user"></i> <span>Suppliers</span>
        </a>

        <div class="menu-label">Management</div>
        <a href="{{ route('document-storage.index') }}" title="Documents &amp; Forms Storage" class="{{ request()->routeIs('document-storage.*') ? 'active' : '' }}">
            <i class="fa-solid fa-folder-open"></i> <span>Documents &amp; Forms</span>
        </a>
        <a href="{{ route('deliveries.recycleBin') }}" title="Recycle Bin" class="{{ request()->routeIs('deliveries.recycleBin') ? 'active' : '' }}">
            <i class="fa-solid fa-trash-can"></i> <span>Recycle Bin</span>
        </a>
        <a href="{{ route('settings.index') }}" title="Settings" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-gear"></i> <span>Settings</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <button type="button" class="collapse-btn" id="collapseBtn" aria-label="Collapse or expand sidebar">
            <i class="fa-solid fa-angles-left"></i> <span>Collapse</span>
        </button>
        <div class="copyright">&copy; {{ date('Y') }} Delivery Monitoring (Property Unit (PPGSS))</div>
    </div>
</aside>

<header class="topbar">
    <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation" aria-expanded="false">
        <i class="fa-solid fa-bars"></i>
    </button>
    <div class="topbar-title">
        @yield('title', 'Delivery Monitoring System')
        <small>Government Office System</small>
    </div>
</header>

<main class="main">
    @yield('content')
</main>

<script>
    (function () {
        var body = document.body;
        var root = document.documentElement;
        var toggle = document.getElementById('menuToggle');
        var overlay = document.getElementById('sidebarOverlay');

        function setNav(open) {
            body.classList.toggle('nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        toggle.addEventListener('click', function () { setNav(!body.classList.contains('nav-open')); });
        overlay.addEventListener('click', function () { setNav(false); });
        document.getElementById('sidebarClose').addEventListener('click', function () { setNav(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });
        document.querySelectorAll('.menu a').forEach(function (a) {
            a.addEventListener('click', function () { setNav(false); });
        });
        window.addEventListener('resize', function () { if (window.innerWidth > 1024) setNav(false); });

        document.getElementById('collapseBtn').addEventListener('click', function () {
            var collapsed = root.classList.toggle('nav-collapsed');
            try { localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0'); } catch (e) {}
        });
    })();
</script>
@stack('scripts')
</body>
</html>