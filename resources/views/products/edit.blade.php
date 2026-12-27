@extends('layouts.app')

@section('title', 'Edit '.$product->name)
@section('subtitle', 'Stock is never typed in here. It changes through the ledger below.')

@section('content')
    <div class="panel">
        <div class="panel-body">
            <form method="POST" action="{{ route('products.update', $product) }}">
                @csrf
                @method('PUT')
                @include('products._form')
            </form>
        </div>
    </div>

    @can('adjust', App\Models\Product::class)
        <div class="panel">
            <div class="panel-head">
                <h2>Record a stock adjustment</h2>
                <span class="muted" style="font-size:.82rem;">Current balance: {{ $product->stock_qty }} {{ $product->unit }}</span>
            </div>
            <div class="panel-body">
                <form method="POST" action="{{ route('products.adjust', $product) }}">
                    @csrf
                    <div class="grid-2">
                        <div class="field">
                            <label for="delta">Change (+ or −)</label>
                            <input id="delta" type="number" name="delta" required placeholder="12 or -3">
                            @error('delta') <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="note">Why</label>
                            <input id="note" type="text" name="note" required placeholder="Stock count correction, damage, delivery…">
                            @error('note') <div class="error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <button type="submit" class="btn">Record adjustment</button>
                </form>
            </div>
        </div>
    @endcan

    <div class="panel">
        <div class="panel-head">
            <h2>Movement history</h2>
            <a class="btn btn-sm" href="{{ route('stock.index', ['product' => $product->id]) }}">Open in ledger</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>When</th>
                    <th>Reason</th>
                    <th>Source</th>
                    <th class="num">Change</th>
                    <th class="num">Balance</th>
                    <th>By</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($product->movements()->with(['user', 'source'])->limit(10)->get() as $movement)
                    <tr>
                        <td class="muted">{{ $movement->created_at->format('d M Y H:i') }}</td>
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
                    <tr><td colspan="6"><div class="empty"><strong>No movements yet</strong>Nothing has gone in or out.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
