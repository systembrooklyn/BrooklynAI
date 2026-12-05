/* Dashboard — counts are computed client-side from GET /api/workflows and
   GET /api/connections (the backend exposes no metrics endpoint; nothing
   is fabricated). Recent executions: no GET /api/executions exists, so we
   list executions per workflow (newest workflows first, limit 5 each). */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  try {
    var wRes = await BrooklynApi.get('/workflows');
    var workflows = wRes.data || [];
    document.getElementById('st-total').textContent = workflows.length;
    document.getElementById('st-active').textContent = workflows.filter(function (w) { return w.status === 'active'; }).length;
    document.getElementById('st-paused').textContent = workflows.filter(function (w) { return w.status === 'paused'; }).length;
    var box = document.getElementById('recent-exec');
    var rows = [];
    for (var i = 0; i < Math.min(workflows.length, 3); i++) {
      try {
        var ex = await BrooklynApi.get('/workflows/' + workflows[i].id + '/executions?limit=5');
        (ex.data || []).forEach(function (e) { e._wf = workflows[i]; rows.push(e); });
      } catch (e) { /* a workflow with no executions is not an error to surface here */ }
    }
    rows.sort(function (a, b) { return new Date(b.created_at) - new Date(a.created_at); });
    rows = rows.slice(0, 8);
    box.innerHTML = rows.length ? '<table class="tbl"><thead><tr><th>Workflow</th><th>Status</th><th>Started</th></tr></thead><tbody>' +
      rows.map(function (e) { return '<tr onclick="location.href=\'/app/executions/' + e.id + '\'"><td>' + App.esc(e._wf.name) + '</td><td>' + App.statusBadge(e.status) + '</td><td>' + App.fmtDate(e.started_at || e.created_at) + '</td></tr>'; }).join('') + '</tbody></table>'
      : '<div class="empty"><div class="big">▶</div>No executions yet.<br><span class="small">Run a workflow from its editor to see results here.</span></div>';
  } catch (err) { App.toast(BrooklynApi.errMessage(err), 'error'); }
  try {
    var cRes = await BrooklynApi.get('/connections');
    var conns = cRes.data || [];
    document.getElementById('st-conn').textContent = conns.length;
    var bad = conns.filter(function (c) { return c.needs_reauth || c.incomplete || c.status !== 'active'; });
    document.getElementById('conn-attention').innerHTML = conns.length === 0
      ? '<div class="empty"><div class="big">🔗</div>No Google connections yet.<br><a class="btn sm" href="/app/connections" style="margin-top:10px">Connect Google</a></div>'
      : bad.length === 0
        ? '<p>All ' + conns.length + ' connection(s) look healthy.</p>'
        : bad.map(function (c) { return '<p>' + App.esc(c.email || c.provider) + ' ' + App.statusBadge(c.status) + (c.needs_reauth ? ' <span class="badge b-red">needs reauth</span>' : '') + (c.incomplete ? ' <span class="badge b-amber">incomplete</span>' : '') + ' <a href="/app/connections/' + c.id + '">View</a></p>'; }).join('');
  } catch (err) { App.toast(BrooklynApi.errMessage(err), 'error'); }
});
