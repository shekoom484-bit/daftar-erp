<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Write one movement row and keep the product's cached balance in step.
     * Every stock change in the system goes through here, so the ledger and
     * the cached stock_qty column can always be reconciled.
     */
    public function record(
        Product $product,
        int $delta,
        StockReason $reason,
        ?User $user = null,
        ?string $note = null,
        ?object $source = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $delta, $reason, $user, $note, $source) {
            $locked = Product::whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $balance = $locked->stock_qty + $delta;

            $locked->forceFill(['stock_qty' => $balance])->save();

            $movement = new StockMovement([
                'product_id' => $locked->getKey(),
                'user_id' => $user?->getKey(),
                'quantity_delta' => $delta,
                'balance_after' => $balance,
                'reason' => $reason,
                'note' => $note,
            ]);

            if ($source !== null) {
                $movement->source()->associate($source);
            }

            $movement->save();

            return $movement;
        });
    }

    public function adjust(Product $product, int $delta, string $note, ?User $user = null): StockMovement
    {
        return $this->record($product, $delta, StockReason::Adjustment, $user, $note);
    }
}
