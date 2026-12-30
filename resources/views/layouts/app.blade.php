<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', config('app.name')) | {{ config('app.name') }}</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('css/app.css') }}" />
</head>
<body>
  <main class="page-shell">
    <header class="app-header">
      <a href="{{ route('invoices.index') }}" class="brand-lockup">
        <div class="brand-mark">IN</div>
        <div>
          <p class="eyebrow">APLIKASI INVOICE FREELANCER</p>
          <h1>Invoice</h1>
        </div>
      </a>

      <nav class="app-nav" aria-label="Navigasi utama">
        <a href="{{ route('invoices.index') }}" class="nav-link {{ request()->routeIs('invoices.index', 'invoices.show', 'invoices.edit') ? 'active' : '' }}">
          Daftar Invoice
        </a>
        <a href="{{ route('invoices.create') }}" class="nav-link {{ request()->routeIs('invoices.create') ? 'active' : '' }}">
          + Buat Invoice
        </a>
        <a href="{{ route('settings.edit') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
          Pengaturan
        </a>
        <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
          Profil
        </a>
        <span class="nav-divider" aria-hidden="true"></span>
        <span class="nav-user">
          <span class="status-dot"></span>
          {{ auth()->user()->name }}
        </span>
        <form method="POST" action="{{ route('logout') }}" style="display: inline;">
          @csrf
          <button type="submit" class="nav-link nav-link-logout">Keluar</button>
        </form>
      </nav>
    </header>

    <div id="ajaxAlertContainer"></div>

    @if (session('status'))
      <div class="alert alert-success" role="status">
        <span>{{ session('status') }}</span>
        <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
      </div>
    @endif

    @if ($errors->any())
      <div class="alert alert-error" role="alert">
        <div>
          <strong>Periksa kembali data yang diisi:</strong>
          <ul>
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
        <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
      </div>
    @endif

    @yield('content')

    <p class="page-footer">Invoice freelancer sederhana <span>•</span> Untuk kebutuhan administrasi internal</p>
  </main>

  <div id="deleteModal" class="modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="deleteModalHeading">
    <div class="modal-card">
      <div class="modal-header">
        <h3 id="deleteModalHeading">Hapus invoice secara permanen?</h3>
      </div>
      <div class="modal-body">
        Invoice <strong id="deleteModalLabel">ini</strong> beserta seluruh item di dalamnya akan dihapus permanen dan tidak dapat dipulihkan.
      </div>
      <div class="modal-footer">
        <button type="button" class="button button-ghost button-sm" data-modal-close>Batal</button>
        <form id="deleteModalForm" method="POST" action="#">
          @csrf
          @method('DELETE')
          <button type="submit" class="button button-danger-solid button-sm">Ya, hapus permanen</button>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="{{ asset('js/app.js') }}"></script>
  @stack('scripts')
</body>
</html>
