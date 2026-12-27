<?php

namespace App\Http\Controllers;

use App\Enums\StockReason;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $productId = $request->integer('product');
        $reason = $request->query('reason');

        $movements = StockMovement::query()
            ->with(['product', 'user', 'source'])
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->when($reason && StockReason::tryFrom($reason), fn ($query) => $query->where('reason', $reason))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('stock.index', [
            'movements' => $movements,
            'products' => Product::orderBy('name')->get(),
            'productId' => $productId,
            'reason' => $reason,
        ]);
    }
}
