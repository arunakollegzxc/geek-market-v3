<?php

namespace App\Http\Controllers;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\ExportLog;
use App\Models\User;
use Carbon\CarbonImmutable;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $statuses = Advert::selectRaw('status, COUNT(*) total')->groupBy('status')->pluck('total', 'status');
        $roles = User::selectRaw('role, COUNT(*) total')->groupBy('role')->pluck('total', 'role');
        $top = Advert::where('status', AdvertStatus::Published)
            ->selectRaw('adverts.*, views / GREATEST(TIMESTAMPDIFF(DAY, published_at, UTC_TIMESTAMP()), 1) AS views_per_day')
            ->orderByDesc('views_per_day')->orderByDesc('published_at')->orderByDesc('id')->limit(7)->get();
        $active = AdvertService::active()->selectRaw('type, COUNT(*) total')->groupBy('type')->pluck('total', 'type');
        $month = CarbonImmutable::now('Asia/Almaty')->startOfMonth();
        $revenue = AdvertService::where('created_at', '>=', $month->utc())->where('created_at', '<', $month->addMonth()->utc())
            ->selectRaw('type, SUM(price) total')->groupBy('type')->pluck('total', 'type');
        $exports = ExportLog::join('users', 'users.id', '=', 'export_logs.moderator_id')
            ->select('export_logs.*', 'users.name as moderator_name')->orderByDesc('export_logs.id')->limit(5)->get();

        return view('dashboard', compact('statuses', 'roles', 'top', 'active', 'revenue', 'exports'));
    }
}
