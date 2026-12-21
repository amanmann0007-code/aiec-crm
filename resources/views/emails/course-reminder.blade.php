@extends('emails.layout')

@section('title', 'Course update')

@section('content')
<h1 style="font-size:24px;color:#173a66;">{{ $stage === 'midpoint' ? 'Your course midpoint update' : ($stage === 'final' ? 'Your course is nearing completion' : 'Course fee reminder') }}</h1>
<p>Dear {{ $customer->name }},</p>
@if($stage === 'midpoint')
    <p>Congratulations on reaching the midpoint of your course. We appreciate your commitment to learning with us.</p>
@elseif($stage === 'final')
    <p>Your course is approaching its scheduled end date. Thank you for your efforts throughout the course.</p>
@else
    <p>We hope your course is progressing well. This is a friendly reminder about your outstanding course fees.</p>
@endif
<table role="presentation" cellpadding="8" cellspacing="0" width="100%" style="border-collapse:collapse;font-size:14px;">
    <tr><td style="color:#64748b;">Course</td><td><strong>{{ $customer->visa_type }}</strong></td></tr>
    <tr><td style="color:#64748b;">Duration</td><td>{{ $customer->duration_label }}</td></tr>
    <tr><td style="color:#64748b;">Start date</td><td>{{ $customer->course_start_date->format('d M Y') }}</td></tr>
    <tr><td style="color:#64748b;">End date</td><td>{{ $customer->course_end_date->format('d M Y') }}</td></tr>
    <tr><td style="color:#64748b;">Net fees</td><td>INR {{ number_format($netFees, 2) }}</td></tr>
    <tr><td style="color:#64748b;">Amount paid</td><td>INR {{ number_format($paid, 2) }}</td></tr>
    <tr><td style="color:#173a66;"><strong>Remaining balance</strong></td><td style="color:#173a66;"><strong>INR {{ number_format($balance, 2) }}</strong></td></tr>
</table>
@if($balance > 0)
    <p>{{ $stage === 'final' ? 'Please clear your remaining balance to complete your course and receive your full course completion certificate.' : 'Please arrange your remaining payment at your earliest convenience to continue your course smoothly.' }}</p>
    <p>You may pay online or in cash at the institute. If you need assistance or have a reason for delaying payment, please reply directly to this email so our team can help.</p>
@else
    <p>Your course fees have been paid in full. Thank you. We wish you continued success in the remainder of your course.</p>
@endif
@endsection
