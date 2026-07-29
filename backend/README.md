# Tijarat AI Automation Consultant Backend

This directory contains the private PHP 8 application for the Tijarat AI website assistant. It is intentionally dependency-free and suitable for normal Hostinger shared hosting.

## Runtime design

Public files in `public/api` only locate the private application and invoke a controller. All configuration, prompts, knowledge, schemas, recommendation rules, timeline rules, OpenAI integration, storage and orchestration live outside `public_html` after release packaging.

The normal chat flow is:

1. Validate method, JSON, size, fields, UTF-8, roles, history and business context.
2. Enforce the configured origin and file-based rate limit.
3. Detect language and intent deterministically.
4. Merge validated business context and select relevant governed knowledge.
5. Recommend only verified services and calculate a conditional draft timeline when relevant.
6. Make one OpenAI Responses API request with server instructions and `store: false`.
7. Strictly validate structured output and return deterministic metadata.
8. Optionally record a privacy-limited analytics event.

## Local commands

```sh
php backend/tests/run.php
php backend/tests/check-config.php path/to/tijarat-config.php
npm run build
npm run release
```

Tests use `MockOpenAIClient` and never contact OpenAI. The separately gated `live-openai-smoke.php` is manual only and requires `RUN_LIVE_OPENAI_SMOKE=1`.

## Knowledge and rules

Every file under `backend/knowledge` has `title`, `status`, `last_reviewed`, `owner`, `permitted_claims`, and `prohibited_claims` metadata. Allowed statuses are `verified`, `draft`, and `needs_review`.

- Add or edit supported services only in `services.json`.
- Edit indicative timing only in `timeline-rules.json`.
- Never promote a document to `verified` without business-owner approval.
- Draft or needs-review material may support conditional generic guidance but cannot become a confirmed Tijarat AI claim.

## Configuration

Use `deployment/tijarat-config.example.php` as a shape reference only. The real file must be created directly at `tijarat-private/tijarat-config.php`, outside `public_html`. `OPENAI_STRUCTURED_OUTPUTS` is a server-only capability flag; disable it only when the configured model does not support strict Responses API structured output. The non-structured mode still requires strictly validated JSON and never trusts arbitrary model output.

Analytics is disabled by default. When enabled, it stores only allowlisted event metadata and an opaque random session identifier—never names, contact details, full messages, raw IP addresses, or sensitive business content.
