@extends('layouts.student')

@section('title', 'Change Password - ' . config('company.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Change your password</div>
            <div class="card-body p-4">
                @if(!$student->hasChangedStudentPassword())
                    <div class="alert alert-warning">
                        You are using the default password. Please set a new password before continuing.
                    </div>
                @endif

                <form method="POST" action="{{ route('student.password.update') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current password</label>
                        <input type="password" name="current_password" id="current_password" class="form-control @error('current_password') is-invalid @enderror" required autofocus>
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">New password</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required minlength="8">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">At least 8 characters.</div>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm new password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn-primary">Save password</button>
                    @if($student->hasChangedStudentPassword())
                        <a href="{{ route('student.dashboard') }}" class="btn btn-link">Back to dashboard</a>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
