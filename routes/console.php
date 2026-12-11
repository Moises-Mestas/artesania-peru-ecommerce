<?php

use App\Actions\Payments\ManagePayments;
use App\Actions\Predictive\TrainPredictiveAnalysis;
use App\Actions\Purchase\OrderLifecycle;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('orders:expire', function (OrderLifecycle $orders) {
    $this->info('Pedidos vencidos: '.$orders->expireDue());
})->purpose('Libera las reservas vencidas de pedidos pendientes');

Schedule::command('orders:expire')->everyMinute()->withoutOverlapping(5);

Artisan::command('payments:reconcile', function (ManagePayments $payments): int {
    $failures = $payments->reconcileDue();
    $this->info('Consultas de pago por reintentar: '.$failures);

    return $failures > 0 ? 1 : 0;
})->purpose('Verifica pagos y reembolsos pendientes en Mercado Pago de prueba');

Schedule::command('payments:reconcile')->everyMinute()->withoutOverlapping(5);

Artisan::command('predictive:train', function (TrainPredictiveAnalysis $analysis): int {
    $result = $analysis->run();
    $this->info(sprintf('Ámbito %s, corte %s. Series entrenadas: %d. Historial insuficiente: %d.',
        $result['source'], $result['as_of'], $result['ready'], $result['insufficient']));

    return 0;
})->purpose('Entrena y publica el análisis predictivo de la base actual');

Schedule::command('predictive:train')->dailyAt('04:15')->timezone('America/Lima')
    ->withoutOverlapping(20)->runInBackground()->appendOutputTo(storage_path('logs/predictive.log'));
