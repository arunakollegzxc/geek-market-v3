<?php

namespace App\Services;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaidService
{
    public function connect(Advert $advert, User $moderator, ServiceType $type): AdvertService
    {
        return DB::transaction(function () use ($advert, $moderator, $type) {
            // All service operations and status changes acquire the same parent lock first.
            $advert = Advert::whereKey($advert->id)->lockForUpdate()->firstOrFail();
            if ($advert->status !== AdvertStatus::Published) {
                throw ValidationException::withMessages(['service' => 'Услуги доступны только опубликованным объявлениям.']);
            }
            $now = CarbonImmutable::now();
            $lastEnd = $advert->services()->where('type', $type)->whereNull('disabled_at')->where('ends_at', '>', $now)->max('ends_at');
            $start = $lastEnd ? CarbonImmutable::parse($lastEnd, 'UTC') : $now;
            $tariff = config('services_tariffs.'.$type->value);

            return $advert->services()->create(['type' => $type, 'starts_at' => $start, 'ends_at' => $start->addDays($tariff['days']), 'price' => $tariff['price'], 'connected_by' => $moderator->id]);
        });
    }

    public function disable(Advert $advert, AdvertService $service, User $moderator): void
    {
        DB::transaction(function () use ($advert, $service, $moderator) {
            Advert::whereKey($advert->id)->lockForUpdate()->firstOrFail();
            $service = $advert->services()->whereKey($service->id)->lockForUpdate()->firstOrFail();
            $now = now();
            if ($service->disabled_at || $service->ends_at <= $now) {
                throw ValidationException::withMessages(['service' => 'Услуга уже отключена или истекла.']);
            }
            $advert->services()->where('type', $service->type)->whereNull('disabled_at')
                ->where(fn ($q) => $q->whereKey($service->id)->orWhere('starts_at', '>', $now))
                ->update(['disabled_at' => $now, 'disabled_by' => $moderator->id]);
        });
    }
}
