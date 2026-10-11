@extends('layouts.app')

@section('page-title', 'Manage Discounts')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Generate Discount Codes</div>
            <div class="card-body">
                <form method="POST" action="{{ route('discount-codes.store') }}">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label for="discount_amount" class="form-label">Discount amount</label>
                            <input type="number" id="discount_amount" name="discount_amount" min="0.01" step="0.01" class="form-control @error('discount_amount') is-invalid @enderror" value="{{ old('discount_amount') }}" required>
                            @error('discount_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="quantity" class="form-label">Number of codes</label>
                            <input type="number" id="quantity" name="quantity" min="1" max="1000" step="1" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity', 1) }}" required>
                            @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3 d-grid">
                            <button class="btn btn-primary" type="submit">Generate</button>
                        </div>
                    </div>
                    <div class="form-text mt-2">Each code is unique and can be applied to one customer.</div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100"><div class="card-body"><div class="text-muted small">Available codes</div><div class="fs-3 fw-semibold">{{ $availableCount }}</div></div></div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100"><div class="card-body"><div class="text-muted small">Used codes</div><div class="fs-3 fw-semibold">{{ $usedCount }}</div></div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">Discount Codes</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Discount Amount</th><th>Status</th><th>Customer</th><th>Created</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse($codes as $code)
                <tr>
                    <td><code>{{ $code->code }}</code></td>
                    <td>{{ number_format((float) $code->discount_amount, 2) }}</td>
                    <td>
                        @if($code->customer_id)
                            <span class="badge bg-secondary">Used</span>
                        @else
                            <span class="badge bg-success">Available</span>
                        @endif
                    </td>
                    <td>
                        @if($code->customer)
                            <a href="{{ route('customers.show', $code->customer) }}">{{ $code->customer->name }} ({{ $code->customer->pid }})</a>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $code->created_at->format('d M Y h:i A') }}</td>
                    <td class="text-end">
                        @if(!$code->customer_id)
                            <form method="POST" action="{{ route('discount-codes.destroy', $code) }}" class="d-inline" onsubmit="return confirm('Remove this available discount code?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        @else
                            <span class="text-muted small">Redeemed</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No discount codes generated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($codes->hasPages())<div class="card-footer">{{ $codes->links() }}</div>@endif
</div>
@endsection
