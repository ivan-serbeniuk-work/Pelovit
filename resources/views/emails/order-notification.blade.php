<x-mail::message>
# Нове замовлення #{{ $order->id }}

**{{ $order->first_name }} {{ $order->last_name }}** оформив(ла) замовлення на суму **{{ number_format($order->total, 0, '.', ' ') }} ₴**.

---

## Склад замовлення

<x-mail::table>
| Товар | Кількість | Ціна |
|:------|:---------:|-----:|
@foreach($order->items as $item)
| {{ $item['name'] }} | {{ $item['qty'] }} шт. | {{ number_format($item['price'] * $item['qty'], 0, '.', ' ') }} ₴ |
@endforeach
</x-mail::table>

**Разом: {{ number_format($order->total, 0, '.', ' ') }} ₴**

---

## Контактні дані

- **Ім'я:** {{ $order->first_name }} {{ $order->last_name }}
- **Телефон:** {{ $order->phone }}
@if($order->email)
- **Email:** {{ $order->email }}
@endif
@if($order->city)
- **Місто:** {{ $order->city }}
@endif
@if($order->branch)
- **Відділення НП:** {{ $order->branch }}
@endif
- **Оплата:** {{ $order->paymentMethodLabel().($order->payment_method === 'liqpay' ? ' ('.$order->paymentStatusLabel().')' : '') }}
@if($order->comment)
- **Коментар:** {{ $order->comment }}
@endif
@if($utm = \App\Support\Utm::summary($order->utm))
- **Реклама (UTM):** {{ $utm }}
@endif

<x-mail::button :url="config('app.url') . '/admin'">
Відкрити в адмінці
</x-mail::button>

</x-mail::message>
