<?php

namespace App\Http\Requests\Api;

use App\Models\Plan;
use App\Models\Shop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionPaymentRequest extends FormRequest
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
        $targetPlan = null;

        if ($this->filled('plan_id')) {
            $targetPlan = Plan::query()->find($this->input('plan_id'));
        } else {
            $shop = $this->route('shop');
            if ($shop instanceof Shop) {
                $targetPlan = $shop->subscriptions()->with('plan')->latest('id')->first()?->plan;
            }
        }

        $isFreeOrTrial = $targetPlan !== null && ($targetPlan->is_trial || (float) $targetPlan->price <= 0);

        $paymentMethodRules = [
            $isFreeOrTrial ? 'nullable' : 'required',
            Rule::in(['cash', 'ibft']),
        ];

        $screenshotRules = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        if (! $isFreeOrTrial) {
            $screenshotRules[] = 'required_if:payment_method,ibft';
        }

        return [
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'payment_method' => $paymentMethodRules,
            'reference_no' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_screenshot' => $screenshotRules,
        ];
    }
}
