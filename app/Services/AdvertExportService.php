<?php

namespace App\Services;

use App\Models\ExportLog;
use App\Models\User;
use App\Queries\AdvertQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AdvertExportService
{
    public function download(array $filters, User $moderator)
    {
        $filename = 'export_adverts_'.now('Asia/Almaty')->format('Y-m-d_H-i').'.csv';

        return response()->streamDownload(function () use ($filters, $moderator) {
            DB::connection()->disableQueryLog();
            $stream = fopen('php://output', 'wb');
            $count = 0;
            $at = CarbonImmutable::now();
            try {
                // A repeatable-read snapshot keeps keyset ordering stable during concurrent edits.
                DB::transaction(function () use ($filters, $moderator, $stream, &$count, $at) {
                    fwrite($stream, "\xEF\xBB\xBF");
                    fputcsv($stream, ['ID', 'Заголовок', 'Категория', 'Цена', 'Статус', 'Телефон автора', 'Email автора', 'Текст объявления', 'Дата публикации', 'Активные услуги'], ';', '"', '');
                    $field = $filters['sort'] ?? 'created_at';
                    $operator = ($filters['direction'] ?? 'desc') === 'asc' ? '>' : '<';
                    $lastValue = null;
                    $lastId = null;
                    do {
                        $query = app(AdvertQuery::class)->build($filters, $at)
                            ->with(['category.parent', 'user', 'services' => fn ($q) => $q->active($at)->orderBy('type')]);
                        if ($lastId !== null) {
                            $query->where(fn ($q) => $q->where($field, $operator, $lastValue)
                                ->orWhere(fn ($q) => $q->where($field, $lastValue)->where('id', $operator, $lastId)));
                        }
                        $batch = $query->limit(250)->get();
                        foreach ($batch as $advert) {
                            fputcsv($stream, [$advert->id, $advert->title, $advert->category->full_name, $advert->price, $advert->status->value, $advert->user->formatted_phone, $advert->user->email, $advert->description, $advert->published_at?->timezone('Asia/Almaty')->format('Y-m-d') ?? '', $advert->services->pluck('type')->map(fn ($type) => $type->value)->unique()->implode(' ')], ';', '"', '');
                            $count++;
                            $lastValue = $advert->getRawOriginal($field);
                            $lastId = $advert->id;
                        }
                        $size = $batch->count();
                        unset($batch);
                    } while ($size === 250);
                    ExportLog::create(['moderator_id' => $moderator->id, 'filters' => $filters, 'row_count' => $count, 'created_at' => now()]);
                });
            } finally {
                fclose($stream);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Accel-Buffering' => 'no']);
    }
}
