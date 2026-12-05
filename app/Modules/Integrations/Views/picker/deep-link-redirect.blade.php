<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Returning to App...</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            text-align: center;
            padding: 50px;
            color: #333;
        }

        .button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .hidden {
            display: none;
        }
    </style>
</head>

<body>
    @if ($success ?? true)
        <h1>Selection Complete</h1>
        <p>Redirecting you back to the BrooklynAI app...</p>
    @else
        <h1>Selection Failed</h1>
        <p>Something went wrong ({{ $errorCode ?? 'unknown_error' }}). Redirecting you back to the BrooklynAI app...</p>
    @endif

    <a href="{{ $deepLink }}" class="button">Open BrooklynAI</a>

    <script>
        // Attempt to automatically open the app via the custom deep link
        window.location.href = {{ Js::from($deepLink) }};

        // Fallback: If the browser blocks the auto-redirect, the user can click the button above.
    </script>
</body>

</html>
