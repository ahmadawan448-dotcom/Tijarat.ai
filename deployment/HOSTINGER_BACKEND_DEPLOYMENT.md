# Hostinger Backend Deployment

No deployment is performed by the repository commands.

## Build the release

```sh
npm install
npm run format
npm run lint
npm run release
```

`npm run release` runs PHP tests, builds the frontend, creates the release tree, verifies required files and fails if forbidden files or suspicious secret patterns are found.

## Server layout

```text
/home/u385879225/domains/tijaratai.tech/
├── public_html/
│   ├── index.html
│   ├── .htaccess
│   ├── assets/
│   └── api/
│       ├── .htaccess
│       ├── bootstrap.php
│       ├── chat.php
│       ├── lead.php
│       └── health.php
└── tijarat-private/
    ├── tijarat-config.php          # created or retained on server only
    ├── app/
    │   ├── bootstrap.php
    │   ├── application classes
    │   ├── knowledge/
    │   └── schemas/
    ├── rate-limits/                # created automatically
    ├── tijarat-leads.jsonl         # created on first successful lead
    └── tijarat-analytics.jsonl     # only when analytics is enabled
```

Upload the contents of `release/public_html` into `public_html`. Upload `release/tijarat-private/app` into the private sibling directory. Never overwrite the real private config with an example.

The PHP user needs read access to the config and application plus write access to the private runtime directory and configured JSONL parents. Typical restrictive permissions are `750` for directories and `640` for files where supported.

## Configuration and health

Create the real config from the placeholder example using a supported OpenAI Responses API model, exact production origin, a separately generated high-entropy rate-limit secret, and absolute private JSONL paths. Never place it in `public_html`.

Verify:

```sh
curl -i https://tijaratai.tech/api/health.php
curl -i https://tijaratai.tech/api/chat.php
curl -i https://tijaratai.tech/api/lead.php
```

Health should return `200` and `ready`; non-POST chat and lead requests should return `405` JSON with `Allow: POST`. Also confirm `/api/bootstrap.php` is denied, unknown API routes do not reach React, and no config or JSONL file exists under `public_html`.

Every application response should include the same request ID in the `X-Request-ID` header and JSON
body. Unknown `/api/` paths should return the standardized JSON 404. The browser integration is
same-origin and does not require CORS or OPTIONS preflight.

## Troubleshooting

- `configuration_incomplete`: verify private config readability, required values, extensions and writable private directory without displaying secret values.
- Chat 503: confirm cURL, outbound HTTPS and configured model access.
- Lead 503: confirm the absolute JSONL parent is private and writable.
- Local API unavailable: run PHP with `php -S 127.0.0.1:8080 -t public` alongside Vite.
- Structured-output rejection: confirm model capability; explicitly set the private server flag only after review. No model fallback occurs.
