<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\SaveProduct;
use App\Actions\Catalog\ServeStoredImage;
use App\Enums\ProductStatus;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'featured' => ['nullable', 'boolean'],
        ]);

        $products = Product::query()->with(['category:id,name', 'primaryPhoto'])->withCount('variants');

        if (filled($filters['q'] ?? null)) {
            $products->search($filters['q']);
        }

        foreach (['category_id', 'status'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $products->where($field, $filters[$field]);
            }
        }

        if (filled($filters['featured'] ?? null)) {
            $products->where('featured', (bool) $filters['featured']);
        }

        return Inertia::render('admin/products/index', [
            'products' => $products->latest('id')->paginate(15)->withQueryString()
                ->through(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category?->name,
                    'price' => $product->price,
                    'promotional_price' => $product->promotional_price,
                    'status' => $product->status->value,
                    'featured' => $product->featured,
                    'variants_count' => $product->variants_count,
                    'photo_url' => $product->primaryPhoto ? $this->photoUrl($product, $product->primaryPhoto) : null,
                ]),
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): Response
    {
        return $this->form();
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        $product = $save->handle(null, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto registrado.']);

        return to_route('admin.products.edit', $product);
    }

    public function edit(Product $product): Response
    {
        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        $save->handle($product, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cambios guardados.']);

        return to_route('admin.products.edit', $product);
    }

    public function deactivate(Product $product): RedirectResponse
    {
        Product::query()->whereKey($product->id)
            ->where('status', '!=', ProductStatus::Inactive)
            ->increment('version', 1, ['status' => ProductStatus::Inactive->value]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Producto desactivado.']);

        return back(fallback: route('admin.products.index'));
    }

    public function photo(Product $product, ProductPhoto $photo): StreamedResponse
    {
        return ServeStoredImage::response('catalog', $photo->path);
    }

    private function form(?Product $product = null): Response
    {
        $product?->load(['variants', 'photos']);

        return Inertia::render('admin/products/form', [
            'product' => $product === null ? null : [
                ...$product->only(['id', 'name', 'sku', 'description', 'category_id', 'price', 'promotional_price', 'featured', 'version']),
                'status' => $product->status->value,
                'variants' => $product->variants->map->only(['id', 'size', 'color', 'material', 'finish']),
                'photos' => $product->photos->map(fn (ProductPhoto $photo): array => [
                    'id' => $photo->id,
                    'url' => $this->photoUrl($product, $photo),
                ]),
            ],
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'limits' => ['photos' => ProductRequest::MAX_PHOTOS, 'variants' => ProductRequest::MAX_VARIANTS],
        ]);
    }

    private function photoUrl(Product $product, ProductPhoto $photo): string
    {
        return route('admin.products.photos.show', [$product, $photo], absolute: false);
    }
}
