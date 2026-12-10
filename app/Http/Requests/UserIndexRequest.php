<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:255'], 'direction' => ['nullable', Rule::in(['asc', 'desc'])]];
    }
}
