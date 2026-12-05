@extends('app.layout')
@section('title', 'Connection details')
@section('content')
<div class="page-head"><div><h1 id="conn-title">Connection</h1><p class="muted"><a href="/app/connections">← All connections</a></p></div>
<div class="spacer"></div>
<button class="btn secondary" id="reconnect-btn" type="button">Reconnect</button>
<button class="btn danger" id="disconnect-btn" type="button">Disconnect</button></div>
<div class="card"><div id="conn-detail"><div class="skel" style="height:160px"></div></div></div>
<div class="card"><h2>Raw response</h2><p class="small muted">Exactly what <span class="mono">GET /api/connections/{id}</span> returned (no token values are ever exposed by the backend).</p><pre class="json" id="conn-raw">Loading…</pre></div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/connection-show.js') }}" defer></script>
@endpush

