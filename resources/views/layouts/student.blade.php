<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student Portal - ' . config('company.name'))</title>
    <link rel="icon" href="{{ asset(config('company.icon_path', 'images/Logo.png')) }}">
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
</head>
<body class="bg-light">
    <header class="app-topbar bg-white border-bottom">
        <div class="container d-flex align-items-center gap-3 py-2">
            <img src="{{ asset(config('company.logo_path')) }}" alt="{{ config('company.name') }}" style="height: 40px;">
            <div class="me-auto">
                <div class="fw-semibold">{{ config('company.name') }}</div>
                <div class="text-muted small">Student Portal</div>
            </div>
            <span class="text-muted small d-none d-sm-inline">{{ Auth::guard('student')->user()->name }}</span>
            <form method="POST" action="{{ route('student.logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">Logout</button>
            </form>
        </div>
    </header>

    <main class="container py-4">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
