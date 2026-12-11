<?php

namespace App\Support;

use Illuminate\Support\Str;
use Inertia\Response;

class StorefrontSeo
{
    public static function indexable(): bool
    {
        $url = (string) config('app.url');

        return config('app.index_storefront') === true && ! LocalDemo::active()
            && parse_url($url, PHP_URL_SCHEME) === 'https' && filled(parse_url($url, PHP_URL_HOST));
    }

    /** @param array<string, mixed>|null $structuredData */
    public static function page(Response $response, string $title, string $description, string $path, ?string $image = null, bool $index = true, ?array $structuredData = null): Response
    {
        $indexable = $index && self::indexable();
        $seo = [
            'title' => $title,
            'description' => self::description($description),
            'canonical' => self::url($path),
            'image' => $image === null ? null : self::url($image),
            'indexable' => $indexable,
            'structuredData' => $indexable ? $structuredData : null,
        ];

        return $response->with('seo', $seo)->withViewData('seo', $seo);
    }

    public static function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function description(string $value): string
    {
        return Str::limit(Str::squish(strip_tags($value)), 160, '…');
    }
}
