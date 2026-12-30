@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
  <section class="auth-card">
    <div class="auth-header">
      <div class="brand-lockup">
        <div class="brand-mark">IN</div>
        <div>
          <p class="eyebrow">APLIKASI INVOICE FREELANCER</p>
          <span class="muted">Administrasi Invoice</span>
        </div>
      </div>
      <h1>Masuk ke akun Anda</h1>
      <p class="muted">Kelola, cetak, dan unduh PDF invoice jasa dengan aman.</p>
    </div>

    <div class="auth-body">
      @if ($errors->any())
        <div class="alert alert-error" role="alert" style="margin-bottom: 16px;">
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <label class="field {{ $errors->has('email') ? 'has-error' : '' }}">
          <span>Email</span>
          <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="username" inputmode="email" required autofocus />
        </label>

        <label class="field {{ $errors->has('password') ? 'has-error' : '' }}">
          <span>Password</span>
          <input type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required />
        </label>

        <label class="checkbox-row">
          <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} />
          <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit" class="button button-primary auth-submit">Masuk</button>
      </form>
    </div>
  </section>
@endsection
