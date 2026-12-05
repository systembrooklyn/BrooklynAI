/* Visual workflow editor — real APIs only.
   Contracts (verified): show returns trigger+steps; list does not.
   Trigger upsert PUT /workflows/{id}/trigger; steps POST/PUT/DELETE by
   1-based POSITION; validate POST -> {data:{valid,errors}} (no message);
   variables GET ?for_step=N -> {data:{variables:[{path,label,type,source,
   description,availability}]}}; picker-resources GET -> {status:'ok',...}.
   Picker: POST /picker/start -> {picker_url} (popup) -> postMessage
   'brooklynai.picker.result' {ticket} -> POST /picker/attach (NEVER redeem
   before attach; redeem is standalone-only). Attach node_id: trigger = row
   id, action = step position. */
document.addEventListener('DOMContentLoaded', async function () {
  if (!App.requireAuth()) return;
  var wfId = location.pathname.split('/').filter(Boolean)[2]; // /app/workflows/{id}/editor
  var catalog = [], connections = [], workflow = null, pickerRes = null, lastFocused = null, validatedOk = false;

  document.addEventListener('focusin', function (e) { if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA')) lastFocused = e.target; });

  function igByKey(k) { return catalog.find(function (i) { return i.integration_key === k; }); }
  function connOptions(capability, selected) {
    var list = connections.filter(function (c) { return !capability || (c.capabilities || []).indexOf(capability) !== -1; });
    return '<option value="">— none —</option>' + list.map(function (c) {
      return '<option value="' + c.id + '"' + (String(c.id) === String(selected) ? ' selected' : '') + '>' + App.esc(c.email || c.display_name || ('#' + c.id)) + ' (' + App.esc((c.capabilities || []).join(',')) + ')' + (c.needs_reauth ? ' — needs reauth' : '') + '</option>';
    }).join('');
  }
  function capableConnections(capability) {
    return connections.filter(function (c) { return !capability || (c.capabilities || []).indexOf(capability) !== -1; });
  }
  function hasDriveConnection() {
    return connections.some(function (c) { return (c.capabilities || []).indexOf('drive') !== -1 || (c.scopes || []).indexOf('https://www.googleapis.com/auth/drive.file') !== -1; });
  }
  function capabilityLabel(capability) {
    var labels = { gmail: 'Gmail', drive: 'Drive', sheets: 'Sheets', forms: 'Forms' };
    return labels[capability] || capability;
  }
  function connGuardHtml(capability, label) {
    if (!capability || capableConnections(capability).length) return '';
    return '<div class="alert err" role="alert">No ' + App.esc(capabilityLabel(capability)) + ' connection yet — you must connect ' + App.esc(capabilityLabel(capability)) + ' before using ' + App.esc(label || 'this') + '. <button type="button" class="btn sm" data-connect-capability="' + App.esc(capability) + '">Connect ' + App.esc(capabilityLabel(capability)) + '</button></div>';
  }
  function bindConnGuards(root) {
    (root || document).querySelectorAll('[data-connect-capability]').forEach(function (b) {
      b.addEventListener('click', async function () {
        var capability = b.getAttribute('data-connect-capability');
        try { localStorage.setItem('brooklynai.returnTo', location.pathname + location.search); } catch (e) {}
        b.disabled = true; b.textContent = 'Redirecting to Google…';
        try {
          var res = await BrooklynApi.post('/connections/google/start', { capability: capability });
          if (!res.redirect_url) throw new Error('Backend returned no redirect_url.');
          location.href = res.redirect_url;
        } catch (err) { b.disabled = false; b.textContent = 'Connect ' + capabilityLabel(capability); App.toast(BrooklynApi.errMessage(err) + (BrooklynApi.errCode(err) ? ' (' + BrooklynApi.errCode(err) + ')' : ''), 'error'); }
      });
    });
  }
  function fieldInput(def, key, value, prefix) {
  var name = prefix + '.' + key, id = prefix + '-' + key.replace(/[^a-z0-9]/gi, '_');
  var v = value === undefined || value === null ? (def.default !== undefined ? def.default : '') : value;
  var req = def.required ? ' required' : '';
  var label = '<label for="' + id + '">' + App.esc(def.label || key) + (def.required ? ' *' : '') + '</label>';
  var pickerBtn = def.picker ? ' <button type="button" class="btn secondary sm" data-picker-field="' + App.esc(key) + '" data-picker-type="' + App.esc(def.picker.resource_type) + '">Select via Picker</button>' : '';
  var hint = (def.description ? '<div class="hint">' + App.esc(def.description) + '</div>' : '') +
    (def.options_source ? '<div class="hint">Options source ' + App.esc(def.options_source.operation_id) + ' has no live endpoint — enter a value manually.</div>' : '');
  var input = '';
  if (def.type === 'boolean') input = '<select id="' + id + '" name="' + name + '"><option value="">—</option><option value="true"' + (v === true || v === 'true' ? ' selected' : '') + '>true</option><option value="false"' + (v === false || v === 'false' ? ' selected' : '') + '>false</option></select>';
  else if (def.type === 'select' && def.options) input = '<select id="' + id + '" name="' + name + '"' + req + '><option value="">— select —</option>' + def.options.map(function (o) { return '<option value="' + App.esc(o.value) + '"' + (String(v) === String(o.value) ? ' selected' : '') + '>' + App.esc(o.label || o.value) + '</option>'; }).join('') + '</select>';
  else if (def.type === 'text') input = '<textarea id="' + id + '" name="' + name + '" rows="3"' + req + '>' + App.esc(v) + '</textarea>';
  else if (def.type === 'integer') input = '<input id="' + id + '" name="' + name + '" type="number" step="1" value="' + App.esc(v) + '"' + req + '>';
  // Email fields render as text: workflow config accepts dynamic
  // templates like {{ trigger.output.email }}, which native
  // type=email validation would block. The backend validates the
  // resolved address at execution time.
  else input = '<input id="' + id + '" name="' + name + '" type="text"' + (def.type === 'email' ? ' inputmode="email"' : '') + ' value="' + App.esc(typeof v === 'object' ? JSON.stringify(v) : v) + '"' + req + (def.picker ? ' readonly' : '') + '>';
  return '<div class="field">' + label + input + pickerBtn + hint + '<div class="field-error" data-err-for="config.' + App.esc(key) + '"></div></div>';
}
  function readConfig(form, defs) {
    var cfg = {};
    Object.keys(defs || {}).forEach(function (k) {
      var el = form.querySelector('[name="config.' + k + '"]'); if (!el) return;
      var def = defs[k], raw = el.value;
      if (raw === '' || raw === null) { if (def.required) cfg[k] = raw; return; }
      if (def.type === 'boolean') cfg[k] = raw === 'true';
      else if (def.type === 'integer') cfg[k] = parseInt(raw, 10);
      else cfg[k] = raw;
    });
    return cfg;
  }
  function nodeSummary(kind, igKey, opKey, connId, cfg) {
    var ig = igByKey(igKey);
    var conn = connections.find(function (c) { return String(c.id) === String(connId); });
    return '<strong>' + App.esc(ig ? (ig.name || igKey) : igKey) + '</strong> · ' + App.esc(opKey) +
      '<br><span class="small muted">connection: ' + App.esc(conn ? (conn.email || conn.id) : 'none') + ' · config: <span class="mono">' + App.esc(JSON.stringify(cfg || {})) + '</span></span>';
  }

  async function loadAll() {
    var wRes = await BrooklynApi.get('/workflows/' + wfId);
    workflow = wRes.data || wRes;
    var cRes = await BrooklynApi.get('/catalog');
    catalog = (cRes.data && cRes.data.integrations) || [];
    var conRes = await BrooklynApi.get('/connections');
    connections = conRes.data || [];
    try { var pRes = await BrooklynApi.get('/workflows/' + wfId + '/picker-resources'); pickerRes = pRes; } catch (e) { pickerRes = null; }
    render();
  }

  function render() {
    document.getElementById('wf-name').textContent = workflow.name;
    document.getElementById('wf-status').innerHTML = App.statusBadge(workflow.status);
    document.getElementById('wf-updated').textContent = 'updated ' + App.fmtDate(workflow.updated_at);
    document.getElementById('rename-name').value = workflow.name || '';
    document.getElementById('rename-desc').value = workflow.description || '';
    // Variable step selector
    var vs = document.getElementById('var-step');
    vs.innerHTML = '<option value="">Whole workflow (trigger + all steps)</option>' + (workflow.steps || []).map(function (s) { return '<option value="' + s.position + '">For step ' + s.position + ' (' + App.esc(s.action_key) + ')</option>'; }).join('');
    // Picker resources
    var pr = document.getElementById('picker-resources');
    if (pickerRes) {
      function resLine(n) {
        if (!n) return '<p class="small muted">None.</p>';
        if (!n.config_key) return '<p class="small">' + App.esc(n.integration_key) + ' / ' + App.esc(n.trigger_key || n.action_key) + ' — takes no Picker resource.</p>';
        if (!n.resource) return '<p class="small">' + App.esc(n.integration_key) + ' — ' + App.esc(n.config_key) + ': not selected yet.</p>';
        return '<p class="small">' + App.esc(n.integration_key) + ' — ' + App.esc(n.config_key) + ': <strong>' + App.esc(n.resource.name || n.resource.id) + '</strong> <span class="mono">' + App.esc(n.resource.id) + '</span>' + (n.resource.error ? ' <span class="badge b-red">' + App.esc(n.resource.error) + '</span>' : '') + '</p>';
      }
      pr.innerHTML = '<h3 class="small">Trigger</h3>' + resLine(pickerRes.trigger) + '<h3 class="small">Steps</h3>' + (pickerRes.steps || []).map(resLine).join('');
    }
    renderFlow();
  }

  function triggerFormHtml() {
    var t = workflow.trigger;
    var igs = catalog.filter(function (i) { return (i.triggers || []).some(function (x) { return x.executable; }); });
    var selIg = t ? t.integration_key : (igs[0] ? igs[0].integration_key : '');
    var ig = igByKey(selIg);
    var triggers = ig ? ig.triggers.filter(function (x) { return x.executable; }) : [];
    var selTr = t ? t.trigger_key : (triggers[0] ? triggers[0].trigger_key : '');
    var def = triggers.find(function (x) { return x.trigger_key === selTr; });
    var fields = def && def.config ? Object.keys(def.config).map(function (k) { return fieldInput(def.config[k], k, t && t.config ? t.config[k] : undefined, 'config'); }).join('') : '';
    var trigBlocked = !!(def && def.capability && !capableConnections(def.capability).length);
    return '<form id="trigger-form"><div class="field"><label>Integration</label><select name="integration_key" id="trig-int">' +
      igs.map(function (i) { return '<option value="' + App.esc(i.integration_key) + '"' + (i.integration_key === selIg ? ' selected' : '') + '>' + App.esc(i.name || i.integration_key) + '</option>'; }).join('') + '</select></div>' +
      '<div class="field"><label>Trigger</label><select name="trigger_key" id="trig-key">' +
      triggers.map(function (x) { return '<option value="' + App.esc(x.trigger_key) + '"' + (x.trigger_key === selTr ? ' selected' : '') + '>' + App.esc(x.label || x.trigger_key) + '</option>'; }).join('') + '</select></div>' +
      '<div class="field"><label>Connection</label><select name="connection_id">' + connOptions(def ? def.capability : null, t ? t.connection_id : null) + '</select></div>' +
      connGuardHtml(def ? def.capability : null, def ? (def.label || def.trigger_key) : 'this trigger') +
      '<div class="field"><label>Poll interval (minutes, 1–1440)</label><input name="interval_minutes" type="number" min="1" max="1440" value="' + App.esc(t && t.interval_minutes ? t.interval_minutes : '') + '"></div>' +
      fields +
      '<button class="btn" type="submit"' + (trigBlocked ? ' disabled title="Connect ' + App.esc(capabilityLabel(def.capability)) + ' first"' : '') + '>' + (t ? 'Save trigger' : 'Add trigger') + '</button> ' +
      (t ? '<button class="btn secondary" type="button" id="del-trigger-btn">Remove trigger</button>' : '') + '</form>';
  }

  function renderFlow() {
    var flow = document.getElementById('flow');
    var html = '';
    if (workflow.trigger) {
      html += '<div class="node trigger ok"><div class="node-head"><span class="badge b-blue">Trigger</span><div>' + nodeSummary('trigger', workflow.trigger.integration_key, workflow.trigger.trigger_key, workflow.trigger.connection_id, workflow.trigger.config) + '</div></div></div>';
    }
    html += '<div class="card" style="margin:12px 0"><h3>' + (workflow.trigger ? 'Edit trigger' : 'Add trigger') + '</h3>' + triggerFormHtml() + '</div>';
    (workflow.steps || []).forEach(function (s, idx) {
      if (idx > 0 || workflow.trigger) html += '<div class="connector"></div>';
      var ig = igByKey(s.integration_key);
      var act = ig ? (ig.actions || []).find(function (a) { return a.action_key === s.action_key; }) : null;
      var defs = act ? act.config || {} : {};
      var stepBlocked = !!(act && act.capability && !capableConnections(act.capability).length);
      html += '<div class="node' + (act && act.executable === false ? ' bad' : ' ok') + '" data-pos="' + s.position + '"><div class="node-head"><span class="badge b-violet">Step ' + s.position + '</span><div>' + nodeSummary('action', s.integration_key, s.action_key, s.connection_id, s.config) + '</div><div class="spacer"></div><button class="btn danger sm" type="button" data-del-step="' + s.position + '">Delete</button></div>' +
        (act && act.executable === false ? '<p class="alert err">This action is marked not implemented by the backend — it cannot run.</p>' : '') +
        '<form class="step-form" data-pos="' + s.position + '" style="margin-top:12px"><div class="field"><label>Connection</label><select name="connection_id">' + connOptions(act ? act.capability : null, s.connection_id) + '</select></div>' +
        connGuardHtml(act ? act.capability : null, act ? (act.label || act.action_key) : 'this action') +
        Object.keys(defs).map(function (k) { return fieldInput(defs[k], k, s.config ? s.config[k] : undefined, 'config'); }).join('') +
        '<button class="btn secondary sm" type="submit"' + (stepBlocked ? ' disabled title="Connect ' + App.esc(capabilityLabel(act.capability)) + ' first"' : '') + '>Save step ' + s.position + '</button></form></div>';
    });
    if (!(workflow.steps || []).length) html += '<div class="connector"></div><div class="empty card">No action steps yet — add one below.</div>';
    flow.innerHTML = html;
    bindFlow();
  }

  function bindFlow() {
    var tf = document.getElementById('trigger-form');
    if (tf) {
      tf.querySelector('#trig-int').addEventListener('change', function () { workflow.trigger = workflow.trigger || null; renderFlowKeepTriggerSelection(tf); });
      tf.querySelector('#trig-key').addEventListener('change', function () { renderFlowKeepTriggerSelection(tf); });
      tf.addEventListener('submit', saveTrigger);
      var del = document.getElementById('del-trigger-btn');
      if (del) del.addEventListener('click', async function () {
        if (!await App.confirmDialog('Remove the trigger?', 'The workflow cannot be activated without a trigger.', 'Remove')) return;
        try { await BrooklynApi.del('/workflows/' + wfId + '/trigger'); App.toast('Trigger removed.', 'success'); validatedOk = false; loadAll(); } catch (e) { App.toast(BrooklynApi.errMessage(e), 'error'); }
      });
    }
    document.querySelectorAll('.step-form').forEach(function (f) {
      f.addEventListener('submit', function (e) { e.preventDefault(); saveStep(f); });
    });
    document.querySelectorAll('[data-del-step]').forEach(function (b) {
      b.addEventListener('click', async function () {
        var pos = b.getAttribute('data-del-step');
        if (!await App.confirmDialog('Delete step ' + pos + '?', 'Positions are NOT renumbered — the remaining steps keep their positions.', 'Delete')) return;
        try { await BrooklynApi.del('/workflows/' + wfId + '/steps/' + pos); App.toast('Step ' + pos + ' deleted.', 'success'); validatedOk = false; loadAll(); } catch (e) { App.toast(BrooklynApi.errMessage(e), 'error'); }
      });
    });
    document.querySelectorAll('[data-picker-field]').forEach(function (b) {
      b.addEventListener('click', function () { startPicker(b); });
    });
    bindConnGuards(document);
  }
  // Re-render trigger form when integration/trigger changes, keeping selections.
  function renderFlowKeepTriggerSelection(oldForm) {
    var igKey = oldForm.querySelector('#trig-int').value, trKey = oldForm.querySelector('#trig-key').value;
    var keep = workflow.trigger ? Object.assign({}, workflow.trigger) : null;
    workflow.trigger = keep ? Object.assign({}, keep, { integration_key: igKey, trigger_key: trKey }) : { integration_key: igKey, trigger_key: trKey, config: {}, connection_id: null, interval_minutes: null };
    renderFlow();
  }
  async function saveTrigger(e) {
    e.preventDefault();
    var f = e.target; App.clearFieldErrors(f);
    var igKey = f.integration_key.value, trKey = f.trigger_key.value;
    var ig = igByKey(igKey), def = ig ? (ig.triggers || []).find(function (x) { return x.trigger_key === trKey; }) : null;
    if (def && def.capability && !capableConnections(def.capability).length) { App.toast('Connect ' + capabilityLabel(def.capability) + ' first, then save this trigger.', 'error'); return; }
    var body = { integration_key: igKey, trigger_key: trKey, connection_id: f.connection_id.value ? parseInt(f.connection_id.value, 10) : null, config: readConfig(f, def ? def.config : {}) };
    if (f.interval_minutes.value) body.interval_minutes = parseInt(f.interval_minutes.value, 10);
    try { await BrooklynApi.put('/workflows/' + wfId + '/trigger', body); App.toast('Trigger saved.', 'success'); validatedOk = false; loadAll(); }
    catch (err) { if (err.body && err.body.errors) App.fieldErrors(f, err.body.errors); App.toast(BrooklynApi.errMessage(err) + (BrooklynApi.errCode(err) ? ' (' + BrooklynApi.errCode(err) + ')' : ''), 'error'); }
  }
  async function saveStep(form) {
    var pos = form.getAttribute('data-pos');
    var step = (workflow.steps || []).find(function (s) { return String(s.position) === String(pos); });
    if (!step) return;
    var ig = igByKey(step.integration_key), act = ig ? (ig.actions || []).find(function (a) { return a.action_key === step.action_key; }) : null;
    if (act && act.capability && !capableConnections(act.capability).length) { App.toast('Connect ' + capabilityLabel(act.capability) + ' first, then save this step.', 'error'); return; }
    var body = { integration_key: step.integration_key, action_key: step.action_key, connection_id: form.connection_id.value ? parseInt(form.connection_id.value, 10) : null, config: readConfig(form, act ? act.config : {}) };
    try { await BrooklynApi.put('/workflows/' + wfId + '/steps/' + pos, body); App.toast('Step ' + pos + ' saved.', 'success'); validatedOk = false; loadAll(); }
    catch (err) { if (err.body && err.body.errors) App.fieldErrors(form, err.body.errors); App.toast(BrooklynApi.errMessage(err), 'error'); }
  }

  // ---- Picker ----
  async function startPicker(btn) {
    var fieldKey = btn.getAttribute('data-picker-field'), rtype = btn.getAttribute('data-picker-type') || 'drive_file';
    // Find which node this button belongs to.
    var stepForm = btn.closest('.step-form'), trigForm = btn.closest('#trigger-form'), addForm = btn.closest('#add-step-form');
    var nodeType, nodeId;
    if (trigForm) { if (!workflow.trigger || !workflow.trigger.id) { App.toast('Save the trigger first, then pick a resource for it.', 'error'); return; } nodeType = 'trigger'; nodeId = workflow.trigger.id; }
    else if (stepForm) { nodeType = 'action'; nodeId = parseInt(stepForm.getAttribute('data-pos'), 10); }
    else if (addForm) { App.toast('Add the step first, then pick a resource for it.', 'error'); return; }
    else return;
    if (!hasDriveConnection()) { App.toast('Connect Google with the Drive capability first, then pick a resource.', 'error'); return; }
    btn.disabled = true; btn.textContent = 'Opening Picker…';
    try {
      var res = await BrooklynApi.post('/picker/start', { resource_type: rtype });
      if (!res.picker_url) throw new Error('Backend returned no picker_url.');
      var pickerOrigin = null;
      try { pickerOrigin = new URL(res.picker_url).origin; } catch (e) {}
      if (pickerOrigin && pickerOrigin !== window.location.origin) { App.toast('Picker origin mismatch: open the app from ' + pickerOrigin + ' instead of ' + window.location.origin + ', then try again.', 'error'); btn.disabled = false; btn.textContent = 'Select via Picker'; return; }
      try { localStorage.removeItem('brooklynai.picker.result'); } catch (e) {}
      var popup = window.open(res.picker_url, 'brooklynai-picker', 'width=860,height=640');
      if (!popup) { App.toast('Popup blocked — allow popups for this site and try again.', 'error'); btn.disabled = false; btn.textContent = 'Select via Picker'; return; }
      var done = false, check = null;
      function finish(d) {
        if (done) return;
        done = true;
        if (check) clearInterval(check);
        window.removeEventListener('message', onMsg);
        if (!d || d.status !== 'ok' || !d.ticket) { btn.disabled = false; btn.textContent = 'Select via Picker'; App.toast('Picker failed: ' + ((d && d.error) || 'cancelled'), 'error'); return; }
        attachTicket(d.ticket, nodeType, nodeId, btn);
      }
      function onMsg(e) {
        if (e.origin !== window.location.origin && e.origin !== pickerOrigin) return; // hosted page posts to frontend_url origin
        var d = e.data || {};
        if (d.type !== 'brooklynai.picker.result') return;
        finish(d);
      }
      window.addEventListener('message', onMsg);
      check = setInterval(function () {
        if (!popup.closed || done) return;
        clearInterval(check);
        setTimeout(function () {
          if (done) return;
          var stored = null;
          try { stored = JSON.parse(localStorage.getItem('brooklynai.picker.result') || 'null'); } catch (e) {}
          if (stored && stored.type === 'brooklynai.picker.result' && stored.ts && (Date.now() - stored.ts) < 300000) { finish(stored); return; }
          window.removeEventListener('message', onMsg);
          btn.disabled = false; btn.textContent = 'Select via Picker';
          App.toast('Picker window closed without a selection.', 'error');
        }, 1500);
      }, 800);
      setTimeout(function () { if (check) clearInterval(check); window.removeEventListener('message', onMsg); btn.disabled = false; btn.textContent = 'Select via Picker'; }, 300000);
    } catch (err) {
      btn.disabled = false; btn.textContent = 'Select via Picker';
      App.toast(BrooklynApi.errMessage(err) + (BrooklynApi.errCode(err) === 'drive_connection_required' ? ' — connect Google with the drive capability first.' : ''), 'error');
    }
  }
  async function attachTicket(ticket, nodeType, nodeId, btn) {
    try {
      var res = await BrooklynApi.post('/picker/attach', { ticket: ticket, workflow_id: parseInt(wfId, 10), node_type: nodeType, node_id: nodeId });
      App.toast('Picked: ' + (res.resource && res.resource.name ? res.resource.name : 'resource attached') + ' → ' + (res.config_key || ''), 'success');
      validatedOk = false; loadAll();
    } catch (err) { App.toast(BrooklynApi.errMessage(err) + (BrooklynApi.errCode(err) ? ' (' + BrooklynApi.errCode(err) + ')' : ''), 'error'); }
    finally { if (btn) { btn.disabled = false; btn.textContent = 'Select via Picker'; } }
  }

  // ---- Add step ----
  var addInt = document.getElementById('add-int'), addAct = document.getElementById('add-act'), addConn = document.getElementById('add-conn'), addFields = document.getElementById('add-fields');
  function fillAddForm() {
    var igs = catalog.filter(function (i) { return (i.actions || []).some(function (a) { return a.executable; }); });
    addInt.innerHTML = igs.map(function (i) { return '<option value="' + App.esc(i.integration_key) + '">' + App.esc(i.name || i.integration_key) + '</option>'; }).join('');
    refreshAddAction();
  }
  function refreshAddAction() {
    var ig = igByKey(addInt.value);
    var acts = ig ? ig.actions.filter(function (a) { return a.executable; }) : [];
    addAct.innerHTML = acts.map(function (a) { return '<option value="' + App.esc(a.action_key) + '">' + App.esc(a.label || a.action_key) + '</option>'; }).join('');
    refreshAddFields();
  }
  function refreshAddFields() {
    var ig = igByKey(addInt.value);
    var act = ig ? (ig.actions || []).find(function (a) { return a.action_key === addAct.value; }) : null;
    addConn.innerHTML = connOptions(act ? act.capability : null, null);
    var guard = document.getElementById('add-conn-guard');
    if (!guard) { guard = document.createElement('div'); guard.id = 'add-conn-guard'; addConn.closest('.field').after(guard); }
    guard.innerHTML = connGuardHtml(act ? act.capability : null, act ? (act.label || act.action_key) : 'this action');
    bindConnGuards(guard);
    var submitBtn = document.querySelector('#add-step-form button[type="submit"]');
    if (submitBtn) submitBtn.disabled = !!(act && act.capability && !capableConnections(act.capability).length);
    addFields.innerHTML = act && act.config ? Object.keys(act.config).map(function (k) { return fieldInput(act.config[k], k, undefined, 'config'); }).join('') : '<p class="small muted">No configuration fields.</p>';
    addFields.querySelectorAll('[data-picker-field]').forEach(function (b) { b.addEventListener('click', function () { App.toast('Add the step first, then pick a resource for it.', 'error'); }); });
  }
  addInt.addEventListener('change', refreshAddAction);
  addAct.addEventListener('change', refreshAddFields);
  document.getElementById('add-step-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    var f = e.target; App.clearFieldErrors(f);
    var ig = igByKey(addInt.value), act = ig ? (ig.actions || []).find(function (a) { return a.action_key === addAct.value; }) : null;
    if (act && act.capability && !capableConnections(act.capability).length) { App.toast('Connect ' + capabilityLabel(act.capability) + ' first, then add this step.', 'error'); return; }
    var body = { integration_key: addInt.value, action_key: addAct.value, connection_id: addConn.value ? parseInt(addConn.value, 10) : null, config: readConfig(f, act ? act.config : {}) };
    try { var res = await BrooklynApi.post('/workflows/' + wfId + '/steps', body); App.toast('Step ' + (res.data && res.data.position) + ' added.', 'success'); validatedOk = false; loadAll(); }
    catch (err) { if (err.body && err.body.errors) App.fieldErrors(f, err.body.errors); App.toast(BrooklynApi.errMessage(err), 'error'); }
  });

  // ---- Variables ----
  async function loadVariables() {
    var forStep = document.getElementById('var-step').value;
    var box = document.getElementById('var-list');
    box.innerHTML = '<div class="skel" style="height:80px"></div>';
    try {
      var res = await BrooklynApi.get('/workflows/' + wfId + '/variables' + (forStep ? '?for_step=' + forStep : ''));
      var vars = (res.data && res.data.variables) || [];
      if (!vars.length) { box.innerHTML = '<p class="muted small">No variables discovered for this selection.</p>'; return; }
      box.innerHTML = vars.map(function (v) {
        return '<button type="button" class="var-chip' + (v.availability === 'optional' ? ' opt' : '') + '" data-path="{{ ' + App.esc(v.path) + ' }}" title="' + App.esc((v.description || '') + ' · ' + v.type + ' · ' + v.availability) + '">' + App.esc('{{ ' + v.path + ' }}') + (v.availability === 'optional' ? ' · optional' : '') + '</button>';
      }).join('') + '<p class="small muted">Click a chip to insert it at the cursor in the field you last clicked.</p>';
      box.querySelectorAll('.var-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
          var path = chip.getAttribute('data-path');
          if (lastFocused) {
            var start = lastFocused.selectionStart || lastFocused.value.length;
            lastFocused.value = lastFocused.value.slice(0, start) + path + lastFocused.value.slice(lastFocused.selectionEnd || start);
            lastFocused.focus();
          } else App.toast('Click a configuration field first, then the variable chip.', 'error');
        });
      });
    } catch (err) { box.innerHTML = '<div class="alert err">' + App.esc(BrooklynApi.errMessage(err)) + '</div>'; }
  }
  document.getElementById('var-step').addEventListener('change', loadVariables);

  // ---- Validate / activate / pause / run / rename ----
  document.getElementById('validate-btn').addEventListener('click', async function () {
    var box = document.getElementById('validate-box');
    try {
      var res = await BrooklynApi.post('/workflows/' + wfId + '/validate', {});
      var data = res.data || res;
      validatedOk = !!data.valid;
      box.innerHTML = data.valid
        ? '<div class="alert ok">Workflow is valid. You can activate it now.</div>'
        : '<div class="alert err"><strong>Workflow is not valid (' + (data.errors || []).length + ' error(s)):</strong><ul>' + (data.errors || []).map(function (e) { return '<li><span class="mono">' + App.esc(e.location) + '</span> · <span class="mono">' + App.esc(e.code) + '</span> — ' + App.esc(e.message) + '</li>'; }).join('') + '</ul></div>';
    } catch (err) { box.innerHTML = '<div class="alert err">' + App.esc(BrooklynApi.errMessage(err)) + '</div>'; }
  });
  document.getElementById('activate-btn').addEventListener('click', async function () {
    if (!validatedOk) { App.toast('Validate the workflow first — activating now would rely on the backend to reject it.', 'error'); document.getElementById('validate-btn').click(); return; }
    try { await BrooklynApi.post('/workflows/' + wfId + '/activate', {}); App.toast('Workflow activated.', 'success'); loadAll(); }
    catch (err) { App.toast(BrooklynApi.errMessage(err) + (BrooklynApi.errCode(err) ? ' (' + BrooklynApi.errCode(err) + ')' : ''), 'error'); }
  });
  document.getElementById('pause-btn').addEventListener('click', async function () {
    try { await BrooklynApi.post('/workflows/' + wfId + '/pause', {}); App.toast('Workflow paused.', 'success'); loadAll(); }
    catch (err) { App.toast(BrooklynApi.errMessage(err), 'error'); }
  });
  document.getElementById('run-btn').addEventListener('click', async function () {
    var box = document.getElementById('run-box');
    try {
      var res = await BrooklynApi.post('/workflows/' + wfId + '/execute', {});
      var ex = res.data || res;
      box.innerHTML = '<div class="alert ok">Execution ' + App.esc(ex.status || 'started') + ' — <a href="/app/executions/' + ex.id + '">view execution #' + ex.id + '</a></div>';
    } catch (err) { box.innerHTML = '<div class="alert err">Run failed: ' + App.esc(BrooklynApi.errMessage(err)) + '</div>'; }
  });
  document.getElementById('rename-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    var f = e.target; App.clearFieldErrors(f);
    try { await BrooklynApi.put('/workflows/' + wfId, { name: f.name.value.trim(), description: f.description.value || null }); App.toast('Workflow updated.', 'success'); loadAll(); }
    catch (err) { if (err.body && err.body.errors) App.fieldErrors(f, err.body.errors); App.toast(BrooklynApi.errMessage(err), 'error'); }
  });

  // Init: load, then fill add-step form + variables once catalog is known.
  loadAll().then(function () { fillAddForm(); loadVariables(); }).catch(function (err) { App.toast(BrooklynApi.errMessage(err), 'error'); });
});
