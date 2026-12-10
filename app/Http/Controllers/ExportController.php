<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdvertIndexRequest;
use App\Services\AdvertExportService;

class ExportController extends Controller
{
    public function __invoke(AdvertIndexRequest $request, AdvertExportService $service)
    {
        if (app()->bound('debugbar')) {
            app('debugbar')->disable();
        }

        return $service->download($request->validated(), $request->user());
    }
}
