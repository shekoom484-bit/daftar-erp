<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\StockReason;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceFlowTest extends TestCase
{
    use RefreshDatabase;

    private ?User $accountantUser = null;

    private function accountant(): User
    {
        if ($this->accountantUser) {
            return $this->accountantUser;
        }

        return $this->accountantUser = User::create([
            'name' => 'Accounts',
            'email' => 'accounts@example.test',
            'password' => 'password',
            'role' => User::ROLE_ACCOUNTANT,
        ]);
    }

    private function product(int $stock = 20, int $price = 10000): Product
    {
        $product = Product::create([
            'sku' => 'SKU-'.fake()->unique()->numerify('####'),
            'name' => 'Test product',
            'unit' => 'piece',
            'price_cents' => $price,
            'cost_cents' => 7000,
            'stock_qty' => 0,
            'reorder_level' => 2,
            'active' => true,
        ]);

        app(StockService::class)->record($product, $stock, StockReason::Opening, $this->accountant(), 'Opening');

        return $product->refresh();
    }

    public function test_a_draft_invoice_totals_its_lines_minus_the_discount(): void
    {
        $product = $this->product(price: 12500);
        $customer = Customer::create(['name' => 'Test customer']);

        $invoice = app(InvoiceService::class)->create([
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-01',
            'discount_cents' => 5000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4, 'unit_price_cents' => 12500],
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price_cents' => 10000],
            ],
        ], $this->accountant());

        $this->assertSame(InvoiceStatus::Draft, $invoice->status);
        $this->assertSame(70000, $invoice->subtotalCents());
        $this->assertSame(65000, $invoice->total_cents);
        $this->assertStringStartsWith('INV-2026-', $invoice->number);
    }

    public function test_issuing_an_invoice_takes_stock_out_and_writes_a_linked_movement(): void
    {
        $product = $this->product(20);
        $customer = Customer::create(['name' => 'Test customer']);
        $service = app(InvoiceService::class);

        $invoice = $service->create([
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-02',
            'items' => [['product_id' => $product->id, 'quantity' => 5, 'unit_price_cents' => 10000]],
        ], $this->accountant());

        $service->issue($invoice, $this->accountant());

        $this->assertSame(InvoiceStatus::Issued, $invoice->fresh()->status);
        $this->assertSame(15, $product->fresh()->stock_qty);

        $movement = StockMovement::where('product_id', $product->id)
            ->where('reason', StockReason::Invoice)
            ->firstOrFail();

        $this->assertSame(-5, $movement->quantity_delta);
        $this->assertSame(15, $movement->balance_after);
        $this->assertSame($invoice->id, $movement->source_id);
        $this->assertSame(Invoice::class, $movement->source_type);
    }

    public function test_an_invoice_cannot_be_issued_when_stock_is_short(): void
    {
        $product = $this->product(3);
        $customer = Customer::create(['name' => 'Test customer']);
        $service = app(InvoiceService::class);

        $invoice = $service->create([
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-03',
            'items' => [['product_id' => $product->id, 'quantity' => 5, 'unit_price_cents' => 10000]],
        ], $this->accountant());

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        try {
            $service->issue($invoice, $this->accountant());
        } finally {
            $this->assertSame(3, $product->fresh()->stock_qty);
            $this->assertSame(0, StockMovement::where('reason', StockReason::Invoice)->count());
            $this->assertSame(InvoiceStatus::Draft, $invoice->fresh()->status);
        }
    }

    public function test_voiding_an_invoice_puts_the_stock_back(): void
    {
        $product = $this->product(10);
        $customer = Customer::create(['name' => 'Test customer']);
        $service = app(InvoiceService::class);
        $admin = User::firstOrCreate(['email' => 'owner@example.test'], [
            'name' => 'Owner',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);

        $invoice = $service->create([
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-04',
            'items' => [['product_id' => $product->id, 'quantity' => 4, 'unit_price_cents' => 10000]],
        ], $admin);

        $service->issue($invoice, $admin);
        $this->assertSame(6, $product->fresh()->stock_qty);

        $service->void($invoice, $admin);

        $this->assertSame(InvoiceStatus::Void, $invoice->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock_qty);
        $this->assertSame(1, StockMovement::where('reason', StockReason::InvoiceVoid)->count());
    }

    public function test_a_discount_larger_than_the_subtotal_is_rejected(): void
    {
        $product = $this->product();
        $customer = Customer::create(['name' => 'Test customer']);

        $this->actingAs($this->accountant())
            ->post(route('invoices.store'), [
                'customer_id' => $customer->id,
                'issue_date' => '2026-12-05',
                'discount' => '500.00',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => '100.00'],
                ],
            ])
            ->assertSessionHasErrors('discount');

        $this->assertSame(0, Invoice::count());
    }

    public function test_the_ledger_always_equals_the_cached_stock_balance(): void
    {
        $product = $this->product(30);
        $customer = Customer::create(['name' => 'Test customer']);
        $service = app(InvoiceService::class);

        foreach ([[3, '2026-12-06'], [7, '2026-12-07']] as [$qty, $date]) {
            $invoice = $service->create([
                'customer_id' => $customer->id,
                'issue_date' => $date,
                'items' => [['product_id' => $product->id, 'quantity' => $qty, 'unit_price_cents' => 10000]],
            ], $this->accountant());

            $service->issue($invoice, $this->accountant());
        }

        $ledger = (int) StockMovement::where('product_id', $product->id)->sum('quantity_delta');

        $this->assertSame($product->fresh()->stock_qty, $ledger);
        $this->assertSame(20, $ledger);
    }
}
