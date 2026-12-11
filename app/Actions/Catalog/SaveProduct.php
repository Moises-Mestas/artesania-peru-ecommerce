<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

class SaveProduct
{
    /** @param array<string, mixed> $data */
    public function handle(?Product $product, array $data): Product
    {
        $photos = $data['photos'] ?? [];
        $uploads = [];

        try {
            foreach ($photos as $index => $photo) {
                if (isset($photo['file'])) {
                    $path = $photo['file']->store('photos', 'catalog');

                    if ($path === false) {
                        throw new RuntimeException('No se pudo guardar la fotografía del producto.');
                    }

                    $uploads[$index] = $path;
                }
            }

            return DB::transaction(function () use ($product, $data, $photos, $uploads): Product {
                if (Category::query()->whereKey((int) $data['category_id'])->sharedLock()->first(['id']) === null) {
                    throw ValidationException::withMessages(['category_id' => 'La categoría seleccionada ya no está disponible.']);
                }

                $current = $product === null
                    ? new Product
                    : Product::query()->lockForUpdate()->findOrFail($product->id);

                if ($product !== null) {
                    if ($current->version !== (int) $data['version']) {
                        throw ValidationException::withMessages(['version' => 'Otro cambio se guardó antes. Vuelve al listado y abre el producto de nuevo.']);
                    }

                    $current->version++;
                }

                $current->fill(Arr::only($data, ['name', 'sku', 'category_id', 'price', 'status']) + [
                    'description' => $data['description'] ?? null,
                    'promotional_price' => $data['promotional_price'] ?? null,
                    'featured' => $data['featured'] ?? false,
                ])->save();

                $this->saveVariants($current, $data['variants'] ?? []);
                $this->savePhotos($current, $photos, $uploads);

                return $current;
            });
        } catch (Throwable $exception) {
            $this->deleteFiles($uploads);

            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['sku' => 'Ya existe un producto con este SKU.']);
            }

            throw $exception;
        }
    }

    /** @param list<array<string, mixed>> $variants */
    private function saveVariants(Product $product, array $variants): void
    {
        if ($variants !== [] && $product->inventoryItems()->whereNull('variant_id')->where('on_hand', '>', 0)->exists()) {
            throw ValidationException::withMessages(['variants' => 'Ajusta primero a cero el saldo general para pasar a existencias por variante.']);
        }

        $ids = [];

        foreach ($variants as $data) {
            $variant = isset($data['id'])
                ? $product->variants()->whereKey((int) $data['id'])->firstOrFail()
                : $product->variants()->make();
            $variant->fill(Arr::only($data, ProductVariant::OPTIONS) + array_fill_keys(ProductVariant::OPTIONS, null))->save();
            $ids[] = $variant->id;
            $product->inventoryItems()->firstOrCreate(['variant_id' => $variant->id]);
        }

        $removed = $product->variants()->whereNotIn('id', $ids);
        $removedIds = $removed->pluck('id');
        $stock = $product->inventoryItems()->whereIn('variant_id', $removedIds);

        if ((clone $stock)->where(fn ($query) => $query->where('on_hand', '>', 0)->orWhereHas('movements'))->exists()) {
            throw ValidationException::withMessages(['variants' => 'Las variantes con saldo o historial de inventario deben conservarse.']);
        }

        $stock->delete();
        $removed->delete();

        if ($ids === []) {
            $product->inventoryItems()->firstOrCreate(['variant_id' => null]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $photos
     * @param  array<int, string>  $uploads
     */
    private function savePhotos(Product $product, array $photos, array $uploads): void
    {
        $existing = $product->photos()->get()->keyBy('id');

        foreach ($photos as $position => $data) {
            if (isset($uploads[$position])) {
                $product->photos()->create(['path' => $uploads[$position], 'position' => $position]);
            } else {
                $photo = $existing->pull($data['id']);

                if ($photo === null) {
                    throw ValidationException::withMessages(['photos' => 'Una de las fotografías ya no pertenece al producto.']);
                }

                $photo->update(['position' => $position]);
            }
        }

        if ($existing->isNotEmpty()) {
            $product->photos()->whereIn('id', $existing->keys())->delete();
            DB::afterCommit(fn () => $this->deleteFiles($existing->pluck('path')->all()));
        }
    }

    /** @param array<int, string> $paths */
    private function deleteFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            Storage::disk('catalog')->delete(array_values($paths));
        } catch (FilesystemException $exception) {
            report($exception);
        }
    }
}
