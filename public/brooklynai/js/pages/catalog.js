/* Catalog — GET /api/catalog drives everything. implemented/executable gate UI. */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  var list = document.getElementById('catalog-list');
  var tabs = document.getElementById('catalog-tabs');
  try {
    var res = await BrooklynApi.get('/catalog');
    var integrations = (res.data && res.data.integrations) || [];
    window.__catalog = integrations;
    tabs.innerHTML = integrations.map(function (ig, i) {
      return '<button class="tab' + (i === 0 ? ' active' : '') + '" data-i="' + i + '" type="button">' + App.esc(ig.name || ig.integration_key) + (ig.executable ? '' : ' (unavailable)') + '</button>';
    }).join('');
    function render(i) {
      var ig = integrations[i];
      tabs.querySelectorAll('.tab').forEach(function (t) { t.classList.toggle('active', +t.dataset.i === i); });
      function fieldHtml(f, key) {
        return '<li><strong>' + App.esc(f.label || key) + '</strong> <span class="mono small">' + App.esc(key) + ' · ' + App.esc(f.type) + (f.required ? ' · required' : ' · optional') + '</span>' +
          (f.description ? '<br><span class="small muted">' + App.esc(f.description) + '</span>' : '') +
          (f.default !== undefined ? '<br><span class="small">Default: <span class="mono">' + App.esc(JSON.stringify(f.default)) + '</span></span>' : '') +
          (f.options ? '<br><span class="small">Options: ' + f.options.map(function (o) { return App.esc(o.label || o.value); }).join(', ') + '</span>' : '') +
          (f.options_source ? '<br><span class="small muted">Options source: ' + App.esc(f.options_source.operation_id) + ' (no live endpoint — free text)</span>' : '') +
          (f.picker ? '<br><span class="pill">Picker: ' + App.esc(f.picker.resource_type) + '</span>' : '') + '</li>';
      }
      function nodeHtml(n, kind) {
        var fields = n.config ? Object.keys(n.config) : [];
        return '<div class="card" style="opacity:' + (n.executable ? 1 : .55) + '"><div class="node-head"><strong>' + App.esc(n.label || n.trigger_key || n.action_key) + '</strong>' +
          (n.executable ? '<span class="badge b-green">executable</span>' : '<span class="badge b-grey">not implemented</span>') +
          '<span class="pill">' + App.esc(kind) + '</span><span class="pill">' + App.esc(n.strategy || n.capability || '') + '</span></div>' +
          '<p class="small muted">' + App.esc(n.description || '') + '</p>' +
          (fields.length ? '<ul class="small">' + fields.map(function (k) { return fieldHtml(n.config[k], k); }).join('') + '</ul>' : '<p class="small muted">No configuration fields.</p>') + '</div>';
      }
      list.innerHTML = '<div class="card"><h2>' + App.esc(ig.name || ig.integration_key) + '</h2><p class="muted">' + App.esc(ig.description || '') + '</p>' +
        '<p>' + App.badge(ig.integration_key, 'violet') + ' ' + App.badge(ig.category || '', 'grey') + (ig.executable ? ' <span class="badge b-green">executable</span>' : ' <span class="badge b-grey">not implemented</span>') + '</p></div>' +
        '<h3>Triggers (' + (ig.triggers || []).length + ')</h3>' + (ig.triggers || []).map(function (t) { return nodeHtml(t, 'trigger'); }).join('') +
        '<h3 style="margin-top:18px">Actions (' + (ig.actions || []).length + ')</h3>' + (ig.actions || []).map(function (a) { return nodeHtml(a, 'action'); }).join('');
    }
    tabs.addEventListener('click', function (e) { var b = e.target.closest('.tab'); if (b) render(+b.dataset.i); });
    render(0);
  } catch (err) { list.innerHTML = '<div class="alert err">' + App.esc(BrooklynApi.errMessage(err)) + '</div>'; }
});
