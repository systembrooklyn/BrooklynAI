/* BrooklynAI SPA — pages: login, dashboard, connections, catalog,
   workflows, executions, activity. All data comes from the real API
   through BrooklynApi; nothing is mocked and no API shape is changed. */
(function () {
  'use strict';
  var Vue = window.Vue;
  var ref = Vue.ref, computed = Vue.computed, onMounted = Vue.onMounted, onUnmounted = Vue.onUnmounted;
  var BK = window.BK;
  var Pages = window.BKPages;

  function dataOf(res) { return res && res.data !== undefined ? res.data : res; }
  function onLangReload(fn) {
    document.addEventListener('brooklynai:lang', fn);
    onUnmounted(function () { document.removeEventListener('brooklynai:lang', fn); });
  }
  function errText(err) { return BrooklynApi.errMessage(err); }
  function fieldErrMap(err) {
    var out = {};
    if (err && err.body && err.body.errors) {
      Object.keys(err.body.errors).forEach(function (k) { out[k] = err.body.errors[k].join(' '); });
    }
    return out;
  }

  /* ---------------- Login ---------------- */
  /* ---------------- landing page (public, test view) ----------------
     Marketing surface for the test-view build. Claims stay bounded:
     Forms/Sheets/Drive/Gmail are available, Calendar/Docs/
     Analytics are "planned for v1" — nothing is claimed live beyond
     what the backend actually runs. */
  Pages.landing = {
    setup: function () {
      var signedIn = computed(function () { return !!BrooklynApi.getToken(); });
      function scrollTo(id) {
        var el = document.getElementById(id);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      var observer = null;
      onMounted(function () {
        if (!('IntersectionObserver' in window)) return;
        observer = new IntersectionObserver(function (entries) {
          entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('lp-in'); observer.unobserve(e.target); } });
        }, { threshold: 0.12 });
        document.querySelectorAll('.lp-reveal').forEach(function (el) { observer.observe(el); });
      });
      onUnmounted(function () { if (observer) observer.disconnect(); });
      var features = [
        { t: 'landing.f1t', b: 'landing.f1b', icon: 'M6 3v12M6 15a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm12-9a3 3 0 1 0 0 6 3 3 0 0 0 0-6ZM18 9v3a3 3 0 0 1-3 3H9' },
        { t: 'landing.f2t', b: 'landing.f2b', icon: 'M4 7V5a2 2 0 0 1 2-2h2M20 7V5a2 2 0 0 0-2-2h-2M4 17v2a2 2 0 0 0 2 2h2M20 17v2a2 2 0 0 1-2 2h-2M9 12h6' },
        { t: 'landing.f3t', b: 'landing.f3b', icon: 'M9 12l2 2 4-4m5.6 2A9 9 0 1 1 12 3a9 9 0 0 1 8.6 9Z' },
        { t: 'landing.f4t', b: 'landing.f4b', icon: 'M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16Z' },
        { t: 'landing.f5t', b: 'landing.f5b', icon: 'M12 8v4l3 2m6-2a9 9 0 1 1-9-9 9 9 0 0 1 9 9Z' },
        { t: 'landing.f6t', b: 'landing.f6b', icon: 'M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18Zm-9-9h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18' },
      ];
      var integrations = [
        { name: 'Google Forms', icon: '/brooklynai/images/apps/forms.svg', desc: 'landing.intForms', counts: { t: 1, a: 5 }, early: true },
        { name: 'Google Sheets', icon: '/brooklynai/images/apps/sheets.svg', desc: 'landing.intSheets', counts: { t: 3, a: 21 }, early: true },
        { name: 'Google Drive', icon: '/brooklynai/images/apps/drive.svg', desc: 'landing.intDrive', counts: { t: 3, a: 14 }, early: true },
        { name: 'Gmail', icon: '/brooklynai/images/apps/gmail.svg', desc: 'landing.intGmail', counts: { t: 0, a: 1 }, early: true },
        { name: 'Google Calendar', icon: '/brooklynai/images/apps/calendar.svg', desc: 'landing.intCalendar', counts: { t: 0, a: 5 }, early: false },
        { name: 'Google Docs', icon: '/brooklynai/images/apps/docs.svg', desc: 'landing.intDocs', counts: { t: 0, a: 7 }, early: false },
        { name: 'Google Analytics', icon: '/brooklynai/images/apps/analytics.svg', desc: 'landing.intAnalytics', counts: { t: 0, a: 5 }, early: false },
      ];
      var faqs = [
        { q: 'landing.q1', a: 'landing.a1' }, { q: 'landing.q2', a: 'landing.a2' },
        { q: 'landing.q3', a: 'landing.a3' }, { q: 'landing.q4', a: 'landing.a4' },
        { q: 'landing.q5', a: 'landing.a5' },
      ];
      return {
        t: BK.t, go: BK.go, toggleLang: BK.toggleLang, langState: BK.langState,
        LOGO_URL: BK.LOGO_URL, signedIn: signedIn, scrollTo: scrollTo,
        features: features, integrations: integrations, faqs: faqs,
      };
    },
    template:
      '<div class="lp-root min-h-screen">' +

      /* header */
      '<header class="sticky top-0 z-40 border-b border-line bg-ink/85 backdrop-blur">' +
        '<div class="mx-auto flex w-full max-w-6xl items-center gap-3 px-4 py-3 md:px-7">' +
          '<span class="logo-tile grid h-10 w-10 place-items-center overflow-hidden rounded-xl"><img :src="LOGO_URL" alt="BrooklynAI logo" class="brand-logo h-8 w-8"></span>' +
          '<span class="text-[15px] font-bold">BrooklynAI</span>' +
          '<nav class="mx-auto hidden items-center gap-6 text-sm font-medium text-zinc-400 lg:flex">' +
            '<button type="button" @click="scrollTo(\'lp-features\')" class="hover:text-zinc-100">{{ t(\'landing.navFeatures\') }}</button>' +
            '<button type="button" @click="scrollTo(\'lp-how\')" class="hover:text-zinc-100">{{ t(\'landing.navHow\') }}</button>' +
            '<button type="button" @click="scrollTo(\'lp-integrations\')" class="hover:text-zinc-100">{{ t(\'landing.navIntegrations\') }}</button>' +
            '<button type="button" @click="scrollTo(\'lp-faq\')" class="hover:text-zinc-100">{{ t(\'landing.navFaq\') }}</button>' +
          '</nav>' +
          '<div class="flex items-center gap-2">' +
            '<button type="button" @click="toggleLang" class="rounded-lg border border-line px-3 py-1.5 text-xs font-bold text-zinc-200 hover:bg-white/5">{{ langState.lang === \'ar\' ? \'English\' : \'العربية\' }}</button>' +
            '<a v-if="signedIn" href="#/" class="rounded-lg bg-accent px-3.5 py-1.5 text-xs font-extrabold text-white hover:bg-accent/85">{{ t(\'landing.openConsole\') }}</a>' +
            '<a v-else href="#/login" class="rounded-lg bg-accent px-3.5 py-1.5 text-xs font-extrabold text-white hover:bg-accent/85">{{ t(\'landing.signIn\') }}</a>' +
          '</div>' +
        '</div>' +
      '</header>' +

      /* hero */
      '<section class="lp-hero relative overflow-hidden">' +
        '<div class="mx-auto w-full max-w-6xl px-4 pb-16 pt-16 text-center md:px-7 md:pt-24">' +
          '<span class="lp-reveal inline-flex items-center gap-2 rounded-full border border-route/40 bg-route/10 px-3.5 py-1.5 text-xs font-bold text-route"><span class="lp-pulse-dot"></span>{{ t(\'landing.badge\') }}</span>' +
          '<h1 class="lp-reveal mx-auto mt-7 max-w-3xl text-4xl font-extrabold leading-[1.08] tracking-tight md:text-6xl">{{ t(\'landing.h1a\') }}<br><span class="lp-grad-text">{{ t(\'landing.h1b\') }}</span></h1>' +
          '<p class="lp-reveal mx-auto mt-6 max-w-2xl text-base leading-relaxed text-zinc-400 md:text-lg">{{ t(\'landing.sub\') }}</p>' +
          '<div class="lp-reveal mt-9 flex flex-wrap items-center justify-center gap-3">' +
            '<a v-if="signedIn" href="#/" class="rounded-xl bg-accent px-6 py-3 text-sm font-extrabold text-white shadow-node hover:bg-accent/85">{{ t(\'landing.openConsole\') }}</a>' +
            '<a v-else href="#/login" class="rounded-xl bg-accent px-6 py-3 text-sm font-extrabold text-white shadow-node hover:bg-accent/85">{{ t(\'landing.signIn\') }}</a>' +
            '<button type="button" @click="scrollTo(\'lp-how\')" class="rounded-xl border border-line px-6 py-3 text-sm font-bold text-zinc-100 hover:bg-white/5">{{ t(\'landing.ctaSecondary\') }}</button>' +
          '</div>' +
          '<p class="lp-reveal mt-5 text-xs text-zinc-500">{{ t(\'landing.heroNote\') }}</p>' +

          /* route visual */
          '<div class="lp-reveal lp-route-card mx-auto mt-14 max-w-4xl rounded-3xl border border-line bg-panel/80 p-5 text-start shadow-pop md:p-7" dir="ltr">' +
            '<div class="flex flex-col items-stretch gap-0 md:flex-row md:items-center">' +
              '<div class="lp-station">' +
                '<span class="lp-station-tag lp-tag-trigger">{{ t(\'landing.stationTrigger\') }}</span>' +
                '<img src="/brooklynai/images/apps/forms.svg" alt="Google Forms" class="h-9 w-9">' +
                '<span class="lp-station-name">Google Forms</span>' +
                '<span class="lp-station-sub">{{ t(\'landing.flowForms\') }}</span>' +
              '</div>' +
              '<div class="lp-line"></div>' +
              '<div class="lp-station">' +
                '<span class="lp-station-tag">{{ t(\'landing.stationAction\') }} 1</span>' +
                '<img src="/brooklynai/images/apps/sheets.svg" alt="Google Sheets" class="h-9 w-9">' +
                '<span class="lp-station-name">Google Sheets</span>' +
                '<span class="lp-station-sub">{{ t(\'landing.flowSheets\') }}</span>' +
                '<span class="mt-1 flex flex-wrap justify-center gap-1"><span class="lp-chip">{{ t(\'landing.chipEmail\') }}</span><span class="lp-chip">{{ t(\'landing.chipName\') }}</span><span class="lp-chip">{{ t(\'landing.chipPhone\') }}</span></span>' +
              '</div>' +
              '<div class="lp-line"></div>' +
              '<div class="lp-station">' +
                '<span class="lp-station-tag">{{ t(\'landing.stationAction\') }} 2</span>' +
                '<img src="/brooklynai/images/apps/drive.svg" alt="Google Drive" class="h-9 w-9">' +
                '<span class="lp-station-name">Google Drive</span>' +
                '<span class="lp-station-sub">{{ t(\'landing.flowDrive\') }}</span>' +
              '</div>' +
              '<div class="lp-line"></div>' +
              '<div class="lp-station">' +
                '<span class="lp-station-tag">{{ t(\'landing.stationAction\') }} 3</span>' +
                '<img src="/brooklynai/images/apps/gmail.svg" alt="Gmail" class="h-9 w-9">' +
                '<span class="lp-station-name">Gmail</span>' +
                '<span class="lp-station-sub">{{ t(\'landing.flowGmail\') }}</span>' +
              '</div>' +
            '</div>' +
          '</div>' +

          '<div class="mx-auto mt-6 grid max-w-4xl gap-4 text-start md:grid-cols-2">' +
            '<div class="lp-reveal lp-float rounded-2xl border border-line bg-panel/70 p-5">' +
              '<p class="flex items-center gap-2 text-sm font-bold"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#22d3ee" stroke-width="2.2"><path d="M9 12l2 2 4-4m5.6 2A9 9 0 1 1 12 3a9 9 0 0 1 8.6 9Z"/></svg>{{ t(\'landing.cardTestTitle\') }}</p>' +
              '<p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.cardTestBody\') }}</p>' +
            '</div>' +
            '<div class="lp-reveal lp-float-slow rounded-2xl border border-line bg-panel/70 p-5">' +
              '<p class="flex items-center gap-2 text-sm font-bold"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ff7a8a" stroke-width="2.2"><path d="M4 7V5a2 2 0 0 1 2-2h2M20 7V5a2 2 0 0 0-2-2h-2M4 17v2a2 2 0 0 0 2 2h2M20 17v2a2 2 0 0 1-2 2h-2M9 12h6"/></svg>{{ t(\'landing.cardPickTitle\') }}</p>' +
              '<p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.cardPickBody\') }}</p>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</section>' +

      /* features */
      '<section id="lp-features" class="mx-auto w-full max-w-6xl scroll-mt-20 px-4 py-16 md:px-7">' +
        '<h2 class="lp-reveal text-center text-3xl font-extrabold tracking-tight md:text-4xl">{{ t(\'landing.featuresTitle\') }}</h2>' +
        '<p class="lp-reveal mx-auto mt-4 max-w-2xl text-center text-zinc-400">{{ t(\'landing.featuresSub\') }}</p>' +
        '<div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">' +
          '<div v-for="f in features" :key="f.t" class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-6">' +
            '<span class="grid h-11 w-11 place-items-center rounded-xl bg-accent/15 text-accent2"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path :d="f.icon"/></svg></span>' +
            '<h3 class="mt-4 text-base font-bold">{{ t(f.t) }}</h3>' +
            '<p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(f.b) }}</p>' +
          '</div>' +
        '</div>' +
      '</section>' +

      /* how it works */
      '<section id="lp-how" class="border-y border-line bg-panel/40">' +
        '<div class="mx-auto w-full max-w-6xl scroll-mt-20 px-4 py-16 md:px-7">' +
          '<h2 class="lp-reveal text-center text-3xl font-extrabold tracking-tight md:text-4xl">{{ t(\'landing.howTitle\') }}</h2>' +
          '<div class="mt-12 grid gap-4 md:grid-cols-3">' +
            '<div class="lp-reveal lp-card rounded-2xl border border-line bg-ink/60 p-6"><span class="lp-step-num">1</span><h3 class="mt-4 text-base font-bold">{{ t(\'landing.s1t\') }}</h3><p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.s1b\') }}</p></div>' +
            '<div class="lp-reveal lp-card rounded-2xl border border-line bg-ink/60 p-6"><span class="lp-step-num">2</span><h3 class="mt-4 text-base font-bold">{{ t(\'landing.s2t\') }}</h3><p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.s2b\') }}</p></div>' +
            '<div class="lp-reveal lp-card rounded-2xl border border-line bg-ink/60 p-6"><span class="lp-step-num">3</span><h3 class="mt-4 text-base font-bold">{{ t(\'landing.s3t\') }}</h3><p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.s3b\') }}</p></div>' +
          '</div>' +
        '</div>' +
      '</section>' +

      /* example flow */
      '<section class="mx-auto w-full max-w-6xl px-4 py-16 md:px-7">' +
        '<div class="lp-reveal text-center"><span class="inline-flex rounded-full border border-line bg-white/5 px-3 py-1 text-[11px] font-bold text-zinc-300">{{ t(\'landing.exampleBadge\') }}</span></div>' +
        '<h2 class="lp-reveal mt-5 text-center text-3xl font-extrabold tracking-tight md:text-4xl">{{ t(\'landing.exampleTitle\') }}</h2>' +
        '<p class="lp-reveal mx-auto mt-4 max-w-2xl text-center text-zinc-400">{{ t(\'landing.exampleSub\') }}</p>' +
        '<div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">' +
          '<div class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-5"><img src="/brooklynai/images/apps/forms.svg" alt="Google Forms" class="h-8 w-8"><p class="mt-3 text-sm font-bold">Google Forms</p><p class="mt-1.5 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.ex1\') }}</p></div>' +
          '<div class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-5"><img src="/brooklynai/images/apps/sheets.svg" alt="Google Sheets" class="h-8 w-8"><p class="mt-3 text-sm font-bold">Google Sheets</p><p class="mt-1.5 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.ex2\') }}</p></div>' +
          '<div class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-5"><img src="/brooklynai/images/apps/drive.svg" alt="Google Drive" class="h-8 w-8"><p class="mt-3 text-sm font-bold">Google Drive</p><p class="mt-1.5 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.ex3\') }}</p></div>' +
          '<div class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-5"><img src="/brooklynai/images/apps/gmail.svg" alt="Gmail" class="h-8 w-8"><p class="mt-3 text-sm font-bold">Gmail</p><p class="mt-1.5 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.ex4\') }}</p></div>' +
        '</div>' +
      '</section>' +

      /* integrations */
      '<section id="lp-integrations" class="border-y border-line bg-panel/40">' +
        '<div class="mx-auto w-full max-w-6xl scroll-mt-20 px-4 py-16 md:px-7">' +
          '<h2 class="lp-reveal text-center text-3xl font-extrabold tracking-tight md:text-4xl">{{ t(\'landing.intTitle\') }}</h2>' +
          '<p class="lp-reveal mx-auto mt-4 max-w-2xl text-center text-zinc-400">{{ t(\'landing.intSub\') }}</p>' +
          '<div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">' +
            '<div v-for="ig in integrations" :key="ig.name" class="lp-reveal lp-card rounded-2xl border border-line bg-ink/60 p-5">' +
              '<div class="flex items-center gap-3"><img :src="ig.icon" :alt="ig.name" class="h-9 w-9"><span class="text-sm font-bold">{{ ig.name }}</span>' +
              '<span v-if="!ig.early" class="ms-auto rounded-full border border-amber-500/40 bg-amber-500/10 px-2.5 py-0.5 text-[11px] font-bold text-amber-300">{{ t(\'landing.intPlanned\') }}</span></div>' +
              '<p class="mt-3 text-sm leading-relaxed text-zinc-400">{{ t(ig.desc) }}</p>' +
              '<p class="mt-3 text-xs font-semibold text-zinc-500">{{ ig.counts.t ? t(\'landing.triggersActions\', { t: ig.counts.t, a: ig.counts.a }) : t(\'landing.actionsOnly\', { a: ig.counts.a }) }}</p>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</section>' +

      /* safety */
      '<section class="mx-auto w-full max-w-6xl px-4 py-16 md:px-7">' +
        '<h2 class="lp-reveal text-center text-3xl font-extrabold tracking-tight md:text-4xl">{{ t(\'landing.safeTitle\') }}</h2>' +
        '<p class="lp-reveal mx-auto mt-4 max-w-2xl text-center text-zinc-400">{{ t(\'landing.safeSub\') }}</p>' +
        '<div class="mt-12 grid gap-4 md:grid-cols-3">' +
          '<div class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-6"><h3 class="text-base font-bold">{{ t(\'landing.safe1t\') }}</h3><p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.safe1b\') }}</p><code class="lp-scope">gmail.send</code></div>' +
          '<div class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-6"><h3 class="text-base font-bold">{{ t(\'landing.safe2t\') }}</h3><p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.safe2b\') }}</p><code class="lp-scope">drive.file</code></div>' +
          '<div class="lp-reveal lp-card rounded-2xl border border-line bg-panel/70 p-6"><h3 class="text-base font-bold">{{ t(\'landing.safe3t\') }}</h3><p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ t(\'landing.safe3b\') }}</p></div>' +
        '</div>' +
      '</section>' +

      /* faq */
      '<section id="lp-faq" class="border-y border-line bg-panel/40">' +
        '<div class="mx-auto w-full max-w-3xl scroll-mt-20 px-4 py-16 md:px-7">' +
          '<h2 class="lp-reveal text-center text-3xl font-extrabold tracking-tight md:text-4xl">{{ t(\'landing.faqTitle\') }}</h2>' +
          '<div class="mt-10 space-y-3">' +
            '<details v-for="f in faqs" :key="f.q" class="lp-reveal lp-faq rounded-2xl border border-line bg-ink/60 px-5 py-4">' +
              '<summary class="cursor-pointer text-sm font-bold">{{ t(f.q) }}</summary>' +
              '<p class="mt-2.5 text-sm leading-relaxed text-zinc-400">{{ t(f.a) }}</p>' +
            '</details>' +
          '</div>' +
        '</div>' +
      '</section>' +

      /* cta */
      '<section class="lp-cta relative overflow-hidden">' +
        '<div class="mx-auto w-full max-w-6xl px-4 py-20 text-center md:px-7">' +
          '<h2 class="lp-reveal mx-auto max-w-2xl text-3xl font-extrabold tracking-tight md:text-5xl">{{ t(\'landing.ctaTitle\') }}</h2>' +
          '<p class="lp-reveal mx-auto mt-5 max-w-xl text-zinc-400">{{ t(\'landing.ctaSub\') }}</p>' +
          '<div class="lp-reveal mt-9 flex flex-wrap items-center justify-center gap-3">' +
            '<a v-if="signedIn" href="#/" class="rounded-xl bg-accent px-6 py-3 text-sm font-extrabold text-white shadow-node hover:bg-accent/85">{{ t(\'landing.openConsole\') }}</a>' +
            '<a v-else href="#/login" class="rounded-xl bg-accent px-6 py-3 text-sm font-extrabold text-white shadow-node hover:bg-accent/85">{{ t(\'landing.signIn\') }}</a>' +
          '</div>' +
        '</div>' +
      '</section>' +

      /* footer */
      '<footer class="border-t border-line">' +
        '<div class="mx-auto flex w-full max-w-6xl flex-col items-center gap-4 px-4 py-10 text-center md:flex-row md:text-start md:px-7">' +
          '<span class="flex items-center gap-2.5"><span class="logo-tile grid h-8 w-8 place-items-center overflow-hidden rounded-lg"><img :src="LOGO_URL" alt="BrooklynAI logo" class="brand-logo h-6 w-6"></span><span class="text-sm font-bold">BrooklynAI</span></span>' +
          '<p class="flex-1 text-xs leading-relaxed text-zinc-500">{{ t(\'landing.footerNote\') }}</p>' +
          '<span class="flex items-center gap-4 text-xs font-bold text-zinc-300">' +
            '<a v-if="signedIn" href="#/" class="hover:text-zinc-100">{{ t(\'landing.openConsole\') }}</a>' +
            '<a v-else href="#/login" class="hover:text-zinc-100">{{ t(\'landing.footerSignIn\') }}</a>' +
          '</span>' +
        '</div>' +
      '</footer>' +
      '</div>',
  };

  Pages.login = {
    setup: function () {
      var email = ref(''), password = ref(''), busy = ref(false), error = ref(''), errors = ref({});
      onMounted(async function () {
        // Note 4: Google login landing. The backend callback redirects
        // to /app?token=...#/login (or ?google_error=no_access), so this
        // login page mounts first; read the query here BEFORE the
        // existing-token check below.
        var params = new URLSearchParams(location.search);
        if (params.get('google_error') === 'no_access' || params.get('token') === 'null') {
          error.value = BK.t('login.googleNoAccess');
          history.replaceState(null, '', '/app#/login');
        }
        var googleToken = params.get('token');
        if (googleToken && googleToken !== 'null') {
          busy.value = true;
          try {
            BrooklynApi.setSession(googleToken);
            var meRes = await BrooklynApi.get('/user', { keepSession: true });
            var me = dataOf(meRes);
            BrooklynApi.setSession(googleToken, me);
            // Strip the token from the URL/history before going anywhere.
            history.replaceState(null, '', '/app');
            BK.toast(me && me.name ? BK.t('login.welcomeBackName', { name: me.name }) : BK.t('login.welcomeBack'), 'success');
            BK.go('#/');
          } catch (err) {
            BrooklynApi.clearSession();
            history.replaceState(null, '', '/app#/login');
            error.value = err.status === 401 ? BK.t('login.googleFailed') : errText(err);
          } finally { busy.value = false; }
          return;
        }
        if (BrooklynApi.getToken()) BK.go('#/');
        if (/expired=1/.test(location.search)) error.value = BK.t('login.sessionExpired');
      });
      function googleLogin() {
        if (busy.value) return;
        busy.value = true;
        // Full-page navigation: Socialite needs the browser redirect.
        // Google login is login-only — it creates no accounts and the
        // account must already have access (has_bot_access).
        // redirect-spa: Google returns to the callback-spa address,
// so the login lands back on this test console, not the website.
window.location.href = (BrooklynApi.apiBase || '/api') + '/auth/google/redirect-spa';
      }
      async function submit() {
        error.value = ''; errors.value = {}; busy.value = true;
        try {
          var res = await BrooklynApi.post('/login', { email: email.value.trim(), password: password.value }, { noAuth: true, keepSession: true });
          var data = dataOf(res);
          if (!data || !data.token) throw new Error(BK.t('login.noToken'));
          BrooklynApi.setSession(data.token, data.user);
          BK.toast(data.user && data.user.name ? BK.t('login.welcomeBackName', { name: data.user.name }) : BK.t('login.welcomeBack'), 'success');
          history.replaceState(null, '', '/app');
          BK.go('#/');
        } catch (err) {
          errors.value = fieldErrMap(err);
          error.value = err.status === 429 ? BK.t('login.tooMany') : errText(err);
        } finally { busy.value = false; }
      }
      return { email: email, password: password, busy: busy, error: error, errors: errors, submit: submit, googleLogin: googleLogin, LOGO_URL: BK.LOGO_URL, t: BK.t, langState: BK.langState, toggleLang: BK.toggleLang };
    },
    template:
      '<div class="grid min-h-screen place-items-center px-4">' +
        '<div class="w-full max-w-[420px]">' +
          '<div class="mb-8 text-center">' +
            '<span class="logo-tile mx-auto mb-4 grid h-16 w-16 place-items-center overflow-hidden rounded-2xl"><img :src="LOGO_URL" alt="BrooklynAI logo" class="brand-logo h-12 w-12"></span>' +
            '<h1 class="text-2xl font-extrabold tracking-tight">BrooklynAI</h1>' +
            '<p class="mt-1 text-sm text-zinc-500">{{ t(\'login.tagline\') }}</p>' +
            '<button type="button" @click="toggleLang" class="mt-3 rounded-lg border border-line px-3 py-1.5 text-xs font-bold text-zinc-200 hover:bg-white/5">{{ langState.lang === \'ar\' ? \'English\' : \'العربية\' }}</button>' +
          '</div>' +
          '<form @submit.prevent="submit" class="rounded-2xl border border-line bg-panel p-6 shadow-pop">' +
            '<div v-if="error" class="mb-4 rounded-xl border border-red-500/40 bg-red-500/10 px-3 py-2.5 text-sm text-red-200">{{ error }}</div>' +
            '<label class="mb-1.5 block text-[13px] font-semibold">{{ t(\'login.email\') }}</label>' +
            '<input v-model="email" type="email" required autocomplete="email" class="mb-1 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60" placeholder="you@example.com">' +
            '<p v-if="errors.email" class="mb-2 text-xs text-red-300">{{ errors.email }}</p>' +
            '<label class="mb-1.5 mt-3 block text-[13px] font-semibold">{{ t(\'login.password\') }}</label>' +
            '<input v-model="password" type="password" required autocomplete="current-password" class="mb-1 w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60" placeholder="••••••••">' +
            '<p v-if="errors.password" class="mb-2 text-xs text-red-300">{{ errors.password }}</p>' +
            '<button type="submit" :disabled="busy" class="mt-5 w-full rounded-xl bg-accent py-2.5 text-sm font-bold text-white hover:bg-accent/85 disabled:opacity-50">' +
              '<span v-if="busy"><span class="spin"></span> {{ t(\'login.signingIn\') }}</span><span v-else>{{ t(\'login.login\') }}</span>' +
            '</button>' +
            '<div class="my-4 flex items-center gap-3"><span class="h-px flex-1 bg-line"></span><span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-600">{{ t(\'login.or\') }}</span><span class="h-px flex-1 bg-line"></span></div>' +
            '<button type="button" @click="googleLogin" :disabled="busy" class="flex w-full items-center justify-center gap-2.5 rounded-xl border border-line bg-white/5 py-2.5 text-sm font-bold text-zinc-100 hover:bg-white/10 disabled:opacity-50">' +
              '<svg width="17" height="17" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-4.8C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 4.8C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>' +
              '<span>{{ t(\'login.google\') }}</span>' +
            '</button>' +
            '<p class="mt-2.5 text-center text-[11px] text-zinc-600">{{ t(\'login.googleNote\') }}</p>' +
          '</form>' +
          '<p class="mt-4 text-center text-[11px] text-zinc-600">{{ t(\'login.devConsole\') }}</p>' +
        '</div>' +
      '</div>',
  };

  /* ---------------- Dashboard ---------------- */
  Pages.dashboard = {
    setup: function () {
      var loading = ref(true), error = ref(''), workflows = ref([]), connections = ref([]), recent = ref([]), catalogCount = ref(0);
      var counts = computed(function () {
        var c = { total: workflows.value.length, active: 0, draft: 0, paused: 0 };
        workflows.value.forEach(function (w) { if (c[w.status] !== undefined) c[w.status]++; });
        return c;
      });
      async function loadDashboard() {
        try {
          var main = await Promise.allSettled([
            BrooklynApi.get('/workflows').then(dataOf),
            BK.fetchConnections(),
            BK.fetchCatalog(),
          ]);
          if (main[0].status === 'rejected') throw main[0].reason;
          workflows.value = main[0].value || [];
          connections.value = main[1].status === 'fulfilled' ? main[1].value : [];
          catalogCount.value = main[2].status === 'fulfilled' ? main[2].value.length : 0;
          loading.value = false;
          var recentJobs = workflows.value.slice(0, 8).map(function (w) {
            return BrooklynApi.get('/workflows/' + w.id + '/executions?limit=5')
              .then(function (ex) { return (dataOf(ex) || []).map(function (e) { e._wf = w.name; return e; }); })
              .catch(function () { return []; });
          });
          var batches = await Promise.all(recentJobs);
          var all = batches.reduce(function (acc, b) { return acc.concat(b); }, []);
          all.sort(function (a, b) { return String(b.created_at).localeCompare(String(a.created_at)); });
          recent.value = all.slice(0, 8);
        } catch (err) { error.value = errText(err); loading.value = false; }
      }
      onMounted(loadDashboard);
      onLangReload(loadDashboard);
      return { loading: loading, error: error, workflows: workflows, connections: connections, recent: recent, catalogCount: catalogCount, counts: counts, statusClass: BK.statusClass, statusLabel: BK.statusLabel, fmtDate: BK.fmtDate, t: BK.t };
    },
    template:
      '<div>' +
        '<div class="mb-6 flex flex-wrap items-end gap-3">' +
          '<div class="flex-1"><h1 class="text-[26px] font-extrabold tracking-tight">{{ t(\'nav.dashboard\') }}</h1><p class="text-sm text-zinc-500">{{ t(\'dash.subtitle\') }}</p></div>' +
          '<a href="#/workflows" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-bold text-white hover:bg-accent/85">{{ t(\'dash.newWorkflow\') }}</a>' +
        '</div>' +
        '<div v-if="error" class="mb-4 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ error }}</div>' +
        '<div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"><div v-for="n in 4" :key="n" class="skel h-28"></div></div>' +
        '<template v-else>' +
          '<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">' +
            '<div class="rounded-2xl border border-line bg-panel p-5"><p class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'nav.workflows\') }}</p><p class="mt-2 text-3xl font-extrabold">{{ counts.total }}</p><p class="mt-1 text-xs text-zinc-500">{{ t(\'dash.countsLine\', { a: counts.active, d: counts.draft, p: counts.paused }) }}</p></div>' +
            '<div class="rounded-2xl border border-line bg-panel p-5"><p class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'nav.connections\') }}</p><p class="mt-2 text-3xl font-extrabold">{{ connections.length }}</p><p class="mt-1 text-xs text-zinc-500"><a href="#/connections" class="text-accent2 hover:underline">{{ t(\'dash.manageConnections\') }}</a></p></div>' +
            '<div class="rounded-2xl border border-line bg-panel p-5"><p class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'dash.recentExecutions\') }}</p><p class="mt-2 text-3xl font-extrabold">{{ recent.length }}</p><p class="mt-1 text-xs text-zinc-500"><a href="#/executions" class="text-accent2 hover:underline">{{ t(\'dash.viewExecutions\') }}</a></p></div>' +
            '<div class="rounded-2xl border border-line bg-panel p-5"><p class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'nav.catalog\') }}</p><p class="mt-2 text-3xl font-extrabold">{{ catalogCount }}</p><p class="mt-1 text-xs text-zinc-500"><a href="#/catalog" class="text-accent2 hover:underline">{{ t(\'dash.browseIntegrations\') }}</a></p></div>' +
          '</div>' +
          '<div class="mt-6 grid gap-4 lg:grid-cols-2">' +
            '<section class="rounded-2xl border border-line bg-panel p-5">' +
              '<div class="mb-3 flex items-center justify-between"><h2 class="font-bold">{{ t(\'nav.workflows\') }}</h2><a href="#/workflows" class="text-xs font-semibold text-accent2 hover:underline">{{ t(\'dash.viewAll\') }}</a></div>' +
              '<p v-if="!workflows.length" class="py-6 text-center text-sm text-zinc-500">{{ t(\'dash.noWorkflows\') }}</p>' +
              '<a v-for="w in workflows.slice(0, 6)" :key="w.id" :href="\'#/workflows/\' + w.id" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-white/5">' +
                '<span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">{{ w.name }}</span><span class="block truncate text-xs text-zinc-500">{{ w.description || t(\'dash.noDescription\') }}</span></span>' +
                '<span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(w.status)]">{{ statusLabel(w.status) }}</span>' +
              '</a>' +
            '</section>' +
            '<section class="rounded-2xl border border-line bg-panel p-5">' +
              '<div class="mb-3 flex items-center justify-between"><h2 class="font-bold">{{ t(\'dash.recentExecutions\') }}</h2><a href="#/executions" class="text-xs font-semibold text-accent2 hover:underline">{{ t(\'dash.viewAll\') }}</a></div>' +
              '<p v-if="!recent.length" class="py-6 text-center text-sm text-zinc-500">{{ t(\'dash.noExecutions\') }}</p>' +
              '<a v-for="e in recent" :key="e.id" :href="\'#/executions/\' + e.id" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-white/5">' +
                '<span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">#{{ e.id }} · {{ e._wf }}</span><span class="block text-xs text-zinc-500">{{ statusLabel(e.trigger_source) }} · {{ fmtDate(e.created_at) }}</span></span>' +
                '<span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(e.status)]">{{ statusLabel(e.status) }}</span>' +
              '</a>' +
            '</section>' +
          '</div>' +
        '</template>' +
      '</div>',
  };

  /* ---------------- Connections ---------------- */
  var CONNECT_CAPS = [
    { key: 'gmail', label: 'Gmail', noteKey: 'conn.note.gmail' },
    { key: 'drive', label: 'Google Drive', noteKey: 'conn.note.drive' },
    { key: 'sheets', label: 'Google Sheets', noteKey: 'conn.note.sheets' },
    { key: 'forms', label: 'Google Forms', noteKey: 'conn.note.forms' },
  ];
  Pages.connections = {
    setup: function () {
      var loading = ref(true), error = ref(''), list = ref([]), returnTo = ref(null), busyId = ref(null);
      async function load() {
        loading.value = true;
        try { list.value = await BK.fetchConnections(true); }
        catch (err) { error.value = errText(err); }
        loading.value = false;
      }
      onMounted(function () {
        try {
          var rt = localStorage.getItem('brooklynai.returnTo');
          if (rt && rt.indexOf('#/') === 0) returnTo.value = rt;
        } catch (e) {}
        // Google connection callback landing
        // (FRONTEND_CONNECTIONS_REDIRECT): ?status=connected on
        // success, ?error=<code> on failure. Report it, then strip
        // the query so a refresh does not repeat the message.
        try {
          var params = new URLSearchParams(location.search);
          var connError = params.get('error');
          var connStatus = params.get('status');
          if (connError) {
            BK.toast(BK.t('conn.connectFailed', { code: connError }), 'error');
          } else if (connStatus === 'connected' || connStatus === 'success') {
            BK.toast(BK.t('conn.connected'), 'success');
          }
          if (connError || connStatus) {
            history.replaceState(null, '', location.pathname + location.hash);
          }
        } catch (e) {}
        load();
      });
      function backToWorkflow() {
        try { localStorage.removeItem('brooklynai.returnTo'); } catch (e) {}
        if (returnTo.value) BK.go(returnTo.value);
      }
      async function reconnect(c) {
        busyId.value = c.id;
        try {
          var res = await BrooklynApi.post('/connections/' + c.id + '/reconnect', {});
          if (res && res.redirect_url) { location.href = res.redirect_url; return; }
          BK.toast(BK.t('common.noRedirect'), 'error');
        } catch (err) { BK.toast(errText(err), 'error'); }
        busyId.value = null;
      }
      async function disconnect(c) {
        if (!await BK.confirmDialog({ title: BK.t('conn.disconnectTitle'), body: BK.t('conn.disconnectBody'), okLabel: BK.t('conn.disconnect'), danger: true })) return;
        try { await BrooklynApi.del('/connections/' + c.id); BK.toast(BK.t('conn.disconnected'), 'success'); load(); }
        catch (err) { BK.toast(errText(err), 'error'); }
      }
      function hasCap(cap) { return list.value.some(function (c) { return (c.capabilities || []).indexOf(cap) !== -1; }); }
      onLangReload(load);
      return { loading: loading, error: error, list: list, returnTo: returnTo, busyId: busyId, CONNECT_CAPS: CONNECT_CAPS, backToWorkflow: backToWorkflow, reconnect: reconnect, disconnect: disconnect, hasCap: hasCap, startConnect: BK.startConnect, statusClass: BK.statusClass, statusLabel: BK.statusLabel, capabilityLabel: BK.capabilityLabel, igMeta: BK.igMeta, t: BK.t };
    },
    template:
      '<div>' +
        '<h1 class="text-[26px] font-extrabold tracking-tight">{{ t(\'nav.connections\') }}</h1>' +
        '<p class="mb-6 text-sm text-zinc-500">{{ t(\'conn.subtitle\') }}</p>' +
        '<div v-if="returnTo" class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3">' +
          '<p class="flex-1 text-sm text-emerald-100">{{ t(\'conn.backBanner\') }}</p>' +
          '<button type="button" @click="backToWorkflow" class="rounded-xl bg-emerald-400 px-4 py-2 text-sm font-bold text-zinc-900 hover:bg-emerald-300">{{ t(\'conn.backButton\') }}</button>' +
        '</div>' +
        '<div v-if="error" class="mb-4 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ error }}</div>' +
        '<div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">' +
          '<div v-for="cap in CONNECT_CAPS" :key="cap.key" class="rounded-2xl border border-line bg-panel p-4">' +
            '<div class="flex items-center gap-3"><span class="app-logo-tile grid h-11 w-11 shrink-0 place-items-center rounded-xl"><img :src="igMeta(\'google.\' + cap.key).icon" :alt="cap.label + \' logo\'" class="app-logo"></span><span class="min-w-0"><p class="font-bold">{{ cap.label }}</p><p class="mt-0.5 text-xs text-zinc-500">{{ t(cap.noteKey) }}</p></span></div>' +
            '<button type="button" @click="startConnect(cap.key)" :class="[\'mt-3 w-full rounded-xl py-2 text-sm font-bold\', hasCap(cap.key) ? \'border border-line text-zinc-200 hover:bg-white/5\' : \'bg-accent text-white hover:bg-accent/85\']">{{ hasCap(cap.key) ? t(\'conn.reconnectAdd\') : t(\'conn.connect\') }}</button>' +
          '</div>' +
        '</div>' +
        '<div v-if="loading" class="skel h-40"></div>' +
        '<p v-else-if="!list.length" class="rounded-2xl border border-line bg-panel py-10 text-center text-sm text-zinc-500">{{ t(\'conn.noConnections\') }}</p>' +
        '<div v-else class="space-y-3">' +
          '<div v-for="c in list" :key="c.id" class="flex flex-wrap items-center gap-3 rounded-2xl border border-line bg-panel p-4">' +
            '<span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/5 text-base font-extrabold">{{ (c.email || \'G\').charAt(0).toUpperCase() }}</span>' +
            '<div class="min-w-0 flex-1">' +
              '<p class="truncate font-semibold">{{ c.email || t(\'conn.connectionN\', { id: c.id }) }}</p>' +
              '<p class="mt-0.5 flex flex-wrap gap-1">' +
                '<span v-for="cap in (c.capabilities || [])" :key="cap" class="rounded-full bg-accent/15 px-2 py-0.5 text-[11px] font-bold text-accent2">{{ capabilityLabel(cap) }}</span>' +
                '<span v-if="c.needs_reauth" class="rounded-full bg-red-500/15 px-2 py-0.5 text-[11px] font-bold text-red-300">{{ t(\'conn.needsReconnect\') }}</span>' +
                '<span v-if="c.incomplete" class="rounded-full bg-amber-500/15 px-2 py-0.5 text-[11px] font-bold text-amber-300">{{ t(\'conn.incomplete\') }}</span>' +
              '</p>' +
            '</div>' +
            '<span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(c.status)]">{{ statusLabel(c.status) }}</span>' +
            '<a :href="\'#/connections/\' + c.id" class="rounded-xl border border-line px-3 py-2 text-sm font-semibold hover:bg-white/5">{{ t(\'conn.details\') }}</a>' +
            '<button type="button" :disabled="busyId === c.id" @click="reconnect(c)" class="rounded-xl border border-line px-3 py-2 text-sm font-semibold hover:bg-white/5 disabled:opacity-40">{{ t(\'conn.reconnect\') }}</button>' +
            '<button type="button" @click="disconnect(c)" class="rounded-xl border border-red-500/30 px-3 py-2 text-sm font-semibold text-red-300 hover:bg-red-500/10">{{ t(\'conn.disconnect\') }}</button>' +
          '</div>' +
        '</div>' +
      '</div>',
  };

  Pages.connection = {
    props: { id: { type: String, required: true } },
    setup: function (props) {
      var loading = ref(true), error = ref(''), c = ref(null), busy = ref(false);
      async function loadConnection() {
        try { var res = await BrooklynApi.get('/connections/' + props.id); c.value = dataOf(res); }
        catch (err) { error.value = errText(err); }
        loading.value = false;
      }
      onMounted(loadConnection);
      onLangReload(loadConnection);
      async function reconnect() {
        busy.value = true;
        try {
          var res = await BrooklynApi.post('/connections/' + props.id + '/reconnect', {});
          if (res && res.redirect_url) { location.href = res.redirect_url; return; }
          BK.toast(BK.t('common.noRedirect'), 'error');
        } catch (err) { BK.toast(errText(err), 'error'); }
        busy.value = false;
      }
      async function disconnect() {
        if (!await BK.confirmDialog({ title: BK.t('conn.disconnectTitle'), body: BK.t('conn.disconnectBody'), okLabel: BK.t('conn.disconnect'), danger: true })) return;
        try { await BrooklynApi.del('/connections/' + props.id); BK.toast(BK.t('conn.disconnected'), 'success'); BK.go('#/connections'); }
        catch (err) { BK.toast(errText(err), 'error'); }
      }
      return { loading: loading, error: error, c: c, busy: busy, reconnect: reconnect, disconnect: disconnect, statusClass: BK.statusClass, statusLabel: BK.statusLabel, capabilityLabel: BK.capabilityLabel, fmtDate: BK.fmtDate, t: BK.t };
    },
    template:
      '<div>' +
        '<a href="#/connections" class="text-sm font-semibold text-accent2 hover:underline">{{ t(\'conn.backToConnections\') }}</a>' +
        '<div v-if="error" class="mt-4 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ error }}</div>' +
        '<div v-if="loading" class="skel mt-4 h-56"></div>' +
        '<div v-else-if="c" class="mt-4 rounded-2xl border border-line bg-panel p-6">' +
          '<div class="flex flex-wrap items-center gap-3">' +
            '<span class="grid h-12 w-12 place-items-center rounded-xl bg-white/5 text-lg font-extrabold">{{ (c.email || \'G\').charAt(0).toUpperCase() }}</span>' +
            '<div class="flex-1"><h1 class="text-xl font-extrabold">{{ c.email || t(\'conn.connectionN\', { id: c.id }) }}</h1><p class="text-xs text-zinc-500">{{ c.provider }} · {{ c.external_account_id || \'\' }}</p></div>' +
            '<span :class="[\'rounded-full border px-2.5 py-1 text-xs font-bold\', statusClass(c.status)]">{{ statusLabel(c.status) }}</span>' +
          '</div>' +
          '<dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">' +
            '<div><dt class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'conn.capabilities\') }}</dt><dd class="mt-1 flex flex-wrap gap-1"><span v-for="cap in (c.capabilities || [])" :key="cap" class="rounded-full bg-accent/15 px-2 py-0.5 text-[11px] font-bold text-accent2">{{ capabilityLabel(cap) }}</span><span v-if="!(c.capabilities || []).length" class="text-zinc-500">{{ t(\'common.none\') }}</span></dd></div>' +
            '<div><dt class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'conn.refreshToken\') }}</dt><dd class="mt-1">{{ c.has_refresh_token ? t(\'conn.present\') : t(\'conn.missingRefresh\') }}</dd></div>' +
            '<div><dt class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'conn.tokenExpires\') }}</dt><dd class="mt-1">{{ fmtDate(c.token_expires_at) }}</dd></div>' +
            '<div><dt class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'conn.needsReconnect\') }}</dt><dd class="mt-1">{{ c.needs_reauth ? t(\'conn.yesRejected\') : t(\'common.no\') }}</dd></div>' +
            '<div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'conn.grantedScopes\') }}</dt><dd class="mt-1 flex flex-wrap gap-1"><span v-for="s in (c.scopes || [])" :key="s" class="rounded-md bg-white/5 px-2 py-0.5 font-mono text-[11px] text-zinc-400">{{ s.replace(\'https://www.googleapis.com/auth/\', \'\') }}</span></dd></div>' +
          '</dl>' +
          '<div class="mt-6 flex gap-2">' +
            '<button type="button" :disabled="busy" @click="reconnect" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-bold text-white hover:bg-accent/85 disabled:opacity-40">{{ t(\'conn.reconnect\') }}</button>' +
            '<button type="button" @click="disconnect" class="rounded-xl border border-red-500/30 px-4 py-2.5 text-sm font-semibold text-red-300 hover:bg-red-500/10">{{ t(\'conn.disconnect\') }}</button>' +
          '</div>' +
        '</div>' +
      '</div>',
  };

  /* ---------------- Catalog ---------------- */
  Pages.catalog = {
    setup: function () {
      var loading = ref(true), error = ref(''), integrations = ref([]), open = ref({});
      async function loadCatalog() {
        try {
          integrations.value = await BK.fetchCatalog();
          if (integrations.value.length) open.value[integrations.value[0].integration_key] = true;
        } catch (err) { error.value = errText(err); }
        loading.value = false;
      }
      onMounted(loadCatalog);
      onLangReload(loadCatalog);
      function fieldsOf(node) { return Object.keys(node.config || {}).map(function (k) { return { key: k, def: node.config[k] }; }); }
      return { loading: loading, error: error, integrations: integrations, open: open, fieldsOf: fieldsOf, igMeta: BK.igMeta, capabilityLabel: BK.capabilityLabel, t: BK.t };
    },
    template:
      '<div>' +
        '<h1 class="text-[26px] font-extrabold tracking-tight">{{ t(\'nav.catalog\') }}</h1>' +
        '<p class="mb-6 text-sm text-zinc-500">{{ t(\'catalog.subtitle\') }}</p>' +
        '<div v-if="error" class="mb-4 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ error }}</div>' +
        '<div v-if="loading" class="space-y-3"><div v-for="n in 4" :key="n" class="skel h-24"></div></div>' +
        '<div v-else class="space-y-3">' +
          '<section v-for="ig in integrations" :key="ig.integration_key" class="overflow-hidden rounded-2xl border border-line bg-panel">' +
            '<button type="button" @click="open[ig.integration_key] = !open[ig.integration_key]" class="flex w-full items-center gap-3 px-5 py-4 text-left hover:bg-white/[0.03]">' +
              '<span class="app-logo-tile grid h-11 w-11 shrink-0 place-items-center rounded-xl"><img :src="igMeta(ig.integration_key).icon" :alt="(ig.name || ig.integration_key) + \' logo\'" class="app-logo"></span>' +
              '<span class="min-w-0 flex-1"><span class="block font-bold">{{ ig.name || ig.integration_key }}</span><span class="block truncate text-xs text-zinc-500">{{ t(\'catalog.countsLine\', { t: (ig.triggers || []).length, a: (ig.actions || []).length }) }}<span v-if="ig.capability"> · {{ t(\'catalog.needsCap\', { cap: capabilityLabel(ig.capability) }) }}</span></span></span>' +
              '<span v-if="ig.executable === false" class="rounded-full bg-red-500/15 px-2 py-0.5 text-[11px] font-bold text-red-300">{{ t(\'catalog.notImplemented\') }}</span>' +
              '<svg :class="[\'shrink-0 text-zinc-500 transition-transform\', open[ig.integration_key] ? \'rotate-180\' : \'\']" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>' +
            '</button>' +
            '<div v-if="open[ig.integration_key]" class="border-t border-line px-5 py-4">' +
              '<div class="grid gap-6 lg:grid-cols-2">' +
                '<div>' +
                  '<h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'catalog.triggers\') }}</h3>' +
                  '<p v-if="!(ig.triggers || []).length" class="text-sm text-zinc-500">{{ t(\'catalog.noTriggers\') }}</p>' +
                  '<div v-for="t in (ig.triggers || [])" :key="t.trigger_key" class="mb-2 rounded-xl border border-line bg-ink/40 p-3">' +
                    '<p class="flex flex-wrap items-center gap-2 text-sm font-semibold">{{ t.label || t.trigger_key }}<span v-if="t.executable === false" class="rounded-full bg-red-500/15 px-2 py-0.5 text-[10px] font-bold text-red-300">{{ t(\'catalog.notImplemented\') }}</span><span class="font-mono text-[11px] font-normal text-zinc-500">{{ t.trigger_key }}</span></p>' +
                    '<p v-if="t.description" class="mt-1 text-xs text-zinc-500">{{ t.description }}</p>' +
                    '<p v-if="fieldsOf(t).length" class="mt-2 flex flex-wrap gap-1"><span v-for="f in fieldsOf(t)" :key="f.key" class="rounded-md bg-white/5 px-2 py-0.5 text-[11px] text-zinc-400">{{ f.def.label || f.key }}<span v-if="f.def.required" class="text-red-400"> *</span><span v-if="f.def.picker" class="text-accent2"> · Picker</span></span></p>' +
                  '</div>' +
                '</div>' +
                '<div>' +
                  '<h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-zinc-500">{{ t(\'catalog.actions\') }}</h3>' +
                  '<p v-if="!(ig.actions || []).length" class="text-sm text-zinc-500">{{ t(\'catalog.noActions\') }}</p>' +
                  '<div v-for="a in (ig.actions || [])" :key="a.action_key" class="mb-2 rounded-xl border border-line bg-ink/40 p-3">' +
                    '<p class="flex flex-wrap items-center gap-2 text-sm font-semibold">{{ a.label || a.action_key }}<span v-if="a.executable === false" class="rounded-full bg-red-500/15 px-2 py-0.5 text-[10px] font-bold text-red-300">{{ t(\'catalog.notImplemented\') }}</span><span class="font-mono text-[11px] font-normal text-zinc-500">{{ a.action_key }}</span></p>' +
                    '<p v-if="a.description" class="mt-1 text-xs text-zinc-500">{{ a.description }}</p>' +
                    '<p v-if="fieldsOf(a).length" class="mt-2 flex flex-wrap gap-1"><span v-for="f in fieldsOf(a)" :key="f.key" class="rounded-md bg-white/5 px-2 py-0.5 text-[11px] text-zinc-400">{{ f.def.label || f.key }}<span v-if="f.def.required" class="text-red-400"> *</span><span v-if="f.def.picker" class="text-accent2"> · Picker</span></span></p>' +
                  '</div>' +
                '</div>' +
              '</div>' +
            '</div>' +
          '</section>' +
        '</div>' +
      '</div>',
  };

  /* ---------------- Workflows list ---------------- */
  Pages.workflows = {
    setup: function () {
      var loading = ref(true), error = ref(''), list = ref([]), trashed = ref(false);
      var showNew = ref(false), newName = ref(''), newDesc = ref(''), creating = ref(false), errors = ref({});
      async function load() {
        loading.value = true; error.value = '';
        try {
          var res = await BrooklynApi.get('/workflows' + (trashed.value ? '?trashed=1' : ''));
          list.value = dataOf(res) || [];
        } catch (err) { error.value = errText(err); }
        loading.value = false;
      }
      onMounted(load);
      onLangReload(load);
      async function create() {
        creating.value = true; errors.value = {};
        try {
          var res = await BrooklynApi.post('/workflows', { name: newName.value.trim(), description: newDesc.value || null });
          BK.toast(BK.t('wf.created'), 'success');
          BK.go('#/workflows/' + (dataOf(res) && dataOf(res).id));
        } catch (err) { errors.value = fieldErrMap(err); BK.toast(errText(err), 'error'); }
        creating.value = false;
      }
      async function act(w, kind) {
        try {
          if (kind === 'run') {
            try { sessionStorage.setItem('brooklynai_open_test', String(w.id)); } catch (e) { /* storage unavailable */ }
            BK.go('#/workflows/' + w.id);
          } else if (kind === 'activate') { await BrooklynApi.post('/workflows/' + w.id + '/activate', {}); BK.toast(BK.t('wf.activated'), 'success'); load(); }
          else if (kind === 'pause') { await BrooklynApi.post('/workflows/' + w.id + '/pause', {}); BK.toast(BK.t('wf.paused'), 'success'); load(); }
          else if (kind === 'restore') { await BrooklynApi.post('/workflows/' + w.id + '/restore', {}); BK.toast(BK.t('wf.restored'), 'success'); load(); }
          else if (kind === 'delete') {
            if (!await BK.confirmDialog({ title: BK.t('wf.deleteTitle'), body: BK.t('wf.deleteBody'), okLabel: BK.t('common.delete'), danger: true })) return;
            await BrooklynApi.del('/workflows/' + w.id); BK.toast(BK.t('wf.deleted'), 'success'); load();
          }
        } catch (err) { BK.toast(errText(err), 'error'); }
      }
      return { loading: loading, error: error, list: list, trashed: trashed, showNew: showNew, newName: newName, newDesc: newDesc, creating: creating, errors: errors, load: load, create: create, act: act, statusClass: BK.statusClass, statusLabel: BK.statusLabel, fmtDate: BK.fmtDate, t: BK.t };
    },
    template:
      '<div>' +
        '<div class="mb-6 flex flex-wrap items-end gap-3">' +
          '<div class="flex-1"><h1 class="text-[26px] font-extrabold tracking-tight">{{ t(\'nav.workflows\') }}</h1><p class="text-sm text-zinc-500">{{ t(\'wf.subtitle\') }}</p></div>' +
          '<div class="flex rounded-xl border border-line p-1">' +
            '<button type="button" @click="trashed = false; load()" :class="[\'rounded-lg px-3 py-1.5 text-xs font-bold\', !trashed ? \'bg-accent text-white\' : \'text-zinc-400\']">{{ t(\'wf.activeTab\') }}</button>' +
            '<button type="button" @click="trashed = true; load()" :class="[\'rounded-lg px-3 py-1.5 text-xs font-bold\', trashed ? \'bg-accent text-white\' : \'text-zinc-400\']">{{ t(\'wf.trashed\') }}</button>' +
          '</div>' +
          '<button type="button" @click="showNew = !showNew" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-bold text-white hover:bg-accent/85">{{ t(\'wf.newWorkflow\') }}</button>' +
        '</div>' +
        '<form v-if="showNew" @submit.prevent="create" class="mb-6 rounded-2xl border border-line bg-panel p-5 pop-in">' +
          '<h2 class="mb-3 font-bold">{{ t(\'wf.newWorkflow\') }}</h2>' +
          '<div class="grid gap-3 sm:grid-cols-2">' +
            '<div><label class="mb-1.5 block text-[13px] font-semibold">{{ t(\'wf.name\') }}</label><input v-model="newName" required class="w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60" :placeholder="t(\'wf.namePlaceholder\')"><p v-if="errors.name" class="mt-1 text-xs text-red-300">{{ errors.name }}</p></div>' +
            '<div><label class="mb-1.5 block text-[13px] font-semibold">{{ t(\'wf.description\') }}</label><input v-model="newDesc" class="w-full rounded-xl border border-line bg-ink/60 px-3 py-2.5 text-sm outline-none focus:border-accent/60" :placeholder="t(\'wf.descPlaceholder\')"></div>' +
          '</div>' +
          '<div class="mt-4 flex gap-2"><button type="submit" :disabled="creating" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-bold text-white hover:bg-accent/85 disabled:opacity-50">{{ t(\'wf.createOpen\') }}</button><button type="button" @click="showNew = false" class="rounded-xl border border-line px-4 py-2.5 text-sm font-semibold hover:bg-white/5">{{ t(\'common.cancel\') }}</button></div>' +
        '</form>' +
        '<div v-if="error" class="mb-4 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ error }}</div>' +
        '<div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"><div v-for="n in 6" :key="n" class="skel h-36"></div></div>' +
        '<p v-else-if="!list.length" class="rounded-2xl border border-line bg-panel py-12 text-center text-sm text-zinc-500">{{ trashed ? t(\'wf.noTrashed\') : t(\'wf.noWorkflows\') }}</p>' +
        '<div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">' +
          '<article v-for="w in list" :key="w.id" class="flex flex-col rounded-2xl border border-line bg-panel p-5 transition hover:border-white/20">' +
            '<div class="flex items-start gap-2"><h2 class="min-w-0 flex-1 truncate font-bold">{{ w.name }}</h2><span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(w.status)]">{{ statusLabel(w.status) }}</span></div>' +
            '<p class="mt-1 line-clamp-2 flex-1 text-sm text-zinc-500">{{ w.description || t(\'dash.noDescription\') }}</p>' +
            '<p class="mt-3 text-[11px] text-zinc-600">{{ t(\'wf.updated\', { date: fmtDate(w.updated_at) }) }}</p>' +
            '<div class="mt-4 flex flex-wrap gap-2">' +
              '<template v-if="!trashed">' +
                '<a :href="\'#/workflows/\' + w.id" class="rounded-lg bg-accent px-3 py-1.5 text-xs font-bold text-white hover:bg-accent/85">{{ t(\'wf.openCanvas\') }}</a>' +
                '<button type="button" @click="act(w, \'run\')" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:bg-white/5">{{ t(\'wf.runTest\') }}</button>' +
                '<button v-if="w.status !== \'active\'" type="button" @click="act(w, \'activate\')" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:bg-white/5">{{ t(\'wf.activate\') }}</button>' +
                '<button v-if="w.status === \'active\'" type="button" @click="act(w, \'pause\')" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:bg-white/5">{{ t(\'wf.pause\') }}</button>' +
                '<button type="button" @click="act(w, \'delete\')" class="rounded-lg border border-red-500/30 px-3 py-1.5 text-xs font-semibold text-red-300 hover:bg-red-500/10">{{ t(\'common.delete\') }}</button>' +
              '</template>' +
              '<button v-else type="button" @click="act(w, \'restore\')" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-400">{{ t(\'wf.restore\') }}</button>' +
            '</div>' +
          '</article>' +
        '</div>' +
      '</div>',
  };

  /* ---------------- Executions ---------------- */
  Pages.executions = {
    setup: function () {
      var loading = ref(true), error = ref(''), workflows = ref([]), selected = ref(''), list = ref([]);
      async function loadExecutions() {
        if (!selected.value) { list.value = []; return; }
        loading.value = true;
        try {
          var ex = await BrooklynApi.get('/workflows/' + selected.value + '/executions?limit=50');
          list.value = dataOf(ex) || [];
        } catch (err) { error.value = errText(err); }
        loading.value = false;
      }
      onMounted(async function () {
        try {
          var res = await BrooklynApi.get('/workflows');
          workflows.value = dataOf(res) || [];
          if (workflows.value.length) { selected.value = String(workflows.value[0].id); await loadExecutions(); }
        } catch (err) { error.value = errText(err); }
        loading.value = false;
      });
      onLangReload(loadExecutions);
      return { loading: loading, error: error, workflows: workflows, selected: selected, list: list, loadExecutions: loadExecutions, statusClass: BK.statusClass, statusLabel: BK.statusLabel, fmtDate: BK.fmtDate, t: BK.t };
    },
    template:
      '<div>' +
        '<h1 class="text-[26px] font-extrabold tracking-tight">{{ t(\'nav.executions\') }}</h1>' +
        '<p class="mb-6 text-sm text-zinc-500">{{ t(\'exec.subtitle\') }}</p>' +
        '<div class="mb-5 flex flex-wrap items-center gap-3">' +
          '<select v-model="selected" @change="loadExecutions" class="rounded-xl border border-line bg-panel px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
            '<option value="">{{ t(\'exec.selectWorkflow\') }}</option>' +
            '<option v-for="w in workflows" :key="w.id" :value="w.id">{{ w.name }}</option>' +
          '</select>' +
          '<button type="button" @click="loadExecutions" class="rounded-xl border border-line px-4 py-2.5 text-sm font-semibold hover:bg-white/5">{{ t(\'exec.refresh\') }}</button>' +
        '</div>' +
        '<div v-if="error" class="mb-4 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ error }}</div>' +
        '<div v-if="loading" class="skel h-48"></div>' +
        '<p v-else-if="!list.length" class="rounded-2xl border border-line bg-panel py-10 text-center text-sm text-zinc-500">{{ t(\'exec.noExecutions\') }}</p>' +
        '<div v-else class="overflow-hidden rounded-2xl border border-line bg-panel">' +
          '<a v-for="e in list" :key="e.id" :href="\'#/executions/\' + e.id" class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5 last:border-0 hover:bg-white/[0.03]">' +
            '<span class="font-mono text-sm text-zinc-400">#{{ e.id }}</span>' +
            '<span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(e.status)]">{{ statusLabel(e.status) }}</span>' +
            '<span :class="[\'rounded-full px-2 py-0.5 text-[11px] font-semibold\', e.trigger_source === \'test\' ? \'border border-cyan-500/40 bg-cyan-500/10 font-bold text-cyan-300\' : \'bg-white/5 text-zinc-400\']">{{ statusLabel(e.trigger_source) }}</span>' +
            '<span class="flex-1"></span>' +
            '<span class="text-xs text-zinc-500">{{ fmtDate(e.created_at) }}</span>' +
          '</a>' +
        '</div>' +
      '</div>',
  };

  function flattenPayload(payload) {
    var rows = [];
    function walk(obj, prefix) {
      if (!obj || typeof obj !== 'object') return;
      Object.keys(obj).forEach(function (k) {
        var path = prefix ? prefix + '.' + k : k;
        var v = obj[k];
        if (v && typeof v === 'object' && !Array.isArray(v)) walk(v, path);
        else rows.push({ path: path, value: Array.isArray(v) ? v.join(', ') : (v === null || v === undefined ? '' : String(v)) });
      });
    }
    walk(payload, '');
    return rows;
  }
  function payloadLabel(path) {
    return BK.friendlyLabel('trigger.' + path, null) !== BK.humanizePath('trigger.' + path)
      ? BK.friendlyLabel('trigger.' + path, null)
      : BK.humanizePath('trigger.' + path);
  }

  Pages.execution = {
    props: { id: { type: String, required: true } },
    setup: function (props) {
      var loading = ref(true), error = ref(''), ex = ref(null), showRaw = ref(false);
      async function loadExecution() {
        try { var res = await BrooklynApi.get('/executions/' + props.id); ex.value = dataOf(res); }
        catch (err) { error.value = errText(err); }
        loading.value = false;
      }
      onMounted(loadExecution);
      onLangReload(loadExecution);
      var payloadRows = computed(function () { return ex.value ? flattenPayload(ex.value.trigger_payload || {}) : []; });
      function pretty(v) { try { return JSON.stringify(v, null, 2); } catch (e) { return String(v); } }
      function stepFriendly(step) {
        var out = step.output || {};
        var rows = [];
        if (out.sent !== undefined) rows.push({ label: BK.t('exec.emailSent'), value: out.sent ? BK.t('common.yes') : BK.t('common.no') });
        if (out.message_id) rows.push({ label: BK.t('exec.messageId'), value: out.message_id });
        return rows;
      }
      return { loading: loading, error: error, ex: ex, showRaw: showRaw, payloadRows: payloadRows, pretty: pretty, stepFriendly: stepFriendly, payloadLabel: payloadLabel, statusClass: BK.statusClass, statusLabel: BK.statusLabel, fmtDate: BK.fmtDate, t: BK.t };
    },
    template:
      '<div>' +
        '<a href="#/executions" class="text-sm font-semibold text-accent2 hover:underline">{{ t(\'exec.back\') }}</a>' +
        '<div v-if="error" class="mt-4 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ error }}</div>' +
        '<div v-if="loading" class="skel mt-4 h-64"></div>' +
        '<template v-else-if="ex">' +
          '<div class="mt-4 flex flex-wrap items-center gap-3">' +
            '<h1 class="text-[24px] font-extrabold tracking-tight">{{ t(\'exec.executionN\', { id: ex.id }) }}</h1>' +
            '<span :class="[\'rounded-full border px-2.5 py-1 text-xs font-bold\', statusClass(ex.status)]">{{ statusLabel(ex.status) }}</span>' +
            '<span class="rounded-full bg-white/5 px-2.5 py-1 text-xs font-semibold text-zinc-400">{{ statusLabel(ex.trigger_source) }}</span>' +
            '<span class="flex-1"></span>' +
            '<a :href="\'#/workflows/\' + ex.workflow_id" class="rounded-xl border border-line px-3 py-2 text-sm font-semibold hover:bg-white/5">{{ t(\'exec.openWorkflow\') }}</a>' +
          '</div>' +
          '<p class="mt-1 text-sm text-zinc-500">{{ t(\'exec.started\', { date: fmtDate(ex.created_at) }) }}<span v-if="ex.finished_at"> · {{ t(\'exec.finished\', { date: fmtDate(ex.finished_at) }) }}</span></p>' +
          '<p v-if="ex.error_message" class="mt-3 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ ex.error_message }}</p>' +

          '<section class="mt-6 rounded-2xl border border-line bg-panel p-5">' +
            '<div class="mb-3 flex items-center justify-between"><h2 class="font-bold">{{ t(\'exec.triggerValues\') }}</h2><button type="button" @click="showRaw = !showRaw" class="text-xs font-semibold text-accent2 hover:underline">{{ showRaw ? t(\'exec.showReadable\') : t(\'exec.showRaw\') }}</button></div>' +
            '<p v-if="!payloadRows.length" class="text-sm text-zinc-500">{{ t(\'exec.noPayload\') }}</p>' +
            '<pre v-else-if="showRaw" class="overflow-x-auto rounded-xl bg-ink/70 p-4 font-mono text-xs leading-relaxed text-zinc-300">{{ pretty(ex.trigger_payload) }}</pre>' +
            '<dl v-else class="grid gap-3 sm:grid-cols-2">' +
              '<div v-for="r in payloadRows" :key="r.path" class="rounded-xl bg-ink/50 px-3 py-2.5"><dt class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">{{ payloadLabel(r.path) }}</dt><dd class="mt-0.5 break-words text-sm">{{ r.value || \'—\' }}</dd></div>' +
            '</dl>' +
          '</section>' +

          '<section class="mt-6">' +
            '<h2 class="mb-3 font-bold">{{ t(\'exec.steps\') }}</h2>' +
            '<div class="space-y-3">' +
              '<article v-for="s in (ex.steps || [])" :key="s.id || s.position" class="rounded-2xl border border-line bg-panel p-5">' +
                '<div class="flex flex-wrap items-center gap-2"><span class="rounded-full bg-accent/15 px-2.5 py-1 text-xs font-bold text-accent2">{{ t(\'common.step\') }} {{ s.position }}</span><span :class="[\'rounded-full border px-2 py-0.5 text-[11px] font-bold\', statusClass(s.status)]">{{ statusLabel(s.status) }}</span><span class="text-sm text-zinc-400">{{ s.action_key || \'\' }}</span></div>' +
                '<p v-if="s.error_message" class="mt-3 rounded-xl border border-red-500/40 bg-red-500/10 px-3 py-2 text-sm text-red-200">{{ s.error_message }}</p>' +
                '<div v-if="stepFriendly(s).length" class="mt-3 flex flex-wrap gap-2"><span v-for="r in stepFriendly(s)" :key="r.label" class="rounded-xl bg-ink/50 px-3 py-2 text-sm"><span class="text-zinc-500">{{ r.label }}:</span> <span class="font-semibold">{{ r.value }}</span></span></div>' +
                '<details v-if="s.output" class="mt-3"><summary class="cursor-pointer text-xs font-semibold text-accent2">{{ t(\'exec.rawOutput\') }}</summary><pre class="mt-2 overflow-x-auto rounded-xl bg-ink/70 p-4 font-mono text-xs leading-relaxed text-zinc-300">{{ pretty(s.output) }}</pre></details>' +
              '</article>' +
              '<p v-if="!(ex.steps || []).length" class="text-sm text-zinc-500">{{ t(\'exec.noSteps\') }}</p>' +
            '</div>' +
          '</section>' +
        '</template>' +
      '</div>',
  };

  /* ---------------- API Activity ---------------- */
  Pages.activity = {
    setup: function () {
      var entries = ref(BrooklynApi.readLog()), q = ref(''), openId = ref(null);
      function refresh() { entries.value = BrooklynApi.readLog(); }
      function onActivity() { refresh(); }
      onMounted(function () { document.addEventListener('brooklynai:activity', onActivity); refresh(); });
      onUnmounted(function () { document.removeEventListener('brooklynai:activity', onActivity); });
      var filtered = computed(function () {
        if (!q.value) return entries.value;
        var needle = q.value.toLowerCase();
        return entries.value.filter(function (e) { return (e.method + ' ' + e.path + ' ' + e.status).toLowerCase().indexOf(needle) !== -1; });
      });
      function clear() { BrooklynApi.clearLog(); refresh(); }
      function pretty(v) { try { return JSON.stringify(v, null, 2); } catch (e) { return String(v); } }
      function copyText(text, okMsg) {
        function fallback() {
          var ta = document.createElement('textarea');
          ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
          document.body.appendChild(ta); ta.select();
          try { document.execCommand('copy'); BK.toast(okMsg, 'success'); } catch (e) { BK.toast(BK.t('activity.copyFailed'), 'error'); }
          document.body.removeChild(ta);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(function () { BK.toast(okMsg, 'success'); }, fallback);
        } else fallback();
      }
      function exportPayload(list) {
        return pretty({
          exported_at: new Date().toISOString(),
          api_base: BrooklynApi.apiBase,
          count: list.length,
          note: 'BrooklynAI API Activity export. Secrets were redacted by the API client before logging.',
          entries: list,
        });
      }
      function copyForClaude() {
        if (!filtered.value.length) { BK.toast(BK.t('activity.noCallsCopy'), 'error'); return; }
        copyText(exportPayload(filtered.value), BK.t('activity.copiedCalls', { n: filtered.value.length }));
      }
      function downloadJson() {
        if (!filtered.value.length) { BK.toast(BK.t('activity.noCallsDownload'), 'error'); return; }
        var blob = new Blob([exportPayload(filtered.value)], { type: 'application/json' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'brooklynai-api-activity.json';
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
        BK.toast(BK.t('activity.downloaded'), 'success');
      }
      function copyEntry(e) { copyText(exportPayload([e]), BK.t('activity.copiedOne')); }
      return { entries: entries, q: q, openId: openId, filtered: filtered, clear: clear, pretty: pretty, fmtTime: BK.fmtTime, copyForClaude: copyForClaude, downloadJson: downloadJson, copyEntry: copyEntry, t: BK.t };
    },
    template:
      '<div>' +
        '<div class="mb-6 flex flex-wrap items-end gap-3">' +
          '<div class="flex-1"><h1 class="text-[26px] font-extrabold tracking-tight">{{ t(\'nav.activity\') }}</h1><p class="text-sm text-zinc-500">{{ t(\'activity.subtitle\') }}</p></div>' +
          '<input v-model="q" type="text" :placeholder="t(\'activity.filterPlaceholder\')" class="w-64 rounded-xl border border-line bg-panel px-3 py-2.5 text-sm outline-none focus:border-accent/60">' +
          '<button type="button" @click="copyForClaude" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-bold text-white hover:bg-accent/85">{{ t(\'activity.copyForClaude\') }}</button>' +
          '<button type="button" @click="downloadJson" class="rounded-xl border border-line px-4 py-2.5 text-sm font-semibold hover:bg-white/5">{{ t(\'activity.downloadJson\') }}</button>' +
          '<button type="button" @click="clear" class="rounded-xl border border-line px-4 py-2.5 text-sm font-semibold hover:bg-white/5">{{ t(\'activity.clear\') }}</button>' +
        '</div>' +
        '<p v-if="!filtered.length" class="rounded-2xl border border-line bg-panel py-10 text-center text-sm text-zinc-500">{{ t(\'activity.noCalls\') }}</p>' +
        '<div v-else class="space-y-2">' +
          '<article v-for="e in filtered" :key="e.id" class="overflow-hidden rounded-xl border border-line bg-panel">' +
            '<button type="button" @click="openId = openId === e.id ? null : e.id" class="flex w-full flex-wrap items-center gap-2 px-4 py-3 text-left hover:bg-white/[0.03]">' +
              '<span :class="[\'rounded-md px-2 py-0.5 font-mono text-[11px] font-bold\', e.method === \'GET\' ? \'bg-sky-500/15 text-sky-300\' : e.method === \'DELETE\' ? \'bg-red-500/15 text-red-300\' : \'bg-violet-500/15 text-violet-300\']">{{ e.method }}</span>' +
              '<span class="min-w-0 flex-1 truncate font-mono text-[13px]">{{ e.path }}</span>' +
              '<span :class="[\'rounded-full px-2 py-0.5 text-[11px] font-bold\', e.ok ? \'bg-emerald-500/15 text-emerald-300\' : \'bg-red-500/15 text-red-300\']">{{ e.status || \'ERR\' }}</span>' +
              '<span class="text-[11px] text-zinc-500">{{ e.durationMs }}ms · {{ fmtTime(e.ts) }}</span>' +
              '<span role="button" :title="t(\'activity.copyTitle\')" @click.stop="copyEntry(e)" class="rounded-lg border border-line px-2 py-1 text-[11px] font-bold text-zinc-300 hover:bg-white/10">{{ t(\'activity.copy\') }}</span>' +
            '</button>' +
            '<div v-if="openId === e.id" class="grid gap-3 border-t border-line p-4 lg:grid-cols-2">' +
              '<div><p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-zinc-500">{{ t(\'activity.request\') }}</p><pre class="overflow-x-auto rounded-xl bg-ink/70 p-3 font-mono text-[11px] leading-relaxed text-zinc-300">{{ pretty(e.request) }}</pre></div>' +
              '<div><p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-zinc-500">{{ t(\'activity.response\') }}</p><pre class="overflow-x-auto rounded-xl bg-ink/70 p-3 font-mono text-[11px] leading-relaxed text-zinc-300">{{ pretty(e.response) }}</pre></div>' +
            '</div>' +
          '</article>' +
        '</div>' +
      '</div>',
  };
})();
