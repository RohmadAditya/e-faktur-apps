@extends('layouts.app')

@section('title', $invoice->invoice_number)

@section('content')
  <div class="detail-toolbar">
    <a href="{{ route('invoices.index') }}" class="button button-ghost button-sm">&larr; Kembali ke Daftar</a>

    <div class="detail-actions">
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

      <div class="detail-primary-actions">
        <a href="{{ route('invoices.pdf', $invoice) }}" class="button button-primary button-sm">Download PDF</a>
        <a href="{{ route('invoices.edit', $invoice) }}" class="button button-secondary button-sm">Edit</a>
        <button type="button" class="button button-ghost button-sm detail-more-trigger" data-sheet-open="detailActionsSheet" aria-controls="detailActionsSheet" aria-expanded="false">
          Aksi Lainnya
        </button>
      </div>

      <div class="detail-secondary-actions">
        <form method="POST" action="{{ route('invoices.duplicate', $invoice) }}" style="display: inline;">
          @csrf
          <button type="submit" class="button button-ghost button-sm">Duplikasi</button>
        </form>
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" rel="noopener" class="button button-ghost button-sm">Cetak A4</a>
        <button type="button" class="button button-danger button-sm"
          data-delete-url="{{ route('invoices.destroy', $invoice) }}"
          data-delete-label="{{ $invoice->invoice_number }}">
          Hapus
        </button>
      </div>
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

@push('sheets')
  <div id="detailActionsSheet" class="sheet-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="detailActionsTitle">
    <div class="sheet-panel">
      <div class="sheet-handle" aria-hidden="true"></div>
      <div class="sheet-header">
        <h3 id="detailActionsTitle">Aksi Lainnya</h3>
        <button type="button" class="alert-close" data-sheet-close aria-label="Tutup">&times;</button>
      </div>

      <div class="sheet-menu">
        <form method="POST" action="{{ route('invoices.duplicate', $invoice) }}">
          @csrf
          <button type="submit" class="sheet-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
              <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
            </svg>
            <span>Duplikasi ke Draft Baru</span>
          </button>
        </form>

        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" rel="noopener" class="sheet-item">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
          </svg>
          <span>Cetak A4</span>
        </a>

        <div class="sheet-divider" aria-hidden="true"></div>

        <button type="button" class="sheet-item is-danger"
          data-delete-url="{{ route('invoices.destroy', $invoice) }}"
          data-delete-label="{{ $invoice->invoice_number }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
            <path d="M10 11v6"></path>
            <path d="M14 11v6"></path>
            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
          </svg>
          <span>Hapus Permanen</span>
        </button>
      </div>
    </div>
  </div>
@endpush
