<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PromoCode;
use App\Services\LiqPayService;
use App\Services\OrderNotifier;
use App\Support\Utm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class OrderApiController extends Controller
{
    private const COD_FEE = 20;

    public function store(Request $request, LiqPayService $liqpay, OrderNotifier $notifier): JsonResponse
    {
        // Email обовʼязковий: це єдиний канал, яким покупець отримує
        // підтвердження та персональне посилання на статус замовлення.
        //
        // Виняток — запити із застосунку. Уже встановлені APK зібрані до цієї
        // зміни й надсилають замовлення без пошти; якби бекенд відповідав 422,
        // вони перестали б оформлювати замовлення до оновлення застосунку.
        // У нових збірках пошта лишається обовʼязковою на самій формі, тож це
        // послаблення — тимчасовий місток сумісності, а не постійна поведінка.
        // Заголовок не є захистом: підробити його тривіально, але тут він
        // впливає лише на суворість валідації, а не на доступ до чогось.
        $emailRule = $request->header('X-App-Platform') ? 'nullable' : 'required';

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => $emailRule.'|email|max:255',
            'city' => 'required|string|max:255',
            'branch' => 'required|string|max:255',
            'payment_method' => 'required|in:card,cod,liqpay',
            'comment' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric',
            'items.*.qty' => 'required|integer|min:1',
            'promo_code' => 'nullable|string|max:64',
            ...Utm::rules(),
        ]);
        $validated['utm'] = Utm::clean($validated['utm'] ?? null);

        // LiqPay must be configured before it can be offered; otherwise the
        // customer would be redirected to a broken checkout with an empty key.
        if ($validated['payment_method'] === 'liqpay' && ! config('services.liqpay.public_key')) {
            throw ValidationException::withMessages([
                'payment_method' => ['Онлайн-оплата тимчасово недоступна. Оберіть інший спосіб оплати.'],
            ]);
        }

        // Recompute money server-side; never trust a client-supplied total.
        $subtotal = collect($validated['items'])
            ->sum(fn ($item) => (float) $item['price'] * (int) $item['qty']);
        $codFee = $validated['payment_method'] === 'cod' ? self::COD_FEE : 0;

        $order = DB::transaction(function () use ($validated, $subtotal, $codFee) {
            $discount = 0.0;
            $appliedCode = null;

            if (! empty($validated['promo_code'])) {
                $promo = PromoCode::active()
                    ->whereRaw('UPPER(code) = ?', [strtoupper(trim($validated['promo_code']))])
                    ->lockForUpdate()
                    ->first();

                $error = $promo
                    ? $promo->validationError($subtotal)
                    : 'Промокод недійсний';

                if ($error) {
                    throw ValidationException::withMessages(['promo_code' => [$error]]);
                }

                $discount = $promo->discountFor($subtotal);
                $appliedCode = $promo->code;
                $promo->increment('used_count');
            }

            $total = max(0, $subtotal - $discount) + $codFee;

            return Order::create([
                ...$validated,
                'items' => $validated['items'],
                'discount' => $discount,
                'promo_code' => $appliedCode,
                'total' => $total,
            ]);
        });

        // For online LiqPay payment the order is not paid yet: defer the
        // confirmation emails to the payment callback and hand the checkout
        // payload back to the client so it can redirect to LiqPay.
        if ($order->payment_method === 'liqpay') {
            // Застосунок не може сабмітити форму у власному WebView — 3-D Secure
            // там ламається. Замість пейлоада він отримує підписане посилання,
            // яке відкриває в зовнішньому браузері.
            if ($request->header('X-App-Platform')) {
                return response()->json([
                    'success' => true,
                    'order_id' => $order->id,
                    'payment_url' => URL::temporarySignedRoute(
                        'liqpay.pay',
                        now()->addMinutes(30),
                        ['order' => $order->id],
                    ),
                ], 201);
            }

            return response()->json([
                'success' => true,
                'order_id' => $order->id,
                'liqpay' => $liqpay->checkoutData($order),
            ], 201);
        }

        $notifier->send($order);

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'track_token' => $order->track_token,
        ], 201);
    }
}
