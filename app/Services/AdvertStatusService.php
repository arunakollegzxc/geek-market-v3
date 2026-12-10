<?php

namespace App\Services;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdvertStatusService
{
    public function change(Advert $advert, User $moderator, array $data): void
    {
        DB::transaction(function () use ($advert, $moderator, $data) {
            $locked = Advert::whereKey($advert->id)->lockForUpdate()->firstOrFail();
            if ($locked->status->value !== $data['original_status']) {
                throw ValidationException::withMessages(['status' => 'Статус объявления уже изменён другим модератором']);
            }
            $target = AdvertStatus::from($data['status']);
            if (! in_array($target, $locked->status->transitions(), true)) {
                throw ValidationException::withMessages(['status' => 'Недопустимый переход статуса.']);
            }
            if ($target === AdvertStatus::Published) {
                app(PublicationRule::class)->ensureAllowed($locked);
                $locked->published_at ??= now();
            }
            $from = $locked->status;
            $locked->status = $target;
            $locked->save();
            $locked->history()->create(['moderator_id' => $moderator->id, 'from_status' => $from, 'to_status' => $target, 'reason' => $data['reason'] ?? null, 'created_at' => now()]);
            if ($target === AdvertStatus::Declined && $from === AdvertStatus::Published) {
                $locked->services()->whereNull('disabled_at')->where('ends_at', '>', now())->update(['disabled_at' => now(), 'disabled_by' => $moderator->id]);
            }
        });
    }
}
