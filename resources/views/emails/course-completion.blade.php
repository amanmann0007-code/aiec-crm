@extends('emails.layout')

@section('title', 'Congratulations on your course completion')

@section('content')
<h1 style="margin:0 0 12px;color:#173a66;font-size:24px;">Congratulations, {{ $certificate->candidate_name }}!</h1>
<p>We are delighted to congratulate you on successfully completing your course with {{ config('company.name') }}. We wish you continued success in your future learning and career.</p>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;font-size:14px;">
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;width:42%;">Course</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;font-weight:600;">{{ $certificate->course_name }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Course period</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $certificate->course_start_date->format('d M Y') }} – {{ $certificate->course_end_date->format('d M Y') }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Grade</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;font-weight:700;color:#173a66;">{{ $certificate->grade }}</td></tr>
    <tr><td style="padding:9px 0;color:#64748b;">Certificate number</td><td style="padding:9px 0;font-weight:700;">{{ $certificate->certificate_number }}</td></tr>
</table>

<p style="margin:26px 0 18px;">Your certificate is digitally signed and includes a QR code for online verification. Open it to view, verify, or print/save it as a PDF.</p>
<p style="margin:24px 0;text-align:center;">
    <a href="{{ $certificateUrl }}" style="display:inline-block;padding:13px 22px;border-radius:6px;background:#173a66;color:#ffffff;text-decoration:none;font-weight:700;">View your digital certificate</a>
</p>
<p style="font-size:13px;color:#64748b;">Certificate verification link: <a href="{{ $verificationUrl }}" style="color:#173a66;">{{ $verificationUrl }}</a></p>
@endsection
