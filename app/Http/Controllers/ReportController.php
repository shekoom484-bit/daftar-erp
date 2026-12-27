<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(): View
    {
        $monthly = Invoice::query()
            ->selectRaw("substr(issue_date, 1, 7) as month, count(*) as invoices, sum(total_cents) as revenue_cents")
            ->where('status', InvoiceStatus::Issued)
            ->groupBy('month')
            ->orderByDesc('month')
            ->limit(12)
            ->get();

        $stock = Product::query()
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) {
                $ledger = (int) StockMovement::where('product_id', $product->id)->sum('quantity_delta');

                return [
                    'product' => $product,
                    'ledger_balance' => $ledger,
                    'cached_balance' => $product->stock_qty,
                    'matches' => $ledger === $product->stock_qty,
                    'value_cents' => $product->stock_qty * $product->cost_cents,
                ];
            });

        $topProducts = DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('products', 'products.id', '=', 'invoice_items.product_id')
            ->where('invoices.status', InvoiceStatus::Issued->value)
            ->selectRaw('products.name, products.sku, sum(invoice_items.quantity) as units, sum(invoice_items.line_total_cents) as revenue_cents')
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('revenue_cents')
            ->limit(5)
            ->get();

        return view('reports.index', [
            'monthly' => $monthly,
            'stock' => $stock,
            'topProducts' => $topProducts,
            'reconciled' => $stock->every(fn (array $row) => $row['matches']),
            'stockValueCents' => $stock->sum('value_cents'),
        ]);
    }
}
