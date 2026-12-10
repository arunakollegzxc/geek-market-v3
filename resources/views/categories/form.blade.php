@extends('layouts.admin')
@section('title', $category->exists ? 'Редактирование категории' : 'Новая категория')
@section('content')
<div class="page-heading">
<div>
<h1>@yield('title')</h1>
<p>Название уникально в пределах одного родителя.</p>
</div>
<a class="button secondary" href="{{ route('categories.index') }}">← К категориям</a>
</div>
<form class="card form-card" method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">@csrf @if($category->exists) @method('PUT') 
@endif
<label for="name">Название</label>
<input id="name" name="name" value="{{ old('name', $category->name) }}" maxlength="150" required>
<label for="parent_id">Родительская категория</label>
<select id="parent_id" name="parent_id">
<option value="">Корневая категория</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }}</option>
@endforeach
</select>
<p class="muted">Подкатегория не может содержать другие подкатегории. Категорию с дочерними записями переносить нельзя.</p>
@if($category->exists)
<div class="info-box">Slug: <code>{{ $category->slug }}</code>. При переименовании остаётся прежним.
</div>
@else
<div class="info-box">Slug будет создан автоматически с транслитерацией.
</div>
@endif
<div class="form-actions">
<button class="button">Сохранить категорию</button>
<a class="button secondary" href="{{ route('categories.index') }}">Отмена</a>
</div>
</form>
@endsection
