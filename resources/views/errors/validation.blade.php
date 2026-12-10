@extends('layouts.admin')
@section('title', 'Изменение не выполнено')
@section('content')
<div class="page-heading">
<div>
<h1>Изменение не выполнено</h1>
<p>Объявление сохранено без изменений.</p>
</div>
</div>
<section class="card detail-card">
<div class="alert error" role="alert">@foreach($messages as $fieldMessages)@foreach($fieldMessages as $message)<p>{{ $message }}</p>
@endforeach
@endforeach
</div>
<a class="button" href="{{ route('adverts.show', $advert) }}">Вернуться к объявлению</a>
</section>
@endsection
