<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_plain_html_post_also_returns_422_for_p3_without_changes(): void
    {
        $advert = Advert::factory()->create(['price' => 0]);
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $this->actingAs($moderator)->post(route('adverts.status', $advert), ['original_status' => AdvertStatus::Moderation->value, 'status' => AdvertStatus::Published->value])->assertUnprocessable()->assertSee('Бесплатное объявление можно опубликовать только');
        $this->assertSame(AdvertStatus::Moderation, $advert->fresh()->status);
        $this->assertNull($advert->fresh()->published_at);
        $this->assertSame(0, $advert->history()->count());
    }

    public function test_only_upper_filter_bounds_work(): void
    {
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $this->actingAs($moderator)->getJson(route('adverts.index', ['price_to' => 1000, 'date_to' => '2026-12-31']))->assertOk();
    }

    public function test_malformed_reason_does_not_crash_validation(): void
    {
        $advert = Advert::factory()->create();
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $this->actingAs($moderator)->postJson(route('adverts.status', $advert), ['original_status' => AdvertStatus::Moderation->value, 'status' => AdvertStatus::Declined->value, 'reason' => ['unexpected']])->assertUnprocessable();
    }

    public function test_root_category_counts_include_children(): void
    {
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);
        Advert::factory()->published()->create(['category_id' => $root->id]);
        Advert::factory()->published()->create(['category_id' => $child->id]);
        Advert::factory()->create(['category_id' => $child->id]);
        $response = $this->actingAs($moderator)->get(route('categories.index'))->assertOk();
        $category = $response->viewData('categories')->first();
        $this->assertEquals(2, $category->published_count + $category->children->sum('published_count'));
        $this->assertEquals(3, $category->adverts_count + $category->children->sum('adverts_count'));
    }

    public function test_monthly_revenue_uses_almaty_month_boundaries_in_utc(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'UTC'));
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $advert = Advert::factory()->published()->create();
        foreach ([['2026-11-30 18:59:59', '10.00'], ['2026-11-30 19:00:00', '300.00'], ['2026-12-31 18:59:59', '300.00'], ['2026-12-31 19:00:00', '10.00']] as [$created, $price]) {
            AdvertService::factory()->create(['advert_id' => $advert->id, 'type' => ServiceType::Top, 'price' => $price, 'connected_by' => $moderator->id, 'created_at' => $created]);
        }
        ExportLog::factory()->create(['moderator_id' => $moderator->id]);
        $response = $this->actingAs($moderator)->get(route('dashboard'))->assertOk();
        $this->assertEquals('600.00', $response->viewData('revenue')[ServiceType::Top->value]);
    }
}
