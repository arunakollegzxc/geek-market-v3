<?php

namespace App\Http\Controllers;

use App\Enums\AdvertStatus;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;

class CategoryController extends Controller
{
    public function index()
    {
        $counts = ['adverts', 'adverts as published_count' => fn ($q) => $q->where('status', AdvertStatus::Published)];
        $categories = Category::whereNull('parent_id')->withCount($counts)->with(['children' => fn ($q) => $q->withCount($counts)->orderBy('name')])->orderBy('name')->paginate(20)->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return $this->form(new Category);
    }

    public function edit(Category $category)
    {
        return $this->form($category);
    }

    private function form(Category $category)
    {
        $parents = Category::whereNull('parent_id')->where('id', '!=', $category->id ?? 0)->orderBy('name')->get();

        return view('categories.form', compact('category', 'parents'));
    }

    public function store(CategoryRequest $request, CategoryService $service)
    {
        $service->save($request->validated());

        return redirect()->route('categories.index')->with('success', 'Категория создана.');
    }

    public function update(CategoryRequest $request, Category $category, CategoryService $service)
    {
        $service->save($request->validated(), $category);

        return redirect()->route('categories.index')->with('success', 'Категория обновлена.');
    }

    public function destroy(Category $category, CategoryService $service)
    {
        $service->delete($category);

        return redirect()->route('categories.index')->with('success', 'Категория удалена.');
    }
}
