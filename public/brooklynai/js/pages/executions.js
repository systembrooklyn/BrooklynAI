/* Executions list — per workflow only (no global list in the backend).
   List items carry steps: [] — open a single execution for step detail. */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  var sel = document.getElementById('wf-select'), box = document.getElementById('exec-list');
  try {
    var res = await BrooklynApi.get('/workflows');
    (res.data || []).forEach(function (w) { var o = document.createElement('option'); o.value = w.id; o.textContent = w.name + ' (' + w.status + ')'; sel.appendChild(o); });
  } catch (err) { App.toast(BrooklynApi.errMessage(err), 'error'); }
  sel.addEventListener('change', async function () {
    if (!sel.value) { box.innerHTML = '<div class="empty">Select a workflow above.</div>'; return; }
    box.innerHTML = '<div class="skel" style="height:120px"></div>';
    try {
      var ex = await BrooklynApi.get('/workflows/' + sel.value + '/executions?limit=50');
      var rows = ex.data || [];
      box.innerHTML = rows.length ? '<table class="tbl"><thead><tr><th>ID</th><th>Status</th><th>Source</th><th>Started</th><th>Finished</th></tr></thead><tbody>' +
        rows.map(function (e) { return '<tr onclick="location.href=\'/app/executions/' + e.id + '\'"><td>#' + e.id + '</td><td>' + App.statusBadge(e.status) + '</td><td>' + App.esc(e.trigger_source || '') + '</td><td>' + App.fmtDate(e.started_at || e.created_at) + '</td><td>' + App.fmtDate(e.finished_at) + '</td></tr>'; }).join('') + '</tbody></table>'
        : '<div class="empty"><div class="big">▶</div>No executions for this workflow yet.<br><span class="small">Run it from its editor.</span></div>';
    } catch (err) { box.innerHTML = '<div class="alert err">' + App.esc(BrooklynApi.errMessage(err)) + '</div>'; }
  });
});
