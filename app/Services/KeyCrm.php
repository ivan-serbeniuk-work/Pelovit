<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Order;
use App\Support\Utm;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Передає замовлення й заявки з сайту в KeyCRM, де з ними працюють менеджери.
 *
 * Без KEYCRM_API_KEY сервіс нічого не робить. Збої лише логуються: CRM не
 * повинна зламати оформлення замовлення чи callback оплати. Повторної
 * відправки не буває — після успіху id з CRM зберігається в keycrm_id.
 */
class KeyCrm
{
    private const LEAD_SOURCE_LABELS = [
        'contacts' => 'Контакти',
        'home' => 'Головна',
        'masters' => 'Майстрам',
        'opt' => 'Опт',
        'contract' => 'Контрактне виробництво',
        'contract-calculator' => 'Контрактне виробництво (калькулятор)',
        'contract-tester' => 'Контрактне виробництво (тестер)',
    ];

    private const PAYMENT_LABELS = [
        'liqpay' => 'LiqPay (онлайн)',
        'card' => 'Переказ на картку',
        'cod' => 'Накладений платіж',
    ];

    public function enabled(): bool
    {
        return (bool) config('services.keycrm.key');
    }

    public function pushOrder(Order $order): void
    {
        if (! $this->enabled() || $order->keycrm_id) {
            return;
        }

        try {
            $response = $this->client()->post('order', $this->orderPayload($order));

            if ($response->failed()) {
                Log::error("KeyCRM order #{$order->id} rejected: {$response->status()} ".$response->body());

                return;
            }

            $order->forceFill(['keycrm_id' => $response->json('id')])->saveQuietly();
        } catch (\Throwable $e) {
            Log::error("KeyCRM order #{$order->id} failed: ".$e->getMessage());
        }
    }

    public function pushLead(Lead $lead): void
    {
        if (! $this->enabled() || $lead->keycrm_id) {
            return;
        }

        try {
            $response = $this->client()->post('pipelines/cards', $this->leadPayload($lead));

            if ($response->failed()) {
                Log::error("KeyCRM lead #{$lead->id} rejected: {$response->status()} ".$response->body());

                return;
            }

            $lead->forceFill(['keycrm_id' => $response->json('id')])->saveQuietly();
        } catch (\Throwable $e) {
            Log::error("KeyCRM lead #{$lead->id} failed: ".$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function orderPayload(Order $order): array
    {
        $cfg = config('services.keycrm');
        $fullName = trim($order->first_name.' '.$order->last_name);
        $paymentLabel = self::PAYMENT_LABELS[$order->payment_method] ?? $order->payment_method;

        $managerComment = "Замовлення №{$order->id} з сайту. Оплата: {$paymentLabel}.";
        if ($order->payment_method === 'cod') {
            $managerComment .= ' У суму на сайті включено комісію накладеного платежу.';
        }
        $managerComment .= " Разом на сайті: {$order->total} грн.";

        $payload = [
            'source_id' => (int) $cfg['source_id'],
            // Префікс відділяє наші номери від номерів старого сайту на
            // WordPress, які вже лежать у CRM під тим самим джерелом.
            'source_uuid' => 'site-'.$order->id,
            'buyer_comment' => $order->comment,
            'manager_comment' => $managerComment,
            // CRM читає час як київський, а сервер живе в UTC.
            'ordered_at' => $order->created_at?->copy()->timezone('Europe/Kyiv')->format('Y-m-d H:i:s'),
            'buyer' => array_filter([
                'full_name' => $fullName,
                'email' => $order->email,
                'phone' => $order->phone,
            ]),
            'shipping' => array_filter([
                'delivery_service_id' => $cfg['delivery_service_id'] ? (int) $cfg['delivery_service_id'] : null,
                'shipping_service' => 'Нова Пошта',
                'shipping_address_city' => $order->city,
                'shipping_receive_point' => $order->branch,
                'recipient_full_name' => $fullName,
                'recipient_phone' => $order->phone,
            ]),
            'products' => array_map(static fn (array $item): array => [
                'name' => (string) $item['name'],
                'price' => (float) $item['price'],
                'quantity' => (int) $item['qty'],
            ], (array) $order->items),
        ];

        if ((float) $order->discount > 0) {
            $payload['discount_amount'] = (float) $order->discount;
        }
        if ($utm = Utm::clean($order->utm)) {
            $payload['marketing'] = $utm;
        }
        if ($order->promo_code) {
            $payload['promocode'] = $order->promo_code;
        }
        if ($payment = $this->orderPayment($order, $paymentLabel)) {
            $payload['payments'] = [$payment];
        }
        if ($cfg['order_number_field']) {
            $payload['custom_fields'] = [
                ['uuid' => $cfg['order_number_field'], 'value' => $order->id],
            ];
        }

        return array_filter($payload, static fn ($value) => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function leadPayload(Lead $lead): array
    {
        $cfg = config('services.keycrm');
        $label = self::LEAD_SOURCE_LABELS[$lead->source] ?? $lead->source;
        $isB2b = $lead->source === 'opt' || str_starts_with((string) $lead->source, 'contract');

        $comment = array_filter([
            "Заявка №{$lead->id} з сайту, форма «{$label}».",
            "Зручний спосіб зв'язку: {$lead->contact_method}.",
            $lead->company ? "Компанія: {$lead->company}." : null,
            $lead->details,
        ]);

        return array_filter([
            ...(Utm::clean($lead->utm) ?? []),
            'title' => "Заявка з сайту: {$label}",
            'source_id' => (int) $cfg['source_id'],
            'pipeline_id' => (int) ($isB2b ? $cfg['pipeline_b2b_id'] : $cfg['pipeline_id']) ?: null,
            'manager_comment' => implode("\n", $comment),
            'contact' => [
                'full_name' => $lead->name,
                'phone' => $lead->phone,
            ],
        ]);
    }

    /**
     * Запис про оплату. Переказ на картку лишаємо без запису: менеджер сам
     * відмічає його, коли гроші прийдуть.
     *
     * @return array<string, mixed>|null
     */
    private function orderPayment(Order $order, string $label): ?array
    {
        $cfg = config('services.keycrm');

        $methodId = match ($order->payment_method) {
            'liqpay' => $cfg['payment_liqpay_id'],
            'cod' => $cfg['payment_cod_id'],
            default => null,
        };

        if ($order->payment_method === 'card' || (! $methodId && $order->payment_method !== 'liqpay')) {
            return null;
        }

        $paid = $order->payment_status === 'paid';

        return array_filter([
            'payment_method_id' => $methodId ? (int) $methodId : null,
            'payment_method' => $methodId ? null : 'LiqPay',
            'amount' => (float) $order->total,
            'description' => $label.($order->payment_id ? " · платіж {$order->payment_id}" : ''),
            'status' => $paid ? 'paid' : 'not_paid',
            'payment_date' => $paid ? now()->format('Y-m-d H:i:s') : null,
        ], static fn ($value) => $value !== null);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.keycrm.url'), '/'))
            ->withToken((string) config('services.keycrm.key'))
            ->acceptJson()
            ->asJson()
            ->timeout(8);
    }
}
