<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $status = $request->query('status');
        $search = trim((string) $request->query('q'));

        $invoices = Invoice::query()
            ->with('customer')
            ->when($status && InvoiceStatus::tryFrom($status), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('number', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")
                            ->orWhere('company', 'like', "%{$search}%"));
                });
            })
            ->latest('issue_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('invoices.index', [
            'invoices' => $invoices,
            'status' => $status,
            'search' => $search,
            'totals' => [
                'issued' => (int) Invoice::where('status', InvoiceStatus::Issued)->sum('total_cents'),
                'draft' => Invoice::where('status', InvoiceStatus::Draft)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Invoice::class);

        return view('invoices.create', [
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->invoices->create($request->invoiceData(), $request->user());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice '.$invoice->number.' saved as a draft.');
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['items.product', 'customer', 'user', 'stockMovements.product']);

        return view('invoices.show', ['invoice' => $invoice]);
    }

    public function edit(Invoice $invoice): View
    {
        $this->authorize('update', $invoice);

        $invoice->load('items');

        return view('invoices.edit', [
            'invoice' => $invoice,
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(StoreInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('update', $invoice);

        $invoice->forceFill([
            'customer_id' => (int) $request->input('customer_id'),
            'issue_date' => $request->input('issue_date'),
            'due_date' => $request->input('due_date') ?: null,
            'discount_cents' => (int) $request->input('discount_cents'),
            'notes' => $request->input('notes'),
        ])->save();

        $this->invoices->replaceItems($invoice, $request->items());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Draft invoice updated.');
    }

    public function issue(Invoice $invoice): RedirectResponse
    {
        $this->authorize('issue', $invoice);

        $this->invoices->issue($invoice, request()->user());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice issued. Stock has been taken out of the warehouse.');
    }

    public function void(Invoice $invoice): RedirectResponse
    {
        $this->authorize('void', $invoice);

        $this->invoices->void($invoice, request()->user());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice voided. The stock went back into the warehouse.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $this->authorize('delete', $invoice);

        $number = $invoice->number;
        $invoice->delete();

        return redirect()
            ->route('invoices.index')
            ->with('status', 'Draft invoice '.$number.' deleted.');
    }
}
