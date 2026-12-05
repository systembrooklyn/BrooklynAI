@extends('app.layout')
@section('title', 'API Activity')
@section('content')
<div class="page-head"><div><h1>API Activity / Debug Console</h1><p class="muted">Every request this interface makes — method, endpoint, timestamp, payload, status, response, duration. Secrets (passwords, tokens, authorization headers, cookies) are redacted before logging and are never shown here.</p></div>
<div class="spacer"></div><button class="btn secondary" id="clear-log" type="button">Clear log</button>
<button class="btn secondary" id="copy-log" type="button">Copy JSON</button></div>
<div class="card"><div id="activity-list"><div class="skel" style="height:140px"></div></div></div>
<div class="card" id="activity-detail-card" hidden><h2>Request / response detail</h2><pre class="json" id="activity-detail"></pre></div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/activity.js') }}" defer></script>
@endpush

