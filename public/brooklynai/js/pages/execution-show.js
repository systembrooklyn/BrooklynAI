/* Execution detail — GET /api/executions/{id} (steps included; list items do not include them). */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  var id = location.pathname.split('/').filter(Boolean).pop();
  try {
    var res = await BrooklynApi.get('/executions/' + id);
    var e = res.data || res;
    document.getElementById('exec-title').textContent = 'Execution #' + e.id + ' — workflow #' + e.workflow_id;
    document.getElementById('exec-raw').textContent = JSON.stringify(e, null, 2);
    document.getElementById('exec-detail').innerHTML = '<dl class="kv">' +
      '<dt>Status</dt><dd>' + App.statusBadge(e.status) + '</dd><dt>Trigger source</dt><dd>' + App.esc(e.trigger_source || '—') + '</dd>' +
      '<dt>Idempotency key</dt><dd class="mono">' + App.esc(e.idempotency_key || '—') + '</dd>' +
      '<dt>Started</dt><dd>' + App.fmtDate(e.started_at) + '</dd><dt>Finished</dt><dd>' + App.fmtDate(e.finished_at) + '</dd>' +
      '<dt>Error</dt><dd>' + App.esc(e.error_message || '—') + '</dd></dl>' +
      '<h3 style="margin-top:14px">Trigger payload</h3><pre class="json">' + App.esc(JSON.stringify(e.trigger_payload || {}, null, 2)) + '</pre>';
    var steps = e.steps || [];
    document.getElementById('exec-steps').innerHTML = steps.length ? steps.map(function (s) {
      return '<div class="node' + (s.status === 'failed' ? ' bad' : s.status === 'completed' ? ' ok' : '') + '" style="margin-bottom:12px"><div class="node-head"><span class="badge b-violet">Step ' + s.position + '</span>' + App.statusBadge(s.status) + '<span class="small muted">' + App.fmtDate(s.started_at) + ' → ' + App.fmtDate(s.finished_at) + '</span></div>' +
        (s.error_message ? '<p class="alert err" style="margin-top:10px">' + App.esc(s.error_message) + '</p>' : '') +
        '<h3 class="small" style="margin-top:10px">Output</h3><pre class="json">' + App.esc(JSON.stringify(s.output == null ? null : s.output, null, 2)) + '</pre></div>';
    }).join('') : '<div class="empty">No steps recorded for this execution.</div>';
  } catch (err) {
    document.getElementById('exec-detail').innerHTML = '<div class="alert err">' + App.esc(BrooklynApi.errMessage(err)) + '</div>';
  }
});
