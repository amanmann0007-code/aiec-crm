@extends('layouts.app')

@section('page-title', 'Add Lead')

@section('content')
<div class="card shadow-sm col-lg-8">
    <div class="card-body">
        <p class="text-muted">Add a new lead with basic details. You will only see leads you create.</p>
        <form method="POST" action="{{ route('customers.store-telecaller') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Name *</label>
                    <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone *</label>
                    <input name="phone" class="form-control phone-input-highlight @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required>
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email *</label>
                    <input name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Duration *</label>
                    <select name="country" class="form-select @error('country') is-invalid @enderror" required>
                        <option value="">— Select —</option>
                        @foreach(config('crm.durations') as $duration)
                            <option value="{{ $duration }}" {{ old('country') == $duration ? 'selected' : '' }}>{{ $duration }}</option>
                        @endforeach
                    </select>
                    @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Course Type *</label>
                    <select name="visa_type" class="form-select @error('visa_type') is-invalid @enderror" required>
                        <option value="">— Select —</option>
                        @foreach(config('crm.course_types') as $courseType)
                            <option value="{{ $courseType }}" {{ old('visa_type') == $courseType ? 'selected' : '' }}>{{ $courseType }}</option>
                        @endforeach
                    </select>
                    @error('visa_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status *</label>
                    <select name="status" id="lead-status" class="form-select @error('status') is-invalid @enderror" required>
                        @foreach(config('crm.telecaller_statuses') as $status)
                            <option value="{{ $status }}" {{ old('status', 'will visit') == $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6" id="visit-date-wrap">
                    <label class="form-label">Visit Date *</label>
                    <input type="date"
                           name="visit_date"
                           id="visit-date"
                           class="form-control @error('visit_date') is-invalid @enderror"
                           min="{{ now()->toDateString() }}"
                           value="{{ old('visit_date') }}">
                    @error('visit_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Add Lead</button>
                <a href="{{ route('customers.index') }}" class="btn btn-link">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const status = document.getElementById('lead-status');
    const wrap = document.getElementById('visit-date-wrap');
    const visitDate = document.getElementById('visit-date');

    function toggleVisitDate() {
        const needsDate = status && status.value === 'will visit';
        wrap?.classList.toggle('d-none', !needsDate);
        if (visitDate) {
            visitDate.required = needsDate;
            if (!needsDate) {
                visitDate.value = '';
            }
        }
    }

    status?.addEventListener('change', toggleVisitDate);
    toggleVisitDate();
});
</script>
@endpush
