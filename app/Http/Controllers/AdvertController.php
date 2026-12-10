<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdvertIndexRequest;
use App\Models\Advert;
use App\Models\Category;
use App\Queries\AdvertQuery;
use App\Services\PublicationRule;

class AdvertController extends Controller
{
    public function index(AdvertIndexRequest $request, AdvertQuery $query)
    {
        $adverts = $query->forList($request->validated())->paginate(20)->withQueryString();
        // One flat query is enough for filter options, without nested eager loads.
        $categories = Category::orderByRaw('COALESCE(parent_id, id)')->orderBy('parent_id')->orderBy('name')->get();

        return view('adverts.index', compact('adverts', 'categories'));
    }

    public function show(Advert $advert, PublicationRule $rule)
    {
        $advert->load(['user', 'category.parent', 'photos']);
        $counts = $advert->user->adverts()->selectRaw('status, COUNT(*) total')->groupBy('status')->pluck('total', 'status');
        $history = $advert->history()->with('moderator')->paginate(20, ['*'], 'history_page')->withQueryString();
        $services = $advert->services()->with(['connector', 'disabler'])->latest('id')->paginate(20, ['*'], 'services_page')->withQueryString();
        $publicationError = $rule->error($advert);

        return view('adverts.show', compact('advert', 'counts', 'history', 'services', 'publicationError'));
    }
}
