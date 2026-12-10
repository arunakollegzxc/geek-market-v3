<?php

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\Category;
use App\Models\User;
use App\Queries\AdvertQuery;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== 'geek_market_v3') {
    throw new RuntimeException('Only geek_market_v3 is permitted.');
}
$checks = [];
$check = function (string $name, bool $passed) use (&$checks) {
    $checks[$name] = $passed;
    if (! $passed) {
        throw new RuntimeException('Failed: '.$name);
    }
};
$counts = ['users' => User::count(), 'moderators' => User::where('role', Role::Moderator)->count(), 'categories' => Category::count(), 'adverts' => Advert::count()];
$check('seed_counts', $counts['users'] >= 102 && $counts['moderators'] >= 2 && $counts['categories'] >= 20 && $counts['adverts'] >= 1000);
$check('user_id_5', User::whereKey(5)->exists());
$check('literal_search_fixture', Advert::where('title', 'Скидка 100% на набор_LEGO')->exists());
$check('exact_csv_fixture', Advert::where('description', "Состояние: \"как новый\";\nкомплект полный, коробка есть")->exists());
$check('empty_category', Category::where('name', 'Пустая категория')->whereDoesntHave('children')->whereDoesntHave('adverts')->exists());
$declined = Category::where('name', 'Только отклонённые')->firstOrFail();
$check('exactly_two_declined', $declined->adverts()->count() === 2 && $declined->adverts()->where('status', AdvertStatus::Declined)->count() === 2);
$check('two_accessories', Category::where('name', 'Аксессуары')->whereNotNull('parent_id')->count() === 2);
$check('p3_fixtures_on_moderation', Advert::whereIn('id', [1, 2, 3, 4])->where('status', AdvertStatus::Moderation)->count() === 4);
$check('no_invalid_free_publications', ! Advert::where('price', 0)->where('status', AdvertStatus::Published)->whereHas('category', fn ($q) => $q->where('slug', '!=', 'free')->where(fn ($q) => $q->whereNull('parent_id')->orWhereDoesntHave('parent', fn ($p) => $p->where('slug', 'free'))))->exists());
$check('only_variant_3_services', AdvertService::whereNotIn('type', array_column(ServiceType::cases(), 'value'))->count() === 0);
$states = Advert::findOrFail(6)->services()->get()->map(fn ($s) => $s->state())->unique()->values()->all();
$check('four_service_states', count($states) === 4);
$query = app(AdvertQuery::class)->build(['status' => [AdvertStatus::Published->value], 'category_id' => 1])->limit(20);
$explain = DB::select('EXPLAIN '.$query->toSql(), $query->getBindings());
$report = ['date' => now('Asia/Almaty')->toIso8601String(), 'mysql' => DB::selectOne('SELECT VERSION() version')->version, 'database' => DB::connection()->getDatabaseName(), 'counts' => $counts, 'checks' => $checks, 'service_states' => $states, 'query' => $query->toSql(), 'bindings' => $query->getBindings(), 'explain' => $explain];
if (! is_dir(__DIR__.'/../docs')) {
    mkdir(__DIR__.'/../docs');
}
file_put_contents(__DIR__.'/../docs/verification.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
