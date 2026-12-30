<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="theme-color" content="#4f46e5" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', config('app.name')) | {{ config('app.name') }}</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" />
</head>
<body class="@yield('body_class')">
  @php
    $currentUser = auth()->user();
    $userInitial = mb_strtoupper(mb_substr($currentUser->name ?? 'U', 0, 1));
  @endphp

  <main class="page-shell">
    <header class="app-header">
      <a href="{{ route('invoices.index') }}" class="brand-lockup">
        <div class="brand-mark">IN</div>
        <div class="brand-copy">
          <p class="eyebrow">APLIKASI INVOICE FREELANCER</p>
          <h1>Invoice</h1>
        </div>
      </a>

      <button type="button" class="mobile-header-user" data-sheet-open="moreDrawer" aria-label="Buka menu akun">
        <span class="user-avatar">{{ $userInitial }}</span>
      </button>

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
          {{ $currentUser->name }}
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

  @stack('sticky')

  {{-- Mobile Bottom Navigation Bar --}}
  <nav class="bottom-nav" aria-label="Navigasi mobile">
    <a href="{{ route('invoices.index') }}" class="bottom-nav-item {{ request()->routeIs('invoices.index', 'invoices.show', 'invoices.edit') ? 'active' : '' }}">
      <span class="bottom-nav-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <line x1="16" y1="13" x2="8" y2="13"></line>
          <line x1="16" y1="17" x2="8" y2="17"></line>
          <polyline points="10 9 9 9 8 9"></polyline>
        </svg>
      </span>
      <span>Invoice</span>
    </a>

    <a href="{{ route('invoices.create') }}" class="bottom-nav-item is-create {{ request()->routeIs('invoices.create') ? 'active' : '' }}">
      <span class="bottom-nav-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="12" y1="5" x2="12" y2="19"></line>
          <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
      </span>
      <span>Buat</span>
    </a>

    <a href="{{ route('settings.edit') }}" class="bottom-nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}">
      <span class="bottom-nav-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="3"></circle>
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
        </svg>
      </span>
      <span>Pengaturan</span>
    </a>

    <a href="{{ route('profile.edit') }}" class="bottom-nav-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
      <span class="bottom-nav-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </span>
      <span>Profil</span>
    </a>

    <button type="button" class="bottom-nav-item" data-sheet-open="moreDrawer" aria-controls="moreDrawer" aria-expanded="false">
      <span class="bottom-nav-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="1.2"></circle>
          <circle cx="19" cy="12" r="1.2"></circle>
          <circle cx="5" cy="12" r="1.2"></circle>
        </svg>
      </span>
      <span>Lainnya</span>
    </button>
  </nav>

  {{-- Mobile "Lainnya" Drawer (Bottom Sheet) --}}
  <div id="moreDrawer" class="sheet-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="moreDrawerTitle">
    <div class="sheet-panel">
      <div class="sheet-handle" aria-hidden="true"></div>
      <div class="sheet-header">
        <h3 id="moreDrawerTitle">Akun &amp; Menu Lainnya</h3>
        <button type="button" class="alert-close" data-sheet-close aria-label="Tutup">&times;</button>
      </div>

      <div class="sheet-user-card">
        <span class="user-avatar">{{ $userInitial }}</span>
        <div class="sheet-user-info">
          <strong>{{ $currentUser->name }}</strong>
          <span>{{ $currentUser->email }}</span>
        </div>
        <span class="status-dot" title="Aktif"></span>
      </div>

      <div class="sheet-menu">
        <a href="{{ route('invoices.index') }}" class="sheet-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
          </svg>
          <span>Daftar Invoice</span>
        </a>
        <a href="{{ route('invoices.create') }}" class="sheet-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="16"></line>
            <line x1="8" y1="12" x2="16" y2="12"></line>
          </svg>
          <span>Buat Invoice Baru</span>
        </a>
        <a href="{{ route('settings.edit') }}" class="sheet-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
          </svg>
          <span>Pengaturan Default</span>
        </a>
        <a href="{{ route('profile.edit') }}" class="sheet-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          <span>Profil &amp; Password</span>
        </a>
        <div class="sheet-divider" aria-hidden="true"></div>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="sheet-item is-danger">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </div>
  </div>

  @stack('sheets')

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
  <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
  @stack('scripts')
</body>
</html>
