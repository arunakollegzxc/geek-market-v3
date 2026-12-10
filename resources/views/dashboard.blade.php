@extends('layouts.admin')
@section('title', 'Главная')
@section('content')
<div class="page-heading">
<div>
<span class="eyebrow">ОБЗОР ПЛАТФОРМЫ</span>
<h1>Здравствуйте, {{ auth()->user()->name }} <span class="wave">✦</span>
</h1>
<p>Всё, что происходит на Гик-барахолке, — в одном месте.</p>
</div>
<span class="date-chip">{{ now('Asia/Almaty')->format('d.m.Y') }}</span>
</div>
<div class="stats-grid">@foreach(\App\Enums\AdvertStatus::cases() as $status)<a href="{{ route('adverts.index', ['status' => [$status->value]]) }}" class="stat-card">
<div class="stat-top">
<span>{{ $status->label() }}</span>
<span class="stat-symbol {{ $status->value }}">{{ $status->icon() }}</span>
</div>
<strong>{{ number_format($statuses[$status->value] ?? 0, 0, '.', ' ') }}</strong>
<small>объявлений <span>Перейти →</span>
</small>
</a>
@endforeach
<a class="stat-card dark" href="{{ route('users.index') }}">
<div class="stat-top">
<span>Пользователи</span>
<span>♙</span>
</div>
<strong>{{ number_format($roles[\App\Enums\Role::User->value] ?? 0, 0, '.', ' ') }}</strong>
<small>Модераторов: {{ $roles[\App\Enums\Role::Moderator->value] ?? 0 }} <span>Открыть →</span>
</small>
</a>
</div>
<div class="dashboard-columns">
<section class="card">
<div class="card-heading">
<div>
<h2>Популярное за сутки</h2>
<p>Топ 7 опубликованных объявлений</p>
</div>
<span class="tag">По просмотрам / сутки</span>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>#</th>
<th>Объявление</th>
<th class="numeric">Просмотров / сутки</th>
<th class="numeric">Всего</th>
</tr>
</thead>
<tbody>@forelse($top as $item)
<tr>
<td>
<span class="rank">{{ $loop->iteration }}</span>
</td>
<td>
<a class="table-title" href="{{ route('adverts.show', $item) }}">{{ $item->title }}</a>
<small class="muted">Публикация @localDate($item->published_at)</small>
</td>
<td class="numeric">
<strong>{{ number_format($item->views_per_day, 2, '.', ' ') }}</strong>
</td>
<td class="numeric muted">{{ $item->views }}</td>
</tr>
@empty
<tr>
<td colspan="4">
<x-empty />
</td>
</tr>
@endforelse
</tbody>
</table>
</div>
</section>
<section class="card">
<div class="card-heading">
<div>
<h2>Платные услуги</h2>
<p>Выручка за {{ now('Asia/Almaty')->format('m.Y') }}</p>
</div>
</div>
<div class="services-summary">@foreach(\App\Enums\ServiceType::cases() as $type)
<div class="service-summary">
<span class="service-icon service-{{ $type->value }}">{{ $type->icon() }}</span>
<div>
<strong>{{ $type->label() }}</strong>
<small>{{ $active[$type->value] ?? 0 }} активно сейчас</small>
</div>
<strong>{{ number_format($revenue[$type->value] ?? 0, 0, '.', ' ') }} ₸</strong>
</div>
@endforeach
</div>
<div class="card-note">Выручка учитывается по дате подключения услуги, включая запланированные продления.
</div>
</section>
</div>
<section class="card">
<div class="card-heading">
<div>
<h2>Последние выгрузки</h2>
<p>Журнал экспорта объявлений</p>
</div>
<a class="text-link" href="{{ route('adverts.index') }}">К объявлениям →</a>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Дата</th>
<th>Модератор</th>
<th>Фильтры и сортировка</th>
<th class="numeric">Строк</th>
</tr>
</thead>
<tbody>@forelse($exports as $log)
<tr>
<td>@localDate($log->created_at)</td>
<td>{{ $log->moderator_name }}</td>
<td>
<code>{{ json_encode($log->filters, JSON_UNESCAPED_UNICODE) }}</code>
</td>
<td class="numeric">{{ $log->row_count }}</td>
</tr>
@empty
<tr>
<td colspan="4">
<x-empty message="Здесь появятся последние пять выполненных экспортов." />
</td>
</tr>
@endforelse
</tbody>
</table>
</div>
</section>
@endsection
