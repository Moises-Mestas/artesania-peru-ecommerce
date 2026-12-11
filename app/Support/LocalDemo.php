<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class LocalDemo
{
    public const DATABASE = 'artesania_demo';

    public static function active(): bool
    {
        return app()->environment('local') && config('app.demo') === true
            && config('database.default') === 'pgsql' && DB::connection()->getDatabaseName() === self::DATABASE
            && config('services.mercadopago.sandbox') === false;
    }
}
