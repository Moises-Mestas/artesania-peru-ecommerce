<?php

use App\Actions\Payments\ManagePayments;
use App\Actions\Payments\MercadoPagoSandbox;
use App\Actions\Predictive\TrainPredictiveAnalysis;
use App\Actions\Purchase\OrderLifecycle;
use Illuminate\Foundation\Inspiring;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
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

Schedule::command('queue:work database --queue=mail --stop-when-empty --max-jobs=10 --max-time=45 --timeout=30')
    ->when(fn (): bool => ! app()->isProduction() && config('queue.default') === 'database')
    ->everyMinute()->withoutOverlapping(3)->runInBackground();

Artisan::command('integraciones:comprobar-mercadopago', function (MercadoPagoSandbox $gateway): int {
    if (! $gateway->ready()) {
        $this->error('El sandbox requiere un entorno local y sus credenciales de prueba.');

        return 1;
    }

    try {
        $methods = $gateway->availableMethods();
    } catch (Throwable) {
        $this->error('Mercado Pago no devolvió los medios de prueba. Revisa las credenciales y la conectividad.');

        return 1;
    }

    $this->info('Consulta de medios aceptada por Mercado Pago.');
    $this->line('Tarjetas activas en la respuesta '.($methods['card'] ? 'sí' : 'no'));
    $this->line('Yape activo en la respuesta '.($methods['yape'] ? 'sí' : 'no'));
    $this->line('Yape habilitado en la tienda '.($gateway->yapeEnabled() ? 'sí' : 'no'));

    return 0;
})->purpose('Consulta los medios del sandbox sin crear órdenes');

Artisan::command('integraciones:probar-smtp {destinatario}', function (): int {
    $address = $this->argument('destinatario');
    if (config('mail.default') !== 'smtp' || ! is_string($address) || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
        $this->error('Selecciona el transporte SMTP e indica un destinatario de prueba válido.');

        return 1;
    }

    try {
        Mail::raw('El servidor SMTP aceptó este correo de prueba de la tienda.', fn (Message $message) => $message
            ->to($address)->subject('Prueba SMTP de la tienda'));
    } catch (Throwable) {
        $this->error('No se pudo enviar el correo. Revisa el host, el puerto, TLS, el remitente y las credenciales.');

        return 1;
    }

    $this->info('El servidor SMTP aceptó el correo. Confirma su recepción en el buzón de prueba.');

    return 0;
})->purpose('Envía un mensaje de prueba al buzón autorizado');

Artisan::command('predictive:train', function (TrainPredictiveAnalysis $analysis): int {
    $result = $analysis->run();
    $this->info(sprintf('Ámbito %s, corte %s. Series entrenadas: %d. Historial insuficiente: %d.',
        $result['source'], $result['as_of'], $result['ready'], $result['insufficient']));

    return 0;
})->purpose('Entrena y publica el análisis predictivo de la base actual');

Schedule::command('predictive:train')->dailyAt('04:15')->timezone('America/Lima')
    ->withoutOverlapping(20)->runInBackground()->appendOutputTo(storage_path('logs/predictive.log'));
