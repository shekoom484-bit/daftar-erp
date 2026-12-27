@extends('layouts.app')

@section('title', 'Add customer')
@section('subtitle', 'Only the name is required.')

@section('content')
    <div class="panel">
        <div class="panel-body">
            <form method="POST" action="{{ route('customers.store') }}">
                @csrf
                @include('customers._form')
            </form>
        </div>
    </div>
@endsection
