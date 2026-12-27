@extends('layouts.app')

@section('title', 'Reports')
@section('subtitle', 'Sales by month, stock valuation, and a reconciliation of the ledger.')

@section('content')
    <div class="cards">
        <div class="card">
            <div class="label">Stock value at cost</div>
            <div class="kpi">{{ App\Support\Money::format($stockValueCents) }}</div>
            <div class="hint">Sum of quantity × cost</div>
        </div>
        <div class="card">
            <div class="label">Ledger check</div>
            <div class="kpi">
                @if ($reconciled)
                    <span class="badge badge-success">Reconciled</span>
                @else
                    <span class="badge badge-danger">Mismatch</span>
                @endif
            </div>
            <div class="hint">{{ $reconciled ? 'Cached stock equals the movement ledger' : 'A product disagrees with its ledger' }}</div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Sales by month</h2>
            <span class="muted" style="font-size:.82rem;">Issued invoices only</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Month</th>
                    <th class="num">Invoices</th>
                    <th class="num">Revenue</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($monthly as $row)
                    <tr>
                        <td class="mono">{{ $row->month }}</td>
                        <td class="num">{{ $row->invoices }}</td>
                        <td class="num">{{ App\Support\Money::format((int) $row->revenue_cents) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3"><div class="empty"><strong>No issued invoices</strong>Issue an invoice to start the history.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Top products by revenue</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th class="num">Units sold</th>
                    <th class="num">Revenue</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($topProducts as $row)
                    <tr>
                        <td>{{ $row->name }}</td>
                        <td class="mono muted">{{ $row->sku }}</td>
                        <td class="num">{{ $row->units }}</td>
                        <td class="num">{{ App\Support\Money::format((int) $row->revenue_cents) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty"><strong>Nothing sold yet</strong>Issue an invoice and it shows up here.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Stock reconciliation</h2>
            <span class="muted" style="font-size:.82rem;">Cached balance against the sum of every movement</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th class="num">Cached</th>
                    <th class="num">Ledger</th>
                    <th class="num">Value at cost</th>
                    <th>State</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($stock as $row)
                    <tr>
                        <td>{{ $row['product']->name }}</td>
                        <td class="num">{{ $row['cached_balance'] }}</td>
                        <td class="num">{{ $row['ledger_balance'] }}</td>
                        <td class="num">{{ App\Support\Money::format($row['value_cents']) }}</td>
                        <td>
                            @if ($row['matches'])
                                <span class="badge badge-success">OK</span>
                            @else
                                <span class="badge badge-danger">Differs</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
