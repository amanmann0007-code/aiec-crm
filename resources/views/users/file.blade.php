@extends('layouts.app')

@section('page-title', 'User File: ' . $managedUser->name)

@section('page-actions')
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">Back to Users</a>
@endsection

@section('content')
@php
    $canGenerate = auth()->user()->role === 'admin'
        || (auth()->user()->role === 'director' && $managedUser->role !== 'admin');
    $offerReady = $managedUser->salary !== null
        && filled($managedUser->working_hours)
        && filled($managedUser->employment_type)
        && $managedUser->date_of_joining !== null;
    $employmentTypeLabels = [
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'internship' => 'Internship',
    ];
@endphp

@if($errors->has('letter'))
    <div class="alert alert-danger">{{ $errors->first('letter') }}</div>
@endif

<div class="row g-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-1">{{ $managedUser->name }}</h5>
                    <div class="text-muted small">
                        {{ $managedUser->email }} ·
                        <span class="badge bg-secondary">{{ ucfirst($managedUser->role) }}</span> ·
                        <span class="badge {{ $managedUser->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($managedUser->status) }}</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-3 small">
                    <div><span class="text-muted d-block">Employment Type</span><strong>{{ $employmentTypeLabels[$managedUser->employment_type] ?? '--' }}</strong></div>
                    <div><span class="text-muted d-block">Monthly Salary</span><strong>{{ $managedUser->salary !== null ? 'INR ' . number_format((float) $managedUser->salary, 2) : '--' }}</strong></div>
                    <div><span class="text-muted d-block">Working Hours</span><strong>{{ $managedUser->working_hours ?: '--' }}</strong></div>
                    <div><span class="text-muted d-block">Date of Joining</span><strong>{{ optional($managedUser->date_of_joining)->format('d M Y') ?: '--' }}</strong></div>
                    <div><span class="text-muted d-block">Date of Leaving</span><strong>{{ optional($managedUser->date_of_leaving)->format('d M Y') ?: 'Currently working' }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Employment Details</div>
            <div class="card-body">
                <form method="POST" action="{{ route('users.employment.update', $managedUser) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Monthly Salary (INR)</label>
                        <input name="salary" type="number" step="0.01" min="0" class="form-control @error('salary') is-invalid @enderror"
                               value="{{ old('salary', $managedUser->salary) }}" placeholder="e.g. 25000">
                        @error('salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Working Hours</label>
                        <input name="working_hours" class="form-control @error('working_hours') is-invalid @enderror"
                               value="{{ old('working_hours', $managedUser->working_hours) }}" maxlength="60" placeholder="e.g. 9:00 AM - 6:00 PM">
                        @error('working_hours')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Employment Type</label>
                        <select name="employment_type" class="form-select @error('employment_type') is-invalid @enderror">
                            <option value="">-- Select --</option>
                            @foreach($employmentTypes as $type)
                                <option value="{{ $type }}" {{ old('employment_type', $managedUser->employment_type) === $type ? 'selected' : '' }}>
                                    {{ $employmentTypeLabels[$type] }}
                                </option>
                            @endforeach
                        </select>
                        @error('employment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Date of Joining</label>
                            <input name="date_of_joining" type="date" class="form-control @error('date_of_joining') is-invalid @enderror"
                                   value="{{ old('date_of_joining', optional($managedUser->date_of_joining)->format('Y-m-d')) }}">
                            @error('date_of_joining')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date of Leaving <span class="text-muted small">(optional)</span></label>
                            <input name="date_of_leaving" type="date" class="form-control @error('date_of_leaving') is-invalid @enderror"
                                   value="{{ old('date_of_leaving', optional($managedUser->date_of_leaving)->format('Y-m-d')) }}">
                            @error('date_of_leaving')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Leave blank if currently working.</div>
                        </div>
                    </div>
                    <button class="btn btn-primary mt-3">Save Employment Details</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Generate Letters &amp; Certificates</div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Every generated PDF uses the Maan letterhead and carries a unique reference number and the current date.
                </p>

                <div class="border rounded p-3 mb-3">
                    <div class="fw-semibold mb-1">Offer Letter</div>
                    <div class="small text-muted mb-3">
                        Requires salary, working hours, employment type and date of joining.
                        @unless($offerReady)
                            <span class="text-warning d-block mt-1">Complete these fields first to generate the offer letter.</span>
                        @endunless
                    </div>
                    @if($canGenerate)
                        <form method="POST" action="{{ route('users.offer-letter.generate', $managedUser) }}">
                            @csrf
                            <button class="btn btn-success btn-sm" {{ $offerReady ? '' : 'disabled' }}>Generate Offer Letter (PDF)</button>
                        </form>
                    @endif
                </div>

                <div class="border rounded p-3">
                    <div class="fw-semibold mb-1">Experience Certificate</div>
                    <div class="small text-muted mb-3">
                        @if($managedUser->date_of_leaving)
                            Period: {{ $managedUser->date_of_joining->format('d M Y') }} to {{ $managedUser->date_of_leaving->format('d M Y') }}.
                        @elseif($managedUser->date_of_joining)
                            Period: {{ $managedUser->date_of_joining->format('d M Y') }} to today (currently working here).
                        @else
                            Set the date of joining first to generate the experience certificate.
                        @endif
                    </div>
                    @if($canGenerate)
                        <form method="POST" action="{{ route('users.experience-certificate.generate', $managedUser) }}">
                            @csrf
                            <button class="btn btn-outline-success btn-sm" {{ $managedUser->date_of_joining ? '' : 'disabled' }}>
                                Generate Experience Certificate (PDF)
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Upload Documents</div>
            <div class="card-body">
                <form method="POST" action="{{ route('users.documents.store', $managedUser) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Document Name <span class="text-muted small">(optional)</span></label>
                        <input name="document_name" class="form-control @error('document_name') is-invalid @enderror"
                               value="{{ old('document_name') }}" placeholder="e.g. Aadhaar Card, Resume, Appointment Letter">
                        @error('document_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <label class="user-file-drop-zone d-flex flex-column align-items-center gap-1 p-4 mb-2" for="user-documents-input">
                        <i class="bi bi-cloud-arrow-up fs-2 text-primary"></i>
                        <strong>Drag and drop files here or click to browse</strong>
                        <span class="text-muted small">JPG, JPEG, PNG or PDF · up to 20 MB each · multiple files allowed</span>
                        <span class="user-file-drop-name small text-primary">No files selected</span>
                        <input type="file" id="user-documents-input" name="documents[]" multiple
                               accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="d-none">
                    </label>
                    @error('documents')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    @error('documents.*')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-primary btn-sm">Upload Documents</button>
                </form>

                <hr>
                <div class="fw-semibold mb-2">Uploaded Documents ({{ $managedUser->documents->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Document</th><th>Uploaded By</th><th>Date</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                            @forelse($managedUser->documents->sortByDesc('created_at') as $document)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $document->document_name }}</div>
                                        <div class="small text-muted">{{ $document->original_name }}
                                            @if($document->size) · {{ number_format($document->size / 1024) }} KB @endif
                                        </div>
                                    </td>
                                    <td class="small">{{ optional($document->uploader)->name ?? '--' }}</td>
                                    <td class="small">{{ optional($document->created_at)->format('d M Y') }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('user-documents.show', $document) }}" target="_blank" rel="noopener"
                                           class="btn btn-sm btn-outline-primary">View</a>
                                        <form method="POST" action="{{ route('user-documents.destroy', $document) }}" class="d-inline"
                                              onsubmit="return confirm('Delete this document?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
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

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Generated Letters &amp; Certificates ({{ $managedUser->letters->count() }})</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Type</th><th>Reference No.</th><th>Issued</th><th>Period</th><th class="text-end">PDF</th></tr>
                    </thead>
                    <tbody>
                        @forelse($managedUser->letters->sortByDesc('created_at') as $letter)
                            <tr>
                                <td>{{ $letter->typeLabel() }}</td>
                                <td><strong>{{ $letter->reference_number }}</strong></td>
                                <td class="small">{{ optional($letter->issued_at)->format('d M Y') }}</td>
                                <td class="small">
                                    {{ optional($letter->period_start)->format('d M Y') }} – {{ optional($letter->period_end)->format('d M Y') }}
                                    @if($letter->currently_working)<span class="badge bg-info text-dark">Currently working</span>@endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('user-letters.show', $letter) }}" target="_blank" rel="noopener"
                                       class="btn btn-sm btn-outline-secondary">Open PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No letters or certificates generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .user-file-drop-zone {
        border: 2px dashed #a9b8ca;
        border-radius: .5rem;
        cursor: pointer;
        text-align: center;
    }
    .user-file-drop-zone:hover, .user-file-drop-zone.is-dragging {
        background: #eef5ff;
        border-color: #1a4d8f;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const zone = document.querySelector('.user-file-drop-zone');
    if (!zone) return;
    const input = zone.querySelector('input[type="file"]');
    const name = zone.querySelector('.user-file-drop-name');

    function updateLabel() {
        if (!input.files || !input.files.length) {
            name.textContent = 'No files selected';
            return;
        }
        const files = Array.from(input.files).map(file => file.name);
        name.textContent = files.length === 1 ? files[0] : files.length + ' files selected';
    }

    input.addEventListener('change', updateLabel);
    ['dragenter', 'dragover'].forEach(type => zone.addEventListener(type, event => {
        event.preventDefault();
        zone.classList.add('is-dragging');
    }));
    ['dragleave', 'drop'].forEach(type => zone.addEventListener(type, event => {
        event.preventDefault();
        zone.classList.remove('is-dragging');
    }));
    zone.addEventListener('drop', event => {
        if (event.dataTransfer.files && event.dataTransfer.files.length) {
            input.files = event.dataTransfer.files;
            updateLabel();
        }
    });
});
</script>
@endpush
