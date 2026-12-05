/* Connection detail — GET /api/connections/{id}, POST reconnect, DELETE.
   404 = not found OR belongs to another user (backend returns 404, not 403). */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  var id = location.pathname.split('/').filter(Boolean).pop();
  var detail = document.getElementById('conn-detail');
  try {
    var res = await BrooklynApi.get('/connections/' + id);
    var c = res.data || res;
    document.getElementById('conn-title').textContent = c.email || c.display_name || ('Connection #' + id);
    document.getElementById('conn-raw').textContent = JSON.stringify(c, null, 2);
    detail.innerHTML = '<dl class="kv">' +
      '<dt>Status</dt><dd>' + App.statusBadge(c.status) + (c.needs_reauth ? ' <span class="badge b-red">needs reauth</span>' : '') + (c.incomplete ? ' <span class="badge b-amber">incomplete — no refresh token</span>' : '') + '</dd>' +
      '<dt>Provider</dt><dd>' + App.esc(c.provider) + '</dd><dt>Google account id</dt><dd class="mono">' + App.esc(c.external_account_id || '—') + '</dd>' +
      '<dt>Capabilities</dt><dd>' + (c.capabilities || []).map(function (x) { return '<span class="pill">' + App.esc(x) + '</span>'; }).join('') + '</dd>' +
      '<dt>Granted scopes</dt><dd class="mono small">' + (c.scopes || []).join('<br>') + '</dd>' +
      '<dt>Refresh token</dt><dd>' + (c.has_refresh_token ? 'Present' : 'Missing — reconnect to obtain one') + '</dd>' +
      '<dt>Token expires</dt><dd>' + App.fmtDate(c.token_expires_at) + ' <span class="muted small">(an expired access token with a refresh token is normal — the backend refreshes it transparently)</span></dd>' +
      '<dt>Created</dt><dd>' + App.fmtDate(c.created_at) + '</dd><dt>Updated</dt><dd>' + App.fmtDate(c.updated_at) + '</dd></dl>';
  } catch (err) { detail.innerHTML = '<div class="alert err">' + App.esc(BrooklynApi.errMessage(err)) + '</div>'; return; }
  document.getElementById('reconnect-btn').addEventListener('click', async function () {
    try {
      var r = await BrooklynApi.post('/connections/' + id + '/reconnect', {});
      if (!r.redirect_url) throw new Error('Backend returned no redirect_url.');
      location.href = r.redirect_url;
    } catch (e) { App.toast(BrooklynApi.errMessage(e), 'error'); }
  });
  document.getElementById('disconnect-btn').addEventListener('click', async function () {
    if (!await App.confirmDialog('Disconnect this connection?', 'The connection is hard-deleted. Workflows using it will fail with a capability error until you reconnect.', 'Disconnect')) return;
    try { await BrooklynApi.del('/connections/' + id); App.toast('Connection disconnected.', 'success'); location.href = '/app/connections'; }
    catch (e) { App.toast(BrooklynApi.errMessage(e), 'error'); }
  });
});
