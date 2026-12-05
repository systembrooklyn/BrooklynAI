/* Connections — GET list/show, POST google/start + reconnect, DELETE.
   start/reconnect return a BARE {redirect_url} (no {message,data} envelope):
   the browser must navigate there (full page), not fetch it. The OAuth
   callback then redirects to FRONTEND_CONNECTIONS_REDIRECT (env on the
   backend) — this page reads ?status=connected / ?error=... on return. */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  var params = new URLSearchParams(location.search);
  var alertBox = document.getElementById('oauth-alert');
  if (params.get('status') === 'connected') alertBox.innerHTML = '<div class="alert ok">Google account connected successfully.</div>';
  else if (params.get('error')) alertBox.innerHTML = '<div class="alert err">Google connection failed: ' + App.esc(params.get('error')) + '. See API Activity for the callback detail.</div>';
  else if (params.get('status') === 'failed') alertBox.innerHTML = '<div class="alert err">Google connection failed.</div>';

  var returnTo = null;
  try { returnTo = localStorage.getItem('brooklynai.returnTo'); } catch (e) {}
  if (returnTo && returnTo.indexOf('/app/') === 0) {
    alertBox.innerHTML += '<div class="alert ok">You came from the workflow editor. <a href="' + App.esc(returnTo) + '" id="return-to-editor">Back to your workflow</a> — your trigger and steps are saved there.</div>';
    var returnLink = document.getElementById('return-to-editor');
    if (returnLink) returnLink.addEventListener('click', function () { try { localStorage.removeItem('brooklynai.returnTo'); } catch (e) {} });
  }

  async function startConnect(capability, connectionId) {
    var body = {}; if (capability) body.capability = capability;
    try {
      var res = connectionId
        ? await BrooklynApi.post('/connections/' + connectionId + '/reconnect', body)
        : await BrooklynApi.post('/connections/google/start', body);
      if (!res.redirect_url) throw new Error('Backend returned no redirect_url.');
      location.href = res.redirect_url; // full-page OAuth navigation
    } catch (err) {
      App.toast(BrooklynApi.errMessage(err) + (BrooklynApi.errCode(err) ? ' (' + BrooklynApi.errCode(err) + ')' : ''), 'error');
    }
  }
  document.getElementById('connect-btn').addEventListener('click', function () { document.getElementById('capability').focus(); });
  document.getElementById('connect-btn-2').addEventListener('click', function () { startConnect(document.getElementById('capability').value || null, null); });

  try {
    var res = await BrooklynApi.get('/connections');
    var conns = res.data || [];
    var box = document.getElementById('conn-list');
    if (!conns.length) { box.innerHTML = '<div class="empty"><div class="big">🔗</div>No connections yet. Connect your Google account above.</div>'; return; }
    box.innerHTML = '<table class="tbl"><thead><tr><th>Account</th><th>Status</th><th>Capabilities</th><th>Scopes</th><th>Refresh token</th><th></th></tr></thead><tbody>' +
      conns.map(function (c) {
        return '<tr onclick="location.href=\'/app/connections/' + c.id + '\'"><td><strong>' + App.esc(c.email || c.display_name || '—') + '</strong><br><span class="small muted">' + App.esc(c.provider) + ' · ' + App.esc(c.external_account_id || '') + '</span></td>' +
        '<td>' + App.statusBadge(c.status) + (c.needs_reauth ? '<br><span class="badge b-red">needs reauth</span>' : '') + (c.incomplete ? '<br><span class="badge b-amber">incomplete</span>' : '') + '</td>' +
        '<td>' + (c.capabilities || []).map(function (x) { return '<span class="pill">' + App.esc(x) + '</span>'; }).join('') + '</td>' +
        '<td class="small">' + (c.scopes || []).map(function (s) { return App.esc(s.replace('https://www.googleapis.com/auth/', '')); }).join('<br>') + '</td>' +
        '<td>' + (c.has_refresh_token ? 'Yes' : 'No') + '<br><span class="small muted">expires ' + App.fmtDate(c.token_expires_at) + '</span></td>' +
        '<td><button class="btn secondary sm" data-reconnect="' + c.id + '">Reconnect</button></td></tr>';
      }).join('') + '</tbody></table>';
    box.querySelectorAll('[data-reconnect]').forEach(function (b) {
      b.addEventListener('click', function (e) { e.stopPropagation(); startConnect(null, b.getAttribute('data-reconnect')); });
    });
  } catch (err) { App.toast(BrooklynApi.errMessage(err), 'error'); }
});
