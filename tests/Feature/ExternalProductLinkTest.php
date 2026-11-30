<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\Product;
use App\Services\QrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** رابط خارجي اختياري للمنتج: الكود ثابت على رابطنا، والتحويل لموقع التاجر بيحصل عندنا. */
class ExternalProductLinkTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function product_page_redirects_to_the_external_site_when_a_link_is_set(): void
    {
        $p = Product::factory()->create(['external_url' => 'https://shop.example.com/products/42']);

        $this->get('/p/'.$p->public_code)
            ->assertStatus(302)
            ->assertRedirect('https://shop.example.com/products/42');
    }

    #[Test]
    public function product_page_renders_the_price_page_when_no_link_is_set(): void
    {
        $p = Product::factory()->create(['external_url' => null]);

        $this->get('/p/'.$p->public_code)->assertOk();
    }

    #[Test]
    public function merchant_can_save_an_external_link_and_clear_it_from_the_quick_editor(): void
    {
        $m = Merchant::factory()->create();
        $p = Product::factory()->create(['merchant_id' => $m->id]);

        $this->actingAs($m->user)->post('/dashboard/products/prices', [
            'prices' => [$p->id => '10'],
            'links' => [$p->id => 'https://shop.example.com/p/1'],
        ])->assertRedirect();
        $this->assertSame('https://shop.example.com/p/1', $p->fresh()->external_url);

        $this->actingAs($m->user)->post('/dashboard/products/prices', [
            'prices' => [$p->id => '10'],
            'links' => [$p->id => ''],
        ])->assertRedirect();
        $this->assertNull($p->fresh()->external_url);
    }

    #[Test]
    public function quick_editor_does_not_touch_other_merchants_links(): void
    {
        $a = Merchant::factory()->create();
        $b = Merchant::factory()->create();
        $pb = Product::factory()->create(['merchant_id' => $b->id, 'external_url' => null]);

        $this->actingAs($a->user)->post('/dashboard/products/prices', [
            'prices' => [$pb->id => '5'],
            'links' => [$pb->id => 'https://evil.example.com'],
        ]);

        $this->assertNull($pb->fresh()->external_url);
    }

    #[Test]
    public function invalid_external_urls_are_rejected_with_an_arabic_message(): void
    {
        $m = Merchant::factory()->create();

        $res = $this->actingAs($m->user)->post('/dashboard/products', [
            'name' => 'سكر',
            'external_url' => 'مش-رابط',
        ]);
        $res->assertSessionHasErrors('external_url');
        $this->assertSame('الرابط الخارجي لازم يكون رابط صحيح يبدأ بـ http أو https.', session('errors')->first('external_url'));

        $this->actingAs($m->user)->post('/dashboard/products', [
            'name' => 'سكر',
            'external_url' => 'ftp://example.com/x',
        ])->assertSessionHasErrors('external_url');

        $this->assertSame(0, $m->products()->count());
    }

    #[Test]
    public function a_valid_external_link_is_saved_on_create(): void
    {
        $m = Merchant::factory()->create();

        $this->actingAs($m->user)->post('/dashboard/products', [
            'name' => 'سكر 1 كيلو',
            'price' => '38.50',
            'external_url' => 'https://shop.example.com/sugar',
        ])->assertRedirect();

        $this->assertSame('https://shop.example.com/sugar', $m->products()->first()->external_url);
    }

    #[Test]
    public function store_page_links_linked_products_out_and_keeps_the_rest_internal(): void
    {
        $m = Merchant::factory()->create();
        Product::factory()->create(['merchant_id' => $m->id, 'name' => 'منتج خارجي', 'external_url' => 'https://shop.example.com/a', 'price' => 10]);
        $p2 = Product::factory()->create(['merchant_id' => $m->id, 'name' => 'منتج داخلي', 'external_url' => null, 'price' => 20]);

        $html = $this->get('/'.$m->slug)->assertOk()->getContent();

        $this->assertStringContainsString('https://shop.example.com/a', $html);
        $this->assertStringContainsString('/p/'.$p2->public_code, $html);
    }

    #[Test]
    public function qr_content_is_always_our_own_product_url(): void
    {
        $p = Product::factory()->create(['external_url' => 'https://shop.example.com/p/9']);

        $this->assertSame($p->publicUrl().'?s=qr', app(QrService::class)->qrUrlForProduct($p));
        $this->assertStringNotContainsString('shop.example.com', app(QrService::class)->qrUrlForProduct($p));
    }

    #[Test]
    public function adding_a_product_flashes_a_success_notice_and_failures_keep_input(): void
    {
        $m = Merchant::factory()->create();

        $this->actingAs($m->user)->post('/dashboard/products', ['name' => 'سكر 1 كيلو', 'price' => '38'])
            ->assertRedirect()->assertSessionHas('notice', 'اتضاف المنتج: سكر 1 كيلو');

        $this->actingAs($m->user)->post('/dashboard/products', ['name' => 'شاي', 'external_url' => 'مش-رابط'])
            ->assertSessionHasErrors('external_url')->assertSessionHasInput('name', 'شاي');
    }
}
