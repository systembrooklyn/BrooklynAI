/* BrooklynAI — shared UI helpers: auth guard, toasts, confirm modal, nav.
   Every protected page calls App.requireAuth() on load. */
(function () {
  'use strict';
  function toast(msg, kind) {
    var box = document.getElementById('toasts'); if (!box) return;
    var el = document.createElement('div');
    el.className = 'toast ' + (kind === 'error' ? 'err' : kind === 'success' ? 'ok' : '');
    el.textContent = msg; box.appendChild(el);
    setTimeout(function () { el.style.opacity = '0'; el.style.transition = 'opacity 300ms'; setTimeout(function () { el.remove(); }, 320); }, 4500);
  }
  function confirmDialog(title, body, okLabel) {
    return new Promise(function (resolve) {
      var back = document.getElementById('modal-back');
      document.getElementById('modal-title').textContent = title;
      document.getElementById('modal-body').textContent = body;
      var ok = document.getElementById('modal-ok'); ok.textContent = okLabel || 'Confirm';
      back.classList.add('open');
      function done(v) { back.classList.remove('open'); ok.onclick = null; document.getElementById('modal-cancel').onclick = null; resolve(v); }
      ok.onclick = function () { done(true); };
      document.getElementById('modal-cancel').onclick = function () { done(false); };
      back.onclick = function (e) { if (e.target === back) done(false); };
    });
  }
  function setUserChip() {
    var u = window.BrooklynApi && BrooklynApi.currentUser();
    var el = document.getElementById('user-name');
    if (el) el.textContent = u ? (u.name || u.email) : 'Not signed in';
    var av = document.getElementById('user-avatar');
    if (av) av.textContent = u && u.name ? u.name.trim().charAt(0).toUpperCase() : '?';
  }
  function requireAuth() {
    if (!window.BrooklynApi.getToken()) { location.href = '/app/login'; return false; }
    setUserChip(); return true;
  }
  function fieldErrors(form, errors) {
    if (!errors || !form) return;
    Object.keys(errors).forEach(function (k) {
      var input = form.querySelector('[name="' + k + '"], [name="config.' + k + '"]');
      var msgEl = form.querySelector('[data-err-for="' + k + '"]');
      if (input) input.classList.add('invalid');
      if (msgEl) msgEl.textContent = errors[k].join(' ');
    });
  }
  function clearFieldErrors(form) {
    if (!form) return;
    form.querySelectorAll('.invalid').forEach(function (el) { el.classList.remove('invalid'); });
    form.querySelectorAll('.field-error').forEach(function (el) { el.textContent = ''; });
  }
  async function logout() {
    try { await BrooklynApi.post('/logout', {}); } catch (e) { /* token may already be dead */ }
    BrooklynApi.clearSession(); location.href = '/app/login';
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function badge(text, kind) { return '<span class="badge b-' + (kind || 'grey') + '"><span class="dot"></span>' + esc(text) + '</span>'; }
  function statusBadge(s) {
    var map = { active: 'green', completed: 'green', draft: 'grey', paused: 'amber', failed: 'red', running: 'blue', pending: 'grey', skipped: 'grey', needs_reauth: 'red', revoked: 'red', error: 'red' };
    return badge(s, map[s] || 'grey');
  }
  function fmtDate(s) { if (!s) return '—'; try { return new Date(s).toLocaleString(); } catch (e) { return s; } }

  window.App = { toast: toast, confirmDialog: confirmDialog, requireAuth: requireAuth, setUserChip: setUserChip, fieldErrors: fieldErrors, clearFieldErrors: clearFieldErrors, logout: logout, esc: esc, badge: badge, statusBadge: statusBadge, fmtDate: fmtDate };
  document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('logout-btn'); if (btn) btn.addEventListener('click', logout);
    setUserChip();
  });
})();
