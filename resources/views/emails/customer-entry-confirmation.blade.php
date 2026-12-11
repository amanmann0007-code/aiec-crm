@extends('emails.layout')

@section('title', 'Registration received')

@section('content')
<h1 style="margin:0 0 12px;color:#173a66;font-size:24px;">Welcome, {{ $customer->name }}</h1>
<p>Thank you for choosing {{ config('company.name') }}. We have received your registration, and our team will complete your final registration shortly.</p>

<h2 style="margin:26px 0 10px;color:#173a66;font-size:17px;">Your registration details</h2>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;font-size:14px;">
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;width:42%;">Customer ID</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;font-weight:600;">{{ $customer->pid ?: 'Pending' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Father / spouse name</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $customer->father_spouse_name ?: 'Not provided' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Course</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $customer->visa_type ?: 'To be confirmed' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Duration</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $customer->duration_label ?: 'To be confirmed' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Course dates</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">@if($customer->course_start_date){{ $customer->course_start_date->format('d M Y') }}@else To be confirmed @endif @if($customer->course_end_date)– {{ $customer->course_end_date->format('d M Y') }}@endif</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Total course fees</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $customer->total_fees !== null ? 'INR ' . number_format((float) $customer->total_fees, 2) : 'To be confirmed by our team' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Discount</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">@if($customer->discount_code){{ $customer->discount_code }} — INR {{ number_format((float) $discountAmount, 2) }}@else No discount applied @endif</td></tr>
    <tr><td style="padding:9px 0;color:#64748b;">Net fees after discount</td><td style="padding:9px 0;font-weight:700;color:#173a66;">{{ $customer->total_fees !== null ? 'INR ' . number_format((float) $netFees, 2) : 'To be confirmed' }}</td></tr>
</table>

<p style="margin-top:24px;">If any of these details need correction, please contact our team using the details below.</p>
@endsection
