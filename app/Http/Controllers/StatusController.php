<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatusRequest;
use App\Models\Advert;
use App\Services\AdvertStatusService;

class StatusController extends Controller
{
    public function store(StatusRequest $request, Advert $advert, AdvertStatusService $service)
    {
        $service->change($advert, $request->user(), $request->validated());

        return back()->with('success', 'Статус объявления изменён.');
    }
}
