@extends('app.layout')
@section('title', 'Connections')
@section('content')
<div class="page-head"><div><h1>Google Connections</h1><p class="muted">Real OAuth connections. A connection is only created by the Google OAuth flow — never faked here.</p></div>
<div class="spacer"></div>
<button class="btn" id="connect-btn" type="button">+ Connect Google</button></div>
<div id="oauth-alert"></div>
<div class="card" id="connect-card">
  <h2>Connect a Google account</h2>
  <p class="muted small">Choose a capability. The backend requests <span class="mono">openid, email, profile</span> plus that capability's scopes (gmail → gmail.send only; drive / sheets / forms → drive.file only). The browser is redirected to Google — this page does not receive your Google password.</p>
  <div class="field" style="max-width:320px"><label for="capability">Capability</label>
  <select id="capability"><option value="">Default (drive)</option><option value="gmail">gmail — send email</option><option value="drive">drive — files &amp; folders</option><option value="sheets">sheets — spreadsheets</option><option value="forms">forms — form responses</option></select></div>
  <button class="btn" id="connect-btn-2" type="button">Connect with Google</button>
  <p class="small muted" id="connect-note"></p>
</div>
<div class="card"><h2>Your connections</h2><div id="conn-list"><div class="skel" style="height:120px"></div></div></div>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/connections.js') }}" defer></script>
@endpush

