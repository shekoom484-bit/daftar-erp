@php($isEdit = $product->exists)

<div class="grid-3">
    <div class="field">
        <label for="sku">SKU</label>
        <input id="sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" required placeholder="COF-001">
        @error('sku') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field" style="grid-column: span 2;">
        <label for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required>
        @error('name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="unit">Unit</label>
        <input id="unit" type="text" name="unit" value="{{ old('unit', $product->unit) }}" required placeholder="piece, box, kg">
        @error('unit') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="price">Selling price (EGP)</label>
        <input id="price" type="text" inputmode="decimal" name="price" value="{{ old('price', $product->exists ? number_format($product->price_cents / 100, 2, '.', '') : '') }}" required>
        @error('price') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="cost">Cost price (EGP)</label>
        <input id="cost" type="text" inputmode="decimal" name="cost" value="{{ old('cost', $product->exists ? number_format($product->cost_cents / 100, 2, '.', '') : '') }}">
        @error('cost') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="reorder_level">Reorder level</label>
        <input id="reorder_level" type="number" min="0" name="reorder_level" value="{{ old('reorder_level', $product->reorder_level ?? 0) }}">
        <div class="help">The product is flagged as low stock at or below this number.</div>
        @error('reorder_level') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>

<div class="field">
    <label style="display:flex; align-items:center; gap:8px; font-weight:400;">
        <input type="hidden" name="active" value="0">
        <input type="checkbox" name="active" value="1" @checked(old('active', $product->active ?? true)) style="width:auto;">
        Active (can be sold on new invoices)
    </label>
</div>

<div class="actions">
    <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Add product' }}</button>
    <a class="btn" href="{{ route('products.index') }}">Cancel</a>

    @if ($isEdit)
        @can('delete', $product)
            <form method="POST" action="{{ route('products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete this product?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        @endcan
    @endif
</div>
