@extends('layouts.app')

@section('title', $invoice->number)
@section('subtitle', 'Issued '.($invoice->issued_at?->format('d M Y H:i') ?? 'as a draft').' by '.($invoice->user?->name ?? 'unknown').'.')

@section('actions')
    <button type="button" class="btn" onclick="window.print()">Print</button>

    @can('update', $invoice)
        <a class="btn" href="{{ route('invoices.edit', $invoice) }}">Edit draft</a>
    @endcan

    @can('issue', $invoice)
        <form method="POST" action="{{ route('invoices.issue', $invoice) }}" class="inline">
            @csrf
            <button type="submit" class="btn btn-primary">Issue invoice</button>
        </form>
    @endcan

    @can('void', $invoice)
        <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="inline">
            @csrf
            <button type="submit" class="btn btn-danger">Void invoice</button>
        </form>
    @endcan
@endsection

@section('content')
    <div class="panel">
        <div class="panel-body">
            <div class="doc-head">
                <div>
                    <div class="label muted" style="font-size:.72rem; text-transform:uppercase; letter-spacing:.07em;">Billed to</div>
                    <div class="strong" style="font-size:1.05rem;">{{ $invoice->customer->displayName() }}</div>
                    <div class="muted">
                        @if ($invoice->customer->phone) {{ $invoice->customer->phone }}<br> @endif
                        @if ($invoice->customer->email) {{ $invoice->customer->email }}<br> @endif
                        {{ collect([$invoice->customer->address, $invoice->customer->city])->filter()->implode(', ') }}
                    </div>
                </div>
                <div class="doc-meta">
                    <div><span class="muted">Number</span> <span class="mono strong">{{ $invoice->number }}</span></div>
                    <div><span class="muted">Status</span> <span class="{{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span></div>
                    <div><span class="muted">Issued</span> {{ $invoice->issue_date->format('d M Y') }}</div>
                    <div><span class="muted">Due</span> {{ $invoice->due_date?->format('d M Y') ?? '—' }}</div>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Description</th>
                    <th>SKU</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit price</th>
                    <th class="num">Line total</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="mono muted">{{ $item->product?->sku ?? '—' }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ App\Support\Money::format($item->unit_price_cents) }}</td>
                        <td class="num">{{ App\Support\Money::format($item->line_total_cents) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel-body totals">
            <table>
                <tr><td class="muted">Subtotal</td><td class="num">{{ App\Support\Money::format($invoice->subtotalCents()) }}</td></tr>
                <tr><td class="muted">Discount</td><td class="num">{{ App\Support\Money::format($invoice->discount_cents) }}</td></tr>
                <tr class="grand"><td>Total</td><td class="num">{{ App\Support\Money::format($invoice->total_cents) }}</td></tr>
            </table>
        </div>

        @if ($invoice->notes)
            <div class="panel-body" style="border-top:1px solid var(--line);">
                <div class="muted" style="font-size:.8rem; text-transform:uppercase; letter-spacing:.06em;">Notes</div>
                <p style="margin:6px 0 0;">{{ $invoice->notes }}</p>
            </div>
        @endif
    </div>

    <div class="panel no-print">
        <div class="panel-head">
            <h2>Stock movements from this invoice</h2>
            <a class="btn btn-sm" href="{{ route('stock.index', ['product' => $invoice->items->first()?->product_id]) }}">Ledger</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>Reason</th>
                    <th class="num">Change</th>
                    <th class="num">Balance after</th>
                    <th>When</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoice->stockMovements as $movement)
                    <tr>
                        <td>{{ $movement->product->name }}</td>
                        <td>{{ $movement->reason->label() }}</td>
                        <td class="num {{ $movement->quantity_delta < 0 ? 'neg' : 'pos' }}">
                            {{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}
                        </td>
                        <td class="num">{{ $movement->balance_after }}</td>
                        <td class="muted">{{ $movement->created_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty">
                                <strong>No stock movements yet</strong>
                                They appear the moment this draft is issued.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
