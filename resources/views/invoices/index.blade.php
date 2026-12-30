@extends('layouts.app')

@section('title', 'Daftar Invoice')

@push('styles')
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css" integrity="sha384-cya1SKeBBe5YTpHgx4WoICmzqkoHTxoGqjPySUq2nLksbJ/JiKXX2RmhyLz6jwST" crossorigin="anonymous" referrerpolicy="no-referrer" />
@endpush

@section('content')
  <section class="stats-grid" aria-label="Ringkasan invoice">
    <article class="stat-card stat-card-accent">
      <div class="stat-label">
        <span>Total Aktif (IDR)</span>
        <span id="statIdrCount">{{ $stats['totals']['IDR']['count'] }} invoice</span>
      </div>
      <p class="stat-value" id="statIdrAll">{{ $stats['totals']['IDR']['all'] }}</p>
      <div class="stat-meta">
        <span>Lunas: <strong id="statIdrPaid">{{ $stats['totals']['IDR']['paid'] }}</strong></span>
        <span>Tertunda: <strong id="statIdrUnpaid">{{ $stats['totals']['IDR']['unpaid'] }}</strong></span>
      </div>
    </article>

    <article class="stat-card stat-card-navy">
      <div class="stat-label">
        <span>Total Aktif (USD)</span>
        <span id="statUsdCount">{{ $stats['totals']['USD']['count'] }} invoice</span>
      </div>
      <p class="stat-value" id="statUsdAll">{{ $stats['totals']['USD']['all'] }}</p>
      <div class="stat-meta">
        <span>Lunas: <strong id="statUsdPaid">{{ $stats['totals']['USD']['paid'] }}</strong></span>
        <span>Tertunda: <strong id="statUsdUnpaid">{{ $stats['totals']['USD']['unpaid'] }}</strong></span>
      </div>
    </article>

    <article class="stat-card stat-card-muted">
      <div class="stat-label">
        <span>Jumlah Dokumen</span>
        <span id="statScopeLabel">Sesuai filter aktif</span>
      </div>
      <p class="stat-value" id="statTotalCount">{{ $stats['total_count'] }}</p>
      <div class="status-pills">
        <span class="status-pill">Draft <strong id="statDraftCount">{{ $stats['counts']['draft'] }}</strong></span>
        <span class="status-pill">Terkirim <strong id="statSentCount">{{ $stats['counts']['sent'] }}</strong></span>
        <span class="status-pill">Lunas <strong id="statPaidCount">{{ $stats['counts']['paid'] }}</strong></span>
        <span class="status-pill">Batal <strong id="statCancelledCount">{{ $stats['counts']['cancelled'] }}</strong></span>
      </div>
    </article>
  </section>

  <section class="panel-card">
    <div class="panel-heading">
      <div>
        <p class="eyebrow accent">MANAJEMEN DOKUMEN</p>
        <h2>Daftar Invoice</h2>
        <p class="muted">Cari, filter, duplikasi, cetak A4, atau unduh PDF untuk setiap invoice jasa.</p>
      </div>
      <div class="button-row">
        <a href="{{ route('invoices.create') }}" class="button button-primary">
          <span class="button-plus">+</span> Buat Invoice Baru
        </a>
      </div>
    </div>

    <div class="filter-accordion">
      <button type="button" class="filter-toggle" data-filter-toggle aria-expanded="false" aria-controls="invoiceFilterBar">
        <span class="filter-toggle-left">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
          </svg>
          <span>Filter Data</span>
          <span id="activeFilterCount" class="filter-count"></span>
        </span>
        <svg class="filter-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
      </button>

      <div id="invoiceFilterBar" class="filter-bar">
        <label class="field">
          <span>Status</span>
          <select id="filterStatus" class="js-select2" data-allow-clear="true" data-placeholder="Semua status" data-hide-search="true">
            <option value="">Semua status</option>
            @foreach ($statusOptions as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </label>

        <label class="field">
          <span>Mata uang</span>
          <select id="filterCurrency" class="js-select2" data-allow-clear="true" data-placeholder="Semua mata uang" data-hide-search="true">
            <option value="">Semua mata uang</option>
            @foreach ($currencies as $code => $label)
              <option value="{{ $code }}">{{ $label }}</option>
            @endforeach
          </select>
        </label>

        <label class="field">
          <span>Dari tanggal</span>
          <input id="filterDateFrom" type="date" />
        </label>

        <label class="field">
          <span>Sampai tanggal</span>
          <input id="filterDateTo" type="date" />
        </label>

        <button id="resetFiltersBtn" type="button" class="button button-ghost">Reset Filter</button>
      </div>
    </div>

    <div class="table-section">
      <p class="scroll-hint">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="5" y1="12" x2="19" y2="12"></line>
          <polyline points="12 5 19 12 12 19"></polyline>
        </svg>
        <span>Geser tabel ke kanan untuk melihat kolom lainnya. Kolom No. Invoice tetap di-pin.</span>
      </p>

      <table id="invoicesTable" class="display" style="width: 100%;" data-url="{{ route('invoices.data') }}">
        <thead>
          <tr>
            <th>No. Invoice</th>
            <th>Tanggal</th>
            <th>Klien</th>
            <th>Mata Uang</th>
            <th>Status</th>
            <th style="text-align: right;">Total Tagihan</th>
            <th style="text-align: right;">Aksi</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </section>
@endsection

@push('scripts')
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js" integrity="sha384-Udt767MMeKelGRBxaCfxX88YDLbViYdQ7T/gkRoB197Jf+OviZ+lsaRAOpS/MIjf" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script>
    (function ($) {
      'use strict';

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const $table = $('#invoicesTable');
      const $filterStatus = $('#filterStatus');
      const $filterCurrency = $('#filterCurrency');
      const $filterDateFrom = $('#filterDateFrom');
      const $filterDateTo = $('#filterDateTo');
      const $activeFilterCount = $('#activeFilterCount');

      function updateFilterBadge() {
        let count = 0;
        if ($filterStatus.val()) count++;
        if ($filterCurrency.val()) count++;
        if ($filterDateFrom.val()) count++;
        if ($filterDateTo.val()) count++;
        $activeFilterCount.text(count > 0 ? String(count) : '');
      }

      function updateStats(stats) {
        if (!stats) return;
        $('#statTotalCount').text(stats.total_count);
        $('#statDraftCount').text(stats.counts.draft);
        $('#statSentCount').text(stats.counts.sent);
        $('#statPaidCount').text(stats.counts.paid);
        $('#statCancelledCount').text(stats.counts.cancelled);

        $('#statIdrCount').text(stats.totals.IDR.count + ' invoice');
        $('#statIdrAll').text(stats.totals.IDR.all);
        $('#statIdrPaid').text(stats.totals.IDR.paid);
        $('#statIdrUnpaid').text(stats.totals.IDR.unpaid);

        $('#statUsdCount').text(stats.totals.USD.count + ' invoice');
        $('#statUsdAll').text(stats.totals.USD.all);
        $('#statUsdPaid').text(stats.totals.USD.paid);
        $('#statUsdUnpaid').text(stats.totals.USD.unpaid);
      }

      const dataTable = $table.DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        order: [[1, 'desc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        dom: '<"dt-top"lf><"datatable-scroll"t><"dt-bottom"ip>',
        ajax: {
          url: $table.data('url'),
          type: 'GET',
          data: function (payload) {
            payload.status = $filterStatus.val() || '';
            payload.currency = $filterCurrency.val() || '';
            payload.date_from = $filterDateFrom.val() || '';
            payload.date_to = $filterDateTo.val() || '';
          },
          dataSrc: function (json) {
            updateStats(json.stats);
            return json.data || [];
          },
        },
        language: {
          processing: 'Memuat data...',
          search: 'Cari:',
          searchPlaceholder: 'No. invoice atau klien...',
          lengthMenu: 'Tampilkan _MENU_',
          info: 'Menampilkan _START_ - _END_ dari _TOTAL_ invoice',
          infoEmpty: 'Belum ada data invoice',
          infoFiltered: '(disaring dari _MAX_ total invoice)',
          zeroRecords: 'Tidak ada invoice yang cocok dengan pencarian/filter.',
          emptyTable: 'Belum ada invoice tersimpan. Klik "+ Buat Invoice Baru" untuk memulai.',
          paginate: {
            first: 'Awal',
            last: 'Akhir',
            next: 'Berikutnya',
            previous: 'Sebelumnya',
          },
        },
        columns: [
          {
            data: 'invoice_number',
            render: function (data, type, row) {
              const num = window.escapeHtml(data);
              const showUrl = window.escapeHtml(row.show_url);
              const taxNote = row.include_tax
                ? '<span class="dt-subtext">PPN ' + window.escapeHtml(row.tax_rate) + '%</span>'
                : '<span class="dt-subtext">Tanpa PPN</span>';
              return '<a class="dt-link" href="' + showUrl + '">' + num + '</a>' + taxNote;
            },
          },
          {
            data: 'invoice_date',
            render: function (data) {
              return window.escapeHtml(data);
            },
          },
          {
            data: 'buyer_name',
            render: function (data) {
              return '<strong>' + window.escapeHtml(data) + '</strong>';
            },
          },
          {
            data: 'currency',
            render: function (data) {
              return '<span class="status-pill">' + window.escapeHtml(data) + '</span>';
            },
          },
          {
            data: 'status',
            render: function (data, type, row) {
              const cls = window.escapeHtml(row.status_badge_class);
              const label = window.escapeHtml(row.status_label);
              return '<span class="badge ' + cls + '">' + label + '</span>';
            },
          },
          {
            data: 'total_formatted',
            className: 'dt-money',
            render: function (data) {
              return window.escapeHtml(data);
            },
          },
          {
            data: null,
            orderable: false,
            searchable: false,
            render: function (data, type, row) {
              const showUrl = window.escapeHtml(row.show_url);
              const editUrl = window.escapeHtml(row.edit_url);
              const printUrl = window.escapeHtml(row.print_url);
              const pdfUrl = window.escapeHtml(row.pdf_url);
              const duplicateUrl = window.escapeHtml(row.duplicate_url);
              const deleteUrl = window.escapeHtml(row.delete_url);
              const number = window.escapeHtml(row.invoice_number);

              return (
                '<div class="dt-actions">' +
                '<a href="' + showUrl + '" class="button button-ghost button-xs">Detail</a>' +
                '<a href="' + editUrl + '" class="button button-secondary button-xs">Edit</a>' +
                '<a href="' + printUrl + '" target="_blank" rel="noopener" class="button button-ghost button-xs">Cetak</a>' +
                '<a href="' + pdfUrl + '" class="button button-ghost button-xs">PDF</a>' +
                '<form method="POST" action="' + duplicateUrl + '" style="display:inline;">' +
                '<input type="hidden" name="_token" value="' + window.escapeHtml(csrfToken) + '">' +
                '<button type="submit" class="button button-ghost button-xs" title="Duplikasi ke draft baru">Duplikasi</button>' +
                '</form>' +
                '<button type="button" class="button button-danger button-xs" ' +
                'data-delete-url="' + deleteUrl + '" ' +
                'data-delete-label="' + number + '" ' +
                'data-delete-ajax="true">Hapus</button>' +
                '</div>'
              );
            },
          },
        ],
        initComplete: function () {
          const $lengthSelect = $('.dataTables_length select');
          if ($lengthSelect.length && $.fn.select2) {
            $lengthSelect.select2({
              width: '78px',
              minimumResultsForSearch: Infinity,
            });
          }
        },
      });

      function reloadTable() {
        updateFilterBadge();
        dataTable.ajax.reload();
      }

      $filterStatus.on('change', reloadTable);
      $filterCurrency.on('change', reloadTable);
      $filterDateFrom.on('change', reloadTable);
      $filterDateTo.on('change', reloadTable);

      $('#resetFiltersBtn').on('click', function () {
        $filterStatus.val('').trigger('change.select2');
        $filterCurrency.val('').trigger('change.select2');
        $filterDateFrom.val('');
        $filterDateTo.val('');
        updateFilterBadge();
        dataTable.search('').draw();
      });

      document.addEventListener('invoice:deleted', function (event) {
        const message = window.escapeHtml(event.detail?.message || 'Invoice berhasil dihapus.');
        $('#ajaxAlertContainer').html(
          '<div class="alert alert-success" role="status">' +
          '<span>' + message + '</span>' +
          '<button type="button" class="alert-close" aria-label="Tutup">&times;</button>' +
          '</div>'
        );
        dataTable.ajax.reload(null, false);
      });

      updateFilterBadge();
    })(window.jQuery);
  </script>
@endpush
