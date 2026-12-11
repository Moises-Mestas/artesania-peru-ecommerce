<?php

namespace App\Actions\Purchase;

use App\Actions\Inventory\ManageStock;
use App\Enums\OrderStatus;
use App\Jobs\SendOrderStatusEmail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShoppingCart;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderLifecycle
{
    public function __construct(private ManageStock $stock) {}

    /** @param  Builder<Order>|null  $orders */
    public function expireDue(?Builder $orders = null): int
    {
        $count = 0;

        ($orders ?? Order::query())->where('status', OrderStatus::Pending)->where('expires_at', '<=', now())
            ->eachById(function (Order $order) use (&$count): void {
                $expired = DB::transaction(function () use ($order): bool {
                    $current = Order::query()->lockForUpdate()->findOrFail($order->id);

                    return $this->expireIfDue($current);
                }, attempts: 3);

                $count += (int) $expired;
            });

        return $count;
    }

    public function expireForCart(?ShoppingCart $cart): void
    {
        if ($cart === null) {
            return;
        }

        $items = $cart->items()->getQuery()->select('inventory_item_id');
        $this->expireDue(Order::query()->whereHas('lines.reservation',
            fn (Builder $query) => $query->whereIn('inventory_item_id', $items)));
    }

    public function transition(Order $order, OrderStatus $next, User $actor, ?string $tracking = null): Order
    {
        return DB::transaction(function () use ($order, $next, $actor, $tracking): Order {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($this->expireIfDue($current) || $current->status === $next) {
                return $current;
            }

            if (! in_array($next, $this->availableTransitions($current), true)) {
                throw ValidationException::withMessages(['status' => 'Este cambio no está permitido desde el estado actual.']);
            }

            if ($current->status === OrderStatus::Pending) {
                $this->settleReservations($current, false, $actor);
            }

            if ($next === OrderStatus::Shipped) {
                $current->tracking = $tracking;
            }

            $this->recordStatus($current, $next);

            return $current;
        }, attempts: 3);
    }

    /** @return list<OrderStatus> */
    public function availableTransitions(Order $order): array
    {
        $payment = $order->payments()->whereNotNull('applied_at')->first();

        return $payment !== null && ! $payment->status->hasFundsForDelivery()
            ? [] : $order->status->next($order->delivery_type);
    }

    /** Called by payment verification with the order row locked. */
    public function confirmPaid(Order $order): bool
    {
        if ($order->status !== OrderStatus::Pending || $this->expireIfDue($order)) {
            return false;
        }

        $this->settleReservations($order, true);
        $this->recordStatus($order, OrderStatus::Confirmed);

        return true;
    }

    private function expireIfDue(Order $order): bool
    {
        if ($order->status !== OrderStatus::Pending || $order->expires_at->isFuture()) {
            return false;
        }

        $this->settleReservations($order, false);
        $this->recordStatus($order, OrderStatus::Expired);

        return true;
    }

    private function settleReservations(Order $order, bool $consume, ?User $actor = null): void
    {
        $lines = $order->lines()->with('reservation.item')->get();
        $productIds = $lines->map(fn ($line) => $line->reservation->item->product_id)->unique();
        Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();

        foreach ($lines->sortBy(fn ($line) => $line->reservation->inventory_item_id) as $line) {
            $reservation = $line->reservation;
            $item = $reservation->item;

            if ($consume) {
                $this->stock->consume($item, $reservation->reference, $actor);
            } else {
                $this->stock->release($item, $reservation->reference, $actor);
            }
        }
    }

    private function recordStatus(Order $order, OrderStatus $status): void
    {
        $order->status = $status;
        $order->save();
        $event = $order->events()->create(['status' => $status->value]);
        SendOrderStatusEmail::dispatch($event->id);
    }
}
