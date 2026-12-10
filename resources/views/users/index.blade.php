@extends('layouts.admin')
@section('title', 'Пользователи')
@section('content')
<div class="page-heading">
<div>
<span class="eyebrow">СООБЩЕСТВО</span>
<h1>Пользователи <span class="heading-count">{{ $users->total() }}</span>
</h1>
<p>Профили участников и их объявления.</p>
</div>
</div>
<section class="card">
<form class="filter-bar" method="GET">
<div class="grow">
<label for="q">Точный поиск по ID, телефону или email</label>
<input id="q" name="q" placeholder="Например, +7 (700) 000-00-02" value="{{ request('q') }}" maxlength="255">
</div>
<div>
<label for="direction">Опубликованные объявления</label>
<select id="direction" name="direction">
<option value="desc" @selected(request('direction') !== 'asc')>Сначала больше</option>
<option value="asc" @selected(request('direction') === 'asc')>Сначала меньше</option>
</select>
</div>
<button class="button">Найти</button>
<a class="button secondary" href="{{ route('users.index') }}">Сбросить</a>
</form>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>ID</th>
<th>Пользователь</th>
<th>Телефон</th>
<th>Email</th>
<th>Роль</th>
<th class="numeric">Опубликовано</th>
<th>Регистрация</th>
</tr>
</thead>
<tbody>@forelse($users as $user)
<tr>
<td class="muted">#{{ $user->id }}</td>
<td>
<a class="table-title" href="{{ route('users.show', $user) }}">{{ $user->name }}</a>
</td>
<td class="nowrap">{{ $user->formatted_phone }}</td>
<td>{{ $user->email }}</td>
<td>
<span class="tag">{{ $user->role->label() }}</span>
</td>
<td class="numeric">{{ $user->published_count }}</td>
<td>@localDate($user->created_at)</td>
</tr>
@empty
<tr>
<td colspan="7">
<x-empty />
</td>
</tr>
@endforelse
</tbody>
</table>
</div>{{ $users->links() }}
</section>
@endsection
