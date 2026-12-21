<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SensitiveFinancialDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_does_not_return_cost_or_profit_to_cashier(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $product = $this->product();
        Sanctum::actingAs($cashier);

        $response = $this->postJson('/api/sales', [
            'payment_method' => 'cash',
            'amount_paid' => 20,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $sale = $response->json('sale');
        $this->assertSensitiveFieldsAreHidden($sale);
        $this->assertArrayNotHasKey('cost_price', $sale['items'][0]['product']);
    }

    public function test_sales_list_and_detail_hide_cost_and_profit_from_cashier(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $product = $this->product();
        $sale = Sale::create([
            'cashier_id' => $cashier->id,
            'subtotal' => 10,
            'discount_amount' => 0,
            'total' => 10,
            'amount_paid' => 10,
            'change_due' => 0,
            'credit_amount' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'completed',
            'refunded_profit' => 0,
        ]);
        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 10,
            'unit_cost' => 5,
            'line_total' => 10,
            'line_profit' => 5,
            'refunded_total' => 0,
            'refunded_profit' => 0,
        ]);
        Sanctum::actingAs($cashier);

        $listSale = $this->getJson('/api/sales')->assertOk()->json('sales.data.0');
        $this->assertSensitiveFieldsAreHidden($listSale);

        $detailSale = $this->getJson("/api/sales/{$sale->id}")->assertOk()->json('sale');
        $this->assertSensitiveFieldsAreHidden($detailSale);
        $this->assertArrayNotHasKey('cost_price', $detailSale['items'][0]['product']);
    }

    public function test_product_cost_is_visible_only_to_admin(): void
    {
        $product = $this->product();

        Sanctum::actingAs(User::factory()->create(['role' => 'cashier']));
        $cashierProduct = $this->getJson("/api/products/{$product->id}")->assertOk()->json();
        $this->assertArrayNotHasKey('cost_price', $cashierProduct);

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $adminProduct = $this->getJson("/api/products/{$product->id}")->assertOk()->json();
        $this->assertArrayHasKey('cost_price', $adminProduct);
    }

    private function assertSensitiveFieldsAreHidden(array $sale): void
    {
        $this->assertArrayNotHasKey('refunded_profit', $sale);
        $this->assertNotEmpty($sale['items']);
        $this->assertArrayNotHasKey('unit_cost', $sale['items'][0]);
        $this->assertArrayNotHasKey('line_profit', $sale['items'][0]);
        $this->assertArrayNotHasKey('refunded_profit', $sale['items'][0]);
    }

    private function product(): Product
    {
        return Product::create([
            'name' => 'Protected Product',
            'sku' => 'SECURE-'.uniqid(),
            'category' => 'Test',
            'cost_price' => 5,
            'selling_price' => 10,
            'stock_qty' => 10,
            'min_stock_threshold' => 2,
        ]);
    }
}
