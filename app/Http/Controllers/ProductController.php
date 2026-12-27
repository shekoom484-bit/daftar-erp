<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\StoreProductRequest;
use App\Models\Product;
use App\Services\StockService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly StockService $stock)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->query('q'));
        $lowOnly = $request->boolean('low');

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($lowOnly, fn ($query) => $query->whereColumn('stock_qty', '<=', 'reorder_level'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'search' => $search,
            'lowOnly' => $lowOnly,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.create', ['product' => new Product(['unit' => 'piece', 'active' => true])]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::create([
            'sku' => $request->string('sku')->upper()->toString(),
            'name' => $request->string('name')->toString(),
            'unit' => $request->string('unit')->toString(),
            'price_cents' => Money::parse($request->input('price')),
            'cost_cents' => Money::parse($request->input('cost')),
            'reorder_level' => (int) $request->input('reorder_level', 0),
            'active' => $request->boolean('active', true),
            'stock_qty' => 0,
        ]);

        return redirect()
            ->route('products.index')
            ->with('status', $product->name.' added. Record an opening balance to put stock in it.');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.edit', ['product' => $product]);
    }

    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $product->update([
            'sku' => $request->string('sku')->upper()->toString(),
            'name' => $request->string('name')->toString(),
            'unit' => $request->string('unit')->toString(),
            'price_cents' => Money::parse($request->input('price')),
            'cost_cents' => Money::parse($request->input('cost')),
            'reorder_level' => (int) $request->input('reorder_level', 0),
            'active' => $request->boolean('active'),
        ]);

        return redirect()
            ->route('products.index')
            ->with('status', $product->name.' updated.');
    }

    public function adjust(AdjustStockRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('adjust', Product::class);

        $this->stock->adjust(
            $product,
            (int) $request->input('delta'),
            $request->string('note')->toString(),
            $request->user(),
        );

        return redirect()
            ->route('products.index')
            ->with('status', 'Stock adjusted for '.$product->name.'.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        if ($product->invoiceItems()->exists() || $product->movements()->exists()) {
            return redirect()
                ->route('products.index')
                ->withErrors(['product' => 'This product has documents against it, so it is deactivated instead of deleted.']);
        }

        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('status', $name.' removed.');
    }
}
