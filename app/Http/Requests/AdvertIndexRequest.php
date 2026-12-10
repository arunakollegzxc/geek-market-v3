<?php

namespace App\Http\Requests;

use App\Enums\AdvertStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvertIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status') && is_string($this->status)) {
            $this->merge(['status' => [$this->status]]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'array'], 'status.*' => [Rule::enum(AdvertStatus::class)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'price_to' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', ...($this->filled('price_from') ? ['gte:price_from'] : [])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
            'paid' => ['nullable', 'boolean'], 'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['created_at', 'price', 'views'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
