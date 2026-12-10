<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationRuleTest extends TestCase
{
    use RefreshDatabase;

    private function publish(Category $category, string $price = '0.00', bool $allowed = true): void
    {
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $advert = Advert::factory()->create(['category_id' => $category->id, 'price' => $price]);
        $response = $this->actingAs($moderator)->postJson(route('adverts.status', $advert), ['status' => AdvertStatus::Published->value, 'original_status' => AdvertStatus::Moderation->value]);
        if ($allowed) {
            $response->assertRedirect();
            $this->assertSame(AdvertStatus::Published, $advert->fresh()->status);
            $this->assertNotNull($advert->fresh()->published_at);
            $this->assertSame(1, $advert->history()->count());
        } else {
            $response->assertUnprocessable()->assertJsonValidationErrors('status');
            $this->assertSame(AdvertStatus::Moderation, $advert->fresh()->status);
            $this->assertNull($advert->fresh()->published_at);
            $this->assertSame(0, $advert->history()->count());
        }
    }

    public function test_free_root_allows_zero_price(): void
    {
        $this->publish(Category::factory()->create(['slug' => 'free']));
    }

    public function test_child_of_free_allows_zero_price(): void
    {
        $root = Category::factory()->create(['slug' => 'free']);
        $this->publish(Category::factory()->create(['parent_id' => $root->id]));
    }

    public function test_direct_post_cannot_publish_free_advert_in_ordinary_category(): void
    {
        $this->publish(Category::factory()->create(), allowed: false);
    }

    public function test_positive_price_is_published_in_ordinary_category(): void
    {
        $this->publish(Category::factory()->create(), '0.01');
    }

    public function test_display_name_does_not_bypass_slug_rule(): void
    {
        $this->publish(Category::factory()->create(['name' => 'Отдам даром', 'slug' => 'ordinary']), allowed: false);
    }

    public function test_invalid_publication_preserves_existing_date_and_history(): void
    {
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $advert = Advert::factory()->create(['price' => 0, 'published_at' => now()->subDays(3)]);
        $before = $advert->getRawOriginal('published_at');
        $this->actingAs($moderator)->postJson(route('adverts.status', $advert), ['status' => AdvertStatus::Published->value, 'original_status' => AdvertStatus::Moderation->value])->assertUnprocessable();
        $this->assertSame($before, $advert->fresh()->getRawOriginal('published_at'));
        $this->assertSame(AdvertStatus::Moderation, $advert->fresh()->status);
        $this->assertSame(0, $advert->history()->count());
    }

    public function test_zero_price_moderation_and_declined_can_be_stored(): void
    {
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $advert = Advert::factory()->create(['price' => 0]);
        $this->actingAs($moderator)->postJson(route('adverts.status', $advert), ['status' => AdvertStatus::Declined->value, 'original_status' => AdvertStatus::Moderation->value, 'reason' => 'Недостаточно информации'])->assertRedirect();
        $this->assertSame(AdvertStatus::Declined, $advert->fresh()->status);
    }

    public function test_interface_explains_why_zero_price_cannot_be_published(): void
    {
        $moderator = User::factory()->create(['role' => Role::Moderator]);
        $advert = Advert::factory()->create(['price' => 0]);
        $this->actingAs($moderator)->get(route('adverts.show', $advert))->assertOk()->assertSee('Бесплатное объявление можно опубликовать только')->assertSee('disabled', false);
    }
}
