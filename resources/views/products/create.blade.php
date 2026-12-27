@extends('layouts.app')

@section('title', 'Add product')
@section('subtitle', 'New products start at zero stock. Record an opening balance afterwards.')

@section('content')
    <div class="panel">
        <div class="panel-body">
            <form method="POST" action="{{ route('products.store') }}">
                @csrf
                @include('products._form')
            </form>
        </div>
    </div>
@endsection
