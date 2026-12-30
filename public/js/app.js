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

  function syncOverlayLock() {
    const anyOpen = Boolean(document.querySelector('.modal-backdrop.is-open, .sheet-backdrop.is-open'));
    document.body.classList.toggle('has-overlay', anyOpen);
  }

  // Tactile tap animation & smooth page switch transition
  const prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
  const pageContent = document.querySelector('.page-content');

  function triggerTapAnimation(element) {
    if (!element) return;
    element.classList.remove('is-tapped');
    // Force reflow so rapid taps replay animation
    void element.offsetWidth;
    element.classList.add('is-tapped');
    window.setTimeout(() => element.classList.remove('is-tapped'), 320);
  }

  document.addEventListener('click', function (event) {
    const navTarget = event.target.closest('[data-nav-animate], .app-nav .nav-link');
    if (navTarget) {
      triggerTapAnimation(navTarget);

      // Smooth fade-out before navigating to same-origin internal page
      if (
        !prefersReducedMotion &&
        pageContent &&
        navTarget.tagName === 'A' &&
        !event.defaultPrevented &&
        event.button === 0 &&
        !event.metaKey &&
        !event.ctrlKey &&
        !event.shiftKey &&
        !event.altKey &&
        navTarget.target !== '_blank'
      ) {
        const href = navTarget.getAttribute('href');
        if (href && href !== '#' && !href.startsWith('javascript:')) {
          const destUrl = new URL(href, window.location.href);
          if (destUrl.origin === window.location.origin && destUrl.href !== window.location.href) {
            event.preventDefault();
            closeAllSheets();
            pageContent.classList.add('is-leaving');
            window.setTimeout(() => {
              window.location.href = destUrl.href;
            }, 140);
            return;
          }
        }
      }
    }
  });

  // Restore visibility if coming back via browser bfcache
  window.addEventListener('pageshow', function () {
    pageContent?.classList.remove('is-leaving');
  });

  // Flash alert dismiss
  document.addEventListener('click', function (event) {
    const closeBtn = event.target.closest('.alert-close');
    if (closeBtn && !closeBtn.hasAttribute('data-sheet-close')) {
      closeBtn.closest('.alert')?.remove();
    }
  });

  // Bottom Sheets / Mobile Drawers
  function openSheet(sheetId) {
    const sheet = document.getElementById(sheetId);
    if (!sheet) return;
    closeAllSheets();
    sheet.classList.add('is-open');
    sheet.setAttribute('aria-hidden', 'false');
    document.querySelectorAll(`[data-sheet-open="${sheetId}"]`).forEach((btn) => {
      btn.setAttribute('aria-expanded', 'true');
    });
    syncOverlayLock();
  }

  function closeAllSheets() {
    document.querySelectorAll('.sheet-backdrop.is-open').forEach((sheet) => {
      sheet.classList.remove('is-open');
      sheet.setAttribute('aria-hidden', 'true');
      const id = sheet.getAttribute('id');
      if (id) {
        document.querySelectorAll(`[data-sheet-open="${id}"]`).forEach((btn) => {
          btn.setAttribute('aria-expanded', 'false');
        });
      }
    });
    syncOverlayLock();
  }

  window.openSheet = openSheet;
  window.closeAllSheets = closeAllSheets;

  // Delete confirmation modal
  const modal = document.getElementById('deleteModal');
  const modalTitle = document.getElementById('deleteModalLabel');
  const modalForm = document.getElementById('deleteModalForm');
  let activeAjaxDelete = null;

  function openDeleteModal(options) {
    if (!modal || !modalForm) return;
    closeAllSheets();
    if (modalTitle) {
      modalTitle.textContent = options.label || 'invoice ini';
    }
    modalForm.setAttribute('action', options.url || '#');
    activeAjaxDelete = options.ajax ? options : null;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    syncOverlayLock();
  }

  function closeDeleteModal() {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    activeAjaxDelete = null;
    syncOverlayLock();
  }

  window.openDeleteModal = openDeleteModal;

  document.addEventListener('click', function (event) {
    const sheetTrigger = event.target.closest('[data-sheet-open]');
    if (sheetTrigger) {
      event.preventDefault();
      openSheet(sheetTrigger.getAttribute('data-sheet-open'));
      return;
    }

    if (event.target.closest('[data-sheet-close]') || event.target.classList.contains('sheet-backdrop')) {
      closeAllSheets();
      return;
    }

    const filterToggle = event.target.closest('[data-filter-toggle]');
    if (filterToggle) {
      const accordion = filterToggle.closest('.filter-accordion');
      if (accordion) {
        const isOpen = accordion.classList.toggle('is-open');
        filterToggle.setAttribute('aria-expanded', String(isOpen));
      }
      return;
    }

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
    if (event.key === 'Escape') {
      if (modal?.classList.contains('is-open')) {
        closeDeleteModal();
      } else {
        closeAllSheets();
      }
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
