<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Student Login - {{ config('company.name') }}</title>
    <link rel="icon" href="{{ asset(config('company.icon_path', 'images/Logo.png')) }}">
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset(config('company.logo_path')) }}" alt="{{ config('company.name') }}" class="mb-3" style="height: 64px;">
                    <div class="fw-semibold">{{ config('company.name') }}</div>
                    <p class="text-muted mb-0">Student Portal</p>
                </div>
                <div class="card shadow">
                    <div class="card-body p-4">
                        <h5 class="mb-3">Student sign in</h5>
                        @if($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif
                        <form method="POST" action="{{ route('student.login.submit') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">PID</label>
                                <input type="text" name="pid" class="form-control" value="{{ old('pid') }}" required autofocus>
                                <div class="form-text">Use the PID printed on your application.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required>
                                <div class="form-text">Default password is your date of birth in DDMMYYYY format.</div>
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" name="remember" class="form-check-input" id="student-remember">
                                <label class="form-check-label" for="student-remember">Remember me</label>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                        <div class="mt-3 text-center">
                            <a href="{{ route('login') }}">Staff login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
