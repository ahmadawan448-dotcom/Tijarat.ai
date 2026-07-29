# Backend Architecture

## Public/private boundary

```text
Browser
  -> public_html/api/chat.php | lead.php | health.php
  -> public_html/api/bootstrap.php
  -> ../tijarat-private/app/bootstrap.php
  -> controllers, security, orchestration, knowledge, OpenAI and storage
```

The release contains no real configuration. The public bootstrap resolves only the expected sibling private application and returns a generic 503 if it is unavailable. Apache denies direct access to the public bootstrap.

## Components

- `Config`: buffered, output-free private configuration loading and per-key validation.
- `JsonRequest` / `JsonResponse`: bounded JSON transport and safe errors.
- `ApiContract` / `TransportValidator`: shared transport fields, limits and normalization rules.
- `RequestId`: one correlation identifier across headers, success bodies, error bodies and safe
  diagnostic logs.
- `OriginGuard`: exact-origin enforcement with local CLI-server loopback support.
- `RateLimiter`: HMAC-hashed IP identifiers, locked files, bounded cleanup and `Retry-After`.
- `PrivatePathGuard`: absolute JSONL paths, writable parents, no symlinks and no document-root storage.
- `LeadStorage`: append-only locked JSONL with rollback on partial write.
- `AnalyticsStorage`: optional allowlisted, non-sensitive events; failure never breaks chat.
- `IntentRouter`, `LanguageDetector`, `ContextBuilder`: deterministic request understanding.
- Automation classes: verified service selection, draft timeline selection, phased plan, lead intent and handoff.
- Knowledge classes: metadata validation, request-scoped caching and intent-specific selection.
- OpenAI classes: one HTTPS Responses API call, TLS verification, timeouts, strict output parsing and safe errors.
- `ConversationOrchestrator`: coordinates one turn; deterministic results remain authoritative.

## API contract

`POST /api/chat.php` accepts `mode`, `message`, up to ten `conversation` items, optional legacy `business_category`, and optional `business_context`. Unknown fields, browser model names, prompts and non-user/assistant roles are rejected.

The required success fields remain:

```json
{ "success": true, "message": "assistant response" }
```

Optional `meta` contains intent, conversation stage, language, validated context, up to three recommendations, a conditional timeline, suggested questions, and lead/handoff flags. It never contains prompts, reasoning, server paths, configuration or hidden scoring.

`POST /api/lead.php` preserves the existing form request and response. `GET /api/health.php` returns
`ready` with non-sensitive local checks or `configuration_incomplete`. Every response includes the
common `success` and `request_id` fields; errors also include `error` and `code`.

## Future extensions

For n8n, replace or decorate `LeadStorage` with a server-to-server HTTPS adapter using a private credential, strict timeouts and acknowledged writes. Do not forward chat history.

For database storage, implement storage adapters behind the same controller boundary. Preserve validation, origin checks, rate limits, privacy fields and failure semantics. Migrations and credentials remain private and outside the release artifact.
