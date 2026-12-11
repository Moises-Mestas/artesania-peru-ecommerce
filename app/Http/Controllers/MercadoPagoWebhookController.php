<?php

namespace App\Http\Controllers;

use App\Actions\Payments\MercadoPagoSandbox;
use App\Actions\Payments\VerifyMercadoPagoPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MercadoPagoWebhookController
{
    public function __invoke(Request $request, MercadoPagoSandbox $gateway, VerifyMercadoPagoPayment $verify): Response
    {
        abort_unless($gateway->ready(), 404);
        $id = $request->query('data_id');
        $requestId = trim((string) $request->header('x-request-id'));
        $signature = (string) $request->header('x-signature');
        preg_match('/(?:^|,)\s*ts=(\d{10}|\d{13})(?=,|$)/', $signature, $timestamp);
        preg_match('/(?:^|,)\s*v1=([a-f0-9]{64})(?=,|$)/', $signature, $digest);

        abort_unless(is_string($id) && MercadoPagoSandbox::isOrderId(strtoupper($id))
            && preg_match('/\A[a-zA-Z0-9_-]{1,128}\z/', $requestId) === 1
            && isset($timestamp[1], $digest[1]), 401);
        $seconds = strlen($timestamp[1]) === 13 ? intdiv((int) $timestamp[1], 1000) : (int) $timestamp[1];
        abort_if(abs(now()->getTimestamp() - $seconds) > 300, 401);

        $secret = (string) config('services.mercadopago.webhook_secret');
        $manifest = 'request-id:'.$requestId.';ts:'.$timestamp[1].';';
        $exact = hash_hmac('sha256', 'id:'.$id.';'.$manifest, $secret);
        $lower = hash_hmac('sha256', 'id:'.strtolower($id).';'.$manifest, $secret);
        abort_unless(hash_equals($exact, $digest[1]) || hash_equals($lower, $digest[1]), 401);

        abort_unless($request->query('type') === 'order' && $request->input('type') === 'order'
            && $request->input('live_mode') === false && $request->input('data.id') === strtoupper($id), 400);

        $verify->handle(strtoupper($id));

        return response('OK');
    }
}
