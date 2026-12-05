@extends('app.layout')
@section('title', 'Dashboard')
@section('content')
<div class="page-head"><div><h1>Dashboard</h1><p class="muted">Live data from your real workflows, connections and executions.</p></div>
<div class="spacer"></div><a class="btn" href="/app/workflows">+ New workflow</a></div>
<div class="grid c4" id="stats">
  <div class="card stat"><div class="num" id="st-total">—</div><div class="lbl">Total workflows</div></div>
  <div class="card stat"><div class="num" id="st-active">—</div><div class="lbl">Active workflows</div></div>
  <div class="card stat"><div class="num" id="st-paused">—</div><div class="lbl">Paused workflows</div></div>
  <div class="card stat"><div class="num" id="st-conn">—</div><div class="lbl">Google connections</div></div>
</div>
<div class="grid c2">
  <div class="card"><h2>Recent executions</h2>
    <p class="small muted">The backend has no global executions list — this shows the latest runs of your most recent workflows (up to 50 per workflow).</p>
    <div id="recent-exec"><div class="skel" style="height:90px"></div></div></div>
  <div class="card"><h2>Connections needing attention</h2><div id="conn-attention"><div class="skel" style="height:90px"></div></div>
    <h2 style="margin-top:20px">Quick actions</h2>
    <p><a class="btn secondary sm" href="/app/connections">Connect Google</a>
    <a class="btn secondary sm" href="/app/catalog">Browse catalog</a>
    <a class="btn secondary sm" href="/app/activity">API activity</a></p></div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/dashboard.js') }}" defer></script>
@endpush

