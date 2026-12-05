<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'BrooklynAI')</title>
<link rel="stylesheet" href="{{ asset('brooklynai/css/app.css') }}">
<script>
  // Centralised API config — rendered from config('frontend'), never hardcoded in JS.
  window.BROOKLYNAI = {
    apiBaseUrl: @json(config('frontend.api_base_url')),
    appUrl: @json(config('frontend.app_url')),
  };
  @if(empty(config('frontend.api_base_url')))
    console.error('BrooklynAI frontend is misconfigured: FRONTEND_API_BASE_URL is empty and APP_URL is unset outside local.');
  @endif
</script>
<script src="{{ asset('brooklynai/js/api.js') }}" defer></script>
<script src="{{ asset('brooklynai/js/app.js') }}" defer></script>
@stack('scripts')
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand"><span class="logo">B</span><span>BrooklynAI<small>Automation platform</small></span></div>
    <a class="nav-link {{ request()->is('app') ? 'active' : '' }}" href="/app"><span class="ic">▦</span> Dashboard</a>
    <a class="nav-link {{ request()->is('app/connections*') ? 'active' : '' }}" href="/app/connections"><span class="ic">🔗</span> Connections</a>
    <a class="nav-link {{ request()->is('app/catalog*') ? 'active' : '' }}" href="/app/catalog"><span class="ic">🧩</span> Catalog</a>
    <a class="nav-link {{ request()->is('app/workflows*') ? 'active' : '' }}" href="/app/workflows"><span class="ic">⚙️</span> Workflows</a>
    <a class="nav-link {{ request()->is('app/executions*') ? 'active' : '' }}" href="/app/executions"><span class="ic">▶</span> Executions</a>
    <a class="nav-link {{ request()->is('app/activity*') ? 'active' : '' }}" href="/app/activity"><span class="ic">⌘</span> API Activity</a>
    <div class="foot">
      <div>API: <span class="mono" id="api-base-label">{{ config('frontend.api_base_url') ?: 'not configured' }}</span></div>
      <div style="margin-top:6px">Dev verification console.<br>Real API only — no mock data.</div>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <strong>@yield('title', 'BrooklynAI')</strong>
      <div class="spacer"></div>
      <div class="user-chip"><span class="avatar" id="user-avatar">?</span><span id="user-name">Not signed in</span>
        <button class="btn secondary sm" id="logout-btn" type="button">Log out</button>
      </div>
    </header>
    <main class="content">
      @yield('content')
    </main>
  </div>
</div>
<div id="toasts" aria-live="polite"></div>
<div class="modal-back" id="modal-back"><div class="modal" role="dialog" aria-modal="true">
  <h3 id="modal-title">Confirm</h3><p id="modal-body" class="muted"></p>
  <div class="actions"><button class="btn secondary" id="modal-cancel" type="button">Cancel</button>
  <button class="btn danger" id="modal-ok" type="button">Confirm</button></div>
</div></div>
</body>
</html>
