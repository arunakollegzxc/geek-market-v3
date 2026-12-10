@extends('layouts.admin')
@section('title', 'Объявления')
@section('content')
<div class="page-heading">
<div>
<span class="eyebrow">КАТАЛОГ ПЛАТФОРМЫ</span>
<h1>Объявления <span class="heading-count">{{ number_format($adverts->total(), 0, '.', ' ') }}</span>
</h1>
<p>Проверяйте публикации и помогайте сообществу находить своё.</p>
</div>
<a class="button" href="{{ route('adverts.export', request()->except('page')) }}">
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
<path d="M12 3v12m-4-4 4 4 4-4M4 16v5h16v-5"/>
</svg> Экспорт CSV</a>
</div>
<section class="card">
<form class="filters" method="GET" action="{{ route('adverts.index') }}">
<div class="filter-search">
<label for="q">Поиск по объявлению</label>
<input id="q" name="q" value="{{ request('q') }}" placeholder="Заголовок, описание, категория или автор…" maxlength="255">
</div>
<fieldset class="status-filters">
<legend>Статус</legend>@foreach(\App\Enums\AdvertStatus::cases() as $status)<label class="check-chip">
<input type="checkbox" name="status[]" value="{{ $status->value }}" @checked(in_array($status->value, (array) request('status', [])))>{{ $status->label() }}</label>
@endforeach
</fieldset>
<div class="filter-grid">
<div>
<label for="category_id">Категория</label>
<select name="category_id" id="category_id">
<option value="">Все категории</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>
@endforeach
</select>
</div>
<div>
<label for="price_from">Цена от, ₸</label>
<input id="price_from" type="number" min="0" step="0.01" name="price_from" value="{{ request('price_from') }}" placeholder="0">
</div>
<div>
<label for="price_to">Цена до, ₸</label>
<input id="price_to" type="number" min="0" step="0.01" name="price_to" value="{{ request('price_to') }}" placeholder="Без ограничений">
</div>
<div>
<label for="date_from">Создано с</label>
<input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}">
</div>
<div>
<label for="date_to">Создано по</label>
<input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}">
</div>
</div>
<div class="filter-bottom">
<label class="checkbox">
<input type="checkbox" name="paid" value="1" @checked(request('paid'))> Только с активными услугами</label>
<div class="sort-controls">
<label for="sort">Сортировка</label>
<select id="sort" name="sort">@foreach(['created_at'=>'Дата создания', 'price'=>'Цена', 'views'=>'Просмотры'] as $field=>$label)<option value="{{ $field }}" @selected(request('sort', 'created_at') === $field)>{{ $label }}</option>
@endforeach
</select>
<select name="direction" aria-label="Направление сортировки">
<option value="desc" @selected(request('direction', 'desc') === 'desc')>По убыванию ↓</option>
<option value="asc" @selected(request('direction') === 'asc')>По возрастанию ↑</option>
</select>
</div>
<a class="text-link" href="{{ route('adverts.index') }}">Сбросить</a>
<button class="button">Применить</button>
</div>
</form>
<div class="table-wrap">
<table class="adverts-table">
<thead>
<tr>
<th>ID</th>
<th>Объявление</th>
<th>Категория</th>
<th class="numeric">Цена</th>
<th>Автор</th>
<th>Статус</th>
<th class="numeric">Просмотры</th>
<th>Создано</th>
</tr>
</thead>
<tbody>@forelse($adverts as $advert)
<tr>
<td class="muted">#{{ $advert->id }}</td>
<td>
<div class="advert-cell">
<img class="thumbnail" src="{{ asset($advert->first_photo_path ?? 'images/placeholder.svg') }}" alt="" loading="lazy">
<div>
<a class="table-title" href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a>
<div class="service-badges">@foreach($advert->activeServices->unique('type') as $service)<span class="badge service-{{ $service->type->value }}">{{ $service->type->label() }}</span>
@endforeach
</div>
</div>
</div>
</td>
<td class="muted">{{ $advert->category->full_name }}</td>
<td class="numeric nowrap">
<strong>{{ bccomp($advert->price, '0', 2) === 0 ? 'Бесплатно' : number_format($advert->price, 2, '.', ' ').' ₸' }}</strong>
</td>
<td>
<a href="{{ route('users.show', $advert->user) }}">{{ $advert->user->name }}</a>
</td>
<td>
<x-status :status="$advert->status" />
</td>
<td class="numeric">{{ number_format($advert->views, 0, '.', ' ') }}</td>
<td class="nowrap">@localDate($advert->created_at)</td>
</tr>
@empty
<tr>
<td colspan="8">
<x-empty />
</td>
</tr>
@endforelse
</tbody>
</table>
</div>{{ $adverts->links() }}
</section>
@endsection
