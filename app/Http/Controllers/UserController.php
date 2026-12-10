<?php

namespace App\Http\Controllers;

use App\Enums\AdvertStatus;
use App\Http\Requests\UserIndexRequest;
use App\Models\User;
use App\Support\LoginNormalizer;

class UserController extends Controller
{
    public function index(UserIndexRequest $request)
    {
        $query = User::withCount(['adverts as published_count' => fn ($q) => $q->where('status', AdvertStatus::Published)]);
        if ($search = trim($request->validated('q') ?? '')) {
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(email) = ?', [mb_strtolower($search)]);
                if (ctype_digit($search) && strlen($search) < 19) {
                    $q->orWhere('id', (int) $search);
                }
                if ($phone = LoginNormalizer::phone($search)) {
                    $q->orWhere('phone', $phone);
                }
            });
        }
        $users = $query->orderBy('published_count', $request->validated('direction') ?? 'desc')->orderBy('id')->paginate(20)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function show(User $user)
    {
        $counts = $user->adverts()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $adverts = $user->adverts()->with('category.parent')->latest('id')->paginate(20)->withQueryString();

        return view('users.show', compact('user', 'counts', 'adverts'));
    }
}
