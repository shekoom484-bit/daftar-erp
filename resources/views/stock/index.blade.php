@extends('layouts.app')

@section('title', 'Stock ledger')
@section('subtitle', 'Every change, with the document that caused it.')

@section('content')
    <div class="panel">
        <form class="filters" method="GET" action="{{ route('stock.index') }}">
            <select name="product">
                <option value="">All products</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected($productId === $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
            <select name="reason">
                <option value="">All reasons</option>
                @foreach (App\Enums\StockReason::cases() as $case)
                    <option value="{{ $case->value }}" @selected($reason === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">Filter</button>
            @if ($productId || $reason)
                <a class="btn-link" href="{{ route('stock.index') }}">Clear</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>When</th>
                    <th>Product</th>
                    <th>Reason</th>
                    <th>Source document</th>
                    <th class="num">Change</th>
                    <th class="num">Balance after</th>
                    <th>By</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td class="muted">{{ $movement->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <a href="{{ route('products.edit', $movement->product) }}">{{ $movement->product->name }}</a>
                        </td>
                        <td>{{ $movement->reason->label() }}</td>
                        <td class="muted">
                            @if ($movement->source instanceof App\Models\Invoice)
                                <a href="{{ route('invoices.show', $movement->source) }}">{{ $movement->source->number }}</a>
                            @else
                                {{ $movement->note ?? '—' }}
                            @endif
                        </td>
                        <td class="num {{ $movement->quantity_delta < 0 ? 'neg' : 'pos' }}">{{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}</td>
                        <td class="num">{{ $movement->balance_after }}</td>
                        <td class="muted">{{ $movement->user?->name ?? 'system' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <strong>Nothing in the ledger</strong>
                                Movements appear when an invoice is issued or stock is adjusted.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['paginator' => $movements])
    </div>
@endsection
