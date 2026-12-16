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
        $saleDate = $this->input('sale_date');
        $startDate = $this->input('start_date');
        $endDate = $this->input('end_date');
        $startTime = $this->input('start_time');
        $endTime = $this->input('end_time');

        $resolvedStartDate = ($startDate === null || $startDate === '')
            ? (($saleDate === null || $saleDate === '') ? today()->toDateString() : $saleDate)
            : $startDate;

        $resolvedEndDate = ($endDate === null || $endDate === '')
            ? $resolvedStartDate
            : $endDate;

        $resolvedSaleDate = ($saleDate === null || $saleDate === '')
            ? $resolvedStartDate
            : $saleDate;

        $this->merge([
            'sale_date' => $resolvedSaleDate,
            'start_date' => $resolvedStartDate,
            'end_date' => $resolvedEndDate,
            'start_time' => ($startTime === null || $startTime === '') ? '09:00' : $startTime,
            'end_time' => ($endTime === null || $endTime === '') ? '21:00' : $endTime,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $sameDay = $this->input('start_date') === $this->input('end_date');
        $endTimeRules = ['nullable', 'date_format:H:i'];

        if ($sameDay) {
            $endTimeRules[] = 'after:start_time';
        }

        return [
            'sale_date' => ['required', 'date'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => $endTimeRules,
            'sales' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
        ];
    }
}
