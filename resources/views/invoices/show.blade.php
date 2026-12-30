@extends('layouts.app')

@section('title', $invoice->invoice_number)

@section('content')
  <div class="detail-toolbar">
    <a href="{{ route('invoices.index') }}" class="button button-ghost button-sm">&larr; Kembali ke Daftar</a>

    <div class="button-row">
      <form method="POST" action="{{ route('invoices.status', $invoice) }}" class="detail-status-form">
        @csrf
        @method('PATCH')
        <select name="status" class="js-select2" data-hide-search="true" aria-label="Ubah status invoice">
          @foreach ($statusOptions as $value => $label)
            <option value="{{ $value }}" {{ $invoice->status->value === $value ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        <button type="submit" class="button button-secondary button-sm">Update Status</button>
      </form>

      <a href="{{ route('invoices.edit', $invoice) }}" class="button button-secondary button-sm">Edit</a>
      <form method="POST" action="{{ route('invoices.duplicate', $invoice) }}" style="display: inline;">
        @csrf
        <button type="submit" class="button button-ghost button-sm">Duplikasi</button>
      </form>
      <a href="{{ route('invoices.print', $invoice) }}" target="_blank" rel="noopener" class="button button-ghost button-sm">Cetak A4</a>
      <a href="{{ route('invoices.pdf', $invoice) }}" class="button button-primary button-sm">Download PDF</a>
      <button type="button" class="button button-danger button-sm"
        data-delete-url="{{ route('invoices.destroy', $invoice) }}"
        data-delete-label="{{ $invoice->invoice_number }}">
        Hapus
      </button>
    </div>
  </div>

  <article class="panel-card detail-sheet">
    <header class="detail-header">
      <div>
        <p class="eyebrow accent">TAGIHAN JASA</p>
        <h2>INVOICE</h2>
        <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
      </div>
      <div class="detail-meta">
        <div class="detail-meta-item full">
          <span>Nomor invoice</span>
          <strong>{{ $invoice->invoice_number }}</strong>
        </div>
        <div class="detail-meta-item">
          <span>Tanggal terbit</span>
          <strong>{{ $invoice->formattedDate() }}</strong>
        </div>
        <div class="detail-meta-item">
          <span>Mata uang</span>
          <strong>{{ $invoice->currencyLabel() }}</strong>
        </div>
      </div>
    </header>

    <section class="detail-parties">
      <div class="detail-party">
        <p class="eyebrow accent">DITERBITKAN OLEH</p>
        <h3>{{ $invoice->seller_name }}</h3>
        <p class="detail-party-id">{{ $invoice->seller_npwp ?: 'NIK / NPWP tidak dicantumkan' }}</p>
        <p class="detail-party-address">{{ $invoice->seller_address ?: '—' }}</p>
      </div>
      <div class="detail-party">
        <p class="eyebrow accent">DITAGIHKAN KEPADA</p>
        <h3>{{ $invoice->buyer_name }}</h3>
        <p class="detail-party-id">{{ $invoice->buyer_npwp ?: 'NPWP tidak dicantumkan' }}</p>
        <p class="detail-party-address">{{ $invoice->buyer_address ?: '—' }}</p>
      </div>
    </section>

    <section class="detail-items">
      <h3 class="detail-section-title">Rincian jasa / pekerjaan</h3>
      <div class="table-wrap">
        <table class="detail-table">
          <thead>
            <tr>
              <th style="width: 44px;">No.</th>
              <th>Deskripsi</th>
              <th class="text-right" style="width: 96px;">Kuantitas</th>
              <th class="text-right" style="width: 150px;">Harga satuan</th>
              <th class="text-right" style="width: 150px;">Jumlah</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($invoice->items as $index => $item)
              <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->description }}</td>
                <td class="text-right">{{ $item->formattedQuantity() }}</td>
                <td class="text-right">{{ $item->formattedUnitPrice($invoice->currency) }}</td>
                <td class="text-right"><strong>{{ $item->formattedLineTotal($invoice->currency) }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

    <section class="detail-closing">
      <div class="detail-notes">
        <h3 class="detail-section-title">Catatan &amp; pembayaran</h3>
        <p>{{ $invoice->notes ?: 'Tidak ada catatan tambahan.' }}</p>
        <p class="detail-payment">
          <span>Nomor rekening</span>
          <strong>{{ $invoice->payment_terms ?: '—' }}</strong>
        </p>
      </div>

      <div class="summary-box">
        <div class="summary-line">
          <span>Subtotal</span>
          <strong>{{ $invoice->formattedSubtotal() }}</strong>
        </div>
        @if ($invoice->include_tax)
          <div class="summary-line" style="margin-top: 10px;">
            <span>PPN ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2, ',', '.'), '0'), ',') }}%)</span>
            <strong>{{ $invoice->formattedTax() }}</strong>
          </div>
        @endif
        <div class="summary-divider"></div>
        <div class="summary-line grand-total">
          <span>Total tagihan</span>
          <strong>{{ $invoice->formattedTotal() }}</strong>
        </div>
      </div>
    </section>
  </article>
@endsection
