<?php

namespace Tests\Unit;

use App\Helper\Helper;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class OrderDetailShadeColorTest extends TestCase
{
    public function test_normalize_hex_color_formats_valid_colors_and_rejects_empty(): void
    {
        $this->assertSame('#1E90FF', Helper::normalizeHexColor('#1e90ff'));
        $this->assertSame('#AABBCC', Helper::normalizeHexColor('aabbcc'));
        $this->assertSame('#F0A', Helper::normalizeHexColor('f0a'));
        $this->assertSame('rgb(10, 20, 30)', Helper::normalizeHexColor('rgb(10, 20, 30)'));
        $this->assertNull(Helper::normalizeHexColor(''));
        $this->assertNull(Helper::normalizeHexColor('N/A'));
        $this->assertNull(Helper::normalizeHexColor('Citrus'));
    }

    public function test_resolve_order_shade_visual_reads_hex_image_and_named_fallback(): void
    {
        $direct = Helper::resolveOrderShadeVisual([
            'color'   => 'Citrus',
            'hexcode' => 'd9e021',
        ]);
        $this->assertSame('Citrus', $direct['name']);
        $this->assertSame('#D9E021', $direct['hex']);

        $named = Helper::resolveOrderShadeVisual([
            'color' => 'Blue',
        ]);
        $this->assertSame('Blue', $named['name']);
        $this->assertSame('blue', $named['hex']);

        $imgOnly = Helper::resolveOrderShadeVisual([
            'color'       => 'Metallic Silver',
            'shade_image' => 'shadecard/silver.png',
        ]);
        $this->assertSame('Metallic Silver', $imgOnly['name']);
        $this->assertNull($imgOnly['hex']);
        $this->assertNotNull($imgOnly['image_url']);
        $this->assertStringContainsString('shadecard/silver.png', $imgOnly['image_url']);

        $empty = Helper::resolveOrderShadeVisual([]);
        $this->assertSame('N/A', $empty['name']);
        $this->assertNull($empty['hex']);
    }

    public function test_seller_and_admin_order_views_render_shade_color_swatch(): void
    {
        $sellerHtml = file_get_contents(resource_path('views/order/detail.blade.php'));
        $this->assertStringContainsString('resolveOrderShadeVisual', $sellerHtml);
        $this->assertStringContainsString('background-color: {{ $shadeHex }};', $sellerHtml);
        $this->assertStringContainsString('background-image: url(', $sellerHtml);

        $adminHtml = file_get_contents(resource_path('views/filament/pages/view-order.blade.php'));
        $this->assertStringContainsString('resolveOrderShadeVisual', $adminHtml);
        $this->assertStringContainsString('background-color:{{ $shadeVisual[\'hex\'] }}', $adminHtml);

        $controllerSrc = file_get_contents(app_path('Http/Controllers/OrderController.php'));
        $this->assertStringContainsString('$attr["hexcode"]', $controllerSrc);

        $snippet = Blade::render(
            '@php $v = \App\Helper\Helper::resolveOrderShadeVisual($row); @endphp<span class="color-dot" style="background-color: {{ $v[\'hex\'] }};"></span><span>{{ $v[\'name\'] }}</span>',
            ['row' => ['color' => 'Citrus', 'hexcode' => '#f59e0b']]
        );
        $this->assertStringContainsString('background-color: #F59E0B;', $snippet);
        $this->assertStringContainsString('Citrus', $snippet);
    }
}
