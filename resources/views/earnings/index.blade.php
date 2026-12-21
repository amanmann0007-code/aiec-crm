@extends('layouts.app')

@section('title', 'Earnings')
@section('page-title', 'Earnings')

@section('content')
<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="text-muted small">Payments received in this view</div>
        <div class="fs-3 fw-bold mb-3">INR {{ number_format((float) $total, 2) }}</div>
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3"><label for="earning-customer" class="form-label">Customer or ID</label><input id="earning-customer" name="customer" class="form-control" value="{{ $filters['customer'] ?? '' }}"></div>
            <div class="col-md-2"><label for="earning-from" class="form-label">From</label><input type="date" id="earning-from" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></div>
            <div class="col-md-2"><label for="earning-to" class="form-label">To</label><input type="date" id="earning-to" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></div>
            <div class="col-md-2"><label for="earning-method" class="form-label">Payment method</label><select id="earning-method" name="method" class="form-select"><option value="">All</option>@foreach(['online', 'cash', 'cheque'] as $method)<option value="{{ $method }}" {{ ($filters['method'] ?? '') === $method ? 'selected' : '' }}>{{ ucfirst($method) }}</option>@endforeach</select></div>
            <div class="col-auto"><button class="btn btn-primary">Filter</button> <a class="btn btn-outline-secondary" href="{{ route('earnings.index') }}">Clear</a></div>
        </form>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-header fw-semibold">Earnings entries</div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Date</th><th>Customer</th><th>Purpose</th><th>Method</th><th>Proof</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
        @forelse($entries as $entry)
            <tr>
                <td>{{ optional($entry->created_at)->format('d M Y') }}</td>
                <td>{{ optional($entry->customer)->name ?: 'Customer' }} <span class="text-muted small">{{ optional($entry->customer)->pid }}</span></td>
                <td>{{ $entry->purpose }}</td>
                <td>{{ $entry->payment_method ? ucfirst($entry->payment_method) : '—' }}</td>
                <td>@if($entry->proofDocument)<a href="{{ route('documents.show', $entry->proofDocument) }}" target="_blank" rel="noopener">View proof</a>@else — @endif</td>
                <td class="text-end fw-semibold">INR {{ number_format((float) $entry->amount, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No earnings match these filters.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($entries->hasPages())<div class="card-footer">{{ $entries->links() }}</div>@endif
</div>
@endsection
