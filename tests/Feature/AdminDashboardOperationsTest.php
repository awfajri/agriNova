<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function order(array $attributes = []): Order
    {
        return Order::query()->create(array_merge([
            'order_number' => 'AGR-' . Str::upper(Str::random(8)),
            'customer_name' => 'Pelanggan Uji',
            'customer_whatsapp' => '08123456789',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'manual_transfer',
            'subtotal' => 100000,
            'shipping_cost' => 0,
            'total' => 100000,
        ], $attributes));
    }

    public function test_revenue_data_only_counts_confirmed_orders_with_payment_timestamp(): void
    {
        $admin = $this->admin();
        $paidAt = now('UTC')->subDays(4);
        $this->order(['payment_status' => 'paid', 'paid_at' => $paidAt, 'total' => 125000]);
        $this->order(['payment_status' => 'pending', 'paid_at' => null, 'total' => 90000]);
        $this->order(['payment_status' => 'paid', 'paid_at' => null, 'total' => 80000]);

        $response = $this->actingAs($admin)
            ->getJson(route('admin.revenue.data', ['period' => 'daily']))
            ->assertOk()
            ->assertJsonPath('transactionCount', 1)
            ->assertJsonPath('total', 125000)
            ->assertJsonCount(30, 'points');

        $this->assertSame('daily', $response->json('period'));
    }

    public function test_revenue_export_returns_a_real_pdf_for_the_selected_period(): void
    {
        $this->actingAs($this->admin());
        $this->order(['payment_status' => 'paid', 'paid_at' => now('UTC'), 'total' => 245000]);

        $response = $this->get(route('admin.revenue.export', ['period' => 'daily']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_quick_status_updates_are_audited_and_invalid_transitions_are_rejected(): void
    {
        $admin = $this->admin();
        $banner = Banner::query()->create([
            'title' => 'Uji status',
            'image_path' => 'images/banner-1.jpg',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.status.update', ['type' => 'banner', 'record' => $banner->id]), ['status' => 'inactive'])
            ->assertOk()
            ->assertJsonPath('status', 'inactive');

        $this->assertDatabaseHas('admin_status_changes', [
            'entity_type' => 'banner',
            'entity_id' => $banner->id,
            'from_status' => 'active',
            'to_status' => 'inactive',
            'changed_by' => $admin->id,
        ]);

        $order = $this->order();
        $this->postJson(route('admin.status.update', ['type' => 'order', 'record' => $order->id]), ['status' => 'processing'])
            ->assertUnprocessable();
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_admin_cannot_manually_mark_an_order_paid_from_order_form(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin())
            ->patch(route('admin.orders.update', $order), [
                'status' => 'processing',
                'payment_status' => 'paid',
                'notes' => 'Coba ubah status pembayaran',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_admin_can_confirm_manual_payment_without_changing_order_status(): void
    {
        $admin = $this->admin();
        $order = $this->order(['status' => 'processing']);

        $this->actingAs($admin)
            ->postJson(route('admin.status.update', ['type' => 'payment', 'record' => $order->id]), [
                'status' => 'paid',
                'confirmed_total' => '100000.00',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('label', 'Terbayar');

        $updated = $order->fresh();
        $this->assertSame('paid', $updated->payment_status);
        $this->assertSame('processing', $updated->status);
        $this->assertNotNull($updated->paid_at);
        $this->assertDatabaseHas('admin_status_changes', [
            'entity_type' => 'payment',
            'entity_id' => $order->id,
            'from_status' => 'pending',
            'to_status' => 'paid',
            'changed_by' => $admin->id,
        ]);
    }

    public function test_manual_payment_can_move_from_pending_to_failure_and_then_paid(): void
    {
        $admin = $this->admin();
        $order = $this->order();
        $url = route('admin.status.update', ['type' => 'payment', 'record' => $order->id]);

        $this->actingAs($admin)
            ->postJson($url, ['status' => 'failure'])
            ->assertOk()
            ->assertJsonPath('status', 'failure');

        $this->assertNull($order->fresh()->paid_at);
        $this->assertSame('pending', $order->fresh()->status);

        $this->postJson($url, [
            'status' => 'paid',
            'confirmed_total' => '100000.00',
        ])->assertOk()->assertJsonPath('status', 'paid');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseHas('admin_status_changes', [
            'entity_type' => 'payment',
            'entity_id' => $order->id,
            'from_status' => 'failure',
            'to_status' => 'paid',
            'changed_by' => $admin->id,
        ]);

        $this->postJson($url, ['status' => 'failure'])->assertUnprocessable();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_manual_payment_requires_the_order_total_to_be_confirmed_and_badges_are_interactive(): void
    {
        $admin = $this->admin();
        $order = $this->order(['payment_reference' => 'TRF-123']);
        $url = route('admin.status.update', ['type' => 'payment', 'record' => $order->id]);

        $this->actingAs($admin)
            ->postJson($url, ['status' => 'paid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('confirmed_total');

        $this->postJson($url, [
            'status' => 'paid',
            'confirmed_total' => '100000.001',
        ])->assertUnprocessable();

        $this->postJson($url, [
            'status' => 'paid',
            'confirmed_total' => '99999.00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('confirmed_total');

        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertDatabaseMissing('admin_status_changes', [
            'entity_type' => 'payment',
            'entity_id' => $order->id,
        ]);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('data-confirm-payment=', false)
            ->assertSee('TRF-123');

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('data-confirm-payment=', false)
            ->assertSee('confirmed_total', false);
    }
}
