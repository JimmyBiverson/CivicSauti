@extends('layouts.auth')

@section('title', 'Sign in — CivicSauti')

@section('content')
    <p class="eyebrow">WELCOME BACK</p>
    <h1>Sign in to CivicSauti</h1>
    <p class="auth-description">Access your account and keep track of reports you have submitted.</p>
    <form action="{{ route('login.store') }}" method="post" class="auth-form">
        @csrf
        <div class="form-field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="form-field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <label class="remember-choice">
            <input type="checkbox" name="remember" value="1">
            <span>Keep me signed in on this device</span>
        </label>
        <button class="button button-primary submit-button" type="submit">Sign in <span aria-hidden="true">→</span></button>
    </form>
    <p class="auth-switch">New to CivicSauti? <a href="{{ route('register') }}">Create an account</a></p>
    <a class="auth-guest" href="{{ route('dashboard') }}">Continue without an account</a>
@endsection
