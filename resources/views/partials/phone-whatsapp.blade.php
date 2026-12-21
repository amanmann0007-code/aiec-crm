@php
    $displayPhone = trim((string) ($phone ?? ''));
    $whatsappDigits = preg_replace('/\D+/', '', $displayPhone);
    if (strpos($displayPhone, '00') === 0) {
        $whatsappDigits = substr($whatsappDigits, 2);
    } elseif (strpos($displayPhone, '+') !== 0 && strlen($whatsappDigits) === 10) {
        $whatsappDigits = '91' . $whatsappDigits;
    }
@endphp
@if($displayPhone !== '')
    <span class="phone-highlight">{{ $displayPhone }}</span>
    @if(preg_match('/^[1-9]\d{7,14}$/', $whatsappDigits))
        <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer" class="text-success ms-1" title="Open WhatsApp chat" aria-label="Open WhatsApp chat with {{ $displayPhone }}"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
    @endif
@else
    —
@endif
