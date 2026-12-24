<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_reuse_a_category_for_products(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/categories', ['name' => 'Beverages'])
            ->assertCreated()
            ->assertJsonPath('name', 'Beverages');

        foreach (['Milo', 'Tea'] as $index => $name) {
            $this->postJson('/api/products', [
                'name' => $name,
                'sku' => 'DRINK-'.$index,
                'category' => 'Beverages',
                'cost_price' => 5,
                'selling_price' => 7,
                'stock_qty' => 10,
                'min_stock_threshold' => 2,
            ])->assertCreated();
        }

        $this->assertDatabaseCount('products', 2);

        $category = Category::where('name', 'Beverages')->firstOrFail();
        $this->patchJson("/api/categories/{$category->id}", ['name' => 'Drinks'])
            ->assertOk()
            ->assertJsonPath('name', 'Drinks');
        $this->assertDatabaseMissing('products', ['category' => 'Beverages']);
        $this->getJson("/api/categories/{$category->id}")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Milo')
            ->assertJsonMissingPath('0.cost_price');
    }

    public function test_product_rejects_a_category_that_has_not_been_created(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/products', [
            'name' => 'Unknown product',
            'sku' => 'UNKNOWN-1',
            'category' => 'Not created',
            'cost_price' => 5,
            'selling_price' => 7,
            'stock_qty' => 10,
            'min_stock_threshold' => 2,
        ])->assertUnprocessable();
    }

    public function test_used_category_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Beverages']);
        Product::create([
            'name' => 'Milo',
            'sku' => 'MILO-1',
            'category' => 'Beverages',
            'cost_price' => 5,
            'selling_price' => 7,
            'stock_qty' => 10,
            'min_stock_threshold' => 2,
        ]);
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertUnprocessable();
    }
}
