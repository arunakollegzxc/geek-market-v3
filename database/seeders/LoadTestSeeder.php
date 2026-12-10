<?php

namespace Database\Seeders;

use App\Enums\AdvertStatus;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== 'geek_market_v3_test') {
            throw new \RuntimeException('Нагрузочный сидер разрешён только в geek_market_v3_test (APP_ENV=testing).');
        }
        DB::connection()->disableQueryLog();
        if (app()->bound('debugbar')) {
            app('debugbar')->disable();
        }
        $user = User::firstOrFail()->id;
        $category = Category::where('slug', '!=', 'pustaya-kategoriya')->firstOrFail()->id;
        $now = now()->toDateTimeString();
        DB::transaction(function () use ($user, $category, $now) {
            for ($batch = 0; $batch < 100; $batch++) {
                $rows = [];
                for ($i = 0; $i < 500; $i++) {
                    $index = $batch * 500 + $i;
                    $rows[] = ['user_id' => $user, 'category_id' => $category, 'title' => 'Нагрузочная запись '.$index, 'description' => "Текст с \"кавычками\";\nвторая строка, комплект полный", 'price' => 1 + ($index % 1000), 'views' => $index % 1234, 'status' => AdvertStatus::Published->value, 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now];
                }
                DB::table('adverts')->insert($rows);
            }
        });
    }
}
