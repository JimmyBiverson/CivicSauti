@extends('layouts.auth')

@section('title', 'Create an account — CivicSauti')

@section('content')
    <p class="eyebrow">JOIN YOUR COMMUNITY</p>
    <h1>Create your account</h1>
    <p class="auth-description">An account lets you follow your reports. You can still submit a report anonymously.</p>
    <form action="{{ route('register.store') }}" method="post" class="auth-form">
        @csrf
        <div class="form-field">
            <label for="name">Display name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" minlength="2" maxlength="80" autocomplete="name" required autofocus>
            @error('name')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="form-field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
            @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="form-field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
            @error('password')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <p class="password-hint">Use at least 12 characters with uppercase, lowercase, a number, and a symbol.</p>
        </div>
        <div class="form-field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
        </div>
        <button class="button button-primary submit-button" type="submit">Create account <span aria-hidden="true">→</span></button>
    </form>
    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    <a class="auth-guest" href="{{ route('dashboard') }}">Continue without an account</a>
@endsection
