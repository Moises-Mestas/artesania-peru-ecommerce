<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\ServeStoredImage;
use App\Actions\Inventory\InventoryOverview;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CommercialPublication;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductPhoto;
use App\Models\ProductVariant;
use App\Support\StorefrontSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorefrontController
{
    public function home(): Response
    {
        $products = $this->products();

        $response = Inertia::render('welcome', [
            'publications' => CommercialPublication::query()->visible()->orderBy('position')->orderBy('id')
                ->get()->map(fn (CommercialPublication $publication): array => [
                    ...$publication->only(['id', 'title', 'description', 'link_url', 'image_alt']),
                    'type' => $publication->type->value,
                    'image_url' => $publication->image_path !== null
                        ? route('shop.publications.image', ['publication' => $publication, 'v' => hash('sha256', $publication->image_path)], absolute: false)
                        : null,
                ]),
            'categories' => $this->homeCategories(),
            'featured' => (clone $products)->where('products.featured', true)->latest('products.id')->limit(4)->get()->map($this->summary(...)),
            'offers' => (clone $products)->whereNotNull('products.promotional_price')->latest('products.id')->limit(4)->get()->map($this->summary(...)),
            'recent' => $products->latest('products.id')->limit(4)->get()->map($this->summary(...)),
        ]);

        return StorefrontSeo::page($response, 'Artesanía peruana',
            'Descubre piezas artesanales peruanas, novedades y ofertas de nuestra tienda.',
            route('home', absolute: false), '/editorial/icono-tienda.png');
    }

    public function catalog(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'max_price' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99', Rule::when($request->filled('min_price'), ['gte:min_price'])],
            'availability' => ['nullable', Rule::in(['available', 'exhausted'])],
            'selection' => ['nullable', Rule::in(['offers', 'featured', 'recent'])],
        ], [
            'max_price.gte' => 'El máximo debe ser igual o mayor al mínimo.',
        ], [
            'q' => 'búsqueda', 'min_price' => 'precio mínimo', 'max_price' => 'precio máximo',
        ]);

        $products = $this->products();

        if (filled($filters['q'] ?? null)) {
            $products->search($filters['q']);
        }

        if (filled($filters['category_id'] ?? null)) {
            $products->where('products.category_id', $filters['category_id']);
        }

        if (filled($filters['min_price'] ?? null)) {
            $products->whereRaw('coalesce(products.promotional_price, products.price) >= cast(? as decimal)', [$filters['min_price']]);
        }

        if (filled($filters['max_price'] ?? null)) {
            $products->whereRaw('coalesce(products.promotional_price, products.price) <= cast(? as decimal)', [$filters['max_price']]);
        }

        if (filled($filters['availability'] ?? null)) {
            $products->whereRaw($filters['availability'] === 'available'
                ? InventoryOverview::AVAILABLE.' > 0'
                : InventoryOverview::OUT_OF_STOCK);
        }

        if (($filters['selection'] ?? null) === 'offers') {
            $products->whereNotNull('products.promotional_price');
        } elseif (($filters['selection'] ?? null) === 'featured') {
            $products->where('products.featured', true);
        }

        $page = $products->latest('products.id')->paginate(12)->withQueryString()->through($this->summary(...));
        $response = Inertia::render('shop/catalog', [
            'products' => $page,
            'categories' => $this->categories()->get(),
            'filters' => $filters,
        ]);

        return StorefrontSeo::page($response, 'Catálogo de artesanías',
            'Explora el catálogo de artesanías peruanas y encuentra piezas por categoría, precio y disponibilidad.',
            route('shop.catalog', $page->currentPage() > 1 ? ['page' => $page->currentPage()] : [], absolute: false),
            index: ! collect($filters)->contains(fn (mixed $value): bool => filled($value)) && $page->currentPage() <= $page->lastPage());
    }

    public function show(Request $request, Product $product): Response
    {
        abort_unless($product->status === ProductStatus::Active, 404);

        $product->load(['category:id,name', 'photos', 'variants', 'inventoryItems']);
        $stock = $product->inventoryItems->keyBy('variant_id');
        $available = $product->inventoryItems->sum(fn (InventoryItem $item): int => $item->available());
        $path = route('shop.products.show', $product, absolute: false);
        $photo = $product->photos->first();
        $image = $photo === null ? null : $this->photoUrl($product, $photo);
        $description = filled($product->description) ? $product->description : 'Conoce '.$product->name.' en nuestra tienda de artesanía peruana.';
        $response = Inertia::render('shop/product', [
            'favorite' => $request->user()?->role === UserRole::Customer
                && $request->user()->favorites()->where('products.id', $product->id)->exists(),
            'related' => $this->products()->where('products.category_id', $product->category_id)
                ->where('products.id', '!=', $product->id)->latest('products.id')->limit(4)->get()->map($this->summary(...)),
            'product' => [
                ...$product->only(['id', 'name', 'sku', 'description', 'price', 'promotional_price', 'category_id']),
                'category' => $product->category?->name,
                'available' => $available,
                'photos' => $product->photos->map(fn (ProductPhoto $photo): string => $this->photoUrl($product, $photo)),
                'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                    ...$variant->only(['id', 'size', 'color', 'material', 'finish']),
                    'available' => $stock->get($variant->id)?->available() ?? 0,
                ]),
            ],
        ]);

        return StorefrontSeo::page($response, $product->name, $description, $path, $image, structuredData: [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'sku' => $product->sku,
            'description' => StorefrontSeo::description($description),
            ...($image !== null ? ['image' => StorefrontSeo::url($image)] : []),
            'offers' => [
                '@type' => 'Offer',
                'url' => StorefrontSeo::url($path),
                'priceCurrency' => 'PEN',
                'price' => $product->promotional_price ?? $product->price,
                'availability' => $available > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ]);
    }

    public function favorites(Request $request): Response
    {
        return Inertia::render('shop/favorites', [
            'products' => $this->products()->whereIn('products.id', DB::table('favorites')
                ->where('user_id', $request->user()->id)->select('product_id'))
                ->latest('products.id')->paginate(12)->through($this->summary(...)),
        ]);
    }

    public function addFavorite(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->status === ProductStatus::Active, 404);
        DB::table('favorites')->insertOrIgnore(['user_id' => $request->user()->id, 'product_id' => $product->id]);

        return back(fallback: route('shop.favorites.index'));
    }

    public function removeFavorite(Request $request, Product $product): RedirectResponse
    {
        $request->user()->favorites()->detach($product->id);

        return back(fallback: route('shop.favorites.index'));
    }

    public function photo(Product $product, ProductPhoto $photo): StreamedResponse
    {
        abort_unless($product->status === ProductStatus::Active, 404);

        return ServeStoredImage::response('catalog', $photo->path);
    }

    public function publicationImage(CommercialPublication $publication): StreamedResponse
    {
        $visible = CommercialPublication::query()->visible()->findOrFail($publication->id);

        return ServeStoredImage::response('publications', $visible->image_path);
    }

    /** @return Builder<Product> */
    private function products(): Builder
    {
        return InventoryOverview::products()->select('products.*')
            ->selectRaw(InventoryOverview::AVAILABLE.' as available_stock')
            ->withCasts(['available_stock' => 'integer'])
            ->where('products.status', ProductStatus::Active)
            ->with(['category:id,name', 'primaryPhoto']);
    }

    /** @return Builder<Category> */
    private function categories(): Builder
    {
        return Category::query()->select('id', 'name')
            ->whereHas('products', fn (Builder $query) => $query->where('status', ProductStatus::Active))
            ->withCount(['products' => fn (Builder $query) => $query->where('status', ProductStatus::Active)])
            ->orderBy('name');
    }

    /** @return Collection<int, array{id: int, name: string, products_count: int, photo_url: string|null}> */
    private function homeCategories(): Collection
    {
        $cover = Product::query()->select('id')
            ->whereColumn('products.category_id', 'categories.id')
            ->where('status', ProductStatus::Active)
            ->whereHas('primaryPhoto')
            ->orderByDesc('featured')->latest('id')->limit(1);
        $categories = $this->categories()->addSelect(['cover_product_id' => $cover])->get();
        $covers = Product::query()->with('primaryPhoto')
            ->whereKey($categories->pluck('cover_product_id')->filter()->all())->get()->keyBy('id');

        return $categories->map(function (Category $category) use ($covers): array {
            $product = $covers->get($category->getAttribute('cover_product_id'));

            return [
                ...$category->only(['id', 'name', 'products_count']),
                'photo_url' => $product?->primaryPhoto ? $this->photoUrl($product, $product->primaryPhoto) : null,
            ];
        });
    }

    /** @return array<string, mixed> */
    private function summary(Product $product): array
    {
        return [
            ...$product->only(['id', 'name', 'price', 'promotional_price']),
            'category' => $product->category?->name,
            'available' => $product->available_stock,
            'photo_url' => $product->primaryPhoto ? $this->photoUrl($product, $product->primaryPhoto) : null,
        ];
    }

    private function photoUrl(Product $product, ProductPhoto $photo): string
    {
        return route('shop.products.photos.show', [$product, $photo], absolute: false);
    }
}
