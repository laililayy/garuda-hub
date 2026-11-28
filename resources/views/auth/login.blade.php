@extends('layouts.app')

@section('title', 'Login - Garuda Hub')

@section('content')

<div class="project-card" style="max-width: 480px; margin: 40px auto;">

    <h1>Login Garuda Hub</h1>
    <p>Masuk ke akun Garuda Hub kamu.</p>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('login.process', [], false) }}" method="POST">
        @csrf

        <div style="margin: 18px 0;">
            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="Masukkan email"
                required
                style="width: 100%; padding: 12px; margin-top: 8px;"
            >
        </div>

        <div style="margin: 18px 0;">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                required
                style="width: 100%; padding: 12px; margin-top: 8px;"
            >
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%;">
            Login
        </button>
    </form>

    @if (app()->environment('local'))
        <p style="margin-top: 20px;">
            Belum punya akun?
            <a href="{{ route('register') }}">Daftar di sini</a>
        </p>
    @endif

    <div style="margin-top: 25px; padding: 15px; background: #f4f7fb; border-radius: 8px;">
        <strong>Akun Demo</strong>
        <p>Admin: admin@garudahub.demo</p>
        <p>Klien: klien@garudahub.demo</p>
        <p>Developer: developer@garudahub.demo</p>
        <p>Password semua akun: <strong>demo123</strong></p>
    </div>

</div>

@endsection