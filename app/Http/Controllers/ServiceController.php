<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Http\Requests\DisableServiceRequest;
use App\Http\Requests\ServiceRequest;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Services\PaidService;

class ServiceController extends Controller
{
    public function store(ServiceRequest $request, Advert $advert, PaidService $service)
    {
        $service->connect($advert, $request->user(), ServiceType::from($request->validated('type')));

        return back()->with('success', 'Услуга подключена или продлена.');
    }

    public function destroy(DisableServiceRequest $request, Advert $advert, AdvertService $advertService, PaidService $service)
    {
        $service->disable($advert, $advertService, $request->user());

        return back()->with('success', 'Услуга и запланированные продления отключены.');
    }
}
