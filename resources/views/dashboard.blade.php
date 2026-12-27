@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Warehouse and invoicing at a glance.')

@section('actions')
    @can('create', App\Models\Invoice::class)
        <a class="btn btn-primary" href="{{ route('invoices.create') }}">New invoice</a>
    @endcan
@endsection

@section('content')
    <div class="cards">
        <div class="card">
            <div class="label">Revenue this month</div>
            <div class="kpi">{{ App\Support\Money::format($revenueThisMonth) }}</div>
            <div class="hint">{{ $invoicesThisMonth }} issued {{ Str::plural('invoice', $invoicesThisMonth) }}</div>
        </div>
        <div class="card">
            <div class="label">Stock value at cost</div>
            <div class="kpi">{{ App\Support\Money::format($stockValue) }}</div>
            <div class="hint">Across active products</div>
        </div>
        <div class="card">
            <div class="label">Low stock</div>
            <div class="kpi">{{ $lowStockCount }}</div>
            <div class="hint">{{ $lowStockCount > 0 ? 'At or below reorder level' : 'Everything above reorder level' }}</div>
        </div>
        <div class="card">
            <div class="label">Customers</div>
            <div class="kpi">{{ $customerCount }}</div>
            <div class="hint">On the books</div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Recent invoices</h2>
            <a class="btn btn-sm" href="{{ route('invoices.index') }}">All invoices</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Number</th>
                    <th>Customer</th>
                    <th>Issued</th>
                    <th>Status</th>
                    <th class="num">Total</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($recentInvoices as $invoice)
                    <tr>
                        <td class="mono"><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                        <td>{{ $invoice->customer->displayName() }}</td>
                        <td>{{ $invoice->issue_date->format('d M Y') }}</td>
                        <td><span class="{{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span></td>
                        <td class="num">{{ App\Support\Money::format($invoice->total_cents) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty">
                                <strong>No invoices yet</strong>
                                Create one and the stock ledger will follow it.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Latest stock movements</h2>
            <a class="btn btn-sm" href="{{ route('stock.index') }}">Full ledger</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>Reason</th>
                    <th>Source</th>
                    <th class="num">Change</th>
                    <th class="num">Balance</th>
                    <th>By</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($recentMovements as $movement)
                    <tr>
                        <td>{{ $movement->product->name }}</td>
                        <td>{{ $movement->reason->label() }}</td>
                        <td class="muted">
                            @if ($movement->source instanceof App\Models\Invoice)
                                <a href="{{ route('invoices.show', $movement->source) }}">{{ $movement->source->number }}</a>
                            @else
                                {{ $movement->note ?? '—' }}
                            @endif
                        </td>
                        <td class="num {{ $movement->quantity_delta < 0 ? 'neg' : 'pos' }}">
                            {{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}
                        </td>
                        <td class="num">{{ $movement->balance_after }}</td>
                        <td class="muted">{{ $movement->user?->name ?? 'system' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <strong>Nothing has moved yet</strong>
                                Stock movements appear here as soon as an invoice is issued.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
