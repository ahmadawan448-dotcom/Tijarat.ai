# Tijarat AI Release Checklist

- Confirm the OpenAI key, model and rate-limit secret were configured privately on the server and were never added to this release.
- Upload the contents of `public_html` to the domain's `public_html` directory.
- Upload the contents of `tijarat-private/app` to the server's sibling `tijarat-private/app` directory.
- Create or retain `tijarat-private/tijarat-config.php` directly on the server.
- Ensure `tijarat-private`, its rate-limit directory, and configured JSONL parents are writable only as required by PHP.
- Verify `/api/health.php` returns `success: true`, `status: ready`, non-sensitive checks and a
  request ID without exposing private details.
- Verify chat and lead requests from the website, then confirm direct access to `/api/bootstrap.php` is denied.
- Verify an unknown `/api/` path returns a JSON 404 and that response security headers are present.
- Confirm no config, JSONL, analytics, rate-limit, test, or secret file exists under `public_html`.
- Do not deploy automatically from this repository command.
