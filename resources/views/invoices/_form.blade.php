@php
    $isEdit = isset($invoice) && $invoice->exists;
    $rows = old('items');
    if ($rows === null) {
        $rows = $isEdit && $invoice->items->isNotEmpty()
            ? $invoice->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => number_format($item->unit_price_cents / 100, 2, '.', ''),
            ])->all()
            : [['product_id' => '', 'quantity' => 1, 'unit_price' => '']];
    }
@endphp

<div class="grid-2">
    <div class="field">
        <label for="customer_id">Customer</label>
        <select id="customer_id" name="customer_id" required>
            <option value="">Choose a customer</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected((int) old('customer_id', $invoice->customer_id ?? 0) === $customer->id)>
                    {{ $customer->displayName() }}
                </option>
            @endforeach
        </select>
        @error('customer_id') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label for="issue_date">Issue date</label>
        <input id="issue_date" type="date" name="issue_date"
               value="{{ old('issue_date', isset($invoice) && $invoice->issue_date ? $invoice->issue_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required>
        @error('issue_date') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label for="due_date">Due date</label>
        <input id="due_date" type="date" name="due_date"
               value="{{ old('due_date', isset($invoice) && $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '') }}">
        @error('due_date') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label for="discount">Discount (EGP)</label>
        <input id="discount" type="text" name="discount" inputmode="decimal"
               value="{{ old('discount', isset($invoice) ? number_format($invoice->discount_cents / 100, 2, '.', '') : '0.00') }}">
        @error('discount') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>

<div class="panel" style="margin-bottom:15px;">
    <div class="panel-head">
        <h2>Lines</h2>
        <button type="button" class="btn btn-sm" data-add-line>Add line</button>
    </div>
    <div class="table-wrap">
        <table id="invoice-lines">
            <thead>
            <tr>
                <th style="min-width:220px;">Product</th>
                <th style="width:100px;">Qty</th>
                <th style="width:150px;">Unit price</th>
                <th class="num" style="width:140px;">Line total</th>
                <th style="width:60px;"></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($rows as $index => $row)
                <tr data-line>
                    <td>
                        <select name="items[{{ $index }}][product_id]" data-product required>
                            <option value="">Choose a product</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}"
                                        data-price="{{ number_format($product->price_cents / 100, 2, '.', '') }}"
                                        data-stock="{{ $product->stock_qty }}"
                                        @selected((int) ($row['product_id'] ?? 0) === $product->id)>
                                    {{ $product->name }} ({{ $product->sku }}) · {{ $product->stock_qty }} in stock
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" data-qty required></td>
                    <td><input type="text" inputmode="decimal" name="items[{{ $index }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}" data-price-input required></td>
                    <td class="num" data-line-total>0.00</td>
                    <td><button type="button" class="btn-link" data-remove-line>Remove</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="totals">
    <table>
        <tr><td class="muted">Subtotal</td><td class="num" data-subtotal>0.00</td></tr>
        <tr><td class="muted">Discount</td><td class="num" data-discount>0.00</td></tr>
        <tr class="grand"><td>Total</td><td class="num" data-total>0.00</td></tr>
    </table>
</div>

<div class="field" style="margin-top:14px;">
    <label for="notes">Notes on the invoice</label>
    <textarea id="notes" name="notes" rows="2">{{ old('notes', $invoice->notes ?? '') }}</textarea>
</div>
