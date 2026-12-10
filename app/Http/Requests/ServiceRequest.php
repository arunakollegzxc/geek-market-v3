<?php

namespace App\Http\Requests;

use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('advert'));
    }

    public function rules(): array
    {
        return ['type' => ['required', Rule::enum(ServiceType::class)]];
    }
}
