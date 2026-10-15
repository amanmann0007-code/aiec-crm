@extends('layouts.app')

@section('title', 'Expenses')
@section('page-title', 'Expenses')

@push('styles')
<style>
    .expense-upload-zone { border: 2px dashed #b8c2cf; border-radius: .5rem; padding: 1rem; text-align: center; cursor: pointer; transition: background-color .15s, border-color .15s; }
    .expense-upload-zone:hover, .expense-upload-zone.is-dragging { border-color: #1a4d8f; background: #f0f6ff; }
</style>
@endpush

@section('content')
<div class="row g-4">
    <div class="col-xl-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Record an expense</div>
            <div class="card-body">
                <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="expense_date" class="form-label">Date *</label>
                        <input type="date" id="expense_date" name="expense_date" class="form-control @error('expense_date') is-invalid @enderror" value="{{ old('expense_date', now()->toDateString()) }}" required>
                        @error('expense_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="amount" class="form-label">Amount *</label>
                        <input type="number" id="amount" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" min="0.01" step="0.01" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="category" class="form-label">Category *</label>
                        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                            <option value="">Select a category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ old('category') === $category ? 'selected' : '' }}>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea id="remarks" name="remarks" class="form-control @error('remarks') is-invalid @enderror" rows="3" maxlength="5000">{{ old('remarks') }}</textarea>
                        @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="attachment">Attachment <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="file" id="attachment" name="attachment" class="visually-hidden @error('attachment') is-invalid @enderror" accept=".pdf,.png,.heic,.webp,.jpg,.jpeg,application/pdf,image/png,image/heic,image/webp,image/jpeg">
                        <div id="expense-upload-zone" class="expense-upload-zone" role="button" tabindex="0" aria-controls="attachment">
                            <div class="fw-semibold">Drop a file here or click to browse</div>
                            <div class="small text-muted mt-1">PDF, PNG, HEIC, WEBP, JPG, JPEG · up to 20 MB</div>
                            <div id="expense-file-name" class="small text-primary mt-2">No file selected</div>
                        </div>
                        @error('attachment')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save expense</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card shadow-sm mb-4">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <div class="text-muted small">Expenses in this view</div>
                    <div class="fs-3 fw-bold">{{ number_format($total, 2) }}</div>
                </div>
                <form method="GET" class="d-flex flex-wrap align-items-end gap-2">
                    <div>
                        <label for="from" class="form-label small text-muted mb-1">From</label>
                        <input type="date" name="from" id="from" class="form-control form-control-sm" value="{{ $from }}">
                    </div>
                    <div>
                        <label for="to" class="form-label small text-muted mb-1">To</label>
                        <input type="date" name="to" id="to" class="form-control form-control-sm" value="{{ $to }}">
                    </div>
                    <button class="btn btn-sm btn-outline-primary">Filter</button>
                    @if($from || $to)
                        <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                    @endif
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Expense entries</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Date</th><th>Category</th><th>Remarks / file</th><th>Entered by</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($expenses as $expense)
                            <tr>
                                <td>{{ $expense->expense_date->format('d M Y') }}</td>
                                <td>{{ $expense->category }}</td>
                                <td>
                                    @if($expense->remarks)<div class="text-break">{{ $expense->remarks }}</div>@endif
                                    @if($expense->attachment_path)<a href="{{ route('expenses.attachment', $expense) }}" target="_blank" rel="noopener">{{ $expense->attachment_name ?: 'View attachment' }}</a>@endif
                                    @if(!$expense->remarks && !$expense->attachment_path)<span class="text-muted">—</span>@endif
                                </td>
                                <td>{{ optional($expense->user)->name ?? 'Former user' }}</td>
                                <td class="text-end fw-semibold">{{ number_format((float) $expense->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No expenses found for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($expenses->hasPages())
                <div class="card-footer">{{ $expenses->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('attachment');
    const zone = document.getElementById('expense-upload-zone');
    const fileName = document.getElementById('expense-file-name');
    if (!input || !zone || !fileName) return;

    const updateFileName = () => {
        fileName.textContent = input.files && input.files.length ? input.files[0].name : 'No file selected';
    };

    zone.addEventListener('click', () => input.click());
    zone.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            input.click();
        }
    });
    input.addEventListener('change', updateFileName);
    ['dragenter', 'dragover'].forEach(eventName => zone.addEventListener(eventName, event => {
        event.preventDefault();
        zone.classList.add('is-dragging');
    }));
    ['dragleave', 'dragend', 'drop'].forEach(eventName => zone.addEventListener(eventName, event => {
        event.preventDefault();
        zone.classList.remove('is-dragging');
    }));
    zone.addEventListener('drop', event => {
        if (event.dataTransfer && event.dataTransfer.files.length) {
            input.files = event.dataTransfer.files;
            updateFileName();
        }
    });
})();
</script>
@endpush
