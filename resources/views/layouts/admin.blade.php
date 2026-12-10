<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Обзор') · Geek Market</title>
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
<script src="{{ asset('js/admin.js') }}" defer>
</script>
</head>
<body>
<header class="header">
<a class="brand" href="{{ route('dashboard') }}">
<span class="brand-icon">G<span>◆</span>
</span>
<span>Geek Market<small>Гик-барахолка</small>
</span>
</a>
<nav aria-label="Основная навигация">@foreach(['dashboard' => 'Главная', 'categories.index' => 'Категории', 'adverts.index' => 'Объявления', 'users.index' => 'Пользователи'] as $route => $label)<a class="{{ request()->routeIs(explode('.', $route)[0].'*') ? 'selected' : '' }}" href="{{ route($route) }}">{{ $label }} @if($route === 'adverts.index')<span class="nav-count">{{ $moderationCount }}</span>
@endif
</a>
@endforeach
</nav>
<div class="account">
<span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
<span>{{ auth()->user()->name }}<small>Модератор</small>
</span>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-button" title="Выйти" aria-label="Выйти">
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
<path d="M9 4H4v16h5M14 8l4 4-4 4M8 12h12"/>
</svg>
</button>
</form>
</div>
</header>
<main class="container">
<div class="breadcrumb">Панель модератора <span>/</span> @yield('title', 'Обзор')
</div>
@if(session('success'))
<div class="alert success" role="status">{{ session('success') }}
</div>
@endif
@if($errors->any())
<div class="alert error" role="alert">
<strong>Проверьте введённые данные</strong>
<ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>
@endforeach
</ul>
</div>
@endif
@yield('content')
</main>
<footer>Geek Market <span>Учебный проект · Вариант №3</span>
<span>Время: Asia/Almaty</span>
</footer>
<dialog id="photo-dialog">
<button type="button" class="close-dialog" aria-label="Закрыть">×</button>
<img alt="Увеличенная фотография объявления">
</dialog>
</body>
</html>
