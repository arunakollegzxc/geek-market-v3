<?php

namespace Database\Seeders;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $password = Hash::make('Geek#2026');
            $moderator = User::factory()->create(['name' => 'Алексей Миронов', 'email' => 'moderator@geek.test', 'phone' => '77000000001', 'password' => $password, 'role' => Role::Moderator]);
            User::factory()->create(['name' => 'Данияр Садыков', 'email' => 'user@geek.test', 'phone' => '77000000002', 'password' => $password]);
            User::factory()->create(['name' => 'Мария Соколова', 'email' => 'moderator2@geek.test', 'phone' => '77000000003', 'password' => $password, 'role' => Role::Moderator]);
            for ($i = 4; $i <= 105; $i++) {
                User::factory()->create(['name' => ['Артём', 'Данияр', 'Алина', 'Виктор', 'Ольга', 'Тимур'][$i % 6].' '.['Иванов', 'Садыков', 'Миронов', 'Орлов', 'Ким'][$i % 5], 'phone' => '7700'.str_pad((string) $i, 7, '0', STR_PAD_LEFT), 'email' => "collector{$i}@geek.test", 'password' => $password]);
            }
            $service = app(CategoryService::class);
            $available = [];
            foreach (['LEGO' => ['Technic', 'Star Wars', 'Аксессуары'], 'Настольные игры' => ['Стратегии', 'Семейные игры', 'Аксессуары'], 'Книги и комиксы' => ['Фантастика', 'Комиксы', 'Манга'], 'Коллекционные вещи' => ['Фигурки', 'Сувениры', 'Карточки'], 'Отдам даром' => ['Игрушки', 'Книги даром', 'Разное']] as $rootName => $children) {
                $root = $service->save(['name' => $rootName]);
                if ($rootName === 'Отдам даром') {
                    $root->update(['slug' => 'free']);
                }
                $available[] = $root;
                foreach ($children as $name) {
                    $available[] = $service->save(['name' => $name, 'parent_id' => $root->id]);
                }
            }
            $service->save(['name' => 'Пустая категория']);
            $declinedOnly = $service->save(['name' => 'Только отклонённые']);
            $free = Category::where('slug', 'free')->firstOrFail();
            $freeChild = $free->children()->firstOrFail();
            $ordinary = $available[0];
            foreach ([['Бесплатное в free', $free, 0], ['Бесплатное в подкатегории free', $freeChild, 0], ['Бесплатное вне free — запрет П3', $ordinary, 0], ['Платное в обычной категории', $ordinary, 5000]] as [$title, $category, $price]) {
                $this->advert($title, $category->id, $price, AdvertStatus::Moderation, $moderator->id);
            }
            $this->advert('Скидка 100% на набор_LEGO', $ordinary->id, 12000, AdvertStatus::Published, $moderator->id);
            $special = $this->advert('Коллекционный набор: проверка CSV', $ordinary->id, 25000, AdvertStatus::Published, $moderator->id);
            $special->update(['description' => "Состояние: \"как новый\";\nкомплект полный, коробка есть"]);
            for ($i = 0; $i < 2; $i++) {
                $this->advert('Отклонённое контрольное '.($i + 1), $declinedOnly->id, 100, AdvertStatus::Declined, $moderator->id);
            }
            $titles = ['LEGO Technic — гоночный автомобиль', 'Настольная игра «Каркассон»', 'Манга: коллекционное издание', 'Фигурка героя Star Wars', 'Набор карточек Pokémon', 'Книга «Дюна»', 'Аксессуары для настольных игр', 'LEGO: космическая станция'];
            for ($i = 0; $i < 1000; $i++) {
                $this->advert($titles[$i % count($titles)].' #'.($i + 1), $available[$i % count($available)]->id, 500 + (($i * 137) % 99000), AdvertStatus::cases()[$i % 3], $moderator->id, $i);
            }
            // One advert with all four states; top periods never overlap.
            $now = now();
            foreach ([['top', -1, 23, null], ['top', 23, 47, null], ['urgent', -200, -32, null], ['badge', -100, 236, $now->copy()->subHours(2)]] as [$type, $start, $end, $disabled]) {
                $special->services()->create(['type' => $type, 'starts_at' => $now->copy()->addHours($start), 'ends_at' => $now->copy()->addHours($end), 'price' => config("services_tariffs.{$type}.price"), 'connected_by' => $moderator->id, 'disabled_at' => $disabled, 'disabled_by' => $disabled ? $moderator->id : null]);
            }
        });
    }

    private function advert(string $title, int $category, int $price, AdvertStatus $status, int $moderator, int $offset = 0): Advert
    {
        $date = now()->subDays(($offset % 55) + 1)->subMinutes($offset % 100);
        $advert = Advert::factory()->create(['user_id' => 2 + ($offset % 104), 'category_id' => $category, 'title' => $title, 'description' => 'Бережное хранение, полный комплект. Подойдёт для коллекции или в подарок. Самовывоз по договорённости.', 'price' => $price, 'views' => ($offset * 199 + 37) % 15000, 'status' => $status, 'created_at' => $date, 'published_at' => $status === AdvertStatus::Moderation ? null : $date->copy()->addHour()]);
        $advert->photos()->create(['path' => 'images/placeholder.svg', 'sort_order' => 0]);
        if ($status !== AdvertStatus::Moderation) {
            $advert->history()->create(['moderator_id' => $moderator, 'from_status' => AdvertStatus::Moderation, 'to_status' => $status, 'reason' => $status === AdvertStatus::Declined ? 'Недостаточно информации об объявлении.' : null, 'created_at' => $date->copy()->addHour()]);
        }
        if ($status === AdvertStatus::Published && $offset % 9 === 1) {
            $advert->services()->create(['type' => ServiceType::Urgent, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(6), 'price' => '1000.00', 'connected_by' => $moderator]);
        }

        return $advert;
    }
}
