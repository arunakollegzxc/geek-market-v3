<?php

namespace App\Queries;

use App\Models\Advert;
use App\Models\AdvertPhoto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** Shared by the HTML list and CSV export. Inputs come from AdvertIndexRequest. */
class AdvertQuery
{
    public function build(array $filters, $at = null): Builder
    {
        $query = Advert::query();
        if (! empty($filters['status'])) {
            $query->whereIn('status', $filters['status']);
        }
        if (! empty($filters['category_id'])) {
            $id = $filters['category_id'];
            $query->where(fn ($q) => $q->where('category_id', $id)->orWhereHas('category', fn ($c) => $c->where('parent_id', $id)));
        }
        foreach (['price_from' => '>=', 'price_to' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->where('price', $operator, $filters[$key]);
            }
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', CarbonImmutable::parse($filters['date_from'], 'Asia/Almaty')->startOfDay()->utc());
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<', CarbonImmutable::parse($filters['date_to'], 'Asia/Almaty')->addDay()->startOfDay()->utc());
        }
        if (! empty($filters['paid'])) {
            $query->whereHas('services', fn ($q) => $q->active($at));
        }
        foreach (preg_split('/\s+/u', trim($filters['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            // Use an explicit escape character: %, _ and ! must all be literal.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($word)).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('user', fn ($u) => $u->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('category', fn ($c) => $c->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereHas('parent', fn ($p) => $p->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])));
            });
        }
        $field = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        return $query->orderBy($field, $direction)->orderBy('id', $direction);
    }

    public function forList(array $filters): Builder
    {
        return $this->build($filters)
            ->addSelect(['first_photo_path' => AdvertPhoto::select('path')->whereColumn('advert_id', 'adverts.id')->orderBy('sort_order')->orderBy('id')->limit(1)])
            ->with(['user', 'category' => fn ($q) => $q->leftJoin('categories as parent', 'parent.id', '=', 'categories.parent_id')->select('categories.*', 'parent.name as parent_name'), 'activeServices']);
    }
}
