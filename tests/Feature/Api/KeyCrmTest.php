<?php

namespace Tests\Feature\Api;

use App\Mail\LeadNotification;
use App\Models\Lead;
use App\Models\Order;
use App\Services\OrderNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class KeyCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        // Жоден тест не повинен дістатися до справжньої CRM.
        Http::preventStrayRequests();
    }

    private function orderPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Іван',
            'last_name' => 'Петренко',
            'phone' => '+380631234567',
            'email' => 'test@example.com',
            'city' => 'Одеса, Одеська',
            'branch' => 'Відділення №5',
            'payment_method' => 'cod',
            'comment' => 'Подзвоніть перед відправкою',
            'items' => [
                ['id' => 1, 'name' => 'Крем', 'price' => 199.00, 'qty' => 2],
            ],
        ], $overrides);
    }

    public function test_nothing_is_sent_without_api_key(): void
    {
        config(['services.keycrm.key' => null]);
        Http::fake();

        $this->postJson('/api/orders', $this->orderPayload())->assertCreated();
        $this->postJson('/api/leads', [
            'name' => 'Оксана', 'phone' => '+380501234567', 'contact_method' => 'call', 'source' => 'contacts',
        ])->assertCreated();

        Http::assertNothingSent();
        $this->assertNull(Order::first()->keycrm_id);
    }

    public function test_order_is_pushed_to_keycrm(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 9001], 201)]);

        $this->postJson('/api/orders', $this->orderPayload())->assertCreated();

        $order = Order::first();
        $this->assertSame(9001, (int) $order->keycrm_id);

        Http::assertSent(function (Request $request) use ($order) {
            $data = $request->data();

            return $request->url() === 'https://openapi.keycrm.app/v1/order'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $data['source_id'] === 8
                && $data['source_uuid'] === 'site-'.$order->id
                && $data['buyer']['full_name'] === 'Іван Петренко'
                && $data['buyer']['phone'] === '+380631234567'
                && $data['shipping']['shipping_address_city'] === 'Одеса, Одеська'
                && $data['shipping']['shipping_receive_point'] === 'Відділення №5'
                && $data['shipping']['delivery_service_id'] === 4
                && $data['products'] === [['name' => 'Крем', 'price' => 199.0, 'quantity' => 2]]
                && $data['payments'][0]['payment_method_id'] === 7
                && $data['payments'][0]['status'] === 'not_paid'
                && $data['custom_fields'] === [['uuid' => 'OR_1010', 'value' => $order->id]]
                && $data['buyer_comment'] === 'Подзвоніть перед відправкою';
        });
    }

    public function test_card_transfer_order_has_no_payment_record(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 9002], 201)]);

        $this->postJson('/api/orders', $this->orderPayload(['payment_method' => 'card']))->assertCreated();

        Http::assertSent(fn (Request $request) => ! array_key_exists('payments', $request->data()));
    }

    public function test_liqpay_order_waits_for_payment(): void
    {
        config(['services.keycrm.key' => 'test-key', 'services.liqpay.public_key' => 'pub', 'services.liqpay.private_key' => 'priv']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 9003], 201)]);

        $this->postJson('/api/orders', $this->orderPayload(['payment_method' => 'liqpay']))->assertCreated();

        // Неоплачене замовлення в CRM не йде — так само, як і листи.
        Http::assertNothingSent();
    }

    public function test_paid_liqpay_order_is_pushed_as_paid_once(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 9004], 201)]);

        $order = Order::create([
            'first_name' => 'Іван', 'last_name' => 'Петренко', 'phone' => '+380631234567',
            'email' => 'test@example.com', 'city' => 'Одеса', 'branch' => '5',
            'payment_method' => 'liqpay', 'payment_status' => 'paid', 'payment_id' => '555',
            'items' => [['id' => 1, 'name' => 'Крем', 'price' => 199.00, 'qty' => 2]],
            'total' => 398, 'discount' => 0,
        ]);

        $notifier = app(OrderNotifier::class);
        $notifier->send($order);
        $notifier->send($order->fresh());

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $payment = $request->data()['payments'][0];

            return $payment['status'] === 'paid' && $payment['payment_method'] === 'LiqPay';
        });
    }

    public function test_crm_failure_does_not_break_order(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['message' => 'boom'], 500)]);

        $this->postJson('/api/orders', $this->orderPayload())->assertCreated();

        $this->assertNull(Order::first()->keycrm_id);
    }

    public function test_lead_is_pushed_to_pipeline(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 77], 201)]);

        $this->postJson('/api/leads', [
            'name' => 'Оксана', 'phone' => '+380501234567', 'contact_method' => 'telegram',
            'company' => 'Салон', 'details' => 'Хочу прайс', 'source' => 'opt',
        ])->assertCreated();

        $this->assertSame(77, (int) Lead::first()->keycrm_id);

        Http::assertSent(function (Request $request) {
            $data = $request->data();

            return $request->url() === 'https://openapi.keycrm.app/v1/pipelines/cards'
                && $data['pipeline_id'] === 3
                && $data['source_id'] === 8
                && $data['contact'] === ['full_name' => 'Оксана', 'phone' => '+380501234567']
                && str_contains($data['manager_comment'], 'Хочу прайс')
                && str_contains($data['manager_comment'], 'Салон');
        });
    }

    public function test_lead_mail_is_duplicated_to_copy_addresses(): void
    {
        config([
            'services.keycrm.key' => null,
            'mail.admin_email' => 'admin@example.com',
            'mail.lead_copy_emails' => ['sales@example.com'],
        ]);

        $this->postJson('/api/leads', [
            'name' => 'Оксана', 'phone' => '+380501234567', 'contact_method' => 'call', 'source' => 'contacts',
        ])->assertCreated();

        Mail::assertSent(LeadNotification::class, fn ($m) => $m->hasTo('admin@example.com'));
        Mail::assertSent(LeadNotification::class, fn ($m) => $m->hasTo('sales@example.com'));
    }

    public function test_utm_is_stored_and_sent_with_order(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 9005], 201)]);

        $this->postJson('/api/orders', $this->orderPayload([
            'utm' => ['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => ' winter ', 'utm_term' => '', 'evil' => 'x'],
        ]))->assertCreated();

        $expected = ['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'winter'];
        $this->assertSame($expected, Order::first()->utm);
        Http::assertSent(fn (Request $request) => $request->data()['marketing'] === $expected);
    }

    public function test_order_without_utm_has_no_marketing_block(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 9006], 201)]);

        $this->postJson('/api/orders', $this->orderPayload())->assertCreated();

        $this->assertNull(Order::first()->utm);
        Http::assertSent(fn (Request $request) => ! array_key_exists('marketing', $request->data()));
    }

    public function test_utm_is_stored_and_sent_with_lead(): void
    {
        config(['services.keycrm.key' => 'test-key']);
        Http::fake(['openapi.keycrm.app/*' => Http::response(['id' => 78], 201)]);

        $this->postJson('/api/leads', [
            'name' => 'Оксана', 'phone' => '+380501234567', 'contact_method' => 'call', 'source' => 'contract-calculator',
            'utm' => ['utm_source' => 'facebook', 'utm_campaign' => 'b2b'],
        ])->assertCreated();

        $this->assertSame(['utm_source' => 'facebook', 'utm_campaign' => 'b2b'], Lead::first()->utm);
        Http::assertSent(function (Request $request) {
            $data = $request->data();

            return $data['utm_source'] === 'facebook' && $data['utm_campaign'] === 'b2b' && $data['pipeline_id'] === 3;
        });
    }
}
