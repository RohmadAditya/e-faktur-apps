@php
  $isEdit = $invoice->exists;
  $currentStatus = old('status', $invoice->status instanceof \App\Enums\InvoiceStatus ? $invoice->status->value : ($invoice->status ?? 'draft'));
  $currentCurrency = old('currency', $invoice->currency ?? 'IDR');
  $includeTaxChecked = old('include_tax', $invoice->include_tax) ? true : false;
  $taxRateValue = old('tax_rate', $invoice->include_tax ? $invoice->tax_rate : $defaultTaxRate);

  $oldItems = old('items');
  if (is_array($oldItems) && count($oldItems) > 0) {
      $rows = array_values($oldItems);
  } elseif ($isEdit && $invoice->items->count() > 0) {
      $rows = $invoice->items->map(fn ($item) => [
          'description' => $item->description,
          'quantity' => (float) $item->quantity,
          'unit_price' => (float) $item->unit_price,
      ])->all();
  } else {
      $rows = [['description' => '', 'quantity' => 1, 'unit_price' => 0]];
  }
@endphp

<section class="form-section">
  <div class="section-title">
    <span class="section-number">01</span>
    <div>
      <h3>Informasi Invoice</h3>
      <p>Identitas utama dokumen transaksi</p>
    </div>
  </div>
  <div class="form-grid four-columns">
    <label class="field {{ $errors->has('invoice_number') ? 'has-error' : '' }}">
      <span>Nomor invoice</span>
      <input id="invoiceNumber" name="invoice_number" type="text" value="{{ old('invoice_number', $invoice->invoice_number) }}" required />
      @error('invoice_number')
        <small class="field-error">{{ $message }}</small>
      @enderror
    </label>

    <label class="field {{ $errors->has('invoice_date') ? 'has-error' : '' }}">
      <span>Tanggal invoice</span>
      <input id="invoiceDate" name="invoice_date" type="date" value="{{ old('invoice_date', $invoice->invoice_date?->toDateString() ?? now()->toDateString()) }}" required />
      @error('invoice_date')
        <small class="field-error">{{ $message }}</small>
      @enderror
    </label>

    <label class="field {{ $errors->has('currency') ? 'has-error' : '' }}">
      <span>Mata uang</span>
      <select id="currencySelect" name="currency" class="js-select2" data-hide-search="true" aria-label="Mata uang" required>
        @foreach ($currencies as $code => $label)
          <option value="{{ $code }}" {{ $currentCurrency === $code ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
      @error('currency')
        <small class="field-error">{{ $message }}</small>
      @enderror
    </label>

    <label class="field {{ $errors->has('status') ? 'has-error' : '' }}">
      <span>Status</span>
      <select id="statusSelect" name="status" class="js-select2" data-hide-search="true" aria-label="Status" required>
        @foreach ($statusOptions as $value => $label)
          <option value="{{ $value }}" {{ $currentStatus === $value ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
      @error('status')
        <small class="field-error">{{ $message }}</small>
      @enderror
    </label>
  </div>
</section>

<section class="form-section">
  <div class="section-title">
    <span class="section-number">02</span>
    <div>
      <h3>Data Penjual &amp; Klien</h3>
      <p>Informasi freelancer dan pihak yang menggunakan jasa</p>
    </div>
  </div>
  <div class="party-grid">
    <div class="party-card seller-card">
      <div class="party-heading">
        <span class="party-icon">S</span>
        <div>
          <h4>Freelancer / Penjual</h4>
          <p>Penyedia jasa perorangan</p>
        </div>
      </div>
      <label class="field {{ $errors->has('seller_name') ? 'has-error' : '' }}">
        <span>Nama lengkap / nama usaha</span>
        <input name="seller_name" type="text" value="{{ old('seller_name', $invoice->seller_name) }}" placeholder="Nama Anda atau nama usaha" required />
        @error('seller_name')
          <small class="field-error">{{ $message }}</small>
        @enderror
      </label>
      <label class="field {{ $errors->has('seller_npwp') ? 'has-error' : '' }}">
        <span>NIK / NPWP <em>(opsional)</em></span>
        <input name="seller_npwp" type="text" value="{{ old('seller_npwp', $invoice->seller_npwp) }}" placeholder="NIK atau NPWP Anda" inputmode="numeric" />
        @error('seller_npwp')
          <small class="field-error">{{ $message }}</small>
        @enderror
      </label>
      <label class="field {{ $errors->has('seller_address') ? 'has-error' : '' }}">
        <span>Alamat / kontak</span>
        <textarea name="seller_address" rows="2" placeholder="Alamat, email, atau nomor telepon">{{ old('seller_address', $invoice->seller_address) }}</textarea>
        @error('seller_address')
          <small class="field-error">{{ $message }}</small>
        @enderror
      </label>
    </div>

    <div class="party-card buyer-card">
      <div class="party-heading">
        <span class="party-icon">K</span>
        <div>
          <h4>Klien / Pembeli</h4>
          <p>Penerima jasa atau pekerjaan</p>
        </div>
      </div>
      <label class="field {{ $errors->has('buyer_name') ? 'has-error' : '' }}">
        <span>Nama klien / perusahaan</span>
        <input name="buyer_name" type="text" value="{{ old('buyer_name', $invoice->buyer_name) }}" placeholder="Nama klien atau perusahaan" required />
        @error('buyer_name')
          <small class="field-error">{{ $message }}</small>
        @enderror
      </label>
      <label class="field {{ $errors->has('buyer_npwp') ? 'has-error' : '' }}">
        <span>NPWP <em>(opsional)</em></span>
        <input name="buyer_npwp" type="text" value="{{ old('buyer_npwp', $invoice->buyer_npwp) }}" placeholder="NPWP klien (jika ada)" inputmode="numeric" />
        @error('buyer_npwp')
          <small class="field-error">{{ $message }}</small>
        @enderror
      </label>
      <label class="field {{ $errors->has('buyer_address') ? 'has-error' : '' }}">
        <span>Alamat / kontak</span>
        <textarea name="buyer_address" rows="2" placeholder="Alamat atau email klien">{{ old('buyer_address', $invoice->buyer_address) }}</textarea>
        @error('buyer_address')
          <small class="field-error">{{ $message }}</small>
        @enderror
      </label>
    </div>
  </div>
</section>

<section class="form-section">
  <div class="section-title section-title-with-action">
    <div class="section-title-main">
      <span class="section-number">03</span>
      <div>
        <h3>Detail Jasa / Pekerjaan</h3>
        <p>Daftar jasa atau pekerjaan yang ditagihkan</p>
      </div>
    </div>
    <button id="addItemBtn" class="button button-secondary" type="button">
      <span class="button-plus">+</span> Tambah item
    </button>
  </div>

  <div class="table-wrap items-table-wrap">
    <table class="items-table">
      <thead>
        <tr>
          <th class="number-column">#</th>
          <th>Nama jasa / pekerjaan</th>
          <th class="quantity-column">Kuantitas</th>
          <th class="price-column">Harga satuan</th>
          <th class="amount-column">Jumlah</th>
          <th class="action-column"><span class="sr-only">Aksi</span></th>
        </tr>
      </thead>
      <tbody id="itemsBody">
        @foreach ($rows as $index => $item)
          <tr class="item-row">
            <td class="row-number">{{ $index + 1 }}</td>
            <td class="item-cell-desc" data-label="Nama jasa / pekerjaan">
              <input class="item-description" name="items[{{ $index }}][description]" type="text" value="{{ $item['description'] ?? '' }}" placeholder="Contoh: Desain logo" required />
            </td>
            <td class="item-cell-qty" data-label="Kuantitas">
              <input class="item-quantity" name="items[{{ $index }}][quantity]" type="number" min="0.01" step="0.01" value="{{ $item['quantity'] ?? 1 }}" aria-label="Kuantitas" inputmode="decimal" required />
            </td>
            <td class="item-cell-price" data-label="Harga satuan">
              <input class="item-price" name="items[{{ $index }}][unit_price]" type="number" min="0" step="any" value="{{ $item['unit_price'] ?? 0 }}" aria-label="Harga satuan" inputmode="decimal" required />
            </td>
            <td class="item-amount" data-label="Jumlah">Rp 0</td>
            <td class="action-column">
              <button class="remove-item" type="button" aria-label="Hapus item">&times;</button>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @error('items')
    <small class="field-error">{{ $message }}</small>
  @enderror
  <p class="table-helper">Tambahkan item lain jika invoice mencakup beberapa jasa atau pekerjaan. Total selalu dihitung ulang oleh server saat disimpan.</p>
</section>

<section class="form-section totals-section">
  <div class="notes-area">
    <div class="section-title compact-title">
      <span class="section-number">04</span>
      <div>
        <h3>Catatan</h3>
        <p>Informasi tambahan (opsional)</p>
      </div>
    </div>
    <textarea name="notes" rows="4" placeholder="Tulis catatan atau syarat pekerjaan...">{{ old('notes', $invoice->notes) }}</textarea>
    <label class="field payment-field {{ $errors->has('payment_terms') ? 'has-error' : '' }}">
      <span>Nomor rekening</span>
      <input name="payment_terms" type="text" value="{{ old('payment_terms', $invoice->payment_terms) }}" placeholder="BCA xxx-xxx-xxxx a/n Nama Anda" />
      @error('payment_terms')
        <small class="field-error">{{ $message }}</small>
      @enderror
    </label>
  </div>

  <div class="summary-box">
    <div class="summary-line">
      <span>Subtotal jasa</span>
      <strong id="subtotalValue">Rp 0</strong>
    </div>
    <div class="summary-line tax-line">
      <label class="tax-toggle" for="includeTax">
        <input id="includeTax" name="include_tax" type="checkbox" value="1" {{ $includeTaxChecked ? 'checked' : '' }} />
        <span>Kenakan PPN</span>
      </label>
      <label class="tax-rate-label" for="taxRate">
        <input id="taxRate" name="tax_rate" type="number" min="0" max="100" step="0.01" inputmode="decimal" value="{{ $taxRateValue }}" {{ $includeTaxChecked ? '' : 'disabled' }} />%
      </label>
      <strong id="taxValue">Rp 0</strong>
    </div>
    @error('tax_rate')
      <small class="field-error" style="text-align: right;">{{ $message }}</small>
    @enderror
    <div class="summary-divider"></div>
    <div class="summary-line grand-total">
      <span>Total tagihan</span>
      <strong id="totalValue">Rp 0</strong>
    </div>
    <p class="summary-caption">PPN hanya diaktifkan jika Anda sudah terdaftar sebagai PKP.</p>
  </div>
</section>
