<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommercialPublicationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PublicationType::class)],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'title' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:3000'],
            'link_url' => ['bail', 'nullable', 'string', 'max:2048', function (string $attribute, string $url, Closure $fail): void {
                $localPath = str_starts_with($url, '/') && ! str_starts_with($url, '//');
                $external = filter_var($url, FILTER_VALIDATE_URL) !== false
                    && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);

                if (preg_match('~[\x00-\x20\x7f\\\\]~', $url) || (! $localPath && ! $external)) {
                    $fail('Ingresa una ruta de la tienda que empiece por / o una URL http o https.');
                }
            }],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'remove_image' => ['sometimes', 'boolean', Rule::when($this->boolean('remove_image'), ['prohibits:image'])],
            'position' => ['required', 'integer', 'between:0,999999'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => [
                'nullable',
                'date_format:Y-m-d\TH:i',
                Rule::when($this->filled('starts_at'), ['after:starts_at']),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'Ingresa un título.',
            'ends_at.after' => 'El fin debe ser posterior al inicio.',
            'image.image' => 'Selecciona una imagen válida.',
            'image.mimes' => 'Usa una imagen JPG, PNG o WebP.',
            'image.max' => 'La imagen puede pesar hasta 5 MB.',
            'image.dimensions' => 'Usa imágenes de hasta 6000 por 6000 píxeles.',
        ];
    }
}
