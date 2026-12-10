<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertPhoto;
use App\Models\AdvertService;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function moderator(): User
    {
        return User::factory()->create(['role' => Role::Moderator, 'password' => 'Geek#2026', 'phone' => '77011234567']);
    }

    public static function phones(): array
    {
        return [['+7 (701) 123-45-67'], ['8 701 123 45 67'], ['87011234567'], ['7011234567']];
    }

    #[DataProvider('phones')]
    public function test_login_accepts_normalized_phones(string $phone): void
    {
        $user = $this->moderator();
        $this->post(route('login.store'), ['login' => $phone, 'password' => 'Geek#2026'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_login_is_trimmed_and_case_insensitive(): void
    {
        $user = $this->moderator();
        $this->post(route('login.store'), ['login' => '  '.strtoupper($user->email).'  ', 'password' => 'Geek#2026'])->assertRedirect(route('dashboard'));
    }

    public function test_regular_user_unknown_account_and_wrong_password_have_identical_error(): void
    {
        $moderator = $this->moderator();
        $user = User::factory()->create(['password' => 'Geek#2026']);
        foreach ([[$user->email, 'Geek#2026'], ['unknown@geek.test', 'Geek#2026'], [$moderator->email, 'wrong']] as [$login, $password]) {
            $this->postJson(route('login.store'), compact('login', 'password'))->assertUnprocessable()->assertJsonPath('errors.login.0', 'Неверный логин или пароль');
            $this->assertGuest();
        }
    }

    public function test_four_failures_lock_normalized_login_for_five_minutes(): void
    {
        $this->moderator();
        foreach (self::phones() as [$phone]) {
            $this->postJson(route('login.store'), ['login' => $phone, 'password' => 'wrong'])->assertJsonPath('errors.login.0', 'Неверный логин или пароль');
        }
        $this->postJson(route('login.store'), ['login' => '7011234567', 'password' => 'Geek#2026'])->assertUnprocessable()->assertJsonPath('errors.login.0', 'Вход заблокирован. Повторите через 5 мин 00 сек.');
        $this->travel(299)->seconds();
        $this->postJson(route('login.store'), ['login' => '7011234567', 'password' => 'Geek#2026'])->assertUnprocessable()->assertJsonPath('errors.login.0', 'Вход заблокирован. Повторите через 0 мин 01 сек.');
        $this->travel(2)->seconds();
        $this->postJson(route('login.store'), ['login' => '7011234567', 'password' => 'Geek#2026'])->assertRedirect();
    }

    public function test_lock_does_not_apply_to_other_ip(): void
    {
        $this->moderator();
        for ($i = 0; $i < 4; $i++) {
            $this->postJson(route('login.store'), ['login' => '7011234567', 'password' => 'wrong']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.4'])->post(route('login.store'), ['login' => '7011234567', 'password' => 'Geek#2026'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_guests_and_users_cannot_access_admin_and_logout_is_post_only(): void
    {
        foreach (['dashboard', 'adverts.index', 'categories.index', 'users.index', 'adverts.export'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/logout')->assertStatus(405);
    }

    public function test_revoked_moderator_role_terminates_session(): void
    {
        $moderator = $this->moderator();
        $this->actingAs($moderator);
        $moderator->update(['role' => Role::User]);
        $this->get(route('adverts.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_disallowed_transition_does_not_change_data(): void
    {
        $advert = Advert::factory()->create(['status' => AdvertStatus::Declined]);
        $this->actingAs($this->moderator())->postJson(route('adverts.status', $advert), ['original_status' => AdvertStatus::Declined->value, 'status' => AdvertStatus::Published->value])->assertUnprocessable();
        $this->assertSame(AdvertStatus::Declined, $advert->fresh()->status);
        $this->assertSame(0, $advert->history()->count());
    }

    public function test_stale_status_is_rejected(): void
    {
        $advert = Advert::factory()->published()->create();
        $this->actingAs($this->moderator())->postJson(route('adverts.status', $advert), ['original_status' => AdvertStatus::Moderation->value, 'status' => AdvertStatus::Declined->value, 'reason' => 'Проверено другим модератором'])->assertJsonValidationErrors('status')->assertJsonPath('errors.status.0', 'Статус объявления уже изменён другим модератором');
        $this->assertSame(AdvertStatus::Published, $advert->fresh()->status);
    }

    public function test_declining_published_advert_disables_active_and_scheduled_services(): void
    {
        $moderator = $this->moderator();
        $advert = Advert::factory()->published()->create();
        AdvertService::factory()->create(['advert_id' => $advert->id, 'connected_by' => $moderator->id]);
        AdvertService::factory()->create(['advert_id' => $advert->id, 'connected_by' => $moderator->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);
        $this->actingAs($moderator)->postJson(route('adverts.status', $advert), ['original_status' => AdvertStatus::Published->value, 'status' => AdvertStatus::Declined->value, 'reason' => 'Нарушение'])->assertRedirect();
        $this->assertSame(0, $advert->services()->whereNull('disabled_at')->count());
        $this->assertSame(2, $advert->services()->where('disabled_by', $moderator->id)->count());
        $this->assertSame(1, $advert->history()->count());
    }

    public function test_decline_reason_length_depends_on_initial_status(): void
    {
        $advert = Advert::factory()->create();
        $this->actingAs($this->moderator())->postJson(route('adverts.status', $advert), ['original_status' => AdvertStatus::Moderation->value, 'status' => AdvertStatus::Declined->value, 'reason' => 'Коротко'])->assertJsonValidationErrors('reason');
    }

    public function test_services_extend_without_overlap_and_keep_original_price(): void
    {
        $advert = Advert::factory()->published()->create();
        $this->actingAs($this->moderator());
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('adverts.services.store', $advert), ['type' => ServiceType::Top->value])->assertRedirect();
        }
        $services = $advert->services()->orderBy('starts_at')->get();
        $this->assertSame(3, $services->count());
        $this->assertTrue($services[0]->ends_at->equalTo($services[1]->starts_at));
        $this->assertTrue($services[1]->ends_at->equalTo($services[2]->starts_at));
        config(['services_tariffs.top.price' => '999.00']);
        $this->assertSame('300.00', $services[0]->fresh()->price);
        $this->post(route('adverts.services.disable', [$advert, $services[0]]))->assertRedirect();
        $this->assertSame(0, $advert->services()->whereNull('disabled_at')->count());
    }

    public function test_only_published_adverts_accept_services(): void
    {
        $advert = Advert::factory()->create();
        $this->actingAs($this->moderator())->postJson(route('adverts.services.store', $advert), ['type' => ServiceType::Badge->value])->assertUnprocessable();
        $this->assertSame(0, $advert->services()->count());
    }

    public function test_active_scope_observes_exact_time_boundaries(): void
    {
        $this->freezeTime();
        $service = AdvertService::factory()->create(['starts_at' => now(), 'ends_at' => now()->addDay()]);
        $this->assertSame(1, AdvertService::active()->count());
        $this->travel(1)->days();
        $this->assertSame(0, AdvertService::active()->count());
        $service->update(['ends_at' => now()->addDay(), 'disabled_at' => now()]);
        $this->assertSame(0, AdvertService::active()->count());
    }

    public function test_category_with_adverts_cannot_be_deleted_in_ui(): void
    {
        $advert = Advert::factory()->create(['status' => AdvertStatus::Declined]);
        $this->actingAs($this->moderator())->deleteJson(route('categories.destroy', $advert->category_id))->assertUnprocessable()->assertJsonPath('errors.category.0', 'Нельзя удалить: привязано 1 объявлений, 0 подкатегорий.');
        $this->assertDatabaseHas('categories', ['id' => $advert->category_id]);
    }

    public function test_category_with_children_cannot_be_deleted(): void
    {
        $root = Category::factory()->create();
        Category::factory()->create(['parent_id' => $root->id]);
        $this->actingAs($this->moderator())->deleteJson(route('categories.destroy', $root))->assertUnprocessable()->assertJsonPath('errors.category.0', 'Нельзя удалить: привязано 0 объявлений, 1 подкатегорий.');
    }

    public function test_database_restricts_category_deletion(): void
    {
        $advert = Advert::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('categories')->where('id', $advert->category_id)->delete();
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $root = Category::factory()->create();
        $this->actingAs($this->moderator())->delete(route('categories.destroy', $root))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $root->id]);
    }

    public function test_root_names_are_unique_at_database_level(): void
    {
        Category::factory()->create(['name' => 'Одинаковое']);
        $this->expectException(QueryException::class);
        Category::factory()->create(['name' => 'Одинаковое']);
    }

    public function test_categories_allow_same_child_name_under_different_roots_and_preserve_slug(): void
    {
        $this->actingAs($this->moderator());
        $a = Category::factory()->create();
        $b = Category::factory()->create();
        $this->post(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $a->id])->assertRedirect();
        $this->post(route('categories.store'), ['name' => 'Аксессуары', 'parent_id' => $b->id])->assertRedirect();
        $children = Category::where('name', 'Аксессуары')->orderBy('id')->get();
        $this->assertNotSame($children[0]->slug, $children[1]->slug);
        $slug = $children[0]->slug;
        $this->put(route('categories.update', $children[0]), ['name' => 'Новое имя', 'parent_id' => $a->id])->assertRedirect();
        $this->assertSame($slug, $children[0]->fresh()->slug);
        $this->postJson(route('categories.store'), ['name' => 'Третий уровень', 'parent_id' => $children[0]->id])->assertUnprocessable();
        $this->putJson(route('categories.update', $a), ['name' => $a->name, 'parent_id' => $children[0]->id])->assertUnprocessable();
    }

    public function test_user_search_does_not_cast_5abc_to_id_5(): void
    {
        User::factory()->create(['id' => 5, 'name' => 'Контроль ID пять']);
        $this->actingAs($this->moderator())->get(route('users.index', ['q' => '5abc']))->assertOk()->assertDontSee('Контроль ID пять');
        $this->get(route('users.index', ['q' => '5']))->assertSee('Контроль ID пять');
    }

    public function test_user_search_normalizes_phone_and_email(): void
    {
        $user = User::factory()->create(['phone' => '77005556677', 'email' => 'exact@geek.test']);
        $this->actingAs($this->moderator());
        foreach (['+7 (700) 555-66-77', ' EXACT@GEEK.TEST '] as $search) {
            $this->get(route('users.index', ['q' => $search]))->assertOk()->assertSee($user->name);
        }
    }

    public function test_advert_search_treats_percent_and_underscore_literally(): void
    {
        $one = Advert::factory()->create(['title' => 'Скидка 100% на набор_LEGO', 'description' => 'Обычный текст']);
        $two = Advert::factory()->create(['title' => 'Скидка 1000 на наборXLEGO', 'description' => 'Обычный текст']);
        $this->actingAs($this->moderator());
        $this->get(route('adverts.index', ['q' => '100%']))->assertOk()->assertSee($one->title)->assertDontSee($two->title);
        $this->get(route('adverts.index', ['q' => 'набор_LEGO']))->assertOk()->assertSee($one->title)->assertDontSee($two->title);
    }

    public function test_filters_are_intersected_and_search_words_can_match_different_fields(): void
    {
        $root = Category::factory()->create(['name' => 'Настольные']);
        $child = Category::factory()->create(['parent_id' => $root->id]);
        $user = User::factory()->create(['name' => 'Алексей Проверочный']);
        $a = Advert::factory()->published()->create(['title' => 'Особое объявление', 'category_id' => $child->id, 'user_id' => $user->id, 'price' => 500]);
        $b = Advert::factory()->create(['title' => 'Не подходит по статусу', 'category_id' => $child->id]);
        $this->actingAs($this->moderator())->get(route('adverts.index', ['q' => 'особое настольные Алексей', 'status' => [AdvertStatus::Published->value], 'category_id' => $root->id, 'price_from' => 400, 'price_to' => 600]))->assertOk()->assertSee($a->title)->assertDontSee($b->title);
    }

    public function test_invalid_filters_return_validation_errors_not_500(): void
    {
        $this->actingAs($this->moderator())->getJson(route('adverts.index', ['status' => 'foo', 'price_from' => 'abc', 'sort' => 'DROP TABLE adverts']))->assertUnprocessable();
    }

    public function test_csv_matches_filters_sorting_and_round_trips_multiline_quotes(): void
    {
        $this->actingAs($moderator = $this->moderator());
        $description = "Состояние: \"как новый\";\nкомплект полный, коробка есть";
        $a = Advert::factory()->published()->create(['price' => 100, 'description' => $description]);
        $b = Advert::factory()->published()->create(['price' => 300]);
        Advert::factory()->create(['price' => 1]);
        $response = $this->get(route('adverts.export', ['status' => [AdvertStatus::Published->value], 'sort' => 'price', 'direction' => 'asc']));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3));
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, substr($csv, 3));
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, 0, ';', '"', '')) !== false) {
            $rows[] = $row;
        } fclose($stream);
        $this->assertCount(3, $rows);
        $this->assertCount(10, $rows[1]);
        $this->assertSame((string) $a->id, $rows[1][0]);
        $this->assertSame((string) $b->id, $rows[2][0]);
        $this->assertSame($description, $rows[1][7]);
        $this->assertSame($a->published_at->timezone('Asia/Almaty')->format('Y-m-d'), $rows[1][8]);
        $this->assertDatabaseHas('export_logs', ['moderator_id' => $moderator->id, 'row_count' => 2]);
    }

    public function test_keyset_export_keeps_order_and_all_rows_across_batch_boundaries(): void
    {
        $moderator = $this->moderator();
        $category = Category::factory()->create();
        $now = now();
        $rows = [];
        for ($i = 0; $i < 520; $i++) {
            $rows[] = ['user_id' => $moderator->id, 'category_id' => $category->id, 'title' => 'Batch '.$i, 'description' => 'test', 'price' => $i % 7, 'views' => $i % 9, 'status' => AdvertStatus::Moderation->value, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('adverts')->insert($rows);
        $this->actingAs($moderator);
        foreach (['asc', 'desc'] as $direction) {
            $csv = $this->get(route('adverts.export', ['sort' => 'price', 'direction' => $direction]))->streamedContent();
            $lines = explode("\n", trim(substr($csv, 3)));
            array_shift($lines);
            $actual = array_map(fn ($line) => (int) str_getcsv($line, ';', '"', '')[0], $lines);
            $expected = Advert::orderBy('price', $direction)->orderBy('id', $direction)->pluck('id')->all();
            $this->assertSame($expected, $actual);
        }
    }

    public function test_advert_list_has_at_most_eight_sql_queries_with_real_session_auth(): void
    {
        $moderator = $this->moderator();
        $category = Category::factory()->create();
        $adverts = Advert::factory()->count(25)->create(['category_id' => $category->id, 'user_id' => $moderator->id]);
        foreach ($adverts as $advert) {
            AdvertPhoto::factory()->create(['advert_id' => $advert->id]);
        }
        $sessionKey = Auth::guard('web')->getName();
        Auth::forgetGuards();
        $queries = [];
        DB::listen(function ($event) use (&$queries) {
            $queries[] = $event->sql;
        });
        $this->withSession([$sessionKey => $moderator->id])->get(route('adverts.index'))->assertOk();
        $this->assertLessThanOrEqual(8, count($queries), implode("\n", $queries));
    }

    public function test_other_lists_also_meet_eight_query_budget(): void
    {
        $this->actingAs($this->moderator());
        $root = Category::factory()->create();
        Category::factory()->create(['parent_id' => $root->id]);
        DB::enableQueryLog();
        foreach (['categories.index', 'users.index'] as $route) {
            DB::flushQueryLog();
            $this->get(route($route))->assertOk();
            $this->assertLessThanOrEqual(8, count(DB::getQueryLog()));
        }
    }

    public function test_dashboard_top_is_seven_published_adverts_ranked_by_daily_views_and_date(): void
    {
        $moderator = $this->moderator();
        $a = Advert::factory()->published()->create(['views' => 100, 'published_at' => now()->subHours(20)]);
        $b = Advert::factory()->published()->create(['views' => 1000, 'published_at' => now()->subDays(10)]);
        Advert::factory()->count(8)->published()->create(['views' => 1]);
        Advert::factory()->create(['views' => 9999999]);
        $response = $this->actingAs($moderator)->get(route('dashboard'))->assertOk();
        $top = $response->viewData('top');
        $this->assertCount(7, $top);
        $this->assertSame($a->id, $top[0]->id);
        $this->assertSame($b->id, $top[1]->id);
        $this->assertEquals(100, $top[0]->views_per_day);
        $this->assertCount(0, $top->filter(fn ($a) => $a->status !== AdvertStatus::Published));
    }

    public function test_all_admin_pages_render(): void
    {
        $this->actingAs($moderator = $this->moderator());
        $advert = Advert::factory()->create(['user_id' => $moderator->id]);
        foreach ([route('dashboard'), route('categories.index'), route('categories.create'), route('categories.edit', $advert->category_id), route('users.index'), route('users.show', $moderator), route('adverts.index'), route('adverts.show', $advert)] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
