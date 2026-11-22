<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select a Drive File</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; text-align: center; padding: 50px; color: #333; background-color: #f9f9f9; }
        .container { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); display: inline-block; max-width: 400px; }
        h1 { font-size: 20px; margin-bottom: 10px; }
        p { color: #666; font-size: 14px; margin-bottom: 30px; }
        button { padding: 12px 24px; background-color: #1a73e8; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; font-weight: 500; transition: background 0.3s; }
        button:hover { background-color: #1557b0; }
        button:disabled { background-color: #ccc; cursor: not-allowed; }
        .error { color: #d93025; margin-top: 20px; font-size: 14px; display: none; }
    </style>
</head>
<body>
    @php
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
    @endphp

    <div class="container">
        <h1>Select a File from Google Drive</h1>
        <p>BrooklynAI will only be able to see the specific file you select.</p>

        <button id="pickBtn" disabled>Loading Google APIs...</button>

        <div id="errorMessage" class="error"></div>
    </div>

    <script>
        const STATE = {{ Js::from($state) }};
        const CLIENT_ID = {{ Js::from($clientId) }};
        const API_KEY = {{ Js::from($apiKey) }};
        const PROJECT_NUMBER = {{ Js::from($projectNumber) }};

        const TRUSTED_ORIGIN = {{ Js::from($expectedOrigin) }};
        const COMPLETE_URL = {{ Js::from(url('/api/picker/complete')) }};

        let tokenClient;
        let gisReady = false;
        let pickerReady = false;
        let isSubmitting = false; // Prevents duplicate terminal requests

        const pickBtn = document.getElementById('pickBtn');
        const errorMessage = document.getElementById('errorMessage');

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
                }
            } catch (error) {
                errorMessage.textContent = "Failed to load Google APIs. Please check your network connection.";
                errorMessage.style.display = 'block';
                pickBtn.textContent = "Reload Page";
                pickBtn.disabled = false;
                pickBtn.onclick = () => window.location.reload();
            }
        }

        window.addEventListener('DOMContentLoaded', initGoogleApis);

        pickBtn.onclick = () => {
            pickBtn.disabled = true;
            pickBtn.textContent = "Opening...";
            errorMessage.style.display = 'none';

            if (!tokenClient) {
                notifyBackendError('picker_error');
                return;
            }

            try {
                tokenClient.requestAccessToken({ prompt: 'consent' });
            } catch (e) {
                notifyBackendError('picker_error');
            }
        };

        function openPicker(accessToken) {
            if (!pickerReady || !accessToken) {
                notifyBackendError('picker_error');
                return;
            }

            try {
                const view = new google.picker.DocsView(google.picker.ViewId.DOCS);
                view.setEnableDrives(true);

                const picker = new google.picker.PickerBuilder()
                    .enableFeature(google.picker.Feature.NAV_HIDDEN)
                    .setDeveloperKey(API_KEY)
                    .setAppId(PROJECT_NUMBER)
                    .setOAuthToken(accessToken)
                    .addView(view)
                    .setCallback(pickerCallback)
                    .build();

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

            pickBtn.textContent = "Verifying...";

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
                    if (window.opener) {
                        window.opener.postMessage({
                            type: 'brooklynai.picker.result',
                            status: 'ok',
                            ticket: data.ticket,
                            file: data.file
                        }, TRUSTED_ORIGIN);
                        window.close();
                    } else {
                        document.body.innerHTML = '<h1>Success</h1><p>You can close this window now.</p>';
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
            errorMessage.textContent = "Selection failed or cancelled (" + code + "). Please close this window, return to the BrooklynAI application, and start a new file-selection flow.";
            errorMessage.style.display = 'block';

            pickBtn.textContent = "Close Window";
            pickBtn.disabled = false;
            pickBtn.onclick = () => window.close();

            if (window.opener) {
                window.opener.postMessage({
                    type: 'brooklynai.picker.result',
                    status: 'failed',
                    error: code
                }, TRUSTED_ORIGIN);
            }
        }
    </script>
</body>
</html>
