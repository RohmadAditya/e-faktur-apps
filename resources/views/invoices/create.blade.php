@extends('layouts.app')

@section('title', 'Buat Invoice Baru')
@section('body_class', 'has-sticky-action-bar')

@section('content')
  <form id="invoiceForm" class="invoice-card" method="POST" action="{{ route('invoices.store') }}">
    @csrf

    <section class="invoice-heading">
      <div>
        <p class="eyebrow accent">INVOICE JASA</p>
        <h2>Buat Invoice Baru</h2>
        <p class="muted">Nomor invoice otomatis berurutan dan data penjual default diambil dari Pengaturan (keduanya tetap bisa diedit).</p>
      </div>
      <div class="invoice-badge">
        <span>Nomor invoice</span>
        <strong id="invoiceNumberPreview">{{ old('invoice_number', $invoice->invoice_number) }}</strong>
      </div>
    </section>

    @include('invoices._form')

    <footer class="invoice-footer">
      <p>Setelah disimpan, Anda akan diarahkan ke halaman detail untuk cetak A4 atau unduh PDF.</p>
      <div class="footer-actions">
        <a href="{{ route('invoices.index') }}" class="button button-ghost">Batal</a>
        <button type="submit" class="button button-primary">Simpan Invoice</button>
      </div>
    </footer>
  </form>
@endsection

@push('sticky')
  <div class="sticky-action-bar" role="region" aria-label="Total tagihan dan simpan">
    <div class="sticky-action-total">
      <span>Total tagihan</span>
      <strong id="stickyTotalValue">Rp 0</strong>
    </div>
    <button type="submit" form="invoiceForm" class="button button-primary">Simpan Invoice</button>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('js/invoice-form.js') }}?v={{ filemtime(public_path('js/invoice-form.js')) }}"></script>
@endpush
