@extends('layouts.app')

@section('page-title', 'Follow-Ups')

@section('content')
@php
    $sections = [
        'overdue' => ['title' => 'Overdue', 'class' => 'danger', 'items' => $overdue],
        'today' => ['title' => 'Today', 'class' => 'warning', 'items' => $todayList],
        'upcoming' => ['title' => 'Upcoming', 'class' => 'success', 'items' => $upcoming],
    ];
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

@foreach($sections as $key => $section)
<div class="card shadow-sm mb-4 border-{{ $section['class'] }}">
    <div class="card-header bg-{{ $section['class'] }} text-white">{{ $section['title'] }}</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Name</th><th>PID</th><th>Phone</th><th>Source</th><th>Status</th><th>Owner</th><th>Follow-up</th><th>Last remark</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($section['items'] as $row)
                @php
                    $c = $row['customer'];
                    $f = $row['follow_up'];
                    $followDate = $f->follow_up_date ? \Carbon\Carbon::parse($f->follow_up_date)->format('d M Y') : '--';
                @endphp
                <tr>
                    <td>{{ $c->name ?? '--' }}</td>
                    <td><a href="{{ route('customers.show', $c) }}">{{ $c->pid }}</a></td>
                    <td>@include('partials.phone-whatsapp', ['phone' => $c->phone])</td>
                    <td>
                        @if(auth()->user()->role === 'agent')
                            {{ optional($c->agent)->name ?? '--' }}
                        @else
                            {{ $c->source ?: '--' }}
                        @endif
                    </td>
                    <td><span class="badge {{ $statusBadgeClass($c->status) }}">{{ ucwords($c->status) }}</span></td>
                    <td>{{ optional($f->user)->name ?? '--' }}</td>
                    <td>{{ $followDate }}</td>
                    <td class="small text-muted">{{ Str::limit($row['last_remark'] ?? '--', 60) }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('customers.show', $c) }}" class="btn btn-sm btn-outline-primary">Open Case</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-muted text-center py-3">None</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endforeach
@endsection

@push('styles')
<style>
    .status-badge-will-visit {
        background: #7c3aed;
        color: #fff;
    }
    .status-badge-jfi {
        background: #64748b;
        color: #fff;
    }
</style>
@endpush
