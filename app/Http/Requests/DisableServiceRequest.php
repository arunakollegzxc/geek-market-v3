<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DisableServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('advert'));
    }

    public function rules(): array
    {
        return [];
    }
}
