<?php

namespace App\Http\Requests\Api;

use App\Models\Shop;
use App\Models\ShopInvestor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateShopInvestorRequest extends FormRequest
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
        /** @var ShopInvestor|null $investor */
        $investor = $this->route('investor');
        $effectiveType = $this->input('payout_type', $investor?->payout_type);

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'user_id' => ['sometimes', 'nullable', 'exists:users,id'],
            'payout_type' => ['sometimes', 'required', Rule::in(['percentage', 'fixed_amount'])],
            'payout_value' => [
                'sometimes',
                'required',
                'numeric',
                'min:0.01',
                function (string $attribute, mixed $value, \Closure $fail) use ($effectiveType): void {
                    if ($effectiveType === 'percentage' && ((float) $value < 0 || (float) $value > 100)) {
                        $fail('The percentage must be between 0 and 100.');
                    }
                },
            ],
            'status' => ['sometimes', 'required', Rule::in(['active', 'inactive'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Shop|null $shop */
            $shop = $this->route('shop');
            /** @var ShopInvestor|null $investor */
            $investor = $this->route('investor');

            if (! $shop instanceof Shop || ! $investor instanceof ShopInvestor) {
                return;
            }

            $effectiveType = $this->input('payout_type', $investor->payout_type);
            $effectiveStatus = $this->input('status', $investor->status);
            $effectiveValue = (float) $this->input('payout_value', $investor->payout_value);

            if ($effectiveType !== 'percentage' || $effectiveStatus !== 'active') {
                return;
            }

            if ($effectiveValue > 100) {
                $validator->errors()->add('payout_value', 'The percentage must be between 0 and 100.');

                return;
            }

            $otherActivePercentage = (float) $shop->investors()
                ->whereKeyNot($investor->id)
                ->where('status', 'active')
                ->where('payout_type', 'percentage')
                ->sum('payout_value');

            if (($otherActivePercentage + $effectiveValue) > 100) {
                $validator->errors()->add('payout_value', 'Total active percentage payouts across investors cannot exceed 100%.');
            }
        });
    }
}
