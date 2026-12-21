// Conversion tracking for Bicester Windows and Doors.
// Events are pushed to window.dataLayer. If a Google Analytics 4 measurement ID
// is set in /analytics-config.js, the same events are sent to GA4 via gtag.
(function () {
  var config = window.BWD_ANALYTICS || {};
  var ga4Id = typeof config.ga4Id === 'string' ? config.ga4Id.trim() : '';

  window.dataLayer = window.dataLayer || [];
  window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };

  if (ga4Id && !window.__bwdGaLoaded) {
    window.__bwdGaLoaded = true;
    var loader = document.createElement('script');
    loader.async = true;
    loader.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga4Id);
    document.head.appendChild(loader);
    window.gtag('js', new Date());
    window.gtag('config', ga4Id, { anonymize_ip: true });
  }

  function track(name, params) {
    params = params || {};
    try {
      window.gtag('event', name, params);
    } catch (error) { /* analytics must never break the page */ }
    try {
      document.dispatchEvent(new CustomEvent('bwd:track', { detail: { name: name, params: params } }));
    } catch (error) { /* ignore */ }
  }

  document.addEventListener('click', function (event) {
    var target = event.target;
    var link = target && target.closest ? target.closest('a') : null;
    if (!link) return;
    var href = link.getAttribute('href') || '';
    var label = (link.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 80);
    if (href.indexOf('tel:') === 0) {
      track('click_to_call', { link_url: href, link_text: label, page_location: window.location.href });
    } else if (href.indexOf('mailto:') === 0) {
      track('click_to_email', { link_url: href, page_location: window.location.href });
    } else if (href.indexOf('https://wa.me/') === 0) {
      track('click_whatsapp', { page_location: window.location.href });
    } else if (href.indexOf('/contact/') === 0) {
      track('click_quote_cta', { link_url: href, link_text: label, page_location: window.location.href });
    }
  });

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (form && form.matches && form.matches('form[data-track="quote_form"]')) {
      track('quote_form_submit', { form_id: form.id || 'quote_form', page_location: window.location.href });
    }
  });

  // The PHP thank-you page sets data-event="generate_lead" on <body>.
  document.addEventListener('DOMContentLoaded', function () {
    var eventName = document.body && document.body.getAttribute('data-event');
    if (eventName) {
      track(eventName, { page_location: window.location.href, form_id: 'quote_form' });
    }
  });
})();
