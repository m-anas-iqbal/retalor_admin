<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $startTime = $this->input('start_time');
        $endTime = $this->input('end_time');

        $this->merge([
            'start_time' => ($startTime === null || $startTime === '') ? '09:00' : $startTime,
            'end_time' => ($endTime === null || $endTime === '') ? '21:00' : $endTime,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'sale_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'sales' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
        ];
    }
}
