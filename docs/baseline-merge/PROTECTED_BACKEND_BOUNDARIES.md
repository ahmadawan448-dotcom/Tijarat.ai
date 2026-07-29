# Protected Backend Boundaries

The canonical PHP backend and public API are architecture authority and were copied without modification.

Protected areas:

- `backend/app/**`: application orchestration, automation policies, configuration, conversation handling, HTTP controllers, knowledge selection, OpenAI integration, security and storage.
- `backend/knowledge/**`: approved company, service, industry, pricing, language and prohibited-claim knowledge.
- `backend/schemas/**`: structured request/response contracts.
- `backend/tests/**`: canonical fixtures and PHP test harness.
- `public/api/**`: Apache rules, bootstrap and `chat.php`, `lead.php`, `health.php` endpoints.
- `public/.htaccess`: API isolation, sensitive extension blocking and SPA fallback.
- `scripts/run-php-tests.mjs`, `scripts/secret-scan.mjs`, `scripts/build-release.mjs`.

Verification compared SHA-256 values by relative path against the extracted canonical source:

| Boundary      | Canonical files | Final files | Hash differences |
| ------------- | --------------: | ----------: | ---------------: |
| `backend/`    |              57 |          57 |                0 |
| `public/api/` |               5 |           5 |                0 |

The frontend analyser remains enabled. `src/components/chatbot/chatbot.utils.ts` still defines `CHATBOT_API_BASE_PATH = "/api"`, posts analysis/chat requests to `/api/chat.php`, posts consultation leads to `/api/lead.php`, and retains canonical validation, timeouts, cancellation, privacy guidance and error handling. No `FRONTEND_HANDOFF_ONLY` flag exists.

Do not move backend source into `public_html`, put business logic in public entry points, replace PHP with a production Node server, or call production services during routine local tests.
