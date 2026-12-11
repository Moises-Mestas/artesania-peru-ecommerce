<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Support\StorefrontSeo;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XMLWriter;

class SearchIndexController
{
    public function robots(): Response
    {
        $this->requireCanonicalHost();
        $rules = StorefrontSeo::indexable()
            ? "User-agent: *\nAllow: /\nSitemap: ".StorefrontSeo::url('/sitemap.xml')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($rules, headers: ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): StreamedResponse
    {
        $this->requireCanonicalHost();
        abort_unless(StorefrontSeo::indexable(), 404);

        return response()->stream(function (): void {
            $xml = new XMLWriter;
            $xml->openMemory();
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElementNs(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');

            foreach (['home', 'shop.catalog', 'shop.business.about'] as $name) {
                $this->writeUrl($xml, route($name, absolute: false));
            }

            foreach (Product::query()->where('status', ProductStatus::Active)->select('id')->lazyById(500) as $offset => $product) {
                $this->writeUrl($xml, route('shop.products.show', $product, absolute: false));
                if (($offset + 1) % 500 === 0) {
                    echo $xml->outputMemory();
                }
            }

            $xml->endDocument();
            echo $xml->outputMemory();
        }, headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function writeUrl(XMLWriter $xml, string $path): void
    {
        $xml->startElement('url');
        $xml->writeElement('loc', StorefrontSeo::url($path));
        $xml->endElement();
    }

    private function requireCanonicalHost(): void
    {
        if (StorefrontSeo::indexable()) {
            abort_unless(strcasecmp(request()->getHost(), (string) parse_url((string) config('app.url'), PHP_URL_HOST)) === 0, 404);
        }
    }
}
