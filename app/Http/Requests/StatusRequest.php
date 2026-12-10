<?php

namespace App\Http\Requests;

use App\Enums\AdvertStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('advert'));
    }

    public function rules(): array
    {
        return ['original_status' => ['required', Rule::enum(AdvertStatus::class)], 'status' => ['required', Rule::enum(AdvertStatus::class)], 'reason' => ['nullable', 'string', 'max:5000']];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if ($this->input('status') !== AdvertStatus::Declined->value) {
                return;
            }
            $reason = trim($this->input('reason') ?? '');
            $min = $this->input('original_status') === AdvertStatus::Moderation->value ? 10 : 1;
            if (mb_strlen($reason) < $min) {
                $validator->errors()->add('reason', "Укажите причину отклонения: минимум {$min} символов.");
            }
        }];
    }
}
