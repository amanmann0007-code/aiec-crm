@extends('layouts.app')

@section('page-title', $pageTitle ?? (auth()->user()->role === 'telecaller' ? 'My Leads' : (auth()->user()->role === 'agent' ? 'My Cases' : 'Customers')))

@section('content')
@php
    $currentSort = $sortColumn ?? 'latest';
    $currentDirection = $sortDirection ?? 'desc';
    $sortUrl = function ($column) use ($currentSort, $currentDirection) {
        $params = request()->query();
        unset($params['page']);
        $params['sort'] = $column;
        $params['direction'] = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';

        return url()->current() . '?' . http_build_query($params);
    };
    $sortIcon = function ($column) use ($currentSort, $currentDirection) {
        if ($currentSort !== $column) {
            return 'bi-arrow-down-up';
        }

        return $currentDirection === 'asc' ? 'bi-sort-up' : 'bi-sort-down';
    };
    $statusBadgeClass = function ($status) {
        $status = strtolower(trim((string) $status));
        $classes = [
            'assigned' => 'bg-primary',
            'interested' => 'bg-success',
            'registered' => 'bg-info text-dark',
            'arranging fees' => 'bg-warning text-dark',
            'dropped course' => 'bg-dark',
            'pursuing ielts/pte' => 'bg-info text-dark',
            'loan assessment' => 'bg-info subtle-bg text-dark',
            'in process' => 'bg-warning text-dark',
            'not eligible' => 'bg-danger',
            'plan drop' => 'bg-dark',
            'will visit' => 'status-badge-will-visit',
            'jfi' => 'status-badge-jfi',
        ];

        return $classes[$status] ?? 'bg-secondary';
    };
@endphp
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    @if(($showStatusFilter ?? true) || ($showProcessFilter ?? true))
    <form method="GET" class="d-flex align-items-center flex-wrap gap-2">
        @if($currentSort !== 'latest')
            <input type="hidden" name="sort" value="{{ $currentSort }}">
            <input type="hidden" name="direction" value="{{ $currentDirection }}">
        @endif
        @if($showStatusFilter ?? true)
        <label for="status-filter" class="text-muted small mb-0">Status</label>
        <select id="status-filter" name="status" class="form-select form-select-sm status-filter-select" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach($statusOptions as $status)
                <option value="{{ $status }}" {{ ($statusFilter ?? '') === $status ? 'selected' : '' }}>{{ ucwords($status) }}</option>
            @endforeach
        </select>
        @endif
        @if($showProcessFilter ?? true)
        <label for="process-stage-filter" class="text-muted small mb-0">Process</label>
        <select id="process-stage-filter" name="process_stage" class="form-select form-select-sm process-filter-select" onchange="this.form.submit()">
            <option value="">All process stages</option>
            @foreach($processStageOptions as $stage)
                <option value="{{ $stage }}" {{ ($processStageFilter ?? '') === $stage ? 'selected' : '' }}>{{ $stage }}</option>
            @endforeach
        </select>
        @endif
    </form>
    @else
        <div class="text-muted small">Showing cases with status <span class="badge {{ $statusBadgeClass('assigned') }}">assigned</span></div>
    @endif
    @if(in_array(auth()->user()->role, ['admin','receptionist','director','agent']))
        <a href="{{ route('customers.create') }}" class="btn btn-primary">+ Add Customer</a>
    @elseif(auth()->user()->role === 'telecaller')
        <a href="{{ route('customers.create-telecaller') }}" class="btn btn-primary">+ Add Lead</a>
    @endif
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th><a href="{{ $sortUrl('pid') }}" class="sortable-heading {{ $currentSort === 'pid' ? 'active' : '' }}">PID <i class="bi {{ $sortIcon('pid') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('name') }}" class="sortable-heading {{ $currentSort === 'name' ? 'active' : '' }}">Name <i class="bi {{ $sortIcon('name') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('phone') }}" class="sortable-heading {{ $currentSort === 'phone' ? 'active' : '' }}">Phone <i class="bi {{ $sortIcon('phone') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('source') }}" class="sortable-heading {{ $currentSort === 'source' ? 'active' : '' }}">Source <i class="bi {{ $sortIcon('source') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('country') }}" class="sortable-heading {{ $currentSort === 'country' ? 'active' : '' }}">Duration <i class="bi {{ $sortIcon('country') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('visa_type') }}" class="sortable-heading {{ $currentSort === 'visa_type' ? 'active' : '' }}">Course Type <i class="bi {{ $sortIcon('visa_type') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('process') }}" class="sortable-heading {{ $currentSort === 'process' ? 'active' : '' }}">Process <i class="bi {{ $sortIcon('process') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('status') }}" class="sortable-heading {{ $currentSort === 'status' ? 'active' : '' }}">Status <i class="bi {{ $sortIcon('status') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('follow_up') }}" class="sortable-heading {{ $currentSort === 'follow_up' ? 'active' : '' }}">Next Follow Up <i class="bi {{ $sortIcon('follow_up') }}"></i></a></th>
                    <th><a href="{{ $sortUrl('counselor') }}" class="sortable-heading {{ $currentSort === 'counselor' ? 'active' : '' }}">Counselor <i class="bi {{ $sortIcon('counselor') }}"></i></a></th>
                </tr>
            </thead>
            <tbody>
            @forelse($customers as $c)
                @php
                    $latestProcessStep = $c->processSteps->first();
                    $nextFollowUp = $c->nextFollowUp;
                    $nextFollowUpDate = $nextFollowUp && $nextFollowUp->follow_up_date
                        ? \Carbon\Carbon::parse($nextFollowUp->follow_up_date)
                        : null;
                    $today = \Carbon\Carbon::today();
                    $followUpBadgeClass = 'bg-light text-muted border';
                    if ($nextFollowUpDate) {
                        if ($nextFollowUpDate->lt($today)) {
                            $followUpBadgeClass = 'bg-danger';
                        } elseif ($nextFollowUpDate->isSameDay($today)) {
                            $followUpBadgeClass = 'bg-warning text-dark';
                        } else {
                            $followUpBadgeClass = 'bg-success';
                        }
                    }
                    $strikeStatuses = ['dropped course', 'plan drop', 'jfi', 'not eligible'];
                    $shouldStrikeCustomer = in_array(strtolower((string) $c->status), $strikeStatuses, true)
                        || strtolower((string) optional($latestProcessStep)->step_label) === 'dropout';
                @endphp
                <tr class="{{ $shouldStrikeCustomer ? 'customer-row-struck' : '' }}">
                    <td><a href="{{ route('customers.show', $c) }}">{{ $c->pid }}</a></td>
                    <td>{{ $c->name }}</td>
                    <td><span class="phone-highlight">{{ $c->phone }}</span></td>
                    <td>
                        @if(auth()->user()->role === 'agent')
                            {{ optional($c->agent)->name ?? '--' }}
                        @else
                            {{ $c->source ?: '--' }}
                        @endif
                    </td>
                    <td>{{ $c->duration_label }}</td>
                    <td>{{ $c->visa_type }}</td>
                    <td>
                        @if($latestProcessStep)
                            <span class="badge bg-success process-status-tag">{{ $latestProcessStep->step_label }}</span>
                        @else
                            <span class="badge bg-light text-muted border process-status-tag">Not started</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $statusBadgeClass($c->status) }}">{{ ucwords($c->status) }}</span></td>
                    <td>
                        @if($nextFollowUpDate)
                            <span class="badge {{ $followUpBadgeClass }}">{{ $nextFollowUpDate->format('d M Y') }}</span>
                        @else
                            <span class="badge {{ $followUpBadgeClass }}">--</span>
                        @endif
                    </td>
                    <td>{{ optional($c->counselor)->name ?? '--' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted py-4">{{ $emptyMessage ?? 'No customers found.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
        <div class="card-footer customers-pagination {{ ($simplePagination ?? false) ? 'simple-pagination' : '' }}">
            @if($simplePagination ?? false)
                <nav aria-label="Customers pagination">
                    <div class="d-flex justify-content-end gap-2">
                        @if($customers->onFirstPage())
                            <span class="simple-page-link disabled" aria-disabled="true" aria-label="Previous page">
                                <i class="bi bi-chevron-left" aria-hidden="true"></i>
                            </span>
                        @else
                            <a class="simple-page-link" href="{{ $customers->previousPageUrl() }}" rel="prev" aria-label="Previous page">
                                <i class="bi bi-chevron-left" aria-hidden="true"></i>
                            </a>
                        @endif
                        @if($customers->hasMorePages())
                            <a class="simple-page-link" href="{{ $customers->nextPageUrl() }}" rel="next" aria-label="Next page">
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <span class="simple-page-link disabled" aria-disabled="true" aria-label="Next page">
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </span>
                        @endif
                    </div>
                </nav>
            @else
                {{ $customers->links() }}
            @endif
        </div>
    @endif
</div>
@endsection

@push('styles')
<style>
    .status-filter-select { min-width: 200px; }
    .process-filter-select { min-width: 220px; }
    .sortable-heading {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        color: inherit;
        text-decoration: none;
        white-space: nowrap;
    }
    .sortable-heading i {
        color: #94a3b8;
        font-size: .85rem;
    }
    .sortable-heading.active,
    .sortable-heading.active i,
    .sortable-heading:hover {
        color: var(--aiec-blue);
    }
    .country-flag-inline {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
    }
    .country-flag-img {
        border-radius: 2px;
        box-shadow: 0 0 0 1px rgba(0,0,0,.08);
        object-fit: cover;
        flex-shrink: 0;
    }
    .process-status-tag {
        max-width: 180px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
    }
    .status-badge-will-visit {
        background: #7c3aed;
        color: #fff;
    }
    .status-badge-jfi {
        background: #64748b;
        color: #fff;
    }
    .customer-row-struck td:not(:last-child) {
        text-decoration: line-through;
        text-decoration-thickness: 1.5px;
        color: #94a3b8;
    }
    .customer-row-struck a,
    .customer-row-struck .badge {
        text-decoration: line-through;
        text-decoration-thickness: 1.5px;
    }
    .customers-pagination nav {
        margin-bottom: 0;
    }
    .customers-pagination nav a[rel="prev"],
    .customers-pagination nav a[rel="next"],
    .customers-pagination nav span[aria-label="Previous"],
    .customers-pagination nav span[aria-label="Next"],
    .customers-pagination nav span[aria-label="pagination.previous"],
    .customers-pagination nav span[aria-label="pagination.next"] {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        min-width: 2rem;
        height: 2rem;
        padding: .15rem .35rem;
        font-size: .9rem;
        line-height: 1;
    }
    .customers-pagination nav a[rel="prev"] svg,
    .customers-pagination nav a[rel="next"] svg,
    .customers-pagination nav span[aria-label="pagination.previous"] svg,
    .customers-pagination nav span[aria-label="pagination.next"] svg {
        width: 1rem !important;
        height: 1rem !important;
    }
    .customers-pagination.simple-pagination .simple-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        padding: 0;
        border: 1px solid #cbd5e1;
        border-radius: .25rem;
        background: #fff;
        color: var(--aiec-blue);
        text-decoration: none;
    }
    .customers-pagination.simple-pagination .simple-page-link:hover:not(.disabled) {
        background: #e7f1ff;
    }
    .customers-pagination.simple-pagination .simple-page-link.disabled {
        color: #94a3b8;
        background: #f8fafc;
        cursor: default;
    }
</style>
@endpush
