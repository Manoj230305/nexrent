<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isApprovedActiveOwner() ?? false;
    }

    public function rules(): array
    {
        $tenant = $this->route('tenant');
        $isVacated = $tenant && $tenant->status === 'Vacated';
        $ownerId = $this->user()->ownerAccountId();

        $endDateRules = ['nullable', 'date'];
        if ($this->filled('start_date')) {
            $endDateRules[] = 'after_or_equal:start_date';
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['nullable', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'address' => ['nullable', 'string', 'min:6', 'max:500'],
            'property_id' => [
                $isVacated ? 'nullable' : 'required',
                'integer',
                Rule::exists('properties', 'id')->where(fn ($q) => $q->where('owner_id', $ownerId)->whereNull('archived_at')),
            ],
            'booking_request_id' => [
                'nullable',
                'integer',
                Rule::exists('booking_requests', 'id')->where('owner_id', $ownerId),
            ],
            'monthly_rent' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'security_deposit' => ['required', 'numeric', 'min:0', 'max:50000000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => $endDateRules,
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
        ];
    }
}
