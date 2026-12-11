<?php

namespace Database\Seeders;

use App\Actions\Predictive\PredictiveDataset;
use App\Actions\Purchase\QuotePurchase;
use App\Models\Product;
use App\Support\LocalDemo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PredictiveDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! LocalDemo::active()) {
            throw new RuntimeException('El historial sintético solo puede escribirse en artesania_demo.');
        }

        DB::transaction(function (): void {
            DB::select('select pg_advisory_xact_lock(764012134)');
            if (DB::table('predictive_demo_days')->exists()) {
                return;
            }

            $products = Product::query()->whereLike('sku', 'DEMO-%')->orderBy('id')->get();
            if ($products->count() < 2) {
                throw new RuntimeException('Carga primero el catálogo de demostración.');
            }

            $latest = $products->last()?->id;
            $today = CarbonImmutable::now(PredictiveDataset::TIMEZONE)->startOfDay();
            foreach ($products as $product) {
                $days = $product->id === $latest ? 40 : 210;
                $unitPrice = QuotePurchase::cents($product->promotional_price ?? $product->price);
                $records = [];
                for ($age = $days; $age > 0; $age--) {
                    $day = $today->subDays($age);
                    $offset = $days - $age;
                    $pattern = $product->id % 4;
                    $weekday = $day->dayOfWeekIso;
                    $noise = (($offset * 37 + $product->id * 19 + intdiv($offset, 7) * 11) % 7) - 3;
                    $units = match ($pattern) {
                        0 => max(0, 3 + 2 * ($weekday >= 5) + $noise),
                        1 => max(0, 2 + intdiv($offset, 24) + (int) ($weekday >= 6) + $noise),
                        2 => max(0, 9 - intdiv($offset, 25) + (int) ($weekday === 6) + $noise),
                        3 => max(0, 1 + 5 * (int) ($weekday >= 5) + ($noise > 1 ? 3 : 0)),
                    };

                    $records[] = [
                        'day' => $day->toDateString(), 'product_id' => $product->id,
                        'category_id' => $product->category_id,
                        'units' => $units, 'sales' => (int) ceil($units / 2),
                        'revenue' => $units * $unitPrice,
                    ];
                }
                DB::table('predictive_demo_days')->insert($records);
            }
        });
    }
}
