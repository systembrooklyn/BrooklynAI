<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in — BrooklynAI</title>
<link rel="stylesheet" href="{{ asset('brooklynai/css/app.css') }}">
<script>window.BROOKLYNAI = { apiBaseUrl: @json(config('frontend.api_base_url')), appUrl: @json(config('frontend.app_url')) };</script>
<script src="{{ asset('brooklynai/js/api.js') }}" defer></script>
<script src="{{ asset('brooklynai/js/app.js') }}" defer></script>
<script src="{{ asset('brooklynai/js/pages/login.js') }}" defer></script>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="brand" style="color:#111827;padding:0 0 6px"><span class="logo">B</span><span>BrooklynAI</span></div>
    <p class="muted">Sign in with your BrooklynAI account. This calls the real <span class="mono">POST /api/login</span> endpoint.</p>
    @if(request('expired'))<div class="alert warn">Your session expired. Please sign in again.</div>@endif
    <div class="alert err" id="login-error" hidden></div>
    <form id="login-form" novalidate>
      <div class="field"><label for="email">Email</label>
        <input id="email" name="email" type="email" required autocomplete="email" placeholder="you@example.com">
        <div class="field-error" data-err-for="email"></div></div>
      <div class="field"><label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••">
        <div class="field-error" data-err-for="password"></div></div>
      <button class="btn" id="login-btn" type="submit" style="width:100%;justify-content:center">Log in</button>
    </form>
    <p class="small muted" style="margin-top:14px">API base: <span class="mono">{{ config('frontend.api_base_url') ?: 'not configured — set FRONTEND_API_BASE_URL' }}</span><br>
    Rate limit: 5 attempts / 60s per email + IP (429). Wrong credentials return 401.</p>
  </div>
</div>
<div id="toasts" aria-live="polite"></div>
</body>
</html>

