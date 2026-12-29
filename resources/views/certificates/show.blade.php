<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate {{ $certificate->certificate_number }}</title>
    <style>
        @font-face { font-family: 'Qaskin Black'; src: url('{{ asset('fonts/QaskinBlackPersonalUse-5wLG.ttf') }}') format('truetype'); font-style: normal; font-weight: normal; font-display: swap; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #eef2f6; color: #172033; font-family: Georgia, 'Times New Roman', serif; }
        .toolbar { max-width: 1120px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; font-family: Arial, sans-serif; }
        .toolbar a, .toolbar button { padding: 10px 16px; border: 1px solid #1d4d88; border-radius: 5px; background: #fff; color: #1d4d88; text-decoration: none; cursor: pointer; font-size: 14px; }
        .certificate { position: relative; max-width: 1120px; min-height: 740px; margin: auto; padding: 40px 95px 40px; overflow: hidden; background: #fff; box-shadow: 0 12px 36px rgba(15, 23, 42, .14); text-align: center; }
        .certificate:before, .certificate:after { position:absolute; top:0; bottom:0; width:9%; content:''; pointer-events:none; }
        .certificate:before { left:0; background:linear-gradient(105deg,#173a66 0%,#173a66 42%,#345174 56%,#897744 72%,#d7b663 83%,#fff0af 91%,#b99545 100%); clip-path:polygon(0 0, 100% 0, 24% 100%, 0 100%); }
        .certificate:after { right:0; background:linear-gradient(255deg,#173a66 0%,#173a66 42%,#345174 56%,#897744 72%,#d7b663 83%,#fff0af 91%,#b99545 100%); clip-path:polygon(76% 0, 100% 0, 100% 100%, 0 100%); }
        .certificate .accent { position:absolute; top:0; bottom:0; width:9%; background:#b99545; pointer-events:none; }
        .accent.left { left:1.8%; clip-path:polygon(86% 0, 100% 0, 38% 100%, 24% 100%); }
        .accent.right { right:1.8%; clip-path:polygon(0 0, 14% 0, 76% 100%, 62% 100%); }
        .certificate .accent { background:linear-gradient(90deg,#9a7025 0%,#d6b76a 38%,#fff0bb 57%,#b99545 80%,#9a7025 100%); }
        .certificate .accent.right { background:linear-gradient(270deg,#9a7025 0%,#d6b76a 38%,#fff0bb 57%,#b99545 80%,#9a7025 100%); }
        .logo { width: 190px; max-width: 45%; height: 150px; object-fit: contain; }
        .institute { margin-top: 8px; font: 600 14px Arial, sans-serif; letter-spacing: .12em; text-transform: uppercase; color: #45546b; }
        h1 { margin: 10px 0 6px; color: #173a66; font-size: 44px; letter-spacing: .06em; text-transform: uppercase; }
        .subtitle { color: #a17c2c; font: 600 15px Arial, sans-serif; letter-spacing: .25em; text-transform: uppercase; }
        .presented { margin: 34px 0 8px; color: #606c7b; font: 15px Arial, sans-serif; }
        .candidate { margin: 0 auto 8px; color: #173a66; font: normal 92px 'Qaskin Black', 'Segoe Script', 'Brush Script MT', cursive; line-height: 1.1; }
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
            @page { size: 297mm 210mm; margin: 0; }
            body { padding: 0; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar { display: none; }
            .certificate { width: 297mm; height: 210mm; max-width: none; min-height: 0; margin: 0; padding: 10mm 25mm 8mm; box-shadow: none; break-inside: avoid; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .logo { width: 36mm; height: 30mm; }
            h1 { font-size: 36px; margin: 6px 0 4px; }
            .presented { margin: 16px 0 6px; }
            .candidate { font-size: 92px; }
            .body-copy { margin: 12px auto; font-size: 17px; line-height: 1.5; }
            .grade { margin: 4px auto 10px; padding: 6px 22px; }
            .signatures { margin-top: 12px; }
            .qr img { width: 68px; height: 68px; }
            .digital-signature { margin-top: 8px; }
        }
        @media (max-width: 700px) {
            body { padding: 10px; }
            .certificate { min-height: 0; padding: 36px 22px; border-width: 8px; }
            h1 { font-size: 30px; }
            .logo { height: 100px; }
            .candidate { font-size: clamp(38px, 10vw, 92px); }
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
        <img class="logo" src="{{ asset(config('company.logo_path', 'images/Logo.png')) }}" alt="{{ config('company.name', 'Maan Multi Skill Education Institute') }} logo">
        <div class="institute">{{ config('company.name', 'Maan Multi Skill Education Institute') }}</div>
        <h1>Certificate</h1>
        <div class="subtitle">of course completion</div>
        <div class="certificate-no">Certificate No: <strong>{{ $certificate->certificate_number }}</strong></div>
        <div class="presented">This is to certify that</div>
        <div class="candidate">{{ mb_convert_case(mb_strtolower($certificate->candidate_name, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') }}</div>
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
