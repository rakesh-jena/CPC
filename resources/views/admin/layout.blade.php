<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CPC Leadership Admin')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('admin/css/crud.css') }}">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                <span class="brand-mark">C</span>
                <span class="brand-copy"><strong>CPC Leadership</strong><small>DIRECTORY ADMIN</small></span>
            </a>
            <div class="sidebar-caption">WORKSPACE</div>
            <nav class="sidebar-nav">
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-grid-1x2"></i><span>Overview</span></a>
                <a class="{{ request()->routeIs('admin.leaders.*') ? 'active' : '' }}" href="{{ route('admin.leaders.index') }}"><i class="bi bi-people"></i><span>Leaders</span></a>
                <a class="{{ request()->routeIs('admin.imports.index','admin.imports.create','admin.imports.show') ? 'active' : '' }}" href="{{ route('admin.imports.index') }}"><i class="bi bi-cloud-arrow-up"></i><span>Data imports</span></a>
                <a class="{{ request()->routeIs('admin.imports.history*') ? 'active' : '' }}" href="{{ route('admin.imports.history') }}"><i class="bi bi-clock-history"></i><span>Import history</span></a>
                <a class="{{ request()->routeIs('admin.data-quality') ? 'active' : '' }}" href="{{ route('admin.data-quality') }}"><i class="bi bi-clipboard2-check"></i><span>Data quality</span></a>
            </nav>
            @if(auth()->check() && auth()->user()->role === 'super_admin')
                <div class="sidebar-caption sidebar-caption-spaced">ADMINISTRATION</div>
                <nav class="sidebar-nav">
                    <a class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-person-gear"></i><span>User management</span></a>
                    <a class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" href="{{ route('admin.audit.index') }}"><i class="bi bi-journal-text"></i><span>Audit log</span></a>
                </nav>
            @endif
            <div class="sidebar-bottom">
                <div class="sidebar-user"><span class="user-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A',0,1)) }}</span><span><strong>{{ auth()->user()->name ?? 'Administrator' }}</strong><small>{{ ucwords(str_replace('_',' ',auth()->user()->role ?? 'admin')) }}</small></span></div>
                <a class="sidebar-profile" href="{{ route('admin.profile') }}"><i class="bi bi-person-circle"></i> Account settings</a>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="sidebar-logout" type="submit"><i class="bi bi-box-arrow-right"></i> Sign out</button></form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div><span class="topbar-eyebrow">CPC LEADERSHIP DIRECTORY</span><strong>@yield('topbar-title', 'Administration')</strong></div>
                <div class="topbar-right"><span class="system-status"><i></i> Admin workspace</span><span class="topbar-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A',0,1)) }}</span></div>
            </header>
            <main class="container admin-content">
                @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
                @if($errors->any())
                    <div class="alert error"><strong>Please fix the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                @yield('content')
                <footer class="admin-footer"><span>CPC Leadership Directory</span><span>Administrative workspace</span></footer>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('admin/js/crud.js') }}"></script>
    @yield('scripts')
</body>
</html>
