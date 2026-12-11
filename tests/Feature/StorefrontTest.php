<?php

namespace Tests\Feature;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Inventory\ManageStock;
use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\CommercialPublication;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_only_uses_active_products_and_their_categories(): void
    {
        $textiles = Category::create(['name' => 'Textiles']);
        $hidden = Category::create(['name' => 'Sin publicar']);
        $active = $this->product($textiles, 'TEL-01', [
            'featured' => true,
            'promotional_price' => '30.00',
        ]);
        $this->product($hidden, 'TEL-02', ['status' => 'draft', 'featured' => true, 'promotional_price' => '25.00']);
        $inactive = $this->product($hidden, 'TEL-03', ['status' => 'inactive', 'featured' => true]);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->component('welcome')
            ->has('categories', 1)->where('categories.0.id', $textiles->id)
            ->where('categories.0.products_count', 1)
            ->has('featured', 1)->where('featured.0.id', $active->id)
            ->has('offers', 1)->where('offers.0.id', $active->id)
            ->has('recent', 1)->where('recent.0.id', $active->id)
            ->where('auth.user', null));
        $this->get(route('shop.products.show', $inactive))->assertNotFound();
        $this->get('/catalogo/sin-identificador')->assertNotFound();
    }

    public function test_guest_search_and_filters_use_the_current_price_and_available_stock(): void
    {
        $category = Category::create(['name' => 'Cerámica']);
        $withStock = $this->product($category, 'VAS-01', ['promotional_price' => '28.50']);
        $exhausted = $this->product($category, 'VAS-02', ['promotional_price' => '29.00']);
        $this->product($category, 'VAS-03', ['price' => '70.00']);
        $actor = User::factory()->administrator()->create();
        $stock = app(ManageStock::class);
        $stock->move($withStock->inventoryItems()->sole(), InventoryMovementType::Entry, 4, 'Ingreso', $actor, Str::uuid()->toString());
        $stock->move($exhausted->inventoryItems()->sole(), InventoryMovementType::Entry, 2, 'Ingreso', $actor, Str::uuid()->toString());
        $stock->reserve($exhausted->inventoryItems()->sole(), 2, Str::uuid()->toString());

        $filters = ['q' => 'vas-', 'category_id' => $category->id, 'min_price' => '28', 'max_price' => '30'];

        $this->get(route('shop.catalog', $filters + ['availability' => 'available', 'selection' => 'offers']))
            ->assertInertia(fn (Assert $page) => $page->component('shop/catalog')
                ->where('products.total', 1)->where('products.data.0.id', $withStock->id)
                ->where('products.data.0.available', 4));
        $this->get(route('shop.catalog', $filters + ['availability' => 'exhausted']))
            ->assertInertia(fn (Assert $page) => $page->where('products.total', 1)
                ->where('products.data.0.id', $exhausted->id)->where('products.data.0.available', 0));
        $this->from(route('shop.catalog'))->get(route('shop.catalog', ['min_price' => '35', 'max_price' => '10']))
            ->assertSessionHasErrors('max_price');
    }

    public function test_catalog_search_handles_spanish_names_and_literal_wildcards(): void
    {
        $category = Category::create(['name' => 'Cerámica']);
        $matching = $this->product($category, 'CER-10', ['name' => 'Ánfora %_ artesanal']);
        $this->product($category, 'CER-11', ['name' => 'Ánfora de arcilla']);

        $query = DB::getDriverName() === 'pgsql' ? 'ánfora %_' : 'ÁNFORA %_';

        $this->get(route('shop.catalog', ['q' => $query]))
            ->assertInertia(fn (Assert $page) => $page->where('products.total', 1)
                ->where('products.data.0.id', $matching->id));
    }

    public function test_product_detail_only_serves_its_public_gallery_and_variant_stock(): void
    {
        Storage::fake('catalog');
        $category = Category::create(['name' => 'Tejidos']);
        $product = $this->product($category, 'MNT-01', [
            'variants' => [['size' => 'Grande', 'color' => 'Vino'], ['size' => 'Pequeña']],
            'photos' => [['file' => $this->photo('principal.png')], ['file' => $this->photo('detalle.png')]],
        ]);
        $other = $this->product($category, 'MNT-02');
        $item = $product->inventoryItems()->orderBy('id')->firstOrFail();
        $actor = User::factory()->administrator()->create();
        $stock = app(ManageStock::class);
        $stock->move($item, InventoryMovementType::Entry, 5, 'Ingreso', $actor, Str::uuid()->toString());
        $stock->reserve($item, 2, Str::uuid()->toString());

        $photo = $product->photos()->firstOrFail();
        $asset = route('shop.products.photos.show', [$product, $photo]);
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('categories.0.photo_url', route('shop.products.photos.show', [$product, $photo], absolute: false)));
        $this->get(route('shop.products.show', $product))->assertInertia(fn (Assert $page) => $page
            ->component('shop/product')->where('product.description', 'Pieza elaborada a mano.')
            ->where('product.available', 3)->where('product.variants.0.available', 3)
            ->where('product.variants.1.available', 0)->has('product.photos', 2)
            ->where('product.photos.0', route('shop.products.photos.show', [$product, $photo], absolute: false)));
        DB::enableQueryLog();
        $this->get($asset)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertFalse(collect($queries)->contains(fn (array $entry): bool => str_contains($entry['query'], 'business_settings')));
        $this->get(route('shop.products.photos.show', [$other, $photo]))->assertNotFound();

        $product->update(['status' => ProductStatus::Inactive]);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('categories.0.photo_url', null));
        $this->get(route('shop.products.show', $product))->assertNotFound();
        $this->get($asset)->assertNotFound();
    }

    public function test_publications_require_admin_access_and_safe_links(): void
    {
        $this->get(route('admin.publications.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->post(route('admin.publications.store'), $this->publication())
            ->assertForbidden();

        $this->actingAs(User::factory()->administrator()->create());

        foreach (['javascript:alert(1)', '//example.com', '/\\example.com'] as $unsafe) {
            $this->post(route('admin.publications.store'), $this->publication(['link_url' => $unsafe]))
                ->assertSessionHasErrors('link_url');
        }

        $this->post(route('admin.publications.store'), $this->publication([
            'starts_at' => '2026-12-10T18:00',
            'ends_at' => '2026-12-10T17:00',
        ]))->assertSessionHasErrors('ends_at');

        $this->assertDatabaseCount('commercial_publications', 0);
    }

    public function test_publications_appear_in_order_only_within_their_lima_schedule(): void
    {
        Storage::fake('publications');
        $this->travelTo(CarbonImmutable::parse('2026-12-10T20:59:00Z'));

        $this->actingAs(User::factory()->administrator()->create())
            ->post(route('admin.publications.store'), $this->publication([
                'type' => 'banner', 'status' => 'published', 'title' => 'Banner programado',
                'position' => 2, 'starts_at' => '2026-12-10T16:00', 'ends_at' => '2026-12-10T17:00',
                'image' => $this->photo('banner.png'), 'remove_image' => '0',
            ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.publications.index'));

        $scheduled = CommercialPublication::sole();
        $this->assertSame('2026-12-10 21:00:00', $scheduled->starts_at->utc()->format('Y-m-d H:i:s'));
        Storage::disk('publications')->assertExists($scheduled->image_path);
        $this->get(route('admin.publications.image', $scheduled))->assertOk();
        $this->get(route('admin.publications.index'))->assertInertia(fn (Assert $page) => $page
            ->where('publications.data.0.visibility', 'scheduled')
            ->where('publications.data.0.starts_at', '2026-12-10T16:00'));

        CommercialPublication::create($this->publication(['title' => 'Promoción permanente', 'type' => 'promotion', 'status' => 'published', 'position' => 1]));
        CommercialPublication::create($this->publication(['title' => 'Borrador privado', 'position' => 0]));
        CommercialPublication::create($this->publication(['title' => 'Anuncio inactivo', 'status' => 'inactive', 'position' => 0]));

        $image = route('shop.publications.image', $scheduled);
        $this->get($image)->assertNotFound();
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('publications', 1)->where('publications.0.title', 'Promoción permanente'));

        $this->travel(1)->minute();
        $this->get($image)->assertOk();
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('publications', 2)
            ->where('publications.0.title', 'Promoción permanente')
            ->where('publications.1.id', $scheduled->id));

        $this->travel(1)->hour();
        $this->get($image)->assertNotFound();
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('publications', 1));
    }

    public function test_published_banner_requires_an_image_and_replacement_cleans_the_previous_file(): void
    {
        Storage::fake('publications');
        $this->actingAs(User::factory()->administrator()->create());
        $published = $this->publication(['type' => 'banner', 'status' => 'published']);

        $this->post(route('admin.publications.store'), $published)->assertSessionHasErrors('image');
        $this->post(route('admin.publications.store'), [...$published, 'image' => $this->photo('primera.png')])->assertSessionHasNoErrors();
        $banner = CommercialPublication::sole();
        $previous = $banner->image_path;

        $this->post(route('admin.publications.update', $banner), [
            ...$published, '_method' => 'PUT', 'image' => $this->photo('segunda.png'), 'title' => 'Banner actualizado',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Banner actualizado', $banner->refresh()->title);
        $this->assertNotSame($previous, $banner->image_path);
        Storage::disk('publications')->assertMissing($previous);
        Storage::disk('publications')->assertExists($banner->image_path);

        $this->delete(route('admin.publications.destroy', $banner))->assertRedirect(route('admin.publications.index'));
        $this->assertModelMissing($banner);
        Storage::disk('publications')->assertMissing($banner->image_path);
    }

    /** @param array<string, mixed> $options */
    private function product(Category $category, string $sku, array $options = []): Product
    {
        return app(SaveProduct::class)->handle(null, [
            'category_id' => $category->id,
            'name' => 'Pieza '.$sku,
            'sku' => $sku,
            'description' => 'Pieza elaborada a mano.',
            'price' => '45.00',
            'status' => 'active',
            ...$options,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function publication(array $overrides = []): array
    {
        return [
            'type' => 'announcement',
            'status' => 'draft',
            'title' => 'Anuncio de la tienda',
            'position' => 10,
            'link_url' => '/catalogo',
            ...$overrides,
        ];
    }

    private function photo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl0mH8AAAAASUVORK5CYII=',
            strict: true,
        ));
    }
}
