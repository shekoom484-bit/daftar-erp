<?php

namespace Tests\Feature;

use App\Enums\StockReason;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock = 10): Product
    {
        return Product::create([
            'sku' => 'ADJ-001',
            'name' => 'Adjustable product',
            'unit' => 'piece',
            'price_cents' => 5000,
            'cost_cents' => 3000,
            'stock_qty' => $stock,
            'reorder_level' => 2,
            'active' => true,
        ]);
    }

    public function test_an_adjustment_needs_a_reason_and_moves_the_balance(): void
    {
        $admin = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);

        $product = $this->product(10);

        $this->actingAs($admin)
            ->post(route('products.adjust', $product), ['delta' => -3, 'note' => ''])
            ->assertSessionHasErrors('note');

        $this->assertSame(10, $product->fresh()->stock_qty);

        $this->actingAs($admin)
            ->post(route('products.adjust', $product), ['delta' => -3, 'note' => 'Damaged in the store room'])
            ->assertRedirect(route('products.index'));

        $this->assertSame(7, $product->fresh()->stock_qty);

        $movement = StockMovement::where('reason', StockReason::Adjustment)->firstOrFail();

        $this->assertSame(-3, $movement->quantity_delta);
        $this->assertSame(7, $movement->balance_after);
        $this->assertSame('Damaged in the store room', $movement->note);
    }
}
