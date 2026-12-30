@extends('layouts.app')

@section('title', 'Edit ' . $invoice->invoice_number)

@section('content')
  <form id="invoiceForm" class="invoice-card" method="POST" action="{{ route('invoices.update', $invoice) }}">
    @csrf
    @method('PUT')

    <section class="invoice-heading">
      <div>
        <p class="eyebrow accent">EDIT INVOICE</p>
        <h2>Edit {{ $invoice->invoice_number }}</h2>
        <p class="muted">Perbarui rincian jasa, status, pihak terkait, atau tarif PPN sesuai kebutuhan.</p>
      </div>
      <div class="invoice-badge">
        <span>Nomor invoice</span>
        <strong id="invoiceNumberPreview">{{ old('invoice_number', $invoice->invoice_number) }}</strong>
      </div>
    </section>

    @include('invoices._form')

    <footer class="invoice-footer">
      <p>Perubahan total akan dihitung ulang di server saat disimpan.</p>
      <div class="footer-actions">
        <a href="{{ route('invoices.show', $invoice) }}" class="button button-ghost">Batal</a>
        <button type="submit" class="button button-primary">Simpan Perubahan</button>
      </div>
    </footer>
  </form>
@endsection

@push('scripts')
  <script src="{{ asset('js/invoice-form.js') }}"></script>
@endpush
