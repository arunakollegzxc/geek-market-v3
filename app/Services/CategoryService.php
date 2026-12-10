<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function save(array $data, ?Category $category = null): Category
    {
        return DB::transaction(function () use ($data, $category) {
            // Lock the hierarchy in ID order to serialize edits, moves and deletion.
            Category::orderBy('id')->lockForUpdate()->get(['id']);
            $category = $category ? Category::findOrFail($category->id) : new Category;
            $parent = empty($data['parent_id']) ? null : Category::findOrFail($data['parent_id']);
            if ($parent && ($parent->parent_id || $parent->id === $category->id)) {
                throw ValidationException::withMessages(['parent_id' => 'Допустимы только два уровня без циклов.']);
            }
            if ($category->exists && $category->parent_id != $parent?->id && $category->children()->exists()) {
                throw ValidationException::withMessages(['parent_id' => 'Нельзя переносить категорию с подкатегориями.']);
            }
            if (! $category->exists) {
                $base = Str::slug($data['name'], '-', 'ru') ?: 'category';
                $slug = $base;
                for ($i = 2; Category::where('slug', $slug)->exists(); $i++) {
                    $slug = $base.'-'.$i;
                }
                $category->slug = $slug;
            }
            $category->fill(['name' => $data['name'], 'parent_id' => $parent?->id])->save();

            return $category;
        });
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $category = Category::whereKey($category->id)->lockForUpdate()->firstOrFail();
            $adverts = $category->adverts()->count();
            $children = $category->children()->count();
            if ($adverts || $children) {
                throw ValidationException::withMessages(['category' => "Нельзя удалить: привязано {$adverts} объявлений, {$children} подкатегорий."]);
            }
            $category->delete();
        });
    }
}
