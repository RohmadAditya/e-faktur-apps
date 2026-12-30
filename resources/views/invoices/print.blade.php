<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="theme-color" content="#059669" />
  <title>Cetak {{ $invoice->invoice_number }} | {{ config('app.name') }}</title>
  <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}" />
</head>
<body>
  <div class="print-toolbar no-print">
    <div class="print-toolbar-title">Pratinjau Cetak A4 — {{ $invoice->invoice_number }}</div>
    <div class="print-toolbar-actions">
      <a href="{{ route('invoices.show', $invoice) }}" class="toolbar-btn">&larr; Kembali</a>
      <a href="{{ route('invoices.pdf', $invoice) }}" class="toolbar-btn">Download PDF</a>
      <button type="button" class="toolbar-btn toolbar-btn-primary" onclick="window.print()">Cetak A4</button>
    </div>
  </div>

  <div class="paper-wrapper">
    <article class="print-invoice">
      <header class="print-header">
        <div>
          <p class="print-eyebrow">TAGIHAN JASA</p>
          <h1>INVOICE</h1>
        </div>
        <div class="print-meta">
          <div class="print-field">
            <span>Nomor invoice</span>
            <strong>{{ $invoice->invoice_number }}</strong>
          </div>
          <div class="print-field">
            <span>Tanggal terbit</span>
            <strong>{{ $invoice->formattedDate() }}</strong>
          </div>
          <div class="print-field">
            <span>Mata uang</span>
            <strong>{{ $invoice->currencyLabel() }}</strong>
          </div>
        </div>
      </header>

      <div class="print-parties">
        <section class="print-party">
          <p class="print-kicker">DITERBITKAN OLEH</p>
          <h2>{{ $invoice->seller_name }}</h2>
          <p class="print-party-id">{{ $invoice->seller_npwp ?: 'NIK / NPWP tidak dicantumkan' }}</p>
          <p class="print-party-address">{{ $invoice->seller_address ?: '—' }}</p>
        </section>
        <section class="print-party">
          <p class="print-kicker">DITAGIHKAN KEPADA</p>
          <h2>{{ $invoice->buyer_name }}</h2>
          <p class="print-party-id">{{ $invoice->buyer_npwp ?: 'NPWP tidak dicantumkan' }}</p>
          <p class="print-party-address">{{ $invoice->buyer_address ?: '—' }}</p>
        </section>
      </div>

      <section class="print-items-section">
        <h2 class="print-section-title">Rincian jasa / pekerjaan</h2>
        <p class="print-scroll-hint no-print">Geser tabel ke kanan untuk melihat seluruh kolom.</p>
        <div class="print-table-wrap">
          <table class="print-items-table">
            <thead>
              <tr>
                <th class="print-col-number">No.</th>
                <th>Deskripsi</th>
                <th class="print-col-quantity">Kuantitas</th>
                <th class="print-col-money">Harga satuan</th>
                <th class="print-col-money">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($invoice->items as $index => $item)
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ $item->description }}</td>
                  <td class="print-number">{{ $item->formattedQuantity() }}</td>
                  <td class="print-money">{{ $item->formattedUnitPrice($invoice->currency) }}</td>
                  <td class="print-money">{{ $item->formattedLineTotal($invoice->currency) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>

      <div class="print-closing">
        <section class="print-notes">
          <h2 class="print-section-title">Catatan &amp; pembayaran</h2>
          <p>{{ $invoice->notes ?: 'Tidak ada catatan tambahan.' }}</p>
          <p class="print-payment-terms">
            <span>Nomor rekening</span>
            <strong>{{ $invoice->payment_terms ?: '—' }}</strong>
          </p>
        </section>

        <section class="print-summary">
          <div class="print-summary-line">
            <span>Subtotal</span>
            <strong>{{ $invoice->formattedSubtotal() }}</strong>
          </div>
          @if ($invoice->include_tax)
            <div class="print-summary-line">
              <span>PPN ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2, ',', '.'), '0'), ',') }}%)</span>
              <strong>{{ $invoice->formattedTax() }}</strong>
            </div>
          @endif
          <div class="print-summary-line print-grand-total">
            <span>Total tagihan</span>
            <strong>{{ $invoice->formattedTotal() }}</strong>
          </div>
        </section>
      </div>

      <footer class="print-footer">
        <strong>Terima kasih atas kepercayaan Anda.</strong>
      </footer>
    </article>
  </div>
</body>
</html>
