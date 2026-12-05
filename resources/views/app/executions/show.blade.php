@extends('app.layout')
@section('title', 'Execution details')
@section('content')
<div class="page-head"><div><h1 id="exec-title">Execution</h1><p class="muted"><a href="/app/executions">← All executions</a></p></div></div>
<div class="card"><div id="exec-detail"><div class="skel" style="height:160px"></div></div></div>
<div class="card"><h2>Steps</h2><div id="exec-steps"><div class="skel" style="height:120px"></div></div>
<p class="small muted">Note: the backend always returns step <span class="mono">input</span> as null — only <span class="mono">output</span> and <span class="mono">error_message</span> are populated.</p></div>
<div class="card"><h2>Raw response</h2><pre class="json" id="exec-raw">Loading…</pre></div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/execution-show.js') }}" defer></script>
@endpush

