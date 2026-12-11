<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\OrderEvent;
use App\Notifications\OrderStatusEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendOrderStatusEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $eventId)
    {
        $this->onQueue('mail')->afterCommit();
    }

    public function handle(): void
    {
        $event = OrderEvent::query()->with('order.customer')->find($this->eventId);
        $order = $event?->order;
        $customer = $order?->customer;

        if ($event === null || $order === null || $customer === null || ! $customer->hasVerifiedEmail()) {
            return;
        }

        $customer->notify(new OrderStatusEmail($order, OrderStatus::from($event->status)));
    }
}
