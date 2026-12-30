<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>{{ $invoice->invoice_number }}</title>
  <style>
    @page {
      size: A4 portrait;
      margin: 14mm 14mm 12mm 14mm;
    }

    body {
      font-family: "DejaVu Sans", sans-serif;
      color: #17212b;
      font-size: 10px;
      line-height: 1.45;
      margin: 0;
      padding: 0;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    .header-table {
      border-bottom: 3px solid #1e3545;
      padding-bottom: 14px;
      margin-bottom: 18px;
    }

    .header-table td {
      vertical-align: top;
      padding-bottom: 14px;
    }

    .eyebrow {
      margin: 0 0 4px 0;
      color: #087f80;
      font-size: 8px;
      font-weight: bold;
      letter-spacing: 1.2px;
      text-transform: uppercase;
    }

    .doc-title {
      margin: 0;
      color: #1e3545;
      font-size: 27px;
      font-weight: bold;
      line-height: 1;
      letter-spacing: 1px;
    }

    .meta-table td {
      padding: 0 0 7px 10px;
      vertical-align: top;
    }

    .meta-label {
      display: block;
      color: #687780;
      font-size: 7.5px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      margin-bottom: 2px;
    }

    .meta-value {
      color: #1e3545;
      font-size: 9.5px;
      font-weight: bold;
    }

    .meta-number {
      color: #087f80;
      font-size: 13px;
      font-weight: bold;
    }

    .parties-table {
      border-bottom: 1px solid #d7e0e3;
      margin-bottom: 18px;
      page-break-inside: avoid;
    }

    .parties-table td {
      width: 50%;
      vertical-align: top;
      padding: 0 14px 18px 0;
    }

    .parties-table td.party-right {
      padding: 0 0 18px 14px;
    }

    .party-name {
      margin: 0 0 4px 0;
      color: #1e3545;
      font-size: 12.5px;
      font-weight: bold;
    }

    .party-id {
      margin: 0 0 4px 0;
      color: #73818a;
      font-size: 8.5px;
    }

    .party-address {
      margin: 0;
      color: #53636c;
      font-size: 9.5px;
    }

    .section-title {
      margin: 0 0 8px 0;
      color: #1e3545;
      font-size: 10.5px;
      font-weight: bold;
    }

    .items-table {
      table-layout: fixed;
      margin-bottom: 18px;
    }

    .items-table thead {
      display: table-header-group;
    }

    .items-table th {
      padding: 7px 6px;
      background-color: #edf5f4;
      border-bottom: 1px solid #aebdc2;
      color: #3f565f;
      font-size: 7.5px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      text-align: left;
    }

    .items-table td {
      padding: 8px 6px;
      border-bottom: 1px solid #dfe6e8;
      vertical-align: top;
      font-size: 9.5px;
      word-wrap: break-word;
    }

    .items-table tr {
      page-break-inside: avoid;
    }

    .col-no { width: 32px; }
    .col-qty { width: 62px; text-align: right !important; }
    .col-money { width: 106px; text-align: right !important; }
    .text-right { text-align: right; }

    .closing-table {
      width: 100%;
      margin-top: 8px;
      page-break-inside: avoid;
    }

    .closing-table td.notes-cell {
      vertical-align: top;
      padding-right: 24px;
      color: #53636c;
    }

    .closing-table td.summary-cell {
      width: 245px;
      vertical-align: top;
    }

    .notes-text {
      margin: 0 0 12px 0;
      color: #53636c;
      font-size: 9.5px;
    }

    .payment-label {
      display: block;
      color: #687780;
      font-size: 7.5px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      margin-bottom: 2px;
    }

    .payment-value {
      color: #1e3545;
      font-size: 9.5px;
      font-weight: bold;
    }

    .summary-box {
      border: 1px solid #b8d9d5;
      background-color: #f2f9f8;
      padding: 12px 14px;
    }

    .summary-table td {
      padding: 3px 0;
      font-size: 9.5px;
      color: #53636c;
      vertical-align: middle;
    }

    .summary-table td.val {
      text-align: right;
      color: #1e3545;
      font-weight: bold;
      white-space: nowrap;
    }

    .summary-total td {
      padding-top: 9px;
      border-top: 1px solid #bad8d4;
      color: #1e3545;
      font-size: 10.5px;
      font-weight: bold;
    }

    .summary-total td.val {
      color: #056466;
      font-size: 13.5px;
    }

    .footer {
      margin-top: 26px;
      padding-top: 10px;
      border-top: 1px solid #d7e0e3;
      color: #53636c;
      font-size: 8.5px;
      font-weight: bold;
      page-break-inside: avoid;
    }
  </style>
</head>
<body>
  <table class="header-table">
    <tr>
      <td style="width: 56%;">
        <p class="eyebrow">TAGIHAN JASA</p>
        <h1 class="doc-title">INVOICE</h1>
      </td>
      <td style="width: 44%;">
        <table class="meta-table">
          <tr>
            <td colspan="2">
              <span class="meta-label">Nomor invoice</span>
              <span class="meta-number">{{ $invoice->invoice_number }}</span>
            </td>
          </tr>
          <tr>
            <td style="width: 52%;">
              <span class="meta-label">Tanggal terbit</span>
              <span class="meta-value">{{ $invoice->formattedDate() }}</span>
            </td>
            <td style="width: 48%;">
              <span class="meta-label">Mata uang</span>
              <span class="meta-value">{{ $invoice->currencyLabel() }}</span>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="parties-table">
    <tr>
      <td>
        <p class="eyebrow">DITERBITKAN OLEH</p>
        <p class="party-name">{{ $invoice->seller_name }}</p>
        <p class="party-id">{{ $invoice->seller_npwp ?: 'NIK / NPWP tidak dicantumkan' }}</p>
        <p class="party-address" style="white-space: pre-line;">{{ $invoice->seller_address ?: '—' }}</p>
      </td>
      <td class="party-right">
        <p class="eyebrow">DITAGIHKAN KEPADA</p>
        <p class="party-name">{{ $invoice->buyer_name }}</p>
        <p class="party-id">{{ $invoice->buyer_npwp ?: 'NPWP tidak dicantumkan' }}</p>
        <p class="party-address" style="white-space: pre-line;">{{ $invoice->buyer_address ?: '—' }}</p>
      </td>
    </tr>
  </table>

  <p class="section-title">Rincian jasa / pekerjaan</p>
  <table class="items-table">
    <thead>
      <tr>
        <th class="col-no">No.</th>
        <th>Deskripsi</th>
        <th class="col-qty">Kuantitas</th>
        <th class="col-money">Harga satuan</th>
        <th class="col-money">Jumlah</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($invoice->items as $index => $item)
        <tr>
          <td>{{ $index + 1 }}</td>
          <td>{{ $item->description }}</td>
          <td class="text-right">{{ $item->formattedQuantity() }}</td>
          <td class="text-right">{{ $item->formattedUnitPrice($invoice->currency) }}</td>
          <td class="text-right">{{ $item->formattedLineTotal($invoice->currency) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <table class="closing-table">
    <tr>
      <td class="notes-cell">
        <p class="section-title">Catatan &amp; pembayaran</p>
        <p class="notes-text" style="white-space: pre-line;">{{ $invoice->notes ?: 'Tidak ada catatan tambahan.' }}</p>
        <span class="payment-label">Nomor rekening</span>
        <span class="payment-value">{{ $invoice->payment_terms ?: '—' }}</span>
      </td>
      <td class="summary-cell">
        <div class="summary-box">
          <table class="summary-table">
            <tr>
              <td>Subtotal</td>
              <td class="val">{{ $invoice->formattedSubtotal() }}</td>
            </tr>
            @if ($invoice->include_tax)
              <tr>
                <td>PPN ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2, ',', '.'), '0'), ',') }}%)</td>
                <td class="val">{{ $invoice->formattedTax() }}</td>
              </tr>
            @endif
            <tr class="summary-total">
              <td>Total tagihan</td>
              <td class="val">{{ $invoice->formattedTotal() }}</td>
            </tr>
          </table>
        </div>
      </td>
    </tr>
  </table>

  <div class="footer">
    Terima kasih atas kepercayaan Anda.
  </div>
</body>
</html>
