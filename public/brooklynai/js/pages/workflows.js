/* Workflows list — GET /api/workflows, POST /api/workflows (201, status draft),
   DELETE (soft delete, 200 {message} only), POST restore/activate/pause. */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  var list = document.getElementById('wf-list');
  async function load() {
    try {
      var res = await BrooklynApi.get('/workflows');
      var wfs = res.data || [];
      if (!wfs.length) { list.innerHTML = '<div class="empty"><div class="big">⚙️</div>No workflows yet.<br><span class="small">Create your first workflow above.</span></div>'; return; }
      list.innerHTML = '<table class="tbl"><thead><tr><th>Name</th><th>Status</th><th>Updated</th><th></th></tr></thead><tbody>' +
        wfs.map(function (w) {
          return '<tr onclick="location.href=\'/app/workflows/' + w.id + '/editor\'"><td><strong>' + App.esc(w.name) + '</strong><br><span class="small muted">' + App.esc(w.description || '') + '</span></td>' +
          '<td>' + App.statusBadge(w.status) + '</td><td>' + App.fmtDate(w.updated_at) + '</td>' +
          '<td><button class="btn secondary sm" data-act="run" data-id="' + w.id + '">Run</button> <button class="btn secondary sm" data-act="del" data-id="' + w.id + '">Delete</button></td></tr>';
        }).join('') + '</tbody></table>';
      list.querySelectorAll('[data-act="del"]').forEach(function (b) {
        b.addEventListener('click', async function (e) {
          e.stopPropagation();
          if (!await App.confirmDialog('Delete this workflow?', 'The workflow is soft-deleted. You can restore it from the API (POST /workflows/{id}/restore).', 'Delete')) return;
          try { await BrooklynApi.del('/workflows/' + b.dataset.id); App.toast('Workflow deleted.', 'success'); load(); }
          catch (err) { App.toast(BrooklynApi.errMessage(err), 'error'); }
        });
      });
      list.querySelectorAll('[data-act="run"]').forEach(function (b) {
        b.addEventListener('click', async function (e) {
          e.stopPropagation();
          try { var r = await BrooklynApi.post('/workflows/' + b.dataset.id + '/execute', {}); App.toast('Execution ' + (r.data && r.data.status ? r.data.status : 'started') + ' — see Executions.', 'success'); }
          catch (err) { App.toast(BrooklynApi.errMessage(err), 'error'); }
        });
      });
    } catch (err) { list.innerHTML = '<div class="alert err">' + App.esc(BrooklynApi.errMessage(err)) + '</div>'; }
  }
  document.getElementById('new-wf-btn').addEventListener('click', function () { document.getElementById('new-wf-card').hidden = false; });
  document.getElementById('new-wf-cancel').addEventListener('click', function () { document.getElementById('new-wf-card').hidden = true; });
  document.getElementById('new-wf-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    var form = e.target; App.clearFieldErrors(form);
    try {
      var res = await BrooklynApi.post('/workflows', { name: form.name.value.trim(), description: form.description.value || null });
      App.toast('Workflow created.', 'success');
      location.href = '/app/workflows/' + (res.data && res.data.id) + '/editor';
    } catch (err) { if (err.body && err.body.errors) App.fieldErrors(form, err.body.errors); App.toast(BrooklynApi.errMessage(err), 'error'); }
  });
  load();
});
