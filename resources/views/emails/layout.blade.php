<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('company.name'))</title>
</head>
<body style="margin:0;padding:24px 10px;background:#f1f5f9;color:#1f2937;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="padding:28px 32px;background:#173a66;color:#ffffff;">
                <img src="cid:msei-logo" width="88" alt="{{ config('company.name', 'Maan Multi Skill Education Institute') }} logo" style="display:block;width:88px;height:auto;max-height:88px;object-fit:contain;margin:0 0 14px;background:#ffffff;border-radius:6px;padding:5px;">
                <div style="font-size:20px;font-weight:700;">{{ config('company.name', 'Maan Multi Skill Education Institute') }}</div>
                <div style="margin-top:6px;font-size:13px;color:#dbeafe;">{{ config('company.tagline', 'Skills today. A brighter tomorrow.') }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:32px;line-height:1.65;font-size:15px;">
                @yield('content')
                <p style="margin:28px 0 0;">Regards,<br><strong>{{ config('company.name', 'Maan Multi Skill Education Institute') }}</strong></p>
            </td>
        </tr>
        <tr>
            <td style="padding:18px 32px;background:#f8fafc;border-top:1px solid #e2e8f0;color:#64748b;font-size:12px;line-height:1.6;">
                @if(config('company.gst_number'))<div>GST Number {{ config('company.gst_number') }}</div>@endif
                @if(config('company.phone'))<div>{{ config('company.phone') }}</div>@endif
                @if(config('company.email'))<div>{{ config('company.email') }}</div>@endif
                @if(config('company.website'))<div><a href="{{ config('company.website') }}" style="color:#173a66;">{{ config('company.website') }}</a></div>@endif
            </td>
        </tr>
    </table>
</body>
</html>
