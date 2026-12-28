<?php

namespace App\Services;

use App\Mail\OrderConfirmation;
use App\Mail\OrderNotification;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the customer confirmation and admin notification emails for an order
 * and hands the order over to KeyCRM.
 *
 * Shared by the order-creation flow (card/cod, sent immediately) and the LiqPay
 * callback (liqpay, sent once payment is confirmed). Failures are logged, never
 * thrown — email must not break order creation or the payment callback.
 */
class OrderNotifier
{
    public function __construct(private KeyCrm $keyCrm) {}

    public function send(Order $order): void
    {
        try {
            if ($order->email) {
                Mail::to($order->email)->send(new OrderConfirmation($order));
            }
        } catch (\Throwable $e) {
            Log::error('Mail send failed: '.$e->getMessage());
        }

        // Кожному адресату окремий лист і окремий try: збій на одній адресі
        // не повинен залишити без сповіщення решту.
        $recipients = array_unique(array_filter([
            config('mail.admin_email'),
            ...config('mail.order_copy_emails', []),
        ]));

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient)->send(new OrderNotification($order));
            } catch (\Throwable $e) {
                Log::error("Order notification to {$recipient} failed: ".$e->getMessage());
            }
        }

        // Туди ж, де листи: замовлення потрапляє в CRM у ту саму мить, коли
        // про нього дізнаються менеджери (для LiqPay — після оплати).
        $this->keyCrm->pushOrder($order);
    }
}
