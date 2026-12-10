@extends('layouts.admin')
@section('title', 'Карточка объявления')
@section('content')
<div class="page-heading">
<div>
<span class="eyebrow">ОБЪЯВЛЕНИЕ #{{ $advert->id }}</span>
<h1>{{ $advert->title }}</h1>
<p>{{ $advert->category->full_name }}</p>
</div>
<a class="button secondary" href="{{ route('adverts.index') }}">← К объявлениям</a>
</div>
<div class="details-grid">
<div>
<section class="card detail-card">
<div class="detail-top">
<strong class="price">{{ bccomp($advert->price, '0', 2) === 0 ? 'Бесплатно' : number_format($advert->price, 2, '.', ' ').' ₸' }}</strong>
<x-status :status="$advert->status" />
</div>
<div class="photo-grid">@forelse($advert->photos as $photo)<button class="photo-button" type="button" data-photo="{{ asset($photo->path) }}">
<img src="{{ asset($photo->path) }}" alt="Фото {{ $loop->iteration }}: {{ $advert->title }}" loading="lazy">
</button>
@empty
<img src="{{ asset('images/placeholder.svg') }}" alt="Фото отсутствует">
@endforelse
</div>
<h2>Описание</h2>
<p class="description">{{ $advert->description }}</p>
<div class="metadata">
<span>◉ {{ $advert->views }} просмотров</span>
<span>Создано: @localDate($advert->created_at)</span>
<span>Опубликовано: @localDate($advert->published_at)</span>
</div>
</section>
<section class="card">
<div class="card-heading">
<h2>Платные услуги</h2>
<span class="tag">{{ $services->total() }}</span>
</div>
@if($advert->status === \App\Enums\AdvertStatus::Published)
<form class="service-form" method="POST" action="{{ route('adverts.services.store', $advert) }}">@csrf<label for="type">Подключить или продлить</label>
<select name="type" id="type">@foreach(\App\Enums\ServiceType::cases() as $type)@php($tariff = config('services_tariffs.'.$type->value))<option value="{{ $type->value }}">{{ $type->label() }} · {{ $tariff['days'] }} дн. · {{ $tariff['price'] }} ₸</option>
@endforeach
</select>
<button class="button">Подключить</button>
</form>
@else
<div class="card-note">Подключение доступно только опубликованным объявлениям.
</div>
@endif
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Услуга / цена</th>
<th>Период действия</th>
<th>Состояние</th>
<th>Подключил</th>
<th>
</th>
</tr>
</thead>
<tbody>@forelse($services as $service)
<tr>
<td>
<span class="badge service-{{ $service->type->value }}">{{ $service->type->label() }}</span>
<small>{{ $service->price }} ₸</small>
</td>
<td>
<small>@localDate($service->starts_at)<br>@localDate($service->ends_at)</small>
</td>
<td>{{ $service->state() }}@if($service->disabled_at)<small class="muted">@localDate($service->disabled_at)<br>{{ $service->disabler?->name }}</small>
@endif
</td>
<td>{{ $service->connector->name }}</td>
<td>@if(! $service->disabled_at && $service->ends_at->isFuture())
<form method="POST" action="{{ route('adverts.services.disable', [$advert, $service]) }}" data-confirm="Отключить услугу и отменить запланированные продления этого типа?">@csrf<button class="text-button danger">Отключить</button>
</form>
@endif
</td>
</tr>
@empty
<tr>
<td colspan="5">
<x-empty message="У этого объявления ещё нет платных услуг." />
</td>
</tr>
@endforelse
</tbody>
</table>
</div>{{ $services->links() }}
</section>
<section class="card">
<div class="card-heading">
<h2>История статусов</h2>
</div>
<div class="history">@forelse($history as $entry)<article>
<span class="history-dot">
</span>
<div>
<strong>{{ $entry->from_status->label() }} → {{ $entry->to_status->label() }}</strong>
<small>{{ $entry->moderator->name }} · @localDate($entry->created_at)</small>@if($entry->reason)<p>{{ $entry->reason }}</p>
@endif
</div>
</article>
@empty
<x-empty message="Статус объявления ещё не менялся." />
@endforelse
</div>{{ $history->links() }}
</section>
</div>
<aside>
<section class="card detail-card">
<h2>Модерация</h2>
<p class="muted">Доступные действия для текущего статуса.</p>
@if($publicationError && $advert->status === \App\Enums\AdvertStatus::Moderation)
<div class="alert warning">{{ $publicationError }}
</div>
@endif
@forelse($advert->status->transitions() as $target)
<form class="status-form" method="POST" action="{{ route('adverts.status', $advert) }}">@csrf<input type="hidden" name="original_status" value="{{ $advert->status->value }}">
<input type="hidden" name="status" value="{{ $target->value }}">
@if($target === \App\Enums\AdvertStatus::Declined)<label for="reason">Причина отклонения</label>
<textarea id="reason" name="reason" rows="4" required minlength="{{ $advert->status === \App\Enums\AdvertStatus::Moderation ? 10 : 1 }}" maxlength="5000" placeholder="Объясните причину автору">{{ old('reason') }}</textarea>
<button class="button danger-button full">Отклонить</button>
@else
<button class="button full" @disabled($publicationError)>✓ Опубликовать</button>
@endif
</form>
@empty
<div class="info-box">Для отклонённого объявления переходы недоступны.
</div>
@endforelse
</section>
<section class="card detail-card">
<h2>Автор объявления</h2>
<div class="author">
<span class="avatar large">{{ mb_substr($advert->user->name, 0, 1) }}</span>
<div>
<a class="table-title" href="{{ route('users.show', $advert->user) }}">{{ $advert->user->name }}</a>
<small class="muted">Пользователь #{{ $advert->user->id }}</small>
</div>
</div>
<dl>
<dt>Телефон</dt>
<dd>{{ $advert->user->formatted_phone }}</dd>
<dt>Email</dt>
<dd>{{ $advert->user->email }}</dd>
</dl>
<div class="author-counts">@foreach(\App\Enums\AdvertStatus::cases() as $status)
<div>
<span>{{ $status->label() }}</span>
<strong>{{ $counts[$status->value] ?? 0 }}</strong>
</div>
@endforeach
</div>
<a class="text-link" href="{{ route('users.show', $advert->user) }}">Открыть профиль →</a>
</section>
</aside>
</div>
@endsection
