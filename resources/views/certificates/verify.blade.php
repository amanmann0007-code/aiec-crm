@extends('layouts.app')

@section('title', 'Certificate Verification')
@section('page-title', 'Certificate Verification')

@section('content')
<div class="container py-4" style="max-width: 760px;">
    <div class="card shadow-sm">
        <div class="card-body p-4 p-md-5 text-center">
            @include('partials.brand-logo')
            @if(!$certificate)
                <div class="display-6 mt-4 text-danger">Certificate not found</div>
                <p class="text-muted mt-2">No certificate matches this certificate number.</p>
            @elseif(!$signatureValid)
                <div class="display-6 mt-4 text-danger">Signature invalid</div>
                <p class="text-muted mt-2">The certificate record could not be verified.</p>
                <p class="fw-semibold">{{ $certificate->certificate_number }}</p>
            @else
                <div class="display-6 mt-4 text-success">Certificate verified</div>
                <p class="text-muted">This certificate is valid and its digital signature matches the issued record.</p>
                <div class="text-start border rounded p-3 my-4">
                    <p><strong>Certificate number:</strong> {{ $certificate->certificate_number }}</p>
                    <p><strong>Candidate:</strong> {{ $certificate->candidate_name }}</p>
                    <p><strong>{{ $certificate->candidate_gender === 'male' ? 'S/O' : 'D/O' }}:</strong> {{ $certificate->father_name }}</p>
                    <p><strong>Course:</strong> {{ $certificate->course_name }}</p>
                    <p><strong>Course period:</strong> {{ $certificate->course_start_date->format('d M Y') }} – {{ $certificate->course_end_date->format('d M Y') }}</p>
                    <p><strong>Grade:</strong> {{ $certificate->grade }}</p>
                    <p class="mb-0"><strong>Issued:</strong> {{ $certificate->issued_at->format('d M Y') }} by {{ $certificate->issued_by_name }}</p>
                </div>
                <a class="btn btn-primary" href="{{ route('certificates.show', $certificate->certificate_number) }}">View certificate</a>
            @endif
        </div>
    </div>
</div>
@endsection
