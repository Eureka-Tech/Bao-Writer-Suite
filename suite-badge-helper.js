(function () {
  'use strict';

  function applySuiteBadge() {
    var params = new URLSearchParams(window.location.search || '');
    var enabledRaw = (params.get('suiteBadge') || '').toLowerCase();
    if (enabledRaw !== '1' && enabledRaw !== 'true' && enabledRaw !== 'yes') return;

    var text = (params.get('suiteBadgeText') || 'BAO Writer Suite').trim();

    if (!document.getElementById('suite-badge-helper-style')) {
      var style = document.createElement('style');
      style.id = 'suite-badge-helper-style';
      style.textContent =
        '.suite-badge-pill {' +
        'display:inline-flex;' +
        'align-items:center;' +
        'font-size:10px;' +
        'font-weight:700;' +
        'text-transform:uppercase;' +
        'letter-spacing:.05em;' +
        'padding:2px 8px;' +
        'border-radius:999px;' +
        'background:rgba(56,189,248,.16);' +
        'color:#38bdf8;' +
        'border:1px solid #38bdf8;' +
        'margin-left:8px;' +
        '}' +
        '.suite-badge-block {' +
        'display:inline-flex;' +
        'margin-top:4px;' +
        'margin-right:6px;' +
        '}';
      document.head.appendChild(style);
    }

    var existingToolbarBadge = document.querySelector('.toolbar-title .badge');
    if (existingToolbarBadge) {
      existingToolbarBadge.textContent = text;
      existingToolbarBadge.classList.add('suite-badge-managed');
      return;
    }

    if (document.querySelector('.suite-badge-pill')) return;

    var container =
      document.querySelector('.toolbar-title') ||
      document.querySelector('.app-header-left > div') ||
      document.querySelector('.app-title') ||
      document.body;

    var badge = document.createElement('span');
    badge.className = 'suite-badge-pill';
    badge.textContent = text;

    if (container.classList && container.classList.contains('toolbar-title')) {
      container.appendChild(badge);
      return;
    }

    if (container.classList && container.classList.contains('app-title')) {
      var wrap = document.createElement('div');
      wrap.className = 'suite-badge-pill suite-badge-block';
      wrap.textContent = text;
      container.insertAdjacentElement('afterend', wrap);
      return;
    }

    badge.classList.add('suite-badge-block');
    container.appendChild(badge);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', applySuiteBadge);
  } else {
    applySuiteBadge();
  }
})();
