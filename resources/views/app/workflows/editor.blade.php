@extends('app.layout')
@section('title', 'Workflow editor')
@section('content')
<div class="page-head"><div><h1 id="wf-name">Workflow</h1><p class="muted"><a href="/app/workflows">← All workflows</a> · <span id="wf-status"></span> · <span class="small" id="wf-updated"></span></p></div>
<div class="spacer"></div>
<button class="btn secondary" id="validate-btn" type="button">Validate</button>
<button class="btn" id="activate-btn" type="button">Activate</button>
<button class="btn secondary" id="pause-btn" type="button">Pause</button>
<button class="btn secondary" id="run-btn" type="button">▶ Run now</button></div>
<div id="validate-box"></div>
<div id="run-box"></div>

<div class="grid c2" style="align-items:start">
  <div>
    <h2>Workflow flow</h2>
    <div class="flow" id="flow"><div class="skel" style="height:220px"></div></div>
    <div class="card"><h2>Add action step</h2>
      <form id="add-step-form">
        <div class="field"><label>Integration</label><select id="add-int" name="integration_key"></select></div>
        <div class="field"><label>Action</label><select id="add-act" name="action_key"></select><div class="field-error" data-err-for="action_key"></div></div>
        <div class="field"><label>Connection (filtered by the action's capability)</label><select id="add-conn" name="connection_id"><option value="">— none —</option></select></div>
        <div id="add-fields"></div>
        <button class="btn" type="submit">Add step</button>
      </form>
      <p class="small muted">Steps are addressed by 1-based position. Deleting a step does <b>not</b> renumber the others — positions may have gaps, and the next step takes max + 1. There is no step-reorder endpoint in the backend.</p>
    </div>
  </div>
  <div>
    <div class="card"><h2>Dynamic variables</h2>
      <p class="small muted">From <span class="mono">GET /api/workflows/{id}/variables?for_step=N</span>. Click a chip to insert it into the field you last clicked. Dashed chips are <b>optional</b> (present but possibly null — null resolves to an empty string).</p>
      <div class="field"><label for="var-step">Variables available for step</label>
      <select id="var-step"><option value="">Whole workflow (trigger + all steps)</option></select></div>
      <div id="var-list"><p class="muted small">Load a workflow with a trigger first.</p></div></div>
    <div class="card"><h2>Picker resources</h2>
      <p class="small muted">From <span class="mono">GET /api/workflows/{id}/picker-resources</span> — resources already stored in trigger/step config, enriched from Drive. No live ticket needed.</p>
      <div id="picker-resources"><p class="muted small">—</p></div></div>
    <div class="card"><h2>Rename workflow</h2>
      <form id="rename-form"><div class="field"><label for="rename-name">Name</label><input id="rename-name" name="name" required maxlength="120"><div class="field-error" data-err-for="name"></div></div>
      <div class="field"><label for="rename-desc">Description</label><textarea id="rename-desc" name="description" rows="2"></textarea></div>
      <button class="btn secondary" type="submit">Save name &amp; description</button></form>
      <p class="small muted">PUT requires <span class="mono">name</span> — this form always sends both fields.</p></div>
  </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/editor.js') }}" defer></script>
@endpush

