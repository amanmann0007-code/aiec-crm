@extends('emails.layout')

@section('title', $isRefund ? 'Refund update' : 'Fee payment update')

@section('content')
<h1 style="margin:0 0 12px;color:#173a66;font-size:24px;">{{ $isRefund ? 'Refund processed' : 'Payment received' }}</h1>
<p>Hello {{ $customer->name }},</p>
<p>{{ $isRefund ? 'A refund has been recorded on your account.' : 'We have recorded your fee payment. Thank you.' }}</p>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;font-size:14px;">
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;width:42%;">Customer ID</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;font-weight:600;">{{ $customer->pid }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Entry</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $isRefund ? 'Refund' : 'Fee payment' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Amount</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;font-weight:700;{{ $isRefund ? 'color:#b42318;' : 'color:#16794b;' }}">{{ $isRefund ? '− ' : '' }}INR {{ number_format((float) $amount, 2) }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Purpose</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $fee->purpose }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Payment method</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ ucfirst($fee->payment_method ?: 'Not specified') }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Recorded on</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ optional($fee->created_at)->format('d M Y') ?: now()->format('d M Y') }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Net course fees</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">{{ $customer->total_fees !== null ? 'INR ' . number_format((float) $netFees, 2) : 'Not set' }}</td></tr>
    <tr><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Total received (net)</td><td style="padding:9px 0;border-bottom:1px solid #e2e8f0;">INR {{ number_format((float) $paidTotal, 2) }}</td></tr>
    <tr><td style="padding:12px 0 0;color:#173a66;font-weight:700;">Remaining balance</td><td style="padding:12px 0 0;color:#173a66;font-size:17px;font-weight:700;">{{ $customer->total_fees !== null ? 'INR ' . number_format((float) $feesDue, 2) : 'Please contact our team' }}</td></tr>
</table>

<p style="margin-top:24px;">Please keep this email for your records. Contact us if you have questions about this entry.</p>
@endsection
