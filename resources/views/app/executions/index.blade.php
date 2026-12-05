@extends('app.layout')
@section('title', 'Executions')
@section('content')
<div class="page-head"><div><h1>Executions</h1><p class="muted">The backend has <b>no global executions list</b> — history is per workflow (<span class="mono">GET /api/workflows/{id}/executions?limit=50</span>). Pick a workflow to see its runs.</p></div></div>
<div class="card"><div class="field" style="max-width:420px"><label for="wf-select">Workflow</label><select id="wf-select"><option value="">— select a workflow —</option></select></div>
<div id="exec-list"><div class="empty"><div class="big">▶</div>Select a workflow above.</div></div></div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/executions.js') }}" defer></script>
@endpush

