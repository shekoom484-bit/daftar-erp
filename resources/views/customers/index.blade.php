@extends('layouts.app')

@section('title', 'Customers')
@section('subtitle', 'Who the invoices go to.')

@section('actions')
    @can('create', App\Models\Customer::class)
        <a class="btn btn-primary" href="{{ route('customers.create') }}">Add customer</a>
    @endcan
@endsection

@section('content')
    <div class="panel">
        <form class="filters" method="GET" action="{{ route('customers.index') }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Name, company, phone or email">
            <button class="btn" type="submit">Search</button>
            @if ($search !== '')
                <a class="btn-link" href="{{ route('customers.index') }}">Clear</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>City</th>
                    <th class="num">Invoices</th>
                    <th class="num">Billed</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td>
                            <div class="strong">{{ $customer->name }}</div>
                            @if ($customer->company)
                                <div class="muted" style="font-size:.82rem;">{{ $customer->company }}</div>
                            @endif
                        </td>
                        <td class="muted">
                            {{ $customer->phone ?? '—' }}
                            @if ($customer->email)
                                <div style="font-size:.82rem;">{{ $customer->email }}</div>
                            @endif
                        </td>
                        <td class="muted">{{ $customer->city ?? '—' }}</td>
                        <td class="num">{{ $customer->invoices_count }}</td>
                        <td class="num">{{ App\Support\Money::format((int) ($customer->billed_cents ?? 0)) }}</td>
                        <td class="num">
                            @can('update', $customer)
                                <a class="btn-link" href="{{ route('customers.edit', $customer) }}">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <strong>No customers yet</strong>
                                Add the first one and their invoices will gather here.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['paginator' => $customers])
    </div>
@endsection
