<?php

namespace Tests\Feature;

use App\Filament\Resources\AdvertisementResource;
use App\Filament\Resources\CustomNotificationResource;
use App\Filament\Resources\SliderResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\MainCategory;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Slider;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class UnifiedBannerSliderTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Ops',
            'email' => 'admin@apnifactory.com',
            'password' => bcrypt('secret123'),
            'role' => 'admin',
        ]);
    }

    public function test_unified_slider_schema_has_all_required_columns(): void
    {
        foreach ([
            'placement',
            'recommended_size',
            'target_type',
            'target_id',
            'target_label',
            'cta_link',
            'cta_text',
            'starts_at',
            'ends_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('sliders', $column), "Missing sliders.{$column}");
        }
    }

    public function test_cta_link_generator_creates_expected_targeted_links(): void
    {
        $this->assertSame('apnifactory://company/14', Slider::generateCtaLink('company', 14));
        $this->assertSame('apnifactory://main-category/3', Slider::generateCtaLink('main_category', 3));
        $this->assertSame('apnifactory://category/9', Slider::generateCtaLink('category', 9));
        $this->assertSame('apnifactory://brand/21', Slider::generateCtaLink('brand', 21));
        $this->assertSame('apnifactory://product/88', Slider::generateCtaLink('product', 88));
        $this->assertSame('https://apnifactory.co.in/offers', Slider::generateCtaLink('custom_url', null, ' https://apnifactory.co.in/offers '));
        $this->assertSame('', Slider::generateCtaLink('none', 12));
    }

    public function test_duplicate_advertisement_navigation_is_hidden_and_unified_banner_pages_render(): void
    {
        $ref = new \ReflectionClass(AdvertisementResource::class);
        $prop = $ref->getProperty('shouldRegisterNavigation');
        $prop->setAccessible(true);
        $this->assertFalse($prop->getValue());

        $this->actingAs($this->admin, 'web');

        $listResponse = $this->get(SliderResource::getUrl('index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Home Banners &amp; Sliders', false);

        $createResponse = $this->get(SliderResource::getUrl('create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('1200');
        $createResponse->assertSee('Target Link Generator');
    }

    public function test_homescreen_api_splits_two_sliders_by_placement_sequence_status_and_timeframe(): void
    {
        $company = Company::create([
            'name' => 'Apex Coatings Factory',
            'user_id' => $this->admin->id,
            'status' => 'Active',
        ]);

        // Slot 1: Starting Hero banners (ordered by sequence)
        Slider::create([
            'title' => 'Hero Second',
            'image' => 'silder/hero-2.jpg',
            'placement' => Slider::PLACEMENT_TOP_HERO,
            'target_type' => 'company',
            'target_id' => $company->id,
            'cta_text' => 'Explore Factory',
            'sequence' => 2,
            'status' => 'Active',
            'starts_at' => Carbon::now()->subDay(),
            'ends_at' => Carbon::now()->addDays(5),
        ]);

        Slider::create([
            'title' => 'Hero First',
            'image' => 'silder/hero-1.jpg',
            'placement' => Slider::PLACEMENT_TOP_HERO,
            'target_type' => 'category',
            'target_id' => 7,
            'cta_text' => 'Shop Category',
            'sequence' => 1,
            'status' => 'Active',
            'starts_at' => Carbon::now()->subHour(),
            'ends_at' => Carbon::now()->addDays(2),
        ]);

        // Slot 2: Below Top Products banner
        Slider::create([
            'title' => 'Mid Promo Active',
            'image' => 'silder/mid-1.jpg',
            'placement' => Slider::PLACEMENT_BELOW_TOP_PRODUCTS,
            'target_type' => 'product',
            'target_id' => 55,
            'cta_text' => 'Buy Now',
            'sequence' => 1,
            'status' => 'Active',
            'starts_at' => Carbon::now()->subHour(),
            'ends_at' => Carbon::now()->addDays(3),
        ]);

        // Should be excluded: Deactive, Expired, Future
        Slider::create([
            'title' => 'Inactive Banner',
            'image' => 'silder/off.jpg',
            'placement' => Slider::PLACEMENT_TOP_HERO,
            'sequence' => 0,
            'status' => 'Deactive',
        ]);

        Slider::create([
            'title' => 'Expired Mid Banner',
            'image' => 'silder/expired.jpg',
            'placement' => Slider::PLACEMENT_BELOW_TOP_PRODUCTS,
            'sequence' => 0,
            'status' => 'Active',
            'starts_at' => Carbon::now()->subDays(5),
            'ends_at' => Carbon::now()->subMinute(),
        ]);

        Slider::create([
            'title' => 'Scheduled Future Banner',
            'image' => 'silder/future.jpg',
            'placement' => Slider::PLACEMENT_BELOW_TOP_PRODUCTS,
            'sequence' => 0,
            'status' => 'Active',
            'starts_at' => Carbon::now()->addHour(),
            'ends_at' => Carbon::now()->addDays(5),
        ]);

        $res = $this->getJson('/api/homescreen');
        $res->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(2, 'data.top_banners')
            ->assertJsonCount(1, 'data.mid_banners')
            ->assertJsonPath('data.top_banners.0.title', 'Hero First')
            ->assertJsonPath('data.top_banners.0.recommended_size', Slider::SIZE_TOP_HERO)
            ->assertJsonPath('data.top_banners.0.cta_link', 'apnifactory://category/7')
            ->assertJsonPath('data.top_banners.1.title', 'Hero Second')
            ->assertJsonPath('data.top_banners.1.cta_link', 'apnifactory://company/' . $company->id)
            ->assertJsonPath('data.mid_banners.0.title', 'Mid Promo Active')
            ->assertJsonPath('data.mid_banners.0.recommended_size', Slider::SIZE_BELOW_TOP_PRODUCTS)
            ->assertJsonPath('data.mid_banners.0.cta_link', 'apnifactory://product/55')
            ->assertJsonPath('data.mid_banners.0.cta_text', 'Buy Now')
            ->assertJsonCount(2, 'data.slider')
            ->assertJsonCount(1, 'data.advertisement');
    }

    public function test_notifications_table_supports_push_image_screen_and_deeplink_columns(): void
    {
        foreach (['image', 'deep_link', 'screen', 'screenid', 'body', 'customertype'] as $column) {
            $this->assertTrue(Schema::hasColumn('notifications', $column), "Missing notifications.{$column}");
        }

        $this->actingAs($this->admin, 'web');
        $this->get(CustomNotificationResource::getUrl('create'))->assertStatus(200);

        $notification = Notification::create([
            'title' => 'Apni Factory Test Slider Alert',
            'msg' => 'Flash sale banner is now live!',
            'image' => 'notifications/test-banner.png',
            'type' => 'broadcast',
            'screen' => 'none',
            'screenid' => null,
            'deep_link' => '',
            'msgread' => 0,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'title' => 'Apni Factory Test Slider Alert',
            'image' => 'notifications/test-banner.png',
            'screen' => 'none',
        ]);
    }
}
