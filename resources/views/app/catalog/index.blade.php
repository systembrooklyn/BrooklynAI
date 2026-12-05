@extends('app.layout')
@section('title', 'Catalog')
@section('content')
<div class="page-head"><div><h1>Integration Catalog</h1><p class="muted">Rendered entirely from <span class="mono">GET /api/catalog</span>. Nothing here is hardcoded — integrations, triggers, actions and fields come from the backend.</p></div></div>
<div class="tabs" id="catalog-tabs"></div>
<div id="catalog-list"><div class="skel" style="height:200px"></div></div>
<p class="small muted">Docs and Calendar actions are marked <span class="mono">implemented: false / executable: false</span> by the backend and are shown disabled — they cannot be selected or activated. Gmail label fields carry an <span class="mono">options_source</span> (<span class="mono">gmail.labels</span>) whose endpoint is disabled in the backend, so those fields render as free text.</p>
@endsection
@push('scripts')
<script src="{{ asset('brooklynai/js/pages/catalog.js') }}" defer></script>
@endpush

