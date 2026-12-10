<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход · Geek Market</title>
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login-body">
<section class="login-story">
<a class="brand" href="{{ url('/') }}">
<span class="brand-icon">G<span>◆</span>
</span>
<span>Geek Market<small>Гик-барахолка</small>
</span>
</a>
<div>
<span class="eyebrow">ПАНЕЛЬ МОДЕРАТОРА</span>
<h1>Большое сообщество.<br>Порядок в деталях.</h1>
<p>Помогайте любимым вещам находить новых владельцев. Управляйте объявлениями, категориями и платными услугами в одном месте.</p>
<div class="login-art">
<span>LEGO</span>
<span>♟</span>
<span>✦</span>
</div>
</div>
<small>Учебный проект · Вариант №3</small>
</section>
<main class="login-panel">
<form class="login-card" method="POST" action="{{ route('login.store') }}">@csrf<span class="eyebrow">С ВОЗВРАЩЕНИЕМ</span>
<h2>Вход в панель</h2>
<p class="muted">Используйте аккаунт модератора.</p>
@if($errors->any())
<div class="alert error" role="alert">{{ $errors->first() }}
</div>
@endif
<label for="login">Email или телефон</label>
<input id="login" name="login" value="{{ old('login') }}" placeholder="moderator@geek.test" required autofocus autocomplete="username" maxlength="255">
<label for="password">Пароль</label>
<input id="password" type="password" name="password" placeholder="Введите пароль" required autocomplete="current-password" maxlength="255">
<button class="button full">Войти в панель <span>→</span>
</button>
<p class="login-note">Доступ открыт только модераторам платформы.<br>После 4 неудачных попыток — блокировка на 5 минут.</p>
</form>
</main>
</body>
</html>
