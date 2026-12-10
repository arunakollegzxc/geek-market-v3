<?php

namespace App\Services;

use App\Models\Advert;
use Illuminate\Validation\ValidationException;

/** Individual rule П3: zero-priced adverts are published only in free or its children. */
class PublicationRule
{
    public function error(Advert $advert): ?string
    {
        $advert->loadMissing('category.parent');
        if (bccomp($advert->price, '0.00', 2) === 0 && $advert->category->slug !== 'free' && $advert->category->parent?->slug !== 'free') {
            return 'Бесплатное объявление можно опубликовать только в категории „Отдам даром“ или её подкатегориях';
        }

        return null;
    }

    public function ensureAllowed(Advert $advert): void
    {
        if ($error = $this->error($advert)) {
            throw ValidationException::withMessages(['status' => $error]);
        }
    }
}
