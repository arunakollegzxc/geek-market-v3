@extends('layouts.admin')
@section('title', 'Карточка пользователя')
@section('content')
<div class="page-heading">
<div>
<span class="eyebrow">ПОЛЬЗОВАТЕЛЬ #{{ $user->id }}</span>
<h1>{{ $user->name }}</h1>
<p>{{ $user->role->label() }} · Зарегистрирован @localDate($user->created_at)</p>
</div>
<a class="button secondary" href="{{ route('users.index') }}">← К пользователям</a>
</div>
<div class="profile-grid">
<section class="card profile-card">
<span class="avatar large">{{ mb_substr($user->name, 0, 1) }}</span>
<h2>{{ $user->name }}</h2>
<dl>
<dt>Телефон</dt>
<dd>{{ $user->formatted_phone }}</dd>
<dt>Email</dt>
<dd>{{ $user->email }}</dd>
<dt>Роль</dt>
<dd>{{ $user->role->label() }}</dd>
</dl>
</section>
<div class="stats-grid three">@foreach(\App\Enums\AdvertStatus::cases() as $status)
<div class="stat-card">
<x-status :status="$status" />
<strong>{{ $counts[$status->value] ?? 0 }}</strong>
<small>объявлений</small>
</div>
@endforeach
</div>
</div>
<section class="card">
<div class="card-heading">
<h2>Объявления пользователя</h2>
<span class="tag">{{ $adverts->total() }}</span>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>ID</th>
<th>Заголовок</th>
<th>Категория</th>
<th>Цена</th>
<th>Статус</th>
<th>Создано</th>
</tr>
</thead>
<tbody>@forelse($adverts as $advert)
<tr>
<td>#{{ $advert->id }}</td>
<td>
<a class="table-title" href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a>
</td>
<td>{{ $advert->category->full_name }}</td>
<td>{{ number_format($advert->price, 2, '.', ' ') }} ₸</td>
<td>
<x-status :status="$advert->status" />
</td>
<td>@localDate($advert->created_at)</td>
</tr>
@empty
<tr>
<td colspan="6">
<x-empty />
</td>
</tr>
@endforelse
</tbody>
</table>
</div>{{ $adverts->links() }}
</section>
@endsection
