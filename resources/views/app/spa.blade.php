<!DOCTYPE html>
<html lang="en" class="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BrooklynAI</title>
    <link rel="icon"
        href="data:image/png;base64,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">
    <script>
        // Apply the saved UI language before first paint (spa-core owns switching).
        try {
            var bkLang = localStorage.getItem('brooklynai_lang');
            if (bkLang === 'ar') {
                document.documentElement.lang = 'ar';
                document.documentElement.dir = 'rtl';
            }
        } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Kufi+Arabic:wght@400;600;700&family=JetBrains+Mono:wght@400;600&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'Noto Kufi Arabic', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                    },
                    colors: {
                        ink: '#07101f',
                        panel: '#0d1526',
                        panel2: '#111c31',
                        line: 'rgba(148,197,255,0.14)',
                        accent: '#ff3b57',
                        accent2: '#ff7a8a',
                        route: '#22d3ee',
                    },
                    boxShadow: {
                        node: '0 10px 30px rgba(0,0,0,0.45), 0 2px 8px rgba(0,0,0,0.35)',
                        pop: '0 18px 50px rgba(0,0,0,0.55)',
                    },
                },
            },
        };
    </script>
    <link rel="stylesheet" href="{{ asset('brooklynai/css/spa.css') }}">
    <script>
        // Centralised API config — rendered from config('frontend'), never hardcoded in JS.
        window.BROOKLYNAI = {
            apiBaseUrl: @json(config('frontend.api_base_url')),
            appUrl: @json(config('frontend.app_url')),
        };
        @if (empty(config('frontend.api_base_url')))
            console.error(
                'BrooklynAI frontend is misconfigured: FRONTEND_API_BASE_URL is empty and APP_URL is unset outside local.'
            );
        @endif
    </script>
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
    <script src="{{ asset('brooklynai/js/api.js') }}" defer></script>
    <script src="{{ asset('brooklynai/js/spa-core.js') }}" defer></script>
    <script src="{{ asset('brooklynai/js/spa-pages.js') }}" defer></script>
    <script src="{{ asset('brooklynai/js/spa-editor.js') }}" defer></script>
</head>

</div>
</div>
<script>
    try {
        if (localStorage.getItem('brooklynai_lang') === 'ar') document.getElementById('bk-boot-title').textContent =
            'جارٍ تحميل BrooklynAI…';
    } catch (e) {}
</script>
</body>

<body class="bg-ink text-zinc-100 font-sans antialiased">
    <div id="app">
        <div class="min-h-screen grid place-items-center">
            <div class="text-center">
                <div
                    class="mx-auto mb-4 h-14 w-14 rounded-2xl bg-white grid place-items-center shadow-pop overflow-hidden">
                    <img src="data:image/png;base64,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"
                        alt="BrooklynAI logo" class="h-11 w-11 object-contain">
                </div>
                <div class="route-loader" role="status" aria-live="polite">
                    <div class="rl-title" id="bk-boot-title">Loading BrooklynAI…</div>
                    <div class="rl-track" aria-hidden="true"><span class="rl-line"></span><span class="rl-fill"
                            style="width:100%"></span><span class="rl-dot"></span><span class="rl-station done"
                            style="left:0%"></span><span class="rl-station active" style="left:50%"></span><span
                            class="rl-station" style="left:100%"></span></div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
