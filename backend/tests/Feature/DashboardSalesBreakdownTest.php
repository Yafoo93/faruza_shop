<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardSalesBreakdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_cash_and_mobile_money_sales_breakdowns(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->sale($admin, 'cash', 100, 10);
        $this->sale($admin, 'mobile_money', 75);
        $this->sale($admin, 'card', 25);
        $this->sale($admin, 'cash', 500, 0, 'voided');

        Sanctum::actingAs($admin);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.today_sales', 190)
            ->assertJsonPath('kpis.today_cash_sales', 90)
            ->assertJsonPath('kpis.today_mobile_money_sales', 75)
            ->assertJsonPath('kpis.total_sales', 190)
            ->assertJsonPath('kpis.total_cash_sales', 90)
            ->assertJsonPath('kpis.total_mobile_money_sales', 75);
    }

    private function sale(User $cashier, string $paymentMethod, float $total, float $refunded = 0, string $status = 'completed'): Sale
    {
        return Sale::create([
            'cashier_id' => $cashier->id,
            'subtotal' => $total,
            'discount_amount' => 0,
            'total' => $total,
            'amount_paid' => $total,
            'change_due' => 0,
            'credit_amount' => 0,
            'payment_method' => $paymentMethod,
            'payment_status' => 'paid',
            'status' => $status,
            'refunded_amount' => $refunded,
            'refunded_profit' => 0,
        ]);
    }
}
