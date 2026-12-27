@extends('layouts.guest')

@section('content')
    <h1>Daftar ERP</h1>
    <p class="sub">Sign in to the warehouse ledger.</p>

    @if ($errors->any())
        <div class="flash flash-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', 'admin@daftar.test') }}" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary">Sign in</button>
    </form>

    <div class="demo-box">
        Seeded accounts, all with password <code>password</code>:<br>
        <code>admin@daftar.test</code> admin · <code>accountant@daftar.test</code> accountant · <code>viewer@daftar.test</code> viewer
    </div>
@endsection
