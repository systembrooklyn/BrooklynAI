/* API Activity — reads the log written by api.js (localStorage, max 200).
   Live-updates when a new request is logged anywhere in the app. */
document.addEventListener('DOMContentLoaded', function () {
  if (!App.requireAuth()) return;
  var list = document.getElementById('activity-list');
  function render() {
    var log = BrooklynApi.readLog();
    if (!log.length) { list.innerHTML = '<div class="empty"><div class="big">⌘</div>No API requests yet in this browser.<br><span class="small">Use any page — every request appears here.</span></div>'; return; }
    list.innerHTML = '<table class="tbl"><thead><tr><th>Time</th><th>Method</th><th>Endpoint</th><th>Status</th><th>Duration</th><th></th></tr></thead><tbody>' +
      log.map(function (e, i) {
        return '<tr data-i="' + i + '"><td class="small">' + App.fmtDate(e.ts) + '</td><td><strong>' + App.esc(e.method) + '</strong></td><td class="mono small">' + App.esc(e.path) + '</td>' +
        '<td>' + (e.status == null ? App.badge('network error', 'red') : e.ok ? '<span class="badge b-green">' + e.status + '</span>' : '<span class="badge b-red">' + e.status + '</span>') + '</td>' +
        '<td>' + (e.durationMs == null ? '—' : e.durationMs + ' ms') + '</td><td><button class="btn secondary sm" data-view="' + i + '">Details</button></td></tr>';
      }).join('') + '</tbody></table>';
    list.querySelectorAll('[data-view]').forEach(function (b) {
      b.addEventListener('click', function () {
        var e = BrooklynApi.readLog()[+b.getAttribute('data-view')];
        document.getElementById('activity-detail-card').hidden = false;
        document.getElementById('activity-detail').textContent = JSON.stringify(e, null, 2);
        document.getElementById('activity-detail-card').scrollIntoView({ behavior: 'smooth' });
      });
    });
  }
  document.getElementById('clear-log').addEventListener('click', async function () {
    if (!await App.confirmDialog('Clear the API activity log?', 'This only clears the log in this browser.', 'Clear')) return;
    BrooklynApi.clearLog(); render();
  });
  document.getElementById('copy-log').addEventListener('click', async function () {
    try { await navigator.clipboard.writeText(JSON.stringify(BrooklynApi.readLog(), null, 2)); App.toast('Activity log copied.', 'success'); }
    catch (e) { App.toast('Copy failed — clipboard unavailable.', 'error'); }
  });
  document.addEventListener('brooklynai:activity', render);
  render();
});
