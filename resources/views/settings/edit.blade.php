@extends('layouts.app')

@section('title', 'Pengaturan Default')

@section('content')
  <form class="panel-card" method="POST" action="{{ route('settings.update') }}">
    @csrf
    @method('PUT')

    <div class="panel-heading">
      <div>
        <p class="eyebrow accent">KONFIGURASI</p>
        <h2>Pengaturan Default Invoice</h2>
        <p class="muted">Nilai di bawah akan otomatis mengisi form saat membuat invoice baru, dan tetap bisa diubah per invoice.</p>
      </div>
    </div>

    <section class="form-section">
      <div class="section-title">
        <span class="section-number">01</span>
        <div>
          <h3>Profil Penjual Default</h3>
          <p>Identitas freelancer / penyedia jasa</p>
        </div>
      </div>

      <div class="form-grid two-columns">
        <label class="field {{ $errors->has('seller_name') ? 'has-error' : '' }}">
          <span>Nama lengkap / nama usaha</span>
          <input name="seller_name" type="text" value="{{ old('seller_name', $setting->seller_name) }}" placeholder="Nama Anda atau nama usaha" />
          @error('seller_name')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>

        <label class="field {{ $errors->has('seller_npwp') ? 'has-error' : '' }}">
          <span>NIK / NPWP <em>(opsional)</em></span>
          <input name="seller_npwp" type="text" value="{{ old('seller_npwp', $setting->seller_npwp) }}" placeholder="NIK atau NPWP Anda" inputmode="numeric" />
          @error('seller_npwp')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>
      </div>

      <label class="field {{ $errors->has('seller_address') ? 'has-error' : '' }}" style="margin-top: 16px;">
        <span>Alamat / kontak default</span>
        <textarea name="seller_address" rows="3" placeholder="Alamat, email, atau nomor telepon">{{ old('seller_address', $setting->seller_address) }}</textarea>
        @error('seller_address')
          <small class="field-error">{{ $message }}</small>
        @enderror
      </label>
    </section>

    <section class="form-section">
      <div class="section-title">
        <span class="section-number">02</span>
        <div>
          <h3>Pembayaran, Mata Uang &amp; PPN</h3>
          <p>Default rekening transfer dan perhitungan pajak</p>
        </div>
      </div>

      <div class="form-grid three-columns">
        <label class="field {{ $errors->has('payment_terms') ? 'has-error' : '' }}">
          <span>Nomor rekening default</span>
          <input name="payment_terms" type="text" value="{{ old('payment_terms', $setting->payment_terms) }}" placeholder="BCA xxx-xxx-xxxx a/n Nama Anda" />
          @error('payment_terms')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>

        <label class="field {{ $errors->has('default_currency') ? 'has-error' : '' }}">
          <span>Mata uang default</span>
          <select name="default_currency" class="js-select2" data-hide-search="true" required>
            @foreach ($currencies as $code => $label)
              <option value="{{ $code }}" {{ old('default_currency', $setting->default_currency) === $code ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
          @error('default_currency')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>

        <label class="field {{ $errors->has('default_tax_rate') ? 'has-error' : '' }}">
          <span>Tarif PPN default (%)</span>
          <input name="default_tax_rate" type="number" min="0" max="100" step="0.01" inputmode="decimal" value="{{ old('default_tax_rate', $setting->default_tax_rate) }}" required />
          @error('default_tax_rate')
            <small class="field-error">{{ $message }}</small>
          @enderror
        </label>
      </div>
    </section>

    <footer class="invoice-footer">
      <p>Perubahan tidak mengubah invoice lama yang sudah tersimpan.</p>
      <div class="footer-actions">
        <a href="{{ route('invoices.index') }}" class="button button-ghost">Kembali</a>
        <button type="submit" class="button button-primary">Simpan Pengaturan</button>
      </div>
    </footer>
  </form>
@endsection
