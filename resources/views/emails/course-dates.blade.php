@extends('emails.layout')

@section('title', 'Your course dates are confirmed')

@section('content')
<h1 style="margin:0 0 12px;color:#173a66;font-size:24px;">Your course dates are confirmed</h1>
<p>Hello {{ $customer->name }},</p>
<p>Our team has added or updated the dates for your course. Please keep these details for your records.</p>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;font-size:14px;">
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;width:42%;">Customer ID</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;font-weight:600;">{{ $customer->pid }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Course</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $customer->visa_type ?: '—' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Duration</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $customer->duration_label ?: '—' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Start date</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;font-weight:600;">{{ optional($customer->course_start_date)->format('d M Y') ?: '—' }}</td></tr>
    <tr><td style="padding:9px 0;color:#64748b;">End date</td><td style="padding:9px 0;font-weight:600;">{{ optional($customer->course_end_date)->format('d M Y') ?: '—' }}</td></tr>
</table>

<p style="margin-top:24px;">If you have questions about these dates, please contact our team.</p>
@endsection
