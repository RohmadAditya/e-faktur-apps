@extends('layouts.app')

@section('title', 'Profil & Password')

@section('content')
  <form class="panel-card" method="POST" action="{{ route('profile.update') }}">
    @csrf
    @method('PUT')

    <div class="panel-heading">
      <div>
        <p class="eyebrow accent">AKUN PRIBADI</p>
        <h2>Informasi Profil</h2>
        <p class="muted">Perbarui nama tampilan dan alamat email untuk masuk ke aplikasi.</p>
      </div>
    </div>

    <section class="form-section">
      <div class="form-grid two-columns">
        <label class="field {{ $errors->has('name') ? 'has-error' : '' }}">
          <span>Nama</span>
          <input name="name" type="text" value="{{ old('name', $user->name) }}" required />
          @error('name')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>

        <label class="field {{ $errors->has('email') ? 'has-error' : '' }}">
          <span>Email login</span>
          <input name="email" type="email" inputmode="email" value="{{ old('email', $user->email) }}" required />
          @error('email')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>
      </div>
    </section>

    <footer class="invoice-footer">
      <p>Pastikan email yang disimpan mudah Anda ingat untuk login berikutnya.</p>
      <div class="footer-actions">
        <button type="submit" class="button button-primary">Simpan Profil</button>
      </div>
    </footer>
  </form>

  <form class="panel-card" method="POST" action="{{ route('profile.password') }}">
    @csrf
    @method('PUT')

    <div class="panel-heading">
      <div>
        <p class="eyebrow accent">KEAMANAN</p>
        <h2>Ubah Password</h2>
        <p class="muted">Gunakan password yang kuat dan minimal 8 karakter.</p>
      </div>
    </div>

    <section class="form-section">
      <div class="form-grid three-columns">
        <label class="field {{ $errors->has('current_password') ? 'has-error' : '' }}">
          <span>Password saat ini</span>
          <input name="current_password" type="password" autocomplete="current-password" required />
          @error('current_password')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>

        <label class="field {{ $errors->has('password') ? 'has-error' : '' }}">
          <span>Password baru</span>
          <input name="password" type="password" autocomplete="new-password" required />
          @error('password')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>

        <label class="field">
          <span>Konfirmasi password baru</span>
          <input name="password_confirmation" type="password" autocomplete="new-password" required />
        </label>
      </div>
    </section>

    <footer class="invoice-footer">
      <p>Setelah diperbarui, gunakan password baru pada login berikutnya.</p>
      <div class="footer-actions">
        <button type="submit" class="button button-primary">Perbarui Password</button>
      </div>
    </footer>
  </form>
@endsection
