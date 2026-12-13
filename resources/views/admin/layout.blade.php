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
<body>
    <header class="topbar">
        <a href="{{ route('admin.dashboard') }}" class="brand">CPC Leadership <span>Admin</span></a>

        <nav>
            <a href="{{ route('admin.dashboard') }}"><i class="bi bi-grid-1x2"></i> Dashboard</a>
            <a href="{{ route('admin.leaders.index') }}"><i class="bi bi-people"></i> Leaders</a>
            <a href="{{ route('admin.imports.index') }}"><i class="bi bi-cloud-arrow-up"></i> Imports</a>
            <a href="{{ route('admin.imports.history') }}"><i class="bi bi-clock-history"></i> Import History</a>
            <a href="{{ route('admin.data-quality') }}"><i class="bi bi-clipboard-data"></i> Data Quality</a>

            @if(auth()->check() && auth()->user()->role === 'super_admin')
                <a href="{{ route('admin.users.index') }}"><i class="bi bi-person-gear"></i> Users</a>
                <a href="{{ route('admin.audit.index') }}"><i class="bi bi-journal-text"></i> Audit</a>
            @endif

            <a href="{{ route('admin.profile') }}">Profile</a>

            <form method="POST" action="{{ route('admin.logout') }}" style="display:inline">
                @csrf
                <button class="nav-button" type="submit">Logout</button>
            </form>
        </nav>
    </header>

    <main class="container">
        @if(session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert error">
                <strong>Please fix the following:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('admin/js/crud.js') }}"></script>
    @yield('scripts')
</body>
</html>
