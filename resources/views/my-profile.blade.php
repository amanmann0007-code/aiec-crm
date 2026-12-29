@extends('layouts.app')

@section('page-title', 'My Profile')

@section('content')
@php
    $employmentTypeLabels = [
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'internship' => 'Internship',
    ];
    $documents = $profileUser->documents->sortByDesc('created_at');
    $letters = $profileUser->letters->sortByDesc('created_at');
@endphp

<div class="row g-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-1">{{ $profileUser->name }}</h5>
                    <div class="text-muted small">
                        {{ $profileUser->email }} ·
                        <span class="badge bg-secondary">{{ ucfirst($profileUser->role) }}</span> ·
                        <span class="badge {{ $profileUser->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($profileUser->status) }}</span>
                    </div>
                </div>
                <span class="badge bg-light text-secondary border">Read-only</span>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header">Employment Details</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="text-muted small">Monthly Salary</span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="salary-toggle">Show</button>
                            </div>
                            <div class="fw-semibold mt-1">
                                <span id="salary-hidden" class="text-muted">&bull;&bull;&bull;&bull;&bull;&bull;</span>
                                <span id="salary-value" class="d-none">{{ $profileUser->salary !== null ? 'INR ' . number_format((float) $profileUser->salary, 2) : '--' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <span class="text-muted small d-block">Working Hours</span>
                            <div class="fw-semibold mt-1">{{ $profileUser->working_hours ?: '--' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <span class="text-muted small d-block">Employment Type</span>
                            <div class="fw-semibold mt-1">{{ $employmentTypeLabels[$profileUser->employment_type] ?? '--' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <span class="text-muted small d-block">Date of Joining</span>
                            <div class="fw-semibold mt-1">{{ optional($profileUser->date_of_joining)->format('d M Y') ?: '--' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <span class="text-muted small d-block">Date of Leaving</span>
                            <div class="fw-semibold mt-1">{{ optional($profileUser->date_of_leaving)->format('d M Y') ?: 'Currently working' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Generated Letters &amp; Certificates ({{ $letters->count() }})</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Type</th><th>Reference No.</th><th>Issued</th><th class="text-end">PDF</th></tr>
                    </thead>
                    <tbody>
                        @forelse($letters as $letter)
                            <tr>
                                <td>{{ $letter->typeLabel() }}</td>
                                <td><strong>{{ $letter->reference_number }}</strong></td>
                                <td class="small">{{ optional($letter->issued_at)->format('d M Y') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('my-profile.letters.show', $letter) }}" target="_blank" rel="noopener"
                                       class="btn btn-sm btn-outline-secondary">Open PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No letters or certificates generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Uploaded Documents ({{ $documents->count() }})</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Document</th><th>Uploaded By</th><th>Date</th><th class="text-end">File</th></tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $document)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $document->document_name }}</div>
                                    <div class="small text-muted">{{ $document->original_name }}
                                        @if($document->size) · {{ number_format($document->size / 1024) }} KB @endif
                                    </div>
                                </td>
                                <td class="small">{{ optional($document->uploader)->name ?? '--' }}</td>
                                <td class="small">{{ optional($document->created_at)->format('d M Y') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('my-profile.documents.show', $document) }}" target="_blank" rel="noopener"
                                       class="btn btn-sm btn-outline-primary">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No documents uploaded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('salary-toggle');
    const hidden = document.getElementById('salary-hidden');
    const value = document.getElementById('salary-value');
    if (!toggle || !hidden || !value) return;

    toggle.addEventListener('click', function () {
        const showing = value.classList.contains('d-none') === false;
        value.classList.toggle('d-none', showing);
        hidden.classList.toggle('d-none', !showing);
        toggle.textContent = showing ? 'Show' : 'Hide';
    });
});
</script>
@endpush
