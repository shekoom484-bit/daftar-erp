@extends('layouts.app')

@section('title', 'New invoice')
@section('subtitle', 'Save it as a draft first. Issuing it takes the stock out.')

@section('content')
    <form method="POST" action="{{ route('invoices.store') }}">
        @csrf
        <div class="panel">
            <div class="panel-body">
                @include('invoices._form', ['invoice' => new App\Models\Invoice()])
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Save draft</button>
            <a class="btn" href="{{ route('invoices.index') }}">Cancel</a>
        </div>
    </form>

    <script src="{{ asset('js/invoice-form.js') }}"></script>
@endsection
