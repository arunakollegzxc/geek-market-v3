<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Support\LoginNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request)
    {
        $login = LoginNormalizer::login($request->validated('login'));
        $key = 'login:'.hash('sha256', $login.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 4)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['login' => sprintf('Вход заблокирован. Повторите через %d мин %02d сек.', intdiv($seconds, 60), $seconds % 60)]);
        }
        $field = LoginNormalizer::phone($login) ? 'phone' : 'email';
        $user = User::where($field, $login)->first();
        // Always do a password check, including for an unknown account.
        $valid = Hash::check($request->validated('password'), $user?->password ?? '$2y$12$.hemSHV0X6VNcNfDg5zjF.HSpE9hIYK8y0bHNzwd.g8NqJCug8ZgC');
        if (! $user || ! $valid || $user->role !== Role::Moderator) {
            // The five-minute lock starts at the fourth failure, not the first.
            RateLimiter::hit($key, 300);
            if (RateLimiter::attempts($key) === 4) {
                RateLimiter::clear($key);
                for ($i = 0; $i < 4; $i++) {
                    RateLimiter::hit($key, 300);
                }
            }
            throw ValidationException::withMessages(['login' => 'Неверный логин или пароль']);
        }
        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
