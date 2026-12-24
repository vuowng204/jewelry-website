<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderConfirmed extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Order $order)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Đơn hàng {$this->order->order_code} đã được xác nhận.")
            ->greeting("Xin chào {$this->order->customer_name}")
            ->line("Đơn hàng {$this->order->order_code} của bạn đã được xác nhận.")
            ->line('**Chi tiết đơn hàng:**')
            ->lines($this->order->items->map(
                fn ($item) => "- {$item->product_name} x {$item->quantity}: "
                    .number_format($item->line_total).' VND'
    ))
            ->line('Tổng tiền: '.number_format($this->order->total_amount).' VND')
            ->line("Địa chỉ giao hàng: {$this->order->customer_address}")
            ->salutation('Cảm ơn bạn đã mua sắm tại Luna Jewelry!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
