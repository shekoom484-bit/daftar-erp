@extends('layouts.app')

@section('title', 'Edit '.$invoice->number)
@section('subtitle', 'Only drafts can change. Issued documents stay as they were sent.')

@section('content')
    <form method="POST" action="{{ route('invoices.update', $invoice) }}">
        @csrf
        @method('PUT')
        <div class="panel">
            <div class="panel-body">
                @include('invoices._form')
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a class="btn" href="{{ route('invoices.show', $invoice) }}">Cancel</a>
        </div>
    </form>

    <script src="{{ asset('js/invoice-form.js') }}"></script>
@endsection
