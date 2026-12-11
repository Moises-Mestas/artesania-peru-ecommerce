<?php

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_routes_and_photographs_require_an_administrator(): void
    {
        $category = Category::create(['name' => 'Textiles']);
        $product = Product::create($this->productData($category));
        $photo = $product->photos()->create(['path' => 'photos/privada.png', 'position' => 0]);

        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.categories.index'))->assertForbidden();
        $this->post(route('admin.products.store'), $this->productData($category))->assertForbidden();
        $this->patch(route('admin.products.deactivate', $product))->assertForbidden();
        $this->get(route('admin.products.photos.show', [$product, $photo]))->assertForbidden();
        $this->assertSame(ProductStatus::Draft, $product->refresh()->status);
    }

    public function test_categories_can_be_created_edited_and_only_removed_when_unused(): void
    {
        $this->actingAs(User::factory()->administrator()->create());

        $this->post(route('admin.categories.store'), ['name' => 'Cerámica'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.categories.index'));

        $category = Category::sole();
        $this->put(route('admin.categories.update', $category), ['name' => 'Cerámica y barro', 'description' => 'Hecho a mano'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Cerámica y barro', $category->refresh()->name);

        $this->post(route('admin.categories.store'), ['name' => $category->name])->assertSessionHasErrors('name');

        Product::create($this->productData($category));
        $this->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $unused = Category::create(['name' => 'Talla']);
        $this->delete(route('admin.categories.destroy', $unused))->assertSessionHasNoErrors();
        $this->assertModelMissing($unused);
    }

    public function test_products_persist_prices_variants_photos_and_main_photo_on_create_and_edit(): void
    {
        Storage::fake('catalog');
        $category = Category::create(['name' => 'Cerámica']);
        $this->actingAs(User::factory()->administrator()->create());

        $data = [
            ...$this->productData($category),
            'sku' => ' art-0001 ',
            'status' => 'active',
            'featured' => '1',
            'promotional_price' => '20.15',
            'variants' => [['size' => 'Mediano', 'color' => 'Tierra', 'material' => 'Barro', 'finish' => 'Mate']],
            'photos' => [['file' => $this->photo('frente.png')], ['file' => $this->photo('detalle.png')]],
        ];
        $this->post(route('admin.products.store'), $data)->assertSessionHasNoErrors();

        $product = Product::sole();
        $this->assertSame('ART-0001', $product->sku);
        $this->assertSame('25.90', $product->price);
        $this->assertSame('20.15', $product->promotional_price);
        $this->assertTrue($product->featured);
        $this->assertSame(ProductStatus::Active, $product->status);

        [$first, $second] = $product->photos()->get()->all();
        $variant = $product->variants()->sole();
        $this->assertSame('Mate', $variant->finish);

        $this->assertSame($first->id, $product->primaryPhoto()->sole()->id);
        Storage::disk('catalog')->assertExists([$first->path, $second->path]);
        $this->get(route('admin.products.photos.show', [$product, $first]))->assertOk();
        $this->get(route('admin.products.edit', $product))->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/form')->where('product.photos.0.id', $first->id)->where('product.variants.0.id', $variant->id));

        $this->post(route('admin.products.update', $product), [
            ...$data,
            '_method' => 'PUT',
            'version' => $product->version,
            'name' => 'Vasija actualizada',
            'variants' => [['id' => $variant->id, 'size' => 'Grande', 'color' => 'Tierra', 'material' => 'Barro', 'finish' => 'Bruñido']],
            'photos' => [['id' => $second->id], ['file' => $this->photo('nueva.png')]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame('Vasija actualizada', $product->refresh()->name);
        $this->assertSame($variant->id, $product->variants()->sole()->id);
        $this->assertSame('Grande', $variant->refresh()->size);
        $this->assertSame('Bruñido', $variant->finish);
        $this->assertSame($second->id, $product->primaryPhoto()->sole()->id);
        $this->assertModelMissing($first);
        Storage::disk('catalog')->assertMissing($first->path);
        $this->assertCount(2, Storage::disk('catalog')->allFiles('photos'));

        $other = Product::create([...$this->productData($category), 'sku' => 'OTRA-01']);
        $this->get(route('admin.products.photos.show', [$other, $second]))->assertNotFound();
        $this->put(route('admin.products.update', $other), [
            ...$this->productData($category),
            'sku' => $other->sku,
            'version' => $other->version,
            'variants' => [['id' => $variant->id, 'size' => 'Grande']],
            'photos' => [['id' => $second->id]],
        ])->assertSessionHasErrors(['variants.0.id', 'photos.0.id']);
    }

    public function test_product_validation_rejects_duplicate_skus_invalid_prices_variants_and_files(): void
    {
        Storage::fake('catalog');
        $category = Category::create(['name' => 'Cerámica']);
        Product::create($this->productData($category));
        $this->actingAs(User::factory()->administrator()->create());

        $this->post(route('admin.products.store'), [
            ...$this->productData($category),
            'sku' => 'art-0001',
            'status' => 'active',
            'description' => '',
            'promotional_price' => '30',
            'photos' => [['file' => UploadedFile::fake()->createWithContent('no-es-una-foto.txt', 'texto')]],
        ])->assertSessionHasErrors(['sku', 'description', 'promotional_price', 'photos.0.file']);

        $this->post(route('admin.products.store'), [
            ...$this->productData($category),
            'sku' => 'DUP-01',
            'variants' => [['size' => 'Grande'], ['size' => 'grande'], []],
        ])->assertSessionHasErrors(['variants.1.size', 'variants.2.size']);

        $this->assertDatabaseCount('products', 1);
        $this->assertSame([], Storage::disk('catalog')->allFiles());
    }

    public function test_late_updates_are_rejected_without_leaving_uploaded_files_or_changing_the_product(): void
    {
        Storage::fake('catalog');
        $category = Category::create(['name' => 'Madera']);
        $product = Product::create($this->productData($category));
        $this->actingAs(User::factory()->administrator()->create());

        $this->patch(route('admin.products.deactivate', $product))->assertRedirect();
        $this->put(route('admin.products.update', $product), [
            ...$this->productData($category),
            'version' => 1,
            'status' => 'active',
            'photos' => [['file' => $this->photo('otra.png')]],
        ])->assertSessionHasErrors('version');

        $this->assertSame(ProductStatus::Inactive, $product->refresh()->status);
        $this->assertSame([], Storage::disk('catalog')->allFiles());
        $this->assertDatabaseCount('products', 1);
    }

    public function test_product_listing_applies_search_filters_and_pagination(): void
    {
        $category = Category::create(['name' => 'Textiles']);
        $other = Category::create(['name' => 'Cerámica']);
        $this->actingAs(User::factory()->administrator()->create());

        foreach (range(1, 17) as $number) {
            Product::create([
                ...$this->productData($category),
                'name' => 'Chal de algodón',
                'sku' => 'CHAL-'.$number,
                'status' => 'active',
                'featured' => true,
            ]);
        }

        Product::create([...$this->productData($other), 'sku' => 'CHAL-OTRO']);

        $query = ['q' => 'chal-', 'featured' => '1', 'status' => 'active', 'category_id' => $category->id];
        $this->get(route('admin.products.index', $query))
            ->assertInertia(fn (Assert $page) => $page->component('admin/products/index')
                ->where('products.total', 17)
                ->has('products.data', 15)
                ->where('filters.q', 'chal-')
                ->where('products.data.0.category', $category->name));

        $this->get(route('admin.products.index', $query + ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->where('products.current_page', 2)->has('products.data', 2));

        $this->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('stats.products', 18)->where('stats.active', 17)->where('stats.categories', 2));
    }

    /** @return array<string, mixed> */
    private function productData(Category $category): array
    {
        return [
            'category_id' => $category->id,
            'name' => 'Vasija artesanal',
            'sku' => 'ART-0001',
            'description' => 'Una pieza de barro moldeada a mano.',
            'price' => '25.90',
            'status' => 'draft',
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
