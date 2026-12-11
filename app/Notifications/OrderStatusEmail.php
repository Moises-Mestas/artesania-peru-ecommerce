<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusEmail extends Notification
{
    public function __construct(private Order $order, private OrderStatus $status) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$title, $detail] = match ($this->status) {
            OrderStatus::Confirmed => ['Compra confirmada', 'Recibimos tu pago por S/ '.number_format($this->order->total / 100, 2, '.', ' ').'.'],
            OrderStatus::Preparing => ['Pedido en preparación', 'Estamos preparando las piezas de tu pedido.'],
            OrderStatus::Shipped => ['Pedido en camino', 'Tu pedido salió para entrega. Puedes consultar el seguimiento en tu cuenta.'],
            OrderStatus::Ready => ['Pedido listo para recojo', 'Tu pedido está listo. Consulta las instrucciones de recojo en tu cuenta.'],
            OrderStatus::Delivered => ['Pedido entregado', 'Registramos la entrega de tu pedido. Gracias por tu compra.'],
            OrderStatus::Cancelled => ['Pedido cancelado', 'Registramos la cancelación del pedido.'],
            OrderStatus::Expired => ['Pedido vencido', 'Venció el plazo de pago y liberamos las piezas reservadas.'],
            OrderStatus::Pending => ['Pedido registrado', 'Puedes consultar el estado del pago en tu cuenta.'],
        };

        return (new MailMessage)
            ->subject($title.' · '.$this->order->code)
            ->markdown('mail.transaccional')
            ->greeting($title)
            ->line('Pedido '.$this->order->code)
            ->line($detail)
            ->action('Ver pedido', route('customer.orders.show', $this->order));
    }
}
