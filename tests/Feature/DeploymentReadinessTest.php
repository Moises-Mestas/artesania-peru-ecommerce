<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_indexing_requires_explicit_https_configuration(): void
    {
        config(['app.url' => 'http://localhost', 'app.index_storefront' => true]);

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->get('/sitemap.xml')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->assertSee('name="description"', false);
    }

    public function test_sitemap_and_product_metadata_use_the_canonical_domain_and_public_catalog(): void
    {
        config(['app.url' => 'https://tienda.example.test', 'app.index_storefront' => true]);
        $category = Category::query()->create(['name' => 'Cerámica']);
        $active = Product::query()->create([
            'category_id' => $category->id, 'name' => 'Pieza de Pucará', 'sku' => 'SEO-A',
            'description' => 'Pieza artesanal de cerámica.', 'status' => ProductStatus::Active,
            'price' => '120.00', 'promotional_price' => '95.00',
        ]);
        $draft = Product::query()->create([
            'category_id' => $category->id, 'name' => 'Pieza privada', 'sku' => 'SEO-B',
            'description' => 'Descripción sin publicar.', 'status' => ProductStatus::Draft, 'price' => '120.00',
        ]);
        $site = 'https://tienda.example.test';
        $sitemap = $this->get($site.'/sitemap.xml')->assertOk()->streamedContent();
        $xml = simplexml_load_string($sitemap);
        $this->assertNotFalse($xml);
        $this->assertCount(4, $xml->url);
        $this->assertStringContainsString($site.'/catalogo/'.$active->id.'</loc>', $sitemap);
        $this->assertStringNotContainsString('/catalogo/'.$draft->id.'</loc>', $sitemap);
        $this->get($site.'/robots.txt')->assertOk()->assertSee('Sitemap: '.$site.'/sitemap.xml');
        $this->get('https://www.example.test/sitemap.xml')->assertNotFound();
        $this->get($site.'/catalogo/'.$active->id)->assertOk()
            ->assertSee('href="'.$site.'/catalogo/'.$active->id.'"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"priceCurrency":"PEN"', false)
            ->assertSee('"price":"95.00"', false);
        $this->get($site.'/catalogo?q=cerámica')->assertOk()->assertSee('content="noindex, follow"', false);
        $this->get($site.'/carrito')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_errors_keep_the_http_status_and_use_the_storefront_language(): void
    {
        config(['app.debug' => false]);
        Route::get('/comprobacion-mantenimiento', fn () => abort(503, headers: ['Retry-After' => '120']));
        Route::get('/comprobacion-servidor', fn () => abort(500, 'Mensaje interno de prueba'));

        $this->get('/ruta-inexistente')->assertNotFound()->assertSee('Página no encontrada');
        $this->get('/comprobacion-mantenimiento')->assertStatus(503)->assertHeader('Retry-After', '120')
            ->assertSee('Estamos preparando la tienda');
        $this->get('/comprobacion-servidor')->assertServerError()->assertSee('No pudimos cargar la tienda')
            ->assertDontSee('Mensaje interno de prueba');
        $this->getJson('/ruta-inexistente')->assertNotFound()->assertJsonStructure(['message']);
    }
}
