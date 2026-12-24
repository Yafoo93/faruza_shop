<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PosIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_product_lines_are_combined_before_stock_validation(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $product = $this->product(['stock_qty' => 5]);
        Sanctum::actingAs($cashier);

        $this->postJson('/api/sales', [
            'payment_method' => 'cash',
            'amount_paid' => 80,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4],
                ['product_id' => $product->id, 'quantity' => 4],
            ],
        ])->assertUnprocessable();

        $this->assertSame(5, $product->fresh()->stock_qty);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_pack_and_single_lines_share_stock_and_refunds_use_the_original_pack_size(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $product = $this->product(['stock_qty' => 12, 'selling_price' => 4, 'pack_size' => 10, 'pack_price' => 31]);
        $payload = [
            'payment_method' => 'cash',
            'amount_paid' => 39,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'sale_unit' => 'pack'],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ];

        $this->postJson('/api/sales', $payload)->assertUnprocessable();
        $this->assertSame(12, $product->fresh()->stock_qty);

        $payload['items'][1]['quantity'] = 2;
        $sale = $this->postJson('/api/sales', $payload)->assertCreated()
            ->assertJsonPath('sale.total', '39.00')
            ->assertJsonPath('sale.total_quantity', 12)
            ->assertJsonPath('sale.items.0.unit_price', '31.00')
            ->json('sale');
        $this->assertSame(0, $product->fresh()->stock_qty);

        $product->update(['pack_size' => 8]);
        $this->postJson("/api/sales/{$sale['id']}/refund", [
            'reason' => 'Pack returned',
            'items' => [['sale_item_id' => $sale['items'][0]['id'], 'quantity' => 1]],
        ])->assertOk();
        $this->assertSame(10, $product->fresh()->stock_qty);
    }

    public function test_sale_is_always_attributed_to_authenticated_cashier(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $other = User::factory()->create(['role' => 'admin']);
        $product = $this->product();
        Sanctum::actingAs($cashier);

        $response = $this->postJson('/api/sales', [
            'cashier_id' => $other->id,
            'payment_method' => 'cash',
            'amount_paid' => 10,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertSame($cashier->id, $response->json('sale.cashier_id'));
    }

    public function test_archived_product_cannot_be_sold(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $product = $this->product(['archived_at' => now()]);
        Sanctum::actingAs($cashier);

        $this->postJson('/api/sales', [
            'payment_method' => 'cash',
            'amount_paid' => 10,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertUnprocessable();
    }

    public function test_customer_payment_reconciles_the_credit_sale(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = Customer::create([
            'name' => 'Credit Customer',
            'phone' => '0200000000',
            'outstanding_balance' => 50,
        ]);
        $sale = Sale::create([
            'cashier_id' => $admin->id,
            'customer_id' => $customer->id,
            'subtotal' => 50,
            'discount_amount' => 0,
            'total' => 50,
            'amount_paid' => 0,
            'change_due' => 0,
            'credit_amount' => 50,
            'payment_method' => 'credit',
            'payment_status' => 'unpaid',
            'status' => 'completed',
        ]);
        Sanctum::actingAs($admin);

        $this->postJson("/api/customers/{$customer->id}/payment", [
            'amount' => 20,
            'payment_method' => 'cash',
            'sale_id' => $sale->id,
        ])->assertOk();

        $sale->refresh();
        $this->assertSame('30.00', $sale->credit_amount);
        $this->assertSame('20.00', $sale->amount_paid);
        $this->assertSame('partial', $sale->payment_status);
    }

    private function product(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Test Product',
            'sku' => 'TEST-'.uniqid(),
            'category' => 'Test',
            'cost_price' => 5,
            'selling_price' => 10,
            'stock_qty' => 10,
            'min_stock_threshold' => 2,
        ], $overrides));
    }
}
