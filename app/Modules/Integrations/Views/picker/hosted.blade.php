<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ \App\Modules\Integrations\Core\ValueObjects\PickerResourceType::title($resourceType ?? 'drive_file') }} ·
        BrooklynAI</title>
    <link rel="icon"
        href="data:image/png;base64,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">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 28px 18px;
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #eef4ff;
            background:
                radial-gradient(circle at 12% 8%, rgba(255, 59, 87, .22), transparent 26rem),
                radial-gradient(circle at 88% 92%, rgba(34, 211, 238, .18), transparent 28rem),
                repeating-linear-gradient(45deg, rgba(148, 197, 255, .05) 0 1px, transparent 1px 34px),
                repeating-linear-gradient(-45deg, rgba(255, 255, 255, .03) 0 1px, transparent 1px 34px),
                linear-gradient(180deg, #07101f, #050914);
        }

        .card {
            width: min(540px, 100%);
            border: 1px solid rgba(148, 197, 255, .18);
            border-radius: 26px;
            background: linear-gradient(155deg, rgba(17, 28, 49, .96), rgba(8, 15, 29, .96));
            box-shadow: 0 28px 70px rgba(0, 0, 0, .52), inset 0 1px 0 rgba(255, 255, 255, .06);
            padding: 32px;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 4px;
            background: linear-gradient(90deg, #ff3b57, #22d3ee);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }

        .logo-tile {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #fff;
            display: grid;
            place-items: center;
            overflow: hidden;
            box-shadow: 0 12px 28px rgba(0, 0, 0, .35);
        }

        .logo-tile img {
            width: 38px;
            height: 38px;
            object-fit: contain;
        }

        .brand strong {
            display: block;
            font-size: 16px;
            letter-spacing: -.01em;
        }

        .brand span {
            display: block;
            margin-top: 2px;
            font-size: 12px;
            color: #8fa3bf;
        }

        h1 {
            margin: 0;
            font-size: 26px;
            line-height: 1.15;
            letter-spacing: -.03em;
        }

        .lead {
            margin: 10px 0 20px;
            color: #a9b8cf;
            font-size: 14px;
            line-height: 1.6;
        }

        .steps {
            display: grid;
            gap: 10px;
            margin: 0 0 22px;
            padding: 0;
            list-style: none;
        }

        .steps li {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            border: 1px solid rgba(148, 197, 255, .12);
            background: rgba(255, 255, 255, .035);
            border-radius: 16px;
            padding: 11px 12px;
            color: #c7d4ea;
            font-size: 13px;
            line-height: 1.45;
        }

        .num {
            flex: 0 0 auto;
            width: 22px;
            height: 22px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: rgba(34, 211, 238, .14);
            color: #a5f3fc;
            border: 1px solid rgba(34, 211, 238, .35);
            font-size: 12px;
            font-weight: 800;
        }

        button {
            width: 100%;
            border: 0;
            border-radius: 16px;
            padding: 14px 18px;
            background: linear-gradient(90deg, #ff3b57, #ff5c72);
            color: #fff;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 16px 34px rgba(255, 59, 87, .25);
            transition: transform .16s ease, filter .16s ease, opacity .16s ease;
        }

        button:hover:not(:disabled) {
            transform: translateY(-1px);
            filter: brightness(1.05);
        }

        button:disabled {
            opacity: .55;
            cursor: not-allowed;
            box-shadow: none;
        }

        .status {
            margin-top: 14px;
            min-height: 20px;
            color: #8fa3bf;
            font-size: 13px;
            text-align: center;
        }

        .error {
            display: none;
            margin-top: 14px;
            border: 1px solid rgba(248, 113, 113, .35);
            background: rgba(239, 68, 68, .10);
            color: #fecaca;
            border-radius: 14px;
            padding: 12px;
            font-size: 13px;
            line-height: 1.5;
        }

        .fineprint {
            margin-top: 16px;
            color: #6f829f;
            font-size: 12px;
            line-height: 1.55;
            text-align: center;
        }

        .spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            margin-right: 8px;
            vertical-align: -2px;
            border-radius: 999px;
            border: 2px solid rgba(255, 255, 255, .3);
            border-top-color: #fff;
            animation: spin .7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .spinner {
                animation: none;
            }

            button {
                transition: none;
            }
        }
    </style>
</head>

<body>
    {{-- @php
        $frontendUrl = config('app.frontend_url');

        if (empty($frontendUrl) || !is_string($frontendUrl)) {
            throw new \RuntimeException('FRONTEND_URL is not configured.');
        }

        $url = trim($frontendUrl);

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException('FRONTEND_URL must be a valid absolute URL.');
        }

        $parts = parse_url($url);

        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            throw new \RuntimeException('FRONTEND_URL must be a valid absolute URL.');
        }

        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new \RuntimeException('FRONTEND_URL must use HTTP or HTTPS scheme.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \RuntimeException('FRONTEND_URL must not contain credentials.');
        }

        if (isset($parts['query']) || isset($parts['fragment'])) {
            throw new \RuntimeException('FRONTEND_URL must not contain query strings or fragments.');
        }

        // Allow no path or exactly "/" only. This catches malformed origins like "//"
        if (isset($parts['path']) && $parts['path'] !== '/' && $parts['path'] !== '') {
            throw new \RuntimeException('FRONTEND_URL must not contain a path.');
        }

        if (app()->environment('production') && strtolower($parts['scheme']) !== 'https') {
            throw new \RuntimeException('FRONTEND_URL must use HTTPS in production.');
        }

        $expectedOrigin = strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $pickerTitle = \App\Modules\Integrations\Core\ValueObjects\PickerResourceType::title($resourceType ?? 'drive_file');
    @endphp --}}
    @php
        // $expectedOrigin is computed and strictly validated by
        // PickerHostedController from the session platform
        // (web -> FRONTEND_URL origin, spa -> APP_URL origin).
        // The page postMessages to that origin and no other.
        $pickerTitle = \App\Modules\Integrations\Core\ValueObjects\PickerResourceType::title(
            $resourceType ?? 'drive_file',
        );
    @endphp

    <main class="card">
        <div class="brand">
            <span class="logo-tile"><img
                    src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACgAAAAoCAIAAAADnC86AAAACXBIWXMAAA7EAAAOxAGVKw4bAAAEyGlUWHRYTUw6Y29tLmFkb2JlLnhtcAAAAAAAPD94cGFja2V0IGJlZ2luPSfvu78nIGlkPSdXNU0wTXBDZWhpSHpyZVN6TlRjemtjOWQnPz4KPHg6eG1wbWV0YSB4bWxuczp4PSdhZG9iZTpuczptZXRhLyc+CjxyZGY6UkRGIHhtbG5zOnJkZj0naHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyc+CgogPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9JycKICB4bWxuczpBdHRyaWI9J2h0dHA6Ly9ucy5hdHRyaWJ1dGlvbi5jb20vYWRzLzEuMC8nPgogIDxBdHRyaWI6QWRzPgogICA8cmRmOlNlcT4KICAgIDxyZGY6bGkgcmRmOnBhcnNlVHlwZT0nUmVzb3VyY2UnPgogICAgIDxBdHRyaWI6Q3JlYXRlZD4yMDI1LTEwLTE3PC9BdHRyaWI6Q3JlYXRlZD4KICAgICA8QXR0cmliOkV4dElkPmZlZGRjNzNiLTk4ODYtNDZjYi04MDc5LTM4YzFkZjAzYTU0NDwvQXR0cmliOkV4dElkPgogICAgIDxBdHRyaWI6RmJJZD41MjUyNjU5MTQxNzk1ODA8L0F0dHJpYjpGYklkPgogICAgIDxBdHRyaWI6VG91Y2hUeXBlPjI8L0F0dHJpYjpUb3VjaFR5cGU+CiAgICA8L3JkZjpsaT4KICAgPC9yZGY6U2VxPgogIDwvQXR0cmliOkFkcz4KIDwvcmRmOkRlc2NyaXB0aW9uPgoKIDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PScnCiAgeG1sbnM6ZGM9J2h0dHA6Ly9wdXJsLm9yZy9kYy9lbGVtZW50cy8xLjEvJz4KICA8ZGM6dGl0bGU+CiAgIDxyZGY6QWx0PgogICAgPHJkZjpsaSB4bWw6bGFuZz0neC1kZWZhdWx0Jz7Yqti12YXZitmFINio2K/ZiNmGINi52YbZiNin2YYgLSAxPC9yZGY6bGk+CiAgIDwvcmRmOkFsdD4KICA8L2RjOnRpdGxlPgogPC9yZGY6RGVzY3JpcHRpb24+CgogPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9JycKICB4bWxuczpwZGY9J2h0dHA6Ly9ucy5hZG9iZS5jb20vcGRmLzEuMy8nPgogIDxwZGY6QXV0aG9yPkdlaGFkIFNhZWQ8L3BkZjpBdXRob3I+CiA8L3JkZjpEZXNjcmlwdGlvbj4KCiA8cmRmOkRlc2NyaXB0aW9uIHJkZjphYm91dD0nJwogIHhtbG5zOnhtcD0naHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wLyc+CiAgPHhtcDpDcmVhdG9yVG9vbD5DYW52YSAoUmVuZGVyZXIpIGRvYz1EQUcxbFQtaUVNUSB1c2VyPVVBRmdxLUpDYnRjIGJyYW5kPUJBRmdxM3RxMVdFIHRlbXBsYXRlPTwveG1wOkNyZWF0b3JUb29sPgogPC9yZGY6RGVzY3JpcHRpb24+CjwvcmRmOlJERj4KPC94OnhtcG1ldGE+Cjw/eHBhY2tldCBlbmQ9J3InPz4VybxpAAAEA0lEQVR4nO2YX0xbVRzHf7/bS0txlLL+T/eHxIUwx59t6FgVBizbGiPjYZk4Eh8Wt/jsg28+GPVJoyFZYkyQRDOnLzp9ANnimGWDFjYkYVkGC2GwMsHSdi20q6W0vT8f2p57Ka20bGaJ6X0633N+53zO/X17f+ekSETwPB7uuVAL4AK4AP5fgPnNQ4jCLo930L666BZiMQDgeJnCqNc2W0rMRkDMMokWfuoLzc4npEKvrTjbIQ3eBEzx+N33P5776iJFYwDriivy/K53ztRd+IQrKspInv/usvvXgYQqO1BdcbZDOv5v4HgkcuvUefdVG2Qq5xSNObsvhaYfWHovykqUWTaedfGsHhPR1Edd7iuZqWxdj21k8sPPt3DSZAWHF1yzF3pEjSDXa9QN+9UN++UGLYndMPflN6uLrmcEJnr0/c9CeJUtv/vdt63OsRZHb4uj1zo7aj7TzmKF1bWZrq8hz5fODCZBcPb8wJLMFSuqP/1AppADIiDKlMUHe77gFHIW7+q/nm+2M4MjnsehBw+ZNLaf4Eu3SQNkymLN0deYDN2fCc3NPwOw+/owYmoIQX2wJu1rRURT2zFgvcj5HH88LZiI3NduSjxDvbV1Y6HQNB6Szln67UZe2c4ARgD/yDiTCoNWXbt3Y5iqukq5eyeTXpsjcw3LHfxk1ik1uNxSn+1VNI2vsHbE5Xny8NFTgIm8N0bEPCMarC2YqSAjgKapQbSAhMUf+3L/qNLBBOC/NSFWKxI0Rw5nnopoOnlcAobA3ancTd4AjscXLvcxKTfqtr1YkRwiAiIgYplX6DQKk44Fu/oGhLXoFsHhP/+K+QNMGt84zvEyAIj9HbZbO/uNdf3GuqHmU9GVIAAAx+3oEEtYbCUYnJzeCpiIFn+5Ip4pCKqaqkQzODntHRha8/jWPD7f8Jh3aBQAEFFdXyvOR/QMOnK0Of2NfSPjosGczPxmW8JFigvrtpiS2tZXgZel9i0sXR3M0eb1YCKffYwp5U6T0mRItGUvlAArVAh8WWkyxqhX7atMdePK+J3cuOsvAssT9yIud3IPALqjjSQIyHEAoNpXWdf92fLtCQBQ1VTpjlhYWPnhlwN3phIy6l/xDt/WNTXkB/aPigULEXTHmhJUAEDEinOdcK6TSdYwvN7q7L6UtJbAa7PrpNV0UzARLV27yQwmou2WemloxjICANrGQ9I7zmP7WC42ix5TLOb93c5k6UuVJbvMOawARWpVaerHDwBemyMWCOYBDtyfEULhxFEPHGqbLTkWfUQ0n24DDhNzURCWJ+6xsWQnpC8mpprj+QPfdjFZVrs32515I9n8VrtSkh6Fdjsi7nnv/I6Ok4keeXlZ+qTCXxEF8H/1/ANCNYqv8Hu+pQAAAABJRU5ErkJggg=="
                    alt="BrooklynAI logo"></span>
            <span><strong>BrooklynAI</strong><span>Secure Google file selection</span></span>
        </div>

        <h1>{{ $pickerTitle }}</h1>
        <p class="lead">Choose the file BrooklynAI may use in this workflow. BrooklynAI only receives access to the
            specific file you select.</p>

        <ol class="steps">
            <li><span class="num">1</span><span>Open Google Picker and approve the Google sign-in if asked.</span>
            </li>
            <li><span class="num">2</span><span>Your files open in a clean list first — no search needed. Shared
                    drives are available as a second view.</span></li>
            <li><span class="num">3</span><span>Select one file. This window verifies it and returns you to the
                    workflow.</span></li>
        </ol>

        <button id="pickBtn" disabled><span class="spinner"></span>Loading Google APIs...</button>
        <div id="statusMessage" class="status">Preparing secure Picker…</div>
        <div id="errorMessage" class="error"></div>
        <p class="fineprint">Scope stays <strong>drive.file</strong>: selecting a file grants BrooklynAI access to that
            file only.</p>
    </main>

    <script>
        const STATE = {{ Js::from($state) }};
        const CLIENT_ID = {{ Js::from($clientId) }};
        const API_KEY = {{ Js::from($apiKey) }};
        const PROJECT_NUMBER = {{ Js::from($projectNumber) }};
        const PICKER_TITLE = {{ Js::from($pickerTitle) }};

        const TRUSTED_ORIGIN = {{ Js::from($expectedOrigin) }};
        const COMPLETE_URL = {{ Js::from(url('/api/picker/complete')) }};

        // Resource type requested for this session ('drive_file' by
        // default). Selects the native Picker view for that type
        // (FORMS / SPREADSHEETS / FOLDERS / DOCS); the server
        // re-validates the verified file's MIME type in
        // /api/picker/complete, so the UI filter is only a convenience.
        const RESOURCE_TYPE = {{ Js::from($resourceType ?? 'drive_file') }};
        const RESOURCE_MIME_TYPES = {
            spreadsheet: 'application/vnd.google-apps.spreadsheet',
            form: 'application/vnd.google-apps.form',
            folder: 'application/vnd.google-apps.folder',
        };
        const RESOURCE_MIME_TYPE = RESOURCE_MIME_TYPES[RESOURCE_TYPE] || null;

        let tokenClient;
        let gisReady = false;
        let pickerReady = false;
        let isSubmitting = false; // Prevents duplicate terminal requests

        const pickBtn = document.getElementById('pickBtn');
        const errorMessage = document.getElementById('errorMessage');
        const statusMessage = document.getElementById('statusMessage');

        function setStatus(text) {
            if (statusMessage) statusMessage.textContent = text;
        }

        function loadScript(src) {
            return new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = src;
                script.onload = resolve;
                script.onerror = () => reject(new Error(`Failed to load ${src}`));
                document.head.appendChild(script);
            });
        }

        async function initGoogleApis() {
            try {
                await Promise.all([
                    loadScript('https://accounts.google.com/gsi/client').then(() => {
                        tokenClient = google.accounts.oauth2.initTokenClient({
                            client_id: CLIENT_ID,
                            scope: 'https://www.googleapis.com/auth/drive.file',
                            ux_mode: 'popup',
                            callback: (tokenResponse) => {
                                if (tokenResponse && tokenResponse.access_token) {
                                    openPicker(tokenResponse.access_token);
                                } else {
                                    notifyBackendError('consent_denied');
                                }
                            },
                            error_callback: () => {
                                notifyBackendError('consent_denied');
                            }
                        });
                        gisReady = true;
                    }),
                    loadScript('https://apis.google.com/js/api.js').then(() => {
                        return new Promise((resolve) => {
                            gapi.load('picker', () => {
                                pickerReady = true;
                                resolve();
                            });
                        });
                    })
                ]);

                if (gisReady && pickerReady) {
                    pickBtn.disabled = false;
                    pickBtn.textContent = "Open Google Picker";
                    setStatus('Ready. Your Drive files will open first; Shared drives are also available.');
                }
            } catch (error) {
                errorMessage.textContent = "Failed to load Google APIs. Please check your network connection.";
                errorMessage.style.display = 'block';
                setStatus('Google APIs could not load.');
                pickBtn.textContent = "Reload Page";
                pickBtn.disabled = false;
                pickBtn.onclick = () => window.location.reload();
            }
        }

        window.addEventListener('DOMContentLoaded', initGoogleApis);

        pickBtn.onclick = () => {
            pickBtn.disabled = true;
            pickBtn.innerHTML = '<span class="spinner"></span>Opening Google sign-in...';
            errorMessage.style.display = 'none';
            setStatus('Opening secure Google Picker…');

            if (!tokenClient) {
                notifyBackendError('picker_error');
                return;
            }

            try {
                tokenClient.requestAccessToken({
                    prompt: 'consent'
                });
            } catch (e) {
                notifyBackendError('picker_error');
            }
        };

        function buildDocsView(enableDrives) {
            const VIEW_IDS = {
                form: google.picker.ViewId.FORMS,
                spreadsheet: google.picker.ViewId.SPREADSHEETS,
                folder: google.picker.ViewId.FOLDERS,
            };
            const view = new google.picker.DocsView(VIEW_IDS[RESOURCE_TYPE] || google.picker.ViewId.DOCS);

            // Browse-first fix: do NOT call setOwnedByMe() on the main
            // view. Google documents that leaving it unset displays all
            // documents, including shared documents, and warns not to
            // combine setOwnedByMe with setEnableDrives. The previous
            // combination (setEnableDrives(true) + setOwnedByMe(false)
            // on the only view) made Picker open on Shared drives and
            // look empty until search. The main view below is the
            // all-files/My Drive view; shared drives are a second view.
            view.setIncludeFolders(true);
            view.setSelectFolderEnabled(RESOURCE_TYPE === 'folder');
            if (enableDrives) {
                view.setEnableDrives(true);
            }
            if (RESOURCE_MIME_TYPE) {
                view.setMimeTypes(RESOURCE_TYPE === 'folder' ? RESOURCE_MIME_TYPE : RESOURCE_MIME_TYPE +
                    ',application/vnd.google-apps.folder');
            }
            if (google.picker.DocsViewMode) {
                view.setMode(google.picker.DocsViewMode.LIST);
            }
            return view;
        }

        function openPicker(accessToken) {
            if (!pickerReady || !accessToken) {
                notifyBackendError('picker_error');
                return;
            }

            try {
                setStatus('Choose a file in Google Picker…');
                const builder = new google.picker.PickerBuilder()
                    .setDeveloperKey(API_KEY)
                    .setAppId(PROJECT_NUMBER)
                    .setOAuthToken(accessToken)
                    .addView(buildDocsView(false))
                    .addView(buildDocsView(true))
                    .setCallback(pickerCallback);
                if (builder.setTitle) {
                    builder.setTitle(PICKER_TITLE);
                }
                if (builder.setLocale) {
                    builder.setLocale('en');
                }
                if (builder.setSize) {
                    builder.setSize(
                        Math.min(Math.max(window.innerWidth - 24, 760), 1180),
                        Math.min(Math.max(window.innerHeight - 24, 540), 800)
                    );
                }
                const picker = builder.build();

                picker.setVisible(true);
            } catch (e) {
                notifyBackendError('picker_error');
            }
        }

        function pickerCallback(data) {
            if (data.action === google.picker.Action.PICKED) {
                if (data.docs && data.docs.length > 0 && data.docs[0].id) {
                    completePick(data.docs[0].id);
                } else {
                    notifyBackendError('picker_error');
                }
            } else if (data.action === google.picker.Action.CANCEL) {
                notifyBackendError('picker_cancelled');
            }
        }

        function completePick(fileId) {
            if (isSubmitting) return;
            isSubmitting = true;

            pickBtn.innerHTML = '<span class="spinner"></span>Verifying selection...';
            setStatus('Verifying the selected file with BrooklynAI…');

            fetch(COMPLETE_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        state: STATE,
                        file_id: fileId
                    })
                })
                .then(async response => {
                    const data = await response.json();
                    if (response.ok && data.status === 'ok') {
                        const result = {
                            type: 'brooklynai.picker.result',
                            status: 'ok',
                            ticket: data.ticket,
                            file: data.file,
                            ts: Date.now()
                        };
                        try {
                            localStorage.setItem('brooklynai.picker.result', JSON.stringify(result));
                        } catch (e) {}
                        if (window.opener) {
                            pickBtn.textContent = "Selection verified. Returning...";
                            setStatus('Selection verified. Returning to your workflow…');
                            window.opener.postMessage(result, TRUSTED_ORIGIN);
                            setTimeout(() => window.opener.postMessage(result, TRUSTED_ORIGIN), 300);
                            setTimeout(() => window.close(), 700);
                        } else {
                            document.body.innerHTML =
                                '<main class="card"><div class="brand"><span class="logo-tile"><img src="data:image/png;base64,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" alt="BrooklynAI logo"></span><span><strong>BrooklynAI</strong><span>Selection verified</span></span></div><h1>Success</h1><p class="lead">You can close this window now and return to BrooklynAI.</p></main>';
                        }
                    } else {
                        handleError(data.error || 'verification_failed');
                    }
                })
                .catch(() => {
                    handleError('network_error');
                });
        }

        function notifyBackendError(code) {
            if (isSubmitting) return;
            isSubmitting = true;

            fetch(COMPLETE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    state: STATE,
                    error: code
                })
            }).finally(() => {
                handleError(code);
            });
        }

        function handleError(code) {
            errorMessage.textContent = "Selection failed or cancelled (" + code +
                "). Please close this window, return to the BrooklynAI application, and start a new file-selection flow.";
            errorMessage.style.display = 'block';
            setStatus('Selection was not completed.');

            pickBtn.textContent = "Close Window";
            pickBtn.disabled = false;
            pickBtn.onclick = () => window.close();

            const result = {
                type: 'brooklynai.picker.result',
                status: 'failed',
                error: code,
                ts: Date.now()
            };
            try {
                localStorage.setItem('brooklynai.picker.result', JSON.stringify(result));
            } catch (e) {}
            if (window.opener) {
                window.opener.postMessage(result, TRUSTED_ORIGIN);
            }
        }
    </script>
</body>

</html>
