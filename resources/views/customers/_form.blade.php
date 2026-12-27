@php($isEdit = $customer->exists)

<div class="grid-2">
    <div class="field">
        <label for="name">Contact name</label>
        <input id="name" type="text" name="name" value="{{ old('name', $customer->name) }}" required>
        @error('name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="company">Company</label>
        <input id="company" type="text" name="company" value="{{ old('company', $customer->company) }}">
        @error('company') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $customer->email) }}">
        @error('email') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="phone">Phone</label>
        <input id="phone" type="text" name="phone" value="{{ old('phone', $customer->phone) }}" placeholder="0100 000 0000">
        @error('phone') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="city">City</label>
        <input id="city" type="text" name="city" value="{{ old('city', $customer->city) }}">
        @error('city') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div class="field">
        <label for="address">Address</label>
        <input id="address" type="text" name="address" value="{{ old('address', $customer->address) }}">
        @error('address') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>

<div class="field">
    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="2">{{ old('notes', $customer->notes) }}</textarea>
</div>

<div class="actions">
    <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Add customer' }}</button>
    <a class="btn" href="{{ route('customers.index') }}">Cancel</a>

    @if ($isEdit)
        @can('delete', $customer)
            <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="inline" onsubmit="return confirm('Remove this customer?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Remove</button>
            </form>
        @endcan
    @endif
</div>
