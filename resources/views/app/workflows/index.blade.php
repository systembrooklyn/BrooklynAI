@extends('app.layout')
@section('title', 'Workflows')
@section('content')
<div class="page-head"><div><h1>Workflows</h1><p class="muted">List comes from <span class="mono">GET /api/workflows</span> — list items carry no trigger/steps (backend returns them only on show).</p></div>
<div class="spacer"></div><button class="btn" id="new-wf-btn" type="button">+ New workflow</button></div>
<div class="card" id="new-wf-card" hidden>
  <h2>New workflow</h2>
  <form id="new-wf-form"><div class="field"><label for="wf-name">Name</label><input id="wf-name" name="name" required maxlength="120" placeholder="e.g. Hiring — form to Gmail"><div class="field-error" data-err-for="name"></div></div>
  <div class="field"><label for="wf-desc">Description</label><textarea id="wf-desc" name="description" maxlength="5000" rows="2"></textarea><div class="field-error" data-err-for="description"></div></div>
  <button class="btn" type="submit">Create workflow</button> <button class="btn secondary" id="new-wf-cancel" type="button">Cancel</button></form>
</div>
<div class="card"><div id="wf-list"><div class="skel" style="height:140px"></div></div></div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/workflows.js') }}" defer></script>
@endpush

