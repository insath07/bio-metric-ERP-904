<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Biometric Employee ERP')</title>
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        <script src="{{ asset('js/app.js') }}" defer></script>
    @endif
</head>
<body>
<div class="app-shell">
    @auth
        <aside class="sidebar">
            <div class="brand-block">
                <div class="brand-icon">BE</div>
                <div>
                    <h2>Bio ERP</h2>
                    <p>Attendance Suite</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                @if(in_array(auth()->user()->role, ['admin','hr'], true))
                    <a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}">Employees</a>
                @endif
                <a href="{{ route('attendance.mark') }}" class="{{ request()->routeIs('attendance.mark') ? 'active' : '' }}">Biometric Mark</a>
                @if(in_array(auth()->user()->role, ['admin','hr'], true))
                    <a href="{{ route('attendance.qr') }}" class="{{ request()->routeIs('attendance.qr*') ? 'active' : '' }}">QR Attendance</a>
                @endif
                <a href="{{ route('attendance.index') }}" class="{{ request()->routeIs('attendance.index') ? 'active' : '' }}">Attendance</a>
                <a href="{{ route('leaves.index') }}" class="{{ request()->routeIs('leaves.*') ? 'active' : '' }}">Leaves</a>
                <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">Reports</a>
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">Users & Roles</a>
                @endif
            </nav>
            <div class="sidebar-footer">
                <span class="role-badge">{{ strtoupper(auth()->user()->role) }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-btn">Logout</button>
                </form>
            </div>
        </aside>
    @endauth

    <main class="main-panel {{ auth()->check() ? '' : 'full' }}">
        @auth
            <header class="topbar">
                <div>
                    <h1>@yield('page_title', 'Dashboard')</h1>
                    <p>Welcome, {{ auth()->user()->name }} · {{ now()->format('d M Y, h:i A') }}</p>
                </div>
                <div class="topbar-card">Sri Lanka Timezone</div>
            </header>
        @endauth

        @if(session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert danger">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert danger">
                <strong>Please fix these errors:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
