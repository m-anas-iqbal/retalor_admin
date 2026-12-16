<?php

namespace App\Http\Requests\Api;

use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $plan = $this->filled('plan_id') ? Plan::query()->find($this->input('plan_id')) : null;
        $isFreeOrTrial = $plan !== null && ($plan->is_trial || (float) $plan->price <= 0);

        $paymentMethodRules = [
            $isFreeOrTrial ? 'nullable' : 'required',
            Rule::in(['cash', 'ibft']),
        ];

        $screenshotRules = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        if (! $isFreeOrTrial) {
            $screenshotRules[] = 'required_if:payment_method,ibft';
        }

        return [
            'shop.name' => ['required', 'string', 'max:255'],
            'shop.slug' => ['nullable', 'string', 'max:255', 'alpha_dash:ascii', 'unique:shops,slug'],
            'shop.email' => ['nullable', 'email', 'max:255'],
            'shop.phone' => ['nullable', 'string', 'max:30'],
            'shop.address' => ['nullable', 'string', 'max:255'],
            'shop.city' => ['nullable', 'string', 'max:100'],
            'shop.shop_type_id' => ['nullable', 'integer', 'exists:shop_types,id'],
            'shop_type_id' => ['nullable', 'integer', 'exists:shop_types,id'],
            'import_starter_catalog' => ['nullable', 'boolean'],
            'owner.name' => ['required', 'string', 'max:255'],
            'owner.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner.password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_id' => ['required', 'exists:plans,id'],
            'payment_method' => $paymentMethodRules,
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
            'payment_screenshot' => $screenshotRules,
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
