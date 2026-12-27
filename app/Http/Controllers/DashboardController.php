<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $startOfMonth = Carbon::now()->startOfMonth();

        $issuedThisMonth = Invoice::query()
            ->where('status', InvoiceStatus::Issued)
            ->where('issue_date', '>=', $startOfMonth);

        $stockValue = Product::query()
            ->where('active', true)
            ->get()
            ->sum(fn (Product $product) => $product->stock_qty * $product->cost_cents);

        return view('dashboard', [
            'revenueThisMonth' => (int) $issuedThisMonth->clone()->sum('total_cents'),
            'invoicesThisMonth' => $issuedThisMonth->clone()->count(),
            'lowStock' => Product::query()
                ->where('active', true)
                ->whereColumn('stock_qty', '<=', 'reorder_level')
                ->orderBy('stock_qty')
                ->limit(5)
                ->get(),
            'lowStockCount' => Product::query()
                ->where('active', true)
                ->whereColumn('stock_qty', '<=', 'reorder_level')
                ->count(),
            'stockValue' => $stockValue,
            'customerCount' => Customer::count(),
            'recentInvoices' => Invoice::query()
                ->with('customer')
                ->latest('issue_date')
                ->latest('id')
                ->limit(6)
                ->get(),
            'recentMovements' => StockMovement::query()
                ->with(['product', 'user'])
                ->latest('id')
                ->limit(6)
                ->get(),
        ]);
    }
}
