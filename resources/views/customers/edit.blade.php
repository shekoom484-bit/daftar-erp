@extends('layouts.app')

@section('title', 'Edit '.$customer->name)
@section('subtitle', 'Invoices already issued keep their own copy of the details.')

@section('content')
    <div class="panel">
        <div class="panel-body">
            <form method="POST" action="{{ route('customers.update', $customer) }}">
                @csrf
                @method('PUT')
                @include('customers._form')
            </form>
        </div>
    </div>
@endsection
