<?php

namespace App\Actions\Catalog;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServeStoredImage
{
    public static function response(string $diskName, ?string $path): StreamedResponse
    {
        $disk = Storage::disk($diskName);
        abort_unless($path !== null && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
