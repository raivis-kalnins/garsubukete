jQuery(function ($) {
  'use strict';

  var drawer = document.querySelector('.gb-quote-drawer');
  if (!drawer || typeof drawer.showModal !== 'function') return;

  var trigger = document.querySelector('[data-quote-floating]');
  var content = drawer.querySelector('.gb-quote-drawer-content');
  var status = drawer.querySelector('.gb-quote-drawer-status');
  var quotePage = document.querySelector('.wp-theme-quote-page');
  var removing = false;
  var changed = false;

  function openDrawer() {
    if (!drawer.open) drawer.showModal();
    if (trigger) trigger.setAttribute('aria-expanded', 'true');
  }

  function applyResponse(data) {
    if (typeof data.drawer === 'string') content.innerHTML = data.drawer;
    document.querySelectorAll('[data-quote-count]').forEach(function (count) {
      count.textContent = data.count;
    });
    status.textContent = data.message || '';
  }

  if (trigger) {
    drawer.id = 'gb-quote-drawer';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', drawer.id);
    trigger.setAttribute('aria-expanded', 'false');
    trigger.addEventListener('click', function (event) {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      openDrawer();
    });
  }

  $(document.body).on('wp_theme_quote_updated', function (event, data) {
    applyResponse(data);
    openDrawer();
  });

  drawer.addEventListener('close', function () {
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
    if (quotePage && changed && !removing) window.location.reload();
  });

  drawer.addEventListener('click', function (event) {
    if (event.target === drawer || event.target.closest('[data-quote-close]')) {
      drawer.close();
      return;
    }
    var button = event.target.closest('[data-quote-remove]');
    if (!button || removing) return;

    removing = true;
    button.disabled = true;
    $.post(wpThemeWooQuote.ajaxUrl, {
      action: 'wp_theme_woo_quote_remove',
      nonce: wpThemeWooQuote.nonce,
      lang: wpThemeWooQuote.language || '',
      quote_item: button.dataset.quoteRemove
    }).done(function (response) {
      if (!response || !response.success) {
        status.textContent = wpThemeWooQuote.failureMessage;
        return;
      }
      changed = true;
      applyResponse(response.data);
      if (drawer.open) (content.querySelector('[data-quote-remove]') || drawer.querySelector('[data-quote-close]')).focus();
    }).fail(function () {
      status.textContent = wpThemeWooQuote.failureMessage;
    }).always(function () {
      removing = false;
      button.disabled = false;
      if (quotePage && changed && !drawer.open) window.location.reload();
    });
  });
});
