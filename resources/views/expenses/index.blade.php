@extends('layouts.app')

@section('title', 'Expenses')
@section('page-title', 'Expenses')

@section('content')
<div class="row g-4">
    <div class="col-xl-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Record an expense</div>
            <div class="card-body">
                <form method="POST" action="{{ route('expenses.store') }}">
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
                    <thead><tr><th>Date</th><th>Category</th><th>Entered by</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($expenses as $expense)
                            <tr>
                                <td>{{ $expense->expense_date->format('d M Y') }}</td>
                                <td>{{ $expense->category }}</td>
                                <td>{{ optional($expense->user)->name ?? 'Former user' }}</td>
                                <td class="text-end fw-semibold">{{ number_format((float) $expense->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No expenses found for this period.</td></tr>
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
