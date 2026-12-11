<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public const MAX_PHOTOS = 8;

    public const MAX_VARIANTS = 50;

    protected function prepareForValidation(): void
    {
        $sku = $this->input('sku');

        if (is_string($sku)) {
            $this->merge(['sku' => Str::upper(trim($sku))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $boundProduct = $this->route('product');
        $product = $boundProduct instanceof Product ? $boundProduct : null;
        $ownedByProduct = ['product_id', $product?->id];

        return [
            'name' => ['required', 'string', 'max:160'],
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/', Rule::unique('products')->ignore($product)],
            'description' => ['nullable', 'required_if:status,active', 'string', 'max:10000'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'promotional_price' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99', 'lt:price'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'featured' => ['sometimes', 'boolean'],
            'version' => [$product ? 'required' : 'prohibited', 'integer', 'min:1'],
            'variants' => ['sometimes', 'array', 'list', 'max:'.self::MAX_VARIANTS],
            'variants.*' => ['array:id,'.implode(',', ProductVariant::OPTIONS)],
            'variants.*.id' => [$product ? 'nullable' : 'prohibited', 'integer', 'distinct', Rule::exists('product_variants', 'id')->where(...$ownedByProduct)],
            'variants.*.size' => ['nullable', 'string', 'max:80'],
            'variants.*.color' => ['nullable', 'string', 'max:80'],
            'variants.*.material' => ['nullable', 'string', 'max:80'],
            'variants.*.finish' => ['nullable', 'string', 'max:80'],
            'photos' => ['sometimes', 'array', 'list', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['array:id,file'],
            'photos.*.id' => [$product ? 'required_without:photos.*.file' : 'prohibited', 'nullable', 'integer', 'distinct', 'prohibits:photos.*.file', Rule::exists('product_photos', 'id')->where(...$ownedByProduct)],
            'photos.*.file' => ['required_without:photos.*.id', 'nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $combinations = [];

            foreach ($this->input('variants', []) as $index => $variant) {
                $values = array_map(fn (string $field): string => Str::lower(trim($variant[$field] ?? '')), ProductVariant::OPTIONS);

                if (! array_filter($values, filled(...))) {
                    $validator->errors()->add("variants.$index.size", 'Indica al menos un tamaño, color, material o acabado.');

                    continue;
                }

                $key = serialize($values);

                if (isset($combinations[$key])) {
                    $validator->errors()->add("variants.$index.size", 'Esta combinación de variante ya está incluida.');
                }

                $combinations[$key] = true;
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'category_id' => 'categoría',
            'price' => 'precio normal',
            'promotional_price' => 'precio promocional',
            'status' => 'estado',
            'photos' => 'fotografías',
            'photos.*.file' => 'fotografía',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre del producto.',
            'sku.required' => 'Ingresa un SKU.',
            'sku.regex' => 'Usa letras, números, guiones, puntos o guiones bajos en el SKU.',
            'sku.unique' => 'Ya existe un producto con este SKU.',
            'category_id.required' => 'Selecciona una categoría.',
            'category_id.exists' => 'La categoría seleccionada ya no está disponible.',
            'description.required_if' => 'Agrega una descripción para activar este producto.',
            'price.required' => 'Ingresa el precio normal.',
            'price.decimal' => 'Usa un precio con hasta dos decimales.',
            'promotional_price.lt' => 'El precio promocional debe ser menor al precio normal.',
            'promotional_price.decimal' => 'Usa un precio con hasta dos decimales.',
            'photos.max' => 'Puedes guardar hasta ocho fotografías.',
            'photos.*.file.image' => 'Selecciona una imagen válida.',
            'photos.*.file.mimes' => 'Usa archivos JPG, PNG o WebP.',
            'photos.*.file.max' => 'Cada fotografía puede pesar hasta 5 MB.',
            'photos.*.file.dimensions' => 'Usa fotografías de hasta 6000 por 6000 píxeles.',
        ];
    }
}
