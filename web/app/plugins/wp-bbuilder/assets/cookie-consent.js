(function () {
  'use strict';

  var analyticsCode = document.getElementById('wpbb-analytics-code');
  var analyticsLoaded = false;

  function loadAnalytics() {
    if (!analyticsCode || analyticsLoaded) return;

    var code;
    try {
      code = JSON.parse(analyticsCode.textContent || '');
    } catch (error) {
      console.error('BBuilder: Could not read the configured analytics code.', error);
      return;
    }

    var template = document.createElement('template');
    template.innerHTML = code;
    var scripts = template.content.querySelectorAll('script');
    if (!scripts.length) {
      console.error('BBuilder: The configured analytics code contains no script elements.');
      return;
    }

    analyticsLoaded = true;
    Array.prototype.forEach.call(scripts, function (source) {
      var script = document.createElement('script');
      Array.prototype.forEach.call(source.attributes, function (attribute) {
        script.setAttribute(attribute.name, attribute.value);
      });
      script.textContent = source.textContent;
      document.head.appendChild(script);
    });
  }

  try {
    if (localStorage.getItem('wpbb_cookie_consent') === 'accepted') loadAnalytics();
  } catch (error) {
    console.warn('BBuilder: Analytics remains disabled because consent storage is unavailable.', error);
  }

  document.addEventListener('wpbbCookieConsentChanged', function (event) {
    if (event.detail && event.detail.status === 'accepted') loadAnalytics();
  });

  function initBanner() {
    var banner = document.querySelector('[data-wpbb-cookie-banner="1"]');
    if (!banner) return;

    try {
      var state = localStorage.getItem('wpbb_cookie_consent');
      if (state === 'accepted' || state === 'rejected') {
        banner.style.display = 'none';
        return;
      }
    } catch (error) {
      console.warn('BBuilder: Could not read cookie consent storage.', error);
    }

    var accept = banner.querySelector('[data-wpbb-cookie-accept="1"]');
    var reject = banner.querySelector('[data-wpbb-cookie-reject="1"]');

    function save(value) {
      try {
        localStorage.setItem('wpbb_cookie_consent', value);
      } catch (error) {
        console.warn('BBuilder: Could not save cookie consent.', error);
      }
      banner.style.display = 'none';
      document.dispatchEvent(new CustomEvent('wpbbCookieConsentChanged', { detail: { status: value } }));
    }

    if (accept) accept.addEventListener('click', function () { save('accepted'); });
    if (reject) reject.addEventListener('click', function () { save('rejected'); });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBanner);
  } else {
    initBanner();
  }
})();
