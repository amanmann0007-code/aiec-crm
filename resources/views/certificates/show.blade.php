<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate {{ $certificate->certificate_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #eef2f6; color: #172033; font-family: Georgia, 'Times New Roman', serif; }
        .toolbar { max-width: 1120px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; font-family: Arial, sans-serif; }
        .toolbar a, .toolbar button { padding: 10px 16px; border: 1px solid #1d4d88; border-radius: 5px; background: #fff; color: #1d4d88; text-decoration: none; cursor: pointer; font-size: 14px; }
        .certificate { position: relative; max-width: 1120px; min-height: 740px; margin: auto; padding: 56px 72px 48px; overflow: hidden; background: #fff; border: 12px double #b99545; box-shadow: 0 12px 36px rgba(15, 23, 42, .14); text-align: center; }
        .certificate:before { position: absolute; inset: 14px; border: 1px solid #d8c48d; content: ''; pointer-events: none; }
        .logo { width: 190px; max-width: 45%; height: 150px; object-fit: contain; }
        .gold-ornament { position: absolute; width: 112px; height: 112px; color: #b99545; pointer-events: none; }
        .gold-ornament.tl { top: 12px; left: 12px; }
        .gold-ornament.tr { top: 12px; right: 12px; transform: scaleX(-1); }
        .gold-ornament.bl { bottom: 12px; left: 12px; transform: scaleY(-1); }
        .gold-ornament.br { bottom: 12px; right: 12px; transform: scale(-1); }
        .institute { margin-top: 8px; font: 600 14px Arial, sans-serif; letter-spacing: .12em; text-transform: uppercase; color: #45546b; }
        h1 { margin: 22px 0 6px; color: #173a66; font-size: 44px; letter-spacing: .06em; text-transform: uppercase; }
        .subtitle { color: #a17c2c; font: 600 15px Arial, sans-serif; letter-spacing: .25em; text-transform: uppercase; }
        .presented { margin: 34px 0 8px; color: #606c7b; font: 15px Arial, sans-serif; }
        .candidate { margin: 0 auto 8px; color: #173a66; font-size: 34px; font-weight: bold; text-transform: uppercase; }
        .parent { color: #596579; font-size: 16px; }
        .body-copy { max-width: 800px; margin: 24px auto; font-size: 19px; line-height: 1.7; }
        .course { color: #173a66; font-weight: bold; }
        .grade { display: inline-block; margin: 8px auto 22px; padding: 10px 28px; border: 1px solid #b99545; color: #173a66; font: 600 17px Arial, sans-serif; }
        .signatures { display: flex; justify-content: space-between; align-items: flex-end; gap: 30px; margin-top: 26px; text-align: left; font: 13px Arial, sans-serif; }
        .issuer { min-width: 250px; border-top: 1px solid #9ba4b1; padding-top: 10px; }
        .issuer strong { display: block; color: #173a66; font-size: 15px; text-transform: uppercase; }
        .issuer .director { display: block; font-weight: 600; margin-top: 3px; }
        .qr { width: 112px; text-align: center; font-size: 10px; color: #586476; }
        .qr img { display: block; width: 92px; height: 92px; margin: 0 auto 4px; }
        .certificate-no { text-align: right; font-size: 11px; color: #586476; }
        .digital-signature { margin-top: 14px; text-align: left; color: #626e7d; font: 10px Arial, sans-serif; overflow-wrap: anywhere; }
        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            body { padding: 0; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar { display: none; }
            .certificate { width: 100%; max-width: none; min-height: 185mm; padding: 30px 52px; border-width: 10px; box-shadow: none; }
            h1 { font-size: 38px; }
        }
        @media (max-width: 700px) {
            body { padding: 10px; }
            .certificate { min-height: 0; padding: 36px 22px; border-width: 8px; }
            h1 { font-size: 30px; }
            .gold-ornament { width: 48px; height: 48px; }
            .logo { height: 100px; }
            .candidate { font-size: 26px; }
            .body-copy { font-size: 16px; }
            .signatures { flex-wrap: wrap; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ $verificationUrl }}">Verify certificate</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
    <main class="certificate">
        <svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" style="position:absolute" aria-hidden="true">
            <defs>
                <g id="gold-flower" fill="none" stroke="currentColor" stroke-width="1.4">
                    @for($petal = 0; $petal < 8; $petal++)
                        <ellipse cx="0" cy="-8" rx="3.3" ry="6" transform="rotate({{ $petal * 45 }})" />
                    @endfor
                    <circle r="3" fill="currentColor" />
                </g>
                <g id="gold-corner" stroke="currentColor" fill="none" stroke-width="1.6">
                    <path d="M4 105 Q18 67 11 13 Q64 20 105 4 M10 90 Q31 72 29 45 Q27 28 13 12 M90 10 Q72 31 45 29 Q28 27 12 13" />
                    <path d="M17 67 Q39 64 35 49 Q24 50 17 67 M67 17 Q64 39 49 35 Q50 24 67 17 M19 39 Q36 40 38 28 M39 19 Q40 36 28 38" />
                    <use href="#gold-flower" transform="translate(13 13)" />
                    <use href="#gold-flower" transform="translate(14 82) scale(.65)" />
                    <use href="#gold-flower" transform="translate(82 14) scale(.65)" />
                    <path d="M4 105 Q12 103 16 94 M105 4 Q103 12 94 16" />
                </g>
            </defs>
        </svg>
        @foreach(['tl', 'tr', 'bl', 'br'] as $corner)
            <svg class="gold-ornament {{ $corner }}" viewBox="0 0 112 112" aria-hidden="true"><use href="#gold-corner" /></svg>
        @endforeach
        <img class="logo" src="{{ asset(config('company.logo_path', 'images/Logo.png')) }}" alt="{{ config('company.name', 'Maan Multi Skill Education Institute') }} logo">
        <div class="institute">{{ config('company.name', 'Maan Multi Skill Education Institute') }}</div>
        <h1>Certificate</h1>
        <div class="subtitle">of course completion</div>
        <div class="certificate-no">Certificate No: <strong>{{ $certificate->certificate_number }}</strong></div>
        <div class="presented">This is to certify that</div>
        <div class="candidate">{{ $certificate->candidate_name }}</div>
        <div class="parent">{{ $certificate->candidate_gender === 'male' ? 'S/O' : 'D/O' }} {{ $certificate->father_name }}</div>
        <div class="body-copy">
            {{ $certificate->candidate_gender === 'male' ? 'He' : 'She' }} has successfully completed the course of
            <span class="course">{{ $certificate->course_name }}</span>
            from <strong>{{ $certificate->course_start_date->format('d F Y') }}</strong>
            to <strong>{{ $certificate->course_end_date->format('d F Y') }}</strong>.
        </div>
        <div class="grade">Grade: {{ $certificate->grade }}</div>
        <div class="signatures">
            <div class="issuer">Digitally issued by<strong>{{ $certificate->issued_by_name }}</strong><span class="director">Director</span></div>
            <div class="qr">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&amp;format=png&amp;data={{ urlencode($verificationUrl) }}" alt="QR code to verify this certificate">
                Scan to verify
            </div>
            <div class="certificate-no">Issued {{ $certificate->issued_at->format('d M Y') }}</div>
        </div>
        <div class="digital-signature">Digital signature (SHA-256 HMAC): {{ $certificate->signature }}</div>
    </main>
</body>
</html>
