@extends('layouts.app')

@section('title', 'Customer Entry')
@section('page-title', 'Customer Entry')

@section('content')
<div class="container py-4">
    <div class="mx-auto" style="max-width: 980px;">
        <div class="mb-3 text-center">
            @include('partials.brand-logo')
            <h4 class="mt-3 mb-1">Customer Entry Form</h4>
            <p class="text-muted mb-0">Fill your details and our team will review your application.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="{{ route('public.customer-entry.store') }}" id="public-entry-form">
                    @csrf
                    @php $residenceDefault = old('residence_country', 'india'); @endphp

                    <div class="border rounded-3 p-3 mb-3 bg-light-subtle">
                        <h6 class="mb-3 text-primary">Personal Details</h6>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Name *</label>
                                <input name="name" class="form-control" value="{{ old('name') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Phone *</label>
                                <input name="phone" class="form-control phone-input-highlight" value="{{ old('phone') }}" required>
                                <small class="form-text text-muted">For WhatsApp updates, include your country code (for example, +91).</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Passport Number / Aadhaar Number</label>
                                <input name="passport" class="form-control" value="{{ old('passport') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Email *</label>
                                <input name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">DOB</label>
                                <input type="date" name="dob" class="form-control" value="{{ old('dob') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label d-block">Gender</label>
                                <div class="d-flex gap-3 pt-1">
                                    @foreach(config('crm.genders') as $g)
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="gender" id="gender_{{ $g }}" value="{{ $g }}" {{ old('gender') == $g ? 'checked' : '' }}>
                                            <label class="form-check-label" for="gender_{{ $g }}">{{ ucfirst($g) }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Marital Status</label>
                                <select name="marital_status" class="form-select">
                                    <option value="">Select</option>
                                    @foreach(config('crm.marital_statuses') as $ms)
                                        <option value="{{ $ms }}" {{ old('marital_status') == $ms ? 'selected' : '' }}>{{ ucfirst($ms) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Father / Spouse Name</label>
                                <input name="father_spouse_name" class="form-control" value="{{ old('father_spouse_name') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Current Country of Residence</label>
                                <select name="residence_country" class="form-select">
                                    @foreach(config('crm.countries') as $code => $label)
                                        <option value="{{ $code }}" {{ $residenceDefault === $code ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Course Type *</label>
                                <select name="visa_type" class="form-select" required>
                                    <option value="">Select</option>
                                    @foreach(config('crm.course_types') as $courseType)
                                        <option value="{{ $courseType }}" {{ old('visa_type') == $courseType ? 'selected' : '' }}>{{ $courseType }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Duration *</label>
                                <select name="country" class="form-select" required>
                                    <option value="">Select</option>
                                    @foreach(config('crm.durations') as $duration)
                                        <option value="{{ $duration }}" {{ old('country') == $duration ? 'selected' : '' }}>{{ $duration }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded-3 p-3 mb-3">
                        <h6 class="mb-3 text-primary">Qualification</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Qualification</label>
                                <select name="qualification" class="form-select">
                                    <option value="">Select</option>
                                    @foreach($qualifications as $q)
                                        <option value="{{ $q }}" {{ old('qualification') == $q ? 'selected' : '' }}>{{ $q }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Last Qualification Pass-out Year</label>
                                <input type="number" name="qualification_year" class="form-control" min="1950" max="{{ date('Y') + 1 }}" value="{{ old('qualification_year') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Score</label>
                                <input name="score" class="form-control" value="{{ old('score') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">GAP (auto-calculated)</label>
                                <input name="gap_years" class="form-control" value="{{ old('gap_years') }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="whatsapp_opt_in" id="whatsapp_opt_in" value="1" {{ old('whatsapp_opt_in') ? 'checked' : '' }}>
                        <label class="form-check-label" for="whatsapp_opt_in">I agree to receive a WhatsApp registration confirmation and related registration updates at this number.</label>
                        @error('whatsapp_opt_in')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Submit Details</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
