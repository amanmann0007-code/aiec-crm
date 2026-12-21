<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\PhoneNumber;

class StoreTelecallerCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() && $this->user()->role === 'telecaller';
    }

    protected function prepareForValidation()
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => PhoneNumber::normalize($this->input('phone'), $this->input('phone_country_code')),
            ]);
        }
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'identity_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('customers', 'phone')],
            'phone_country_code' => ['sometimes', 'required', Rule::in(array_values(config('phone.calling_codes', [])))],
            'email' => ['required', 'email', 'max:255'],
            'country' => ['required', Rule::in(config('crm.durations'))],
            'visa_type' => ['required', Rule::in(config('crm.course_types'))],
            'status' => ['required', Rule::in(config('crm.telecaller_statuses', []))],
            'visit_date' => ['nullable', 'required_if:status,will visit', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages()
    {
        return [
            'phone.unique' => 'Phone is already registered.',
            'visit_date.required_if' => 'Visit date is required when status is Will visit.',
            'visit_date.after_or_equal' => 'Visit date cannot be in the past.',
        ];
    }
}
