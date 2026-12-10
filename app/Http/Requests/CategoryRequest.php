<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('categories')->where('parent_key', $this->input('parent_id') ?: 0)->ignore($this->route('category')?->id)],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $category = $this->route('category');
            if (! $category instanceof Category) {
                return;
            }
            if ((string) $this->parent_id === (string) $category->id) {
                $validator->errors()->add('parent_id', 'Категория не может быть собственным родителем.');
            }
            if (($this->input('parent_id') ?: null) != $category->parent_id && $category->children()->exists()) {
                $validator->errors()->add('parent_id', 'Нельзя переносить категорию с подкатегориями.');
            }
        }];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Название уже существует у этого родителя.', 'parent_id.exists' => 'Родителем может быть только корневая категория.'];
    }
}
