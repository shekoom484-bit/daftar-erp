<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\StockReason;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(private readonly StockService $stock)
    {
    }

    /**
     * Create a draft invoice with its line items.
     *
     * @param  array{customer_id:int,issue_date:string,due_date?:?string,discount_cents?:int,notes?:?string,items:array<int,array{product_id:int,description?:?string,quantity:int,unit_price_cents:int}>}  $data
     */
    public function create(array $data, ?User $user = null): Invoice
    {
        return DB::transaction(function () use ($data, $user) {
            $invoice = Invoice::create([
                'number' => $this->nextNumber($data['issue_date']),
                'customer_id' => $data['customer_id'],
                'user_id' => $user?->getKey(),
                'status' => InvoiceStatus::Draft,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'] ?? null,
                'discount_cents' => (int) ($data['discount_cents'] ?? 0),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->replaceItems($invoice, $data['items']);

            return $invoice->refresh();
        });
    }

    /** Replace the lines of a draft invoice and recompute its total. */
    public function replaceItems(Invoice $invoice, array $items): void
    {
        if (! $invoice->isDraft()) {
            throw ValidationException::withMessages([
                'items' => 'Only draft invoices can be edited.',
            ]);
        }

        DB::transaction(function () use ($invoice, $items) {
            $invoice->items()->delete();

            $subtotal = 0;

            foreach ($items as $row) {
                $product = Product::findOrFail($row['product_id']);
                $quantity = (int) $row['quantity'];
                $unitPrice = (int) $row['unit_price_cents'];
                $lineTotal = $quantity * $unitPrice;
                $subtotal += $lineTotal;

                InvoiceItem::create([
                    'invoice_id' => $invoice->getKey(),
                    'product_id' => $product->getKey(),
                    'description' => $row['description'] ?? $product->name,
                    'quantity' => $quantity,
                    'unit_price_cents' => $unitPrice,
                    'line_total_cents' => $lineTotal,
                ]);
            }

            $discount = min($invoice->discount_cents, $subtotal);

            $invoice->forceFill([
                'discount_cents' => $discount,
                'total_cents' => $subtotal - $discount,
            ])->save();
        });
    }

    /**
     * Issue a draft invoice: stock leaves the warehouse and each line writes a
     * movement row pointing back at this invoice. Runs in one transaction, so a
     * shortfall on any line leaves stock and ledger untouched.
     */
    public function issue(Invoice $invoice, ?User $user = null): Invoice
    {
        if (! $invoice->isDraft()) {
            throw ValidationException::withMessages([
                'status' => 'Only a draft invoice can be issued.',
            ]);
        }

        $invoice->load('items.product');

        $shortages = $this->shortages($invoice);

        if ($shortages->isNotEmpty()) {
            throw ValidationException::withMessages(['items' => $shortages->all()]);
        }

        DB::transaction(function () use ($invoice, $user) {
            foreach ($invoice->items as $item) {
                $this->stock->record(
                    $item->product,
                    -$item->quantity,
                    StockReason::Invoice,
                    $user,
                    'Invoice '.$invoice->number,
                    $invoice,
                );
            }

            $invoice->forceFill([
                'status' => InvoiceStatus::Issued,
                'issued_at' => now(),
            ])->save();
        });

        return $invoice->refresh();
    }

    /** Void an issued invoice and put the stock back, with reversal movements. */
    public function void(Invoice $invoice, ?User $user = null): Invoice
    {
        if (! $invoice->isIssued()) {
            throw ValidationException::withMessages([
                'status' => 'Only an issued invoice can be voided.',
            ]);
        }

        $invoice->load('items.product');

        DB::transaction(function () use ($invoice, $user) {
            foreach ($invoice->items as $item) {
                $this->stock->record(
                    $item->product,
                    $item->quantity,
                    StockReason::InvoiceVoid,
                    $user,
                    'Voided invoice '.$invoice->number,
                    $invoice,
                );
            }

            $invoice->forceFill([
                'status' => InvoiceStatus::Void,
                'voided_at' => now(),
            ])->save();
        });

        return $invoice->refresh();
    }

    /** @return Collection<int,string> */
    public function shortages(Invoice $invoice): Collection
    {
        return $invoice->items
            ->filter(fn (InvoiceItem $item) => $item->product->stock_qty < $item->quantity)
            ->map(fn (InvoiceItem $item) => sprintf(
                '%s: %d in stock, %d on the invoice.',
                $item->product->name,
                $item->product->stock_qty,
                $item->quantity,
            ))
            ->values();
    }

    /**
     * Sequential per-year document numbers. A sequence table is the right tool
     * once two people issue invoices at the same second; for this single
     * warehouse setup the locked count below is enough and is covered by a test.
     */
    private function nextNumber(string $issueDate): string
    {
        $year = (int) substr($issueDate, 0, 4);

        $last = Invoice::where('number', 'like', 'INV-'.$year.'-%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('number');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return sprintf('INV-%d-%04d', $year, $sequence);
    }
}
