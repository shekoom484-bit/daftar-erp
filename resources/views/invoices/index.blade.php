@extends('layouts.app')

@section('title', 'Invoices')
@section('subtitle', 'Drafts, issued documents and the totals behind them.')

@section('actions')
    @can('create', App\Models\Invoice::class)
        <a class="btn btn-primary" href="{{ route('invoices.create') }}">New invoice</a>
    @endcan
@endsection

@section('content')
    <div class="cards">
        <div class="card">
            <div class="label">Issued value</div>
            <div class="kpi">{{ App\Support\Money::format($totals['issued']) }}</div>
            <div class="hint">Every issued invoice on file</div>
        </div>
        <div class="card">
            <div class="label">Drafts</div>
            <div class="kpi">{{ $totals['draft'] }}</div>
            <div class="hint">Waiting to be issued</div>
        </div>
    </div>

    <div class="panel">
        <form class="filters" method="GET" action="{{ route('invoices.index') }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search number or customer">
            <select name="status">
                <option value="">All statuses</option>
                @foreach (App\Enums\InvoiceStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">Filter</button>
            @if ($search !== '' || $status)
                <a class="btn-link" href="{{ route('invoices.index') }}">Clear</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Number</th>
                    <th>Customer</th>
                    <th>Issue date</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th class="num">Total</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="mono"><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                        <td>{{ $invoice->customer->displayName() }}</td>
                        <td>{{ $invoice->issue_date->format('d M Y') }}</td>
                        <td class="muted">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
                        <td><span class="{{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span></td>
                        <td class="num">{{ App\Support\Money::format($invoice->total_cents) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <strong>No invoices match</strong>
                                Try a different search, or create the first invoice.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['paginator' => $invoices])
    </div>
@endsection
