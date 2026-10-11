<?php

namespace App\Http\Controllers;

use App\Models\CustomerEntry;
use App\Models\Qualification;
use App\Support\GapYearCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PublicCustomerEntryController extends Controller
{
    public function create()
    {
        return view('customer-entries.public-create', [
            'qualifications' => $this->qualificationOptions(),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->has('qualification_year')) {
            $request->merge([
                'gap_years' => GapYearCalculator::fromPassOutYear($request->input('qualification_year')),
            ]);
        }

        if ($request->has('phone')) {
            $request->merge([
                'phone' => preg_replace('/\s+/', '', $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'passport' => ['nullable', 'string', 'max:100'],
            'total_fees' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_code' => ['nullable', 'string', 'max:100'],
            'dob' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(config('crm.genders'))],
            'marital_status' => ['nullable', Rule::in(config('crm.marital_statuses'))],
            'father_spouse_name' => ['nullable', 'string', 'max:255'],
            'residence_country' => ['nullable', Rule::in(array_keys(config('crm.countries')))],
            'qualification' => ['nullable', 'string', 'max:120', Rule::in($this->qualificationOptions()->all())],
            'qualification_year' => ['nullable', 'integer', 'min:1950', 'max:' . (date('Y') + 1)],
            'gap_years' => ['nullable', Rule::in(config('crm.gap_options'))],
            'score' => ['nullable', 'string', 'max:50'],
            'visa_type' => ['required', Rule::in(config('crm.course_types'))],
            'country' => ['required', Rule::in(config('crm.durations'))],
            'english_test' => ['nullable', Rule::in(['yes', 'no'])],
            'test_type' => ['nullable', 'string', 'max:255'],
            'listening' => ['nullable', 'numeric'],
            'reading' => ['nullable', 'numeric'],
            'writing' => ['nullable', 'numeric'],
            'speaking' => ['nullable', 'numeric'],
            'overall' => ['nullable', 'numeric'],
            'test_expiry' => ['nullable', 'date'],
        ]);

        $validated['english_test'] = $validated['english_test'] ?? 'no';

        CustomerEntry::create($validated);

        return redirect()->route('public.customer-entry.thanks');
    }

    public function thanks()
    {
        return view('customer-entries.thanks');
    }

    private function qualificationOptions()
    {
        if (!Schema::hasTable('qualifications')) {
            return collect(['10th', '12th', 'graduated', 'master']);
        }

        return Qualification::active()->orderBy('name')->pluck('name');
    }
}
