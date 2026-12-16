<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $endsAtRules = ['nullable', 'date'];
        if ($this->filled('starts_at')) {
            $endsAtRules[] = 'after_or_equal:starts_at';
        }

        return [
            'shop_id' => ['required', 'exists:shops,id'],
            'plan_id' => ['required', 'exists:plans,id'],
            'status' => ['required', Rule::in(['pending', 'trial', 'active', 'expired', 'cancelled'])],
            'price' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => $endsAtRules,
            'trial_ends_at' => ['nullable', 'date'],
            'subscribed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
