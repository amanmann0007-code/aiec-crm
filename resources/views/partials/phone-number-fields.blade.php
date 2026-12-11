@php
    $phoneValue = old('phone', $phoneValue ?? '');
    $phoneCodes = config('phone.calling_codes', []);
    $phoneCode = old('phone_country_code', '+91');
    $localPhone = $phoneValue;

    if (is_string($phoneValue) && strpos($phoneValue, '+') === 0) {
        $sortedPhoneCodes = array_values(array_unique($phoneCodes));
        usort($sortedPhoneCodes, function ($left, $right) {
            return strlen($right) - strlen($left);
        });

        foreach ($sortedPhoneCodes as $candidateCode) {
            if (strpos($phoneValue, $candidateCode) === 0) {
                $phoneCode = $candidateCode;
                $localPhone = substr($phoneValue, strlen($candidateCode));
                break;
            }
        }
    }

    $phoneCountryDefault = old('phone_country_name', array_search($phoneCode, $phoneCodes, true) ?: 'India');
@endphp
<div class="col-md-3">
    <label class="form-label" for="phone-country-code">Phone Number Country *</label>
    <select name="phone_country_code" id="phone-country-code" class="form-select @error('phone_country_code') is-invalid @enderror" required>
        @foreach($phoneCodes as $phoneCountry => $dialCode)
            <option value="{{ $dialCode }}" {{ $phoneCode === $dialCode && $phoneCountry === $phoneCountryDefault ? 'selected' : '' }}>
                {{ $phoneCountry }} ({{ $dialCode }})
            </option>
        @endforeach
    </select>
    @error('phone_country_code')<div class="invalid-feedback">{{ $message }}</div>@enderror

    <label class="form-label mt-2" for="phone">Phone *</label>
    <input id="phone" name="phone" type="tel" inputmode="tel" class="form-control phone-input-highlight @error('phone') is-invalid @enderror" value="{{ $localPhone }}" required>
    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
