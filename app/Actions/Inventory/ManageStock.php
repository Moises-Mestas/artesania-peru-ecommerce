<?php

namespace App\Actions\Inventory;

use App\Enums\InventoryMovementType;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageStock
{
    public const MAX_QUANTITY = 2147483647;

    public function move(InventoryItem $item, InventoryMovementType $type, int $quantity, string $reason, User $user, string $requestId): InventoryMovement
    {
        if (! in_array($type, [InventoryMovementType::Entry, InventoryMovementType::Exit, InventoryMovementType::Adjustment], true)) {
            throw ValidationException::withMessages(['type' => 'Selecciona entrada, salida o ajuste.']);
        }

        $this->validateQuantity($quantity, $type === InventoryMovementType::Adjustment ? 0 : 1);
        $requestId = $this->normalizeReference($requestId);

        return $this->locked($item, function (Product $product, InventoryItem $current) use ($type, $quantity, $reason, $user, $requestId): InventoryMovement {
            $previous = $current->movements()->where('request_id', $requestId)->first();

            if ($previous !== null) {
                $previousQuantity = $previous->type === InventoryMovementType::Adjustment
                    ? $previous->on_hand_after : abs($previous->quantity_delta);

                if ($previous->type !== $type || $previousQuantity !== $quantity || $previous->reason !== $reason || $previous->user_id !== $user->id) {
                    throw ValidationException::withMessages(['request_id' => 'Esta solicitud ya se usó para otro movimiento.']);
                }

                return $previous;
            }

            $this->ensureCurrentItem($product, $current);
            $delta = match ($type) {
                InventoryMovementType::Entry => $quantity,
                InventoryMovementType::Exit => -$quantity,
                default => $quantity - $current->on_hand,
            };

            return $this->record($current, $type, $delta, 0, $reason, $user, requestId: $requestId);
        });
    }

    public function reserve(InventoryItem $item, int $quantity, string $reference, ?User $user = null): InventoryReservation
    {
        $this->validateQuantity($quantity, 1);
        $reference = $this->normalizeReference($reference);

        return $this->locked($item, function (Product $product, InventoryItem $current) use ($quantity, $reference, $user): InventoryReservation {
            $existing = $current->reservations()->where('reference', $reference)->first();

            if ($existing !== null) {
                if ($existing->quantity !== $quantity || $existing->released_at !== null || $existing->consumed_at !== null) {
                    throw ValidationException::withMessages(['reference' => 'Esta referencia corresponde a otra cantidad o a una reserva finalizada.']);
                }

                return $existing;
            }

            $this->ensureCurrentItem($product, $current);
            $reservation = $current->reservations()->create(['reference' => $reference, 'quantity' => $quantity]);
            $this->record($current, InventoryMovementType::Reservation, 0, $quantity, 'Reserva de existencias.', $user, $reservation);

            return $reservation;
        });
    }

    public function release(InventoryItem $item, string $reference, ?User $user = null): InventoryReservation
    {
        $reference = $this->normalizeReference($reference);

        return $this->locked($item, function (Product $product, InventoryItem $current) use ($reference, $user): InventoryReservation {
            $reservation = $current->reservations()->where('reference', $reference)->first();

            if ($reservation === null) {
                throw ValidationException::withMessages(['reference' => 'No existe una reserva con esta referencia.']);
            }

            if ($reservation->released_at === null && $reservation->consumed_at === null) {
                $this->record($current, InventoryMovementType::Release, 0, -$reservation->quantity, 'Liberación de existencias.', $user, $reservation);
                $reservation->released_at = now();
                $reservation->save();
            }

            return $reservation;
        });
    }

    public function consume(InventoryItem $item, string $reference, ?User $user = null): void
    {
        $reference = $this->normalizeReference($reference);

        $this->locked($item, function (Product $product, InventoryItem $current) use ($reference, $user): void {
            $reservation = $current->reservations()->where('reference', $reference)->firstOrFail();

            if ($reservation->released_at !== null) {
                throw ValidationException::withMessages(['reference' => 'Esta reserva ya fue liberada.']);
            }

            if ($reservation->consumed_at === null) {
                $this->record($current, InventoryMovementType::Exit, -$reservation->quantity, -$reservation->quantity, 'Salida por confirmación de pedido.', $user, $reservation);
                $reservation->consumed_at = now();
                $reservation->save();
            }
        });
    }

    /**
     * @template T
     *
     * @param  Closure(Product, InventoryItem): T  $operation
     * @return T
     */
    private function locked(InventoryItem $item, Closure $operation): mixed
    {
        return DB::transaction(function () use ($item, $operation) {
            // Catalog changes use the same product lock before touching inventory items.
            $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
            $current = $product->inventoryItems()->lockForUpdate()->whereKey($item->id)->firstOrFail();

            return $operation($product, $current);
        }, attempts: 3);
    }

    private function ensureCurrentItem(Product $product, InventoryItem $item): void
    {
        if ($item->variant_id === null && $product->variants()->exists()) {
            throw ValidationException::withMessages(['item' => 'Este producto controla sus existencias por variante.']);
        }
    }

    private function record(
        InventoryItem $item,
        InventoryMovementType $type,
        int $quantityDelta,
        int $reservedDelta,
        string $reason,
        ?User $user,
        ?InventoryReservation $reservation = null,
        ?string $requestId = null,
    ): InventoryMovement {
        $onHand = $item->on_hand + $quantityDelta;
        $reserved = $item->reserved + $reservedDelta;

        if ($reserved < 0 || $onHand < $reserved) {
            throw ValidationException::withMessages(['quantity' => 'La cantidad supera las existencias disponibles o afectaría unidades reservadas.']);
        }

        if ($onHand > self::MAX_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => 'El saldo supera el máximo permitido.']);
        }

        if ($quantityDelta === 0 && $reservedDelta === 0) {
            throw ValidationException::withMessages(['quantity' => 'El saldo contado coincide con el saldo actual.']);
        }

        $item->on_hand = $onHand;
        $item->reserved = $reserved;
        $item->save();

        return $item->movements()->create([
            'type' => $type,
            'quantity_delta' => $quantityDelta,
            'reserved_delta' => $reservedDelta,
            'on_hand_after' => $onHand,
            'reserved_after' => $reserved,
            'reason' => $reason,
            'user_id' => $user?->id,
            'responsible' => $user->name ?? 'Sistema',
            'request_id' => $requestId,
            'inventory_reservation_id' => $reservation?->id,
        ]);
    }

    private function validateQuantity(int $quantity, int $minimum): void
    {
        if ($quantity < $minimum || $quantity > self::MAX_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => 'La cantidad está fuera del intervalo permitido.']);
        }
    }

    private function normalizeReference(string $reference): string
    {
        if (! Str::isUuid($reference)) {
            throw ValidationException::withMessages(['reference' => 'Usa una referencia UUID válida.']);
        }

        return Str::lower($reference);
    }
}
