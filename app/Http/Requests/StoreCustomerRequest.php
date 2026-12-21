<?php

namespace App\Http\Requests;

use App\Support\GapYearCalculator;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        if ($this->has('qualification_year')) {
            $this->merge([
                'gap_years' => GapYearCalculator::fromPassOutYear($this->input('qualification_year')),
            ]);
        }

        if ($this->has('phone')) {
            $this->merge([
                'phone' => PhoneNumber::normalize($this->input('phone'), $this->input('phone_country_code')),
            ]);
        }
    }

    public function rules()
    {
        $isAgent = optional($this->user())->role === 'agent';
        $counselorRule = $isAgent || $this->input('source') === 'Agents'
            ? 'nullable'
            : 'required';
        $leadId = $this->input('lead_id');
        $phoneRule = Rule::unique('customers', 'phone');
        if ($leadId && $this->routeIs('customers.store')) {
            $phoneRule->ignore($leadId);
        }
        $discountCodeRule = Rule::exists('discount_codes', 'code')->where(function ($query) {
            $query->whereNull('customer_id');
        });

        return [
            'lead_id' => ['nullable', 'integer', 'exists:customers,id'],
            'entry_id' => ['nullable', 'integer', 'exists:customer_entries,id'],
            'name' => 'required|string|max:255',
            'identity_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'],
            'phone' => ['required', 'string', 'max:30', $phoneRule],
            'phone_country_code' => ['sometimes', 'required', Rule::in(array_values(config('phone.calling_codes', [])))],
            'email' => 'required|email|max:255',
            'passport' => 'nullable|string|max:100',
            'total_fees' => 'nullable|numeric|min:0|max:9999999999.99',
            'discount_code' => ['nullable', 'string', 'max:100', $discountCodeRule],
            'dob' => 'nullable|date|before:today',
            'gender' => ['nullable', Rule::in(config('crm.genders'))],
            'marital_status' => ['nullable', Rule::in(config('crm.marital_statuses'))],
            'father_spouse_name' => 'nullable|string|max:255',
            'residence_country' => ['nullable', Rule::in(array_keys(config('crm.countries')))],
            'qualification' => ['nullable', 'string', 'max:120', Rule::in($this->qualificationOptions())],
            'qualification_year' => 'nullable|integer|min:1950|max:' . (date('Y') + 1),
            'gap_years' => ['nullable', Rule::in(config('crm.gap_options'))],
            'score' => 'nullable|string|max:50',
            'visa_type' => ['required', Rule::in(config('crm.course_types'))],
            'country' => ['required', Rule::in(config('crm.durations'))],
            'source' => 'nullable|string|max:255',
            'reference_name' => 'nullable|string|max:255',
            'telecaller_id' => ['nullable', 'exists:users,id'],
            'agent_id' => ['nullable', Rule::exists('users', 'id')->where(function ($query) {
                $query->where('role', 'agent')->where('status', 'active');
            })],
            'english_test' => 'nullable|in:yes,no',
            'english_subject_score' => ['nullable', 'string', 'max:50'],
            'test_type' => 'nullable|string|max:255',
            'listening' => 'nullable|numeric',
            'reading' => 'nullable|numeric',
            'writing' => 'nullable|numeric',
            'speaking' => 'nullable|numeric',
            'overall' => 'nullable|numeric',
            'test_expiry' => 'nullable|date',
            'previous_refusal' => 'nullable|in:yes,no',
            'refusal_countries' => 'nullable|array',
            'refusal_countries.*' => 'string|max:255',
            'assigned_counselor_id' => [$counselorRule, 'exists:users,id'],
            'status' => ['nullable', Rule::in(config('crm.customer_statuses', []))],
        ];
    }

    public function messages()
    {
        return [
            'phone.unique' => 'Phone is already registered.',
            'assigned_counselor_id.required' => 'Select a counselor before creating the customer.',
            'agent_id.exists' => 'Select a valid active agent.',
            'discount_code.exists' => 'This discount code is already used or unavailable.',
        ];
    }

    private function qualificationOptions(): array
    {
        if (!Schema::hasTable('qualifications')) {
            return ['10th', '12th', 'graduated', 'master'];
        }

        return \App\Models\Qualification::active()->pluck('name')->all();
    }
}
