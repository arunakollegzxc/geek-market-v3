@extends('layouts.admin')
@section('title', 'Категории')
@section('content')
<div class="page-heading">
<div>
<span class="eyebrow">СТРУКТУРА КАТАЛОГА</span>
<h1>Категории</h1>
<p>Два уровня, понятная навигация и порядок в коллекциях.</p>
</div>
<a class="button" href="{{ route('categories.create') }}">＋ Добавить категорию</a>
</div>
<section class="card">
<div class="card-heading">
<h2>Дерево категорий</h2>
<span class="tag">{{ $categories->total() }} корневых</span>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>ID</th>
<th>Название</th>
<th>Slug</th>
<th class="numeric">Опубликовано</th>
<th class="numeric">Всего</th>
<th>Действия</th>
</tr>
</thead>
<tbody>
@forelse($categories as $root)
@php($published = $root->published_count + $root->children->sum('published_count'))
@php($total = $root->adverts_count + $root->children->sum('adverts_count'))
<tr class="root-row">
<td>{{ $root->id }}</td>
<td>
<strong>▤ {{ $root->name }}</strong>
</td>
<td>
<code>{{ $root->slug }}</code>
</td>
<td class="numeric">{{ $published }}</td>
<td class="numeric">{{ $total }}</td>
<td>@include('categories.actions', ['category' => $root])</td>
</tr>
@foreach($root->children as $child)
<tr>
<td>{{ $child->id }}</td>
<td class="child-name">
<span>└</span> {{ $child->name }}</td>
<td>
<code>{{ $child->slug }}</code>
</td>
<td class="numeric">{{ $child->published_count }}</td>
<td class="numeric">{{ $child->adverts_count }}</td>
<td>@include('categories.actions', ['category' => $child])</td>
</tr>
@endforeach
@empty
<tr>
<td colspan="6">
<x-empty message="Добавьте первую корневую категорию." />
</td>
</tr>
@endforelse
</tbody>
</table>
</div>{{ $categories->links() }}
</section>
@endsection
