@extends('layouts.app')

@section('title', 'Products')
@section('subtitle', 'What the warehouse holds, and what it is worth.')

@section('actions')
    @can('create', App\Models\Product::class)
        <a class="btn btn-primary" href="{{ route('products.create') }}">Add product</a>
    @endcan
@endsection

@section('content')
    <div class="panel">
        <form class="filters" method="GET" action="{{ route('products.index') }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Name or SKU">
            <label class="muted" style="display:flex; align-items:center; gap:6px; font-size:.85rem;">
                <input type="checkbox" name="low" value="1" @checked($lowOnly) style="width:auto;"> Low stock only
            </label>
            <button class="btn" type="submit">Filter</button>
            @if ($search !== '' || $lowOnly)
                <a class="btn-link" href="{{ route('products.index') }}">Clear</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th class="num">In stock</th>
                    <th class="num">Reorder at</th>
                    <th class="num">Price</th>
                    <th class="num">Cost</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <div class="strong">{{ $product->name }}</div>
                            @unless ($product->active)
                                <span class="badge badge-neutral">Inactive</span>
                            @endunless
                        </td>
                        <td class="mono muted">{{ $product->sku }}</td>
                        <td class="num">
                            {{ $product->stock_qty }} {{ $product->unit }}
                            @if ($product->isLowStock())
                                <span class="badge badge-warn" style="margin-left:6px;">Low</span>
                            @endif
                        </td>
                        <td class="num muted">{{ $product->reorder_level }}</td>
                        <td class="num">{{ App\Support\Money::format($product->price_cents) }}</td>
                        <td class="num muted">{{ App\Support\Money::format($product->cost_cents) }}</td>
                        <td class="num">
                            <a class="btn-link" href="{{ route('products.edit', $product) }}">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <strong>No products yet</strong>
                                Add a product, then record an opening balance to put stock in it.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['paginator' => $products])
    </div>
@endsection
