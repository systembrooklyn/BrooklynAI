/* BrooklynAI — central API client. The ONLY place that talks to the backend.
   - Base URL comes from window.BROOKLYNAI.apiBaseUrl (rendered by Blade from
     config('frontend.api_base_url'), i.e. env FRONTEND_API_BASE_URL).
   - Bearer token (Sanctum personal access token) from localStorage.
   - Every request is logged to the API Activity console (localStorage,
     redacted — see redact()). No passwords / tokens / secrets are logged.
   - Envelopes differ by surface (verified against the real backend):
       {message,data}  — workflows / catalog / connections list/show
       {data}          — validate, variables (no message key)
       flat            — picker start/complete/redeem/attach, connections
                         start/reconnect ({redirect_url}, no envelope)
       {error}         — picker / capability errors (no message key)
     Callers must therefore read `res.data ?? res` and check `res.status`
     on picker responses, not just the HTTP status (complete returns
     HTTP 200 with {status:'failed'}).
   - Accept: application/json is always sent, otherwise Laravel returns
     HTML redirects for 422/401 instead of JSON.
   - Accept-Language carries the UI language (en/ar, localStorage
     brooklynai_lang) so catalog labels and API messages localize
     through the backend SetLocale middleware. */
(function () {
    "use strict";
    var cfg = window.BROOKLYNAI || {};
    var API = (cfg.apiBaseUrl || "").replace(/\/$/, "");
    var TOKEN_KEY = "brooklynai_token";
    var USER_KEY = "brooklynai_user";
    var LOG_KEY = "brooklynai_api_log";
    var MAX_LOG = 200;

    function redact(obj) {
        if (obj == null || typeof obj !== "object") return obj;
        var out = Array.isArray(obj) ? [] : {};
        Object.keys(obj).forEach(function (k) {
            var lk = k.toLowerCase();
            if (
                lk.indexOf("password") !== -1 ||
                lk.indexOf("token") !== -1 ||
                lk === "authorization" ||
                lk.indexOf("secret") !== -1 ||
                lk.indexOf("cookie") !== -1
            ) {
                out[k] = "[redacted]";
            } else if (obj[k] && typeof obj[k] === "object") {
                out[k] = redact(obj[k]);
            } else out[k] = obj[k];
        });
        return out;
    }
    function log(entry) {
        try {
            var list = JSON.parse(localStorage.getItem(LOG_KEY) || "[]");
            list.unshift(entry);
            list = list.slice(0, MAX_LOG);
            localStorage.setItem(LOG_KEY, JSON.stringify(list));
            document.dispatchEvent(
                new CustomEvent("brooklynai:activity", { detail: entry }),
            );
        } catch (e) {
            /* storage unavailable — activity log is best-effort */
        }
    }
    function getToken() {
        try {
            return localStorage.getItem(TOKEN_KEY);
        } catch (e) {
            return null;
        }
    }

    async function request(method, path, body, opts) {
        opts = opts || {};
        var started = performance.now();
        var url = API + path;
        var lang = "en";
        try {
            var savedLang = localStorage.getItem("brooklynai_lang");
            if (savedLang === "ar" || savedLang === "en") lang = savedLang;
        } catch (e) {}
        // This console is the 'spa' audience: connection and Picker
        // flows started here return here, not to the website.
        var headers = {
            Accept: "application/json",
            "Content-Type": "application/json",
            "Accept-Language": lang,
            "X-Client-Platform": "spa",
        };
        var token = getToken();
        if (token && !opts.noAuth) headers["Authorization"] = "Bearer " + token;
        if (opts.headers) Object.assign(headers, opts.headers);
        var entry = {
            id: Date.now() + "-" + Math.random().toString(36).slice(2, 7),
            ts: new Date().toISOString(),
            method: method,
            path: path,
            url: url,
            request: body ? redact(body) : null,
            status: null,
            durationMs: null,
            response: null,
            ok: false,
        };
        var res,
            text = "";
        try {
            res = await fetch(url, {
                method: method,
                headers: headers,
                body: body ? JSON.stringify(body) : undefined,
                redirect: opts.redirect || "follow",
            });
            text = await res.text();
        } catch (err) {
            entry.durationMs = Math.round(performance.now() - started);
            entry.response = {
                error: "network_error",
                message: String((err && err.message) || err),
            };
            log(entry);
            var net = new Error(
                "Network error — is the backend running at " + API + "?",
            );
            net.status = 0;
            net.body = entry.response;
            throw net;
        }
        entry.status = res.status;
        entry.durationMs = Math.round(performance.now() - started);
        var parsed = null;
        try {
            parsed = text ? JSON.parse(text) : null;
        } catch (e) {
            parsed = { _raw: text.slice(0, 4000) };
        }
        entry.response = redact(parsed);
        entry.ok = res.ok;
        log(entry);
        if (res.status === 401) {
            // Session expired / token revoked. Clear and send to login (unless
            // the caller explicitly handles 401, e.g. the login page itself).
            // Navigate by hash only: a full-page redirect to /app/login races
            // the shell's path mapping and reload-loops.
            if (!opts.keepSession) {
                try {
                    localStorage.removeItem(TOKEN_KEY);
                    localStorage.removeItem(USER_KEY);
                } catch (e) {}
                if (location.hash.indexOf("#/login") !== 0) {
                    history.replaceState(
                        null,
                        "",
                        "/app?expired=1" + location.hash,
                    );
                    location.hash = "#/login";
                }
            }
        }
        if (!res.ok) {
            var err = new Error(
                (parsed && (parsed.message || parsed.error)) ||
                    "HTTP " + res.status,
            );
            err.status = res.status;
            err.body = parsed;
            err.entry = entry;
            throw err;
        }
        return parsed;
    }

    window.BrooklynApi = {
        apiBase: API,
        getToken: getToken,
        setSession: function (token, user) {
            try {
                localStorage.setItem(TOKEN_KEY, token);
                if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
            } catch (e) {}
        },
        clearSession: function () {
            try {
                localStorage.removeItem(TOKEN_KEY);
                localStorage.removeItem(USER_KEY);
            } catch (e) {}
        },
        currentUser: function () {
            try {
                return JSON.parse(localStorage.getItem(USER_KEY) || "null");
            } catch (e) {
                return null;
            }
        },
        get: function (p, o) {
            return request("GET", p, null, o);
        },
        post: function (p, b, o) {
            return request("POST", p, b, o);
        },
        put: function (p, b, o) {
            return request("PUT", p, b, o);
        },
        del: function (p, o) {
            return request("DELETE", p, null, o);
        },
        readLog: function () {
            try {
                return JSON.parse(localStorage.getItem(LOG_KEY) || "[]");
            } catch (e) {
                return [];
            }
        },
        clearLog: function () {
            try {
                localStorage.removeItem(LOG_KEY);
            } catch (e) {}
        },
        // Error helpers — surfaces differ, so normalise for display.
        errMessage: function (err) {
            if (!err) return "Unknown error";
            var b = err.body || {};
            if (b.errors)
                return Object.keys(b.errors)
                    .map(function (k) {
                        return k + ": " + b.errors[k].join(" ");
                    })
                    .join(" | ");
            return b.message || b.error || err.message || "Request failed";
        },
        errCode: function (err) {
            var b = (err && err.body) || {};
            return b.error || null;
        },
    };
})();
