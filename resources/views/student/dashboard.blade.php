@extends('layouts.student')

@section('title', 'My Portal - ' . config('company.name'))

@section('content')
@php
    $totalFees = (float) $student->total_fees;
    $discountAmount = $student->discountAmount();
    $paidAmount = $student->feesPaidTotal();
    $dueAmount = $student->feesDue();
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h4 class="mb-1">Welcome, {{ $student->name }}</h4>
        <div class="text-muted small">PID: {{ $student->pid }}</div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-secondary">{{ ucwords($student->status ?: '--') }}</span>
        <a href="{{ route('student.password.edit') }}" class="btn btn-sm btn-outline-primary">Change password</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Course details</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Course</dt>
                    <dd class="col-7">{{ $student->visa_type ?: '--' }}</dd>
                    <dt class="col-5 text-muted">Duration</dt>
                    <dd class="col-7">{{ $student->duration_label ?: '--' }}</dd>
                    <dt class="col-5 text-muted">Intake</dt>
                    <dd class="col-7">
                        {{ trim(($student->intake_month ?: '') . ' ' . ($student->intake_year ?: '')) ?: '--' }}
                    </dd>
                    <dt class="col-5 text-muted">Start date</dt>
                    <dd class="col-7">{{ optional($student->course_start_date)->format('d M Y') ?: '--' }}</dd>
                    <dt class="col-5 text-muted">End date</dt>
                    <dd class="col-7">{{ optional($student->course_end_date)->format('d M Y') ?: '--' }}</dd>
                    <dt class="col-5 text-muted">Counselor</dt>
                    <dd class="col-7">{{ optional($student->counselor)->name ?: '--' }}</dd>
                    <dt class="col-5 text-muted">Certificate</dt>
                    <dd class="col-7">
                        @if($student->certificate)
                            {{ $student->certificate->certificate_number }}
                        @else
                            --
                        @endif
                    </dd>
                </dl>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Fee summary</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Total fees</span>
                    <strong>{{ number_format($totalFees, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">
                        Discount
                        @if($student->discount_code)
                            ({{ $student->discount_code }})
                        @endif
                    </span>
                    <strong class="text-success">- {{ number_format((float) $discountAmount, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Paid</span>
                    <strong>{{ number_format($paidAmount, 2) }}</strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="fw-semibold">Remaining due</span>
                    <strong class="{{ $dueAmount <= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($dueAmount, 2) }}</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Current timeline</div>
            <div class="card-body">
                @forelse($timeline as $event)
                    <div class="d-flex gap-3 pb-3 border-bottom border-light">
                        <div class="flex-shrink-0 text-muted small" style="min-width: 95px;">
                            {{ $event['date']->format('d M Y') }}
                        </div>
                        <div>
                            <div class="fw-semibold small">{{ $event['title'] }}</div>
                            @if($event['description'] !== '')
                                <div class="text-muted small">{{ $event['description'] }}</div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-muted small text-center py-4">No timeline events yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mt-3">
    <div class="card-header bg-white fw-semibold">Fee payments</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Purpose</th>
                    <th>Method</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($student->fees as $fee)
                    <tr>
                        <td>{{ optional($fee->created_at)->format('d M Y') ?: '--' }}</td>
                        <td>{{ $fee->purpose ?: 'Fee' }}</td>
                        <td>{{ $fee->payment_method ? ucfirst($fee->payment_method) : '--' }}</td>
                        <td class="text-end {{ $fee->isRefund() ? 'text-danger' : '' }}">
                            {{ $fee->isRefund() ? '- ' : '' }}{{ number_format((float) $fee->amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">No fee payments recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
