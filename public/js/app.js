(function ($) {
  'use strict';

  window.escapeHtml = function (value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  };

  window.initSelect2 = function (scope) {
    if (!$.fn || !$.fn.select2) {
      return;
    }

    const $targets = (scope ? $(scope) : $(document)).find('select.js-select2');
    $targets.each(function () {
      const $select = $(this);
      if ($select.hasClass('select2-hidden-accessible')) {
        return;
      }

      const allowClear = $select.data('allow-clear') === true || $select.data('allow-clear') === 'true';
      const placeholder = $select.data('placeholder') || '';
      const hideSearch = $select.data('hide-search') === true || $select.data('hide-search') === 'true';

      $select.select2({
        width: '100%',
        allowClear: allowClear,
        placeholder: placeholder,
        minimumResultsForSearch: hideSearch ? Infinity : 6,
      });
    });
  };

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  if ($ && csrfToken) {
    $.ajaxSetup({
      headers: {
        'X-CSRF-TOKEN': csrfToken,
      },
    });
  }

  // Flash alert dismiss
  document.addEventListener('click', function (event) {
    const closeBtn = event.target.closest('.alert-close');
    if (closeBtn) {
      closeBtn.closest('.alert')?.remove();
    }
  });

  // Delete confirmation modal
  const modal = document.getElementById('deleteModal');
  const modalTitle = document.getElementById('deleteModalLabel');
  const modalForm = document.getElementById('deleteModalForm');
  let activeAjaxDelete = null;

  function openDeleteModal(options) {
    if (!modal || !modalForm) return;
    if (modalTitle) {
      modalTitle.textContent = options.label || 'invoice ini';
    }
    modalForm.setAttribute('action', options.url || '#');
    activeAjaxDelete = options.ajax ? options : null;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
  }

  function closeDeleteModal() {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    activeAjaxDelete = null;
  }

  window.openDeleteModal = openDeleteModal;

  document.addEventListener('click', function (event) {
    const trigger = event.target.closest('[data-delete-url]');
    if (trigger) {
      event.preventDefault();
      openDeleteModal({
        url: trigger.getAttribute('data-delete-url'),
        label: trigger.getAttribute('data-delete-label') || 'invoice ini',
        ajax: trigger.getAttribute('data-delete-ajax') === 'true',
      });
      return;
    }

    if (event.target.closest('[data-modal-close]') || event.target === modal) {
      closeDeleteModal();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && modal?.classList.contains('is-open')) {
      closeDeleteModal();
    }
  });

  if (modalForm) {
    modalForm.addEventListener('submit', function (event) {
      if (!activeAjaxDelete || !$) {
        return;
      }

      event.preventDefault();
      const targetUrl = activeAjaxDelete.url;

      $.ajax({
        url: targetUrl,
        method: 'POST',
        data: {
          _method: 'DELETE',
        },
        headers: {
          Accept: 'application/json',
        },
      })
        .done(function (response) {
          closeDeleteModal();
          document.dispatchEvent(
            new CustomEvent('invoice:deleted', { detail: response })
          );
        })
        .fail(function () {
          closeDeleteModal();
          window.alert('Gagal menghapus invoice. Silakan muat ulang halaman dan coba lagi.');
        });
    });
  }

  $(function () {
    window.initSelect2();
  });
})(window.jQuery);
