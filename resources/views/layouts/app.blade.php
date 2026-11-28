<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Garuda Hub')</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #263445;
            min-height: 100vh;
        }

        .navbar {
            background: #172b4d;
            color: white;
            padding: 16px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        .brand {
            color: white;
            font-size: 23px;
            font-weight: bold;
            text-decoration: none;
        }

        .brand span {
            color: #55c2a3;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .nav-link {
            color: #e6edf7;
            text-decoration: none;
            font-size: 14px;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #55c2a3;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 13px;
            color: #e6edf7;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #55c2a3;
            color: #172b4d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .nav-button {
            background: transparent;
            border: 1px solid #55c2a3;
            color: #55c2a3;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
        }

        .nav-button:hover {
            background: #55c2a3;
            color: #172b4d;
        }

        .container {
            width: 88%;
            max-width: 1200px;
            margin: 35px auto;
            min-height: 65vh;
        }

        h1, h2, h3 {
            color: #172b4d;
        }

        p {
            line-height: 1.6;
        }

        a {
            color: #168b78;
        }

        .project-card,
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .project-card h1,
        .project-card h2 {
            margin-bottom: 12px;
        }

        input,
        textarea,
        select {
            font-family: inherit;
            border: 1px solid #d5dce5;
            border-radius: 6px;
            padding: 10px;
            outline: none;
        }

        input:focus,
        textarea:focus,
        select:focus {
            border-color: #168b78;
        }

        button,
        .btn {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 10px 16px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-primary {
            background: #168b78;
            color: white;
        }

        .btn-primary:hover {
            background: #116d5e;
        }

        .btn-secondary {
            background: #e8edf4;
            color: #263445;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            background: #fff1f0;
            color: #a3332b;
            margin: 15px 0;
        }

        .alert-success {
            background: #e6f7ef;
            color: #16734b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #e8edf2;
            text-align: left;
        }

        th {
            background: #f0f4f8;
            color: #172b4d;
        }

        .footer {
            text-align: center;
            padding: 22px;
            color: #788696;
            font-size: 13px;
            margin-top: 40px;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .nav-menu {
                gap: 12px;
            }

            .container {
                width: 92%;
                margin: 22px auto;
            }

            .user-info {
                flex-wrap: wrap;
            }

            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

    <header class="navbar">
        <a href="{{ route('projects.index') }}" class="brand">
            Garuda<span>Hub</span>
        </a>

        <nav class="nav-menu">

            @if(request()->user())
                <div class="user-info">
                    <div class="user-avatar">
                        {{ strtoupper(substr(request()->user()->name, 0, 1)) }}
                    </div>

                    <span>
                        {{ request()->user()->name }}
                        ({{ ucfirst(request()->user()->role) }})
                    </span>
                </div>

                <a href="{{ route('dashboard') }}"
                   class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    Dashboard
                </a>

                <a href="{{ route('projects.index') }}"
                   class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}">
                    Daftar Proyek
                </a>

                @if(request()->user()->role === 'admin')
                    <a href="{{ route('admin.users.index') }}"
                       class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        Manajemen Pengguna
                    </a>
                @endif

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="nav-button">
                        Logout
                    </button>
                </form>

            @else
                <a href="{{ route('login') }}" class="nav-link">
                    Login
                </a>

                @if(app()->environment('local'))
                    <a href="{{ route('register') }}" class="nav-link">
                        Register
                    </a>
                @endif
            @endif

        </nav>
    </header>

    <main class="container">

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')

    </main>

    <footer class="footer">
        &copy; {{ date('Y') }} Garuda Hub. All rights reserved.
    </footer>

    @stack('scripts')

</body>
</html>