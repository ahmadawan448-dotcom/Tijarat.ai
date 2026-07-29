# Tijarat AI Development Report

**Work date:** July 28, 2026  
**Repository:** `Tijarat-AI-Website-Final-Developer-Baseline`  
**Scope:** AI provider stabilization, local configuration, backend integration, progressive chatbot UX, validation, and build verification.

## Executive Summary

Today's work preserved the existing React/PHP chatbot architecture and completed two main objectives:

1. Stabilize the existing OpenAI Responses API integration and verify the frontend-to-provider execution path.
2. Change the business analyser from a dense, report-style first answer into a concise, guided conversation using progressive disclosure.

No RAG system, vector database, embeddings pipeline, second chatbot, or replacement orchestration layer was introduced.

## Final Architecture

The active request flow remains:

```text
React chat interface
  -> POST /api/chat.php
  -> ChatController
  -> input validation, origin check, rate limiting, and prompt-injection guard
  -> ConversationOrchestrator
  -> language, intent, context, knowledge, recommendation, lead, and handoff policies
  -> OpenAIRequestBuilder
  -> OpenAIClient
  -> OpenAI Responses API
  -> OpenAIResponseParser
  -> deterministic response metadata
  -> React chat interface
```

Dependency injection remains centralized in `backend/app/Application.php`. Controllers, knowledge loading, storage, rate limiting, prompt-injection protection, response parsing, and business rules were retained.

## OpenAI Integration Work

### Active provider

- The runtime uses the existing `OpenAIClientInterface`.
- `OpenAIClient` calls `https://api.openai.com/v1/responses`.
- The configured default model is `gpt-4.1-mini`.
- Requests use `store: false`.
- Strict structured output remains enabled when configured.
- The API key remains server-side and is never returned to the browser.

### Configuration

The active environment names are:

```text
OPENAI_API_KEY
OPENAI_MODEL
OPENAI_STRUCTURED_OUTPUTS
```

Local configuration was aligned with the repository's existing configuration loader. A real API key must remain in private local configuration or `.env` and must never be committed or copied into documentation.

### Provider behavior

The existing OpenAI client behavior was retained and verified:

- bearer authentication
- JSON request encoding
- connection and request timeouts
- retries for transient provider failures
- typed, frontend-safe error codes
- server-side logging without exposing credentials
- separate handling for invalid requests, invalid credentials, rate limits, and upstream failures

Temporary Gemini testing code and runtime references were removed after the application was returned to OpenAI. The provider interface remains suitable for a future controlled provider swap without changing controllers or orchestration.

### Live testing

`backend/tests/live-openai-smoke.php` remains an explicitly gated live test:

```powershell
$env:RUN_LIVE_OPENAI_SMOKE="1"
C:\xampp\php\php.exe backend/tests/live-openai-smoke.php
```

The normal regression suite uses `MockOpenAIClient` and does not spend API credits.

## Bootstrap And Private Configuration Fix

Windows uses a case-insensitive filesystem. The local bootstrap previously risked confusing:

```text
backend/app/Knowledge
backend/knowledge
```

The bootstrap check was made specific to `knowledge/services.json` instead of relying only on a directory-name check. This ensures the governed business knowledge directory resolves correctly on Windows.

Private storage validation remains active. Production private configuration and runtime data must be outside the public document root. Local paths must still satisfy `PrivatePathGuard`.

## Progressive Conversation Changes

### Root cause

The first analyser response was overly long because:

- analyser mode requested several automation opportunities
- up to three services were supplied immediately
- a timeline was generated automatically
- an implementation plan was generated automatically
- the response policy explicitly requested a report-style answer

### New first-turn behavior

The initial analyser response now:

1. acknowledges the business
2. summarizes the main bottleneck
3. recommends one verified starting automation
4. explains the recommendation briefly
5. asks one contextual follow-up question

It does not automatically include a timeline, implementation phases, or every available service.

### Response limits

Default model instructions now target:

- approximately 60 to 140 words
- no more than three short paragraphs
- no more than three bullets
- one focused question

The parser also rejects normal responses over 180 words. Explicit detailed-plan requests are exempt from this default ceiling.

### Detailed-response detection

A detailed plan is unlocked only for relevant implementation/workflow intent or explicit wording such as:

```text
full plan
complete roadmap
detailed workflow
end-to-end analysis
step-by-step plan
```

Timeline generation is no longer automatic for the first business-analysis response. It is allowed for explicit timeline questions or sufficiently detailed plan requests with enough context.

## Conversation Stages

The strict response schema and parser now allow only these conversational stages:

```text
business_discovery
problem_confirmation
priority_recommendation
workflow_clarification
solution_summary
implementation_options
lead_handoff
```

The server determines the stage from validated context, intent, mode, conversation history, detailed-plan requests, and handoff rules. The frontend cannot choose an arbitrary system stage.

Lead qualification remains a separate deterministic policy. A first analyser response does not show the lead form merely because the visitor mentions needing automation.

## Recommendation And Knowledge Authority

- The first response exposes no more than one recommended service.
- Detailed responses may use additional results already returned by `ServiceRecommender`.
- Services continue to come from governed `backend/knowledge/services.json`.
- Unverified services remain excluded.
- PHP-generated recommendation metadata remains authoritative.
- The model cannot add or rename services.
- Pricing, guarantees, unsupported claims, invented timelines, and unverified capabilities remain blocked.
- Existing business knowledge loading and selection were not replaced or duplicated.

## Suggested Reply Experience

The backend now returns additive `suggested_replies` metadata with no more than three options.

Examples include:

```text
1-10 per day
10-30 per day
30+ per day
```

```text
WhatsApp only
Excel or Google Sheets
CRM
```

Frontend behavior:

- suggestions render as existing accessible buttons
- each button has keyboard focus styling
- clicking a suggestion uses the existing message-send flow
- free-text input remains available
- follow-up questions are not incorrectly sent as if they were user answers
- suggestions are hidden while a request is running or retry is pending

## Loading, Error, And Lead UX

- The typing indicator now displays `Finding the best starting automation`.
- Duplicate submission remains blocked while a request is active.
- Existing retry behavior and safe frontend errors remain in place.
- Failed user messages remain visible and can be retried.
- Provider, PHP, HTTP, exception, configuration, and stack-trace details are not exposed in the UI.
- The frontend no longer uses the broad fallback heuristic that could show a lead form too early.
- Lead capture now follows authoritative backend lead/handoff metadata.

## Files Modified For Progressive Disclosure

### Backend

- `backend/app/Conversation/ConversationOrchestrator.php`
- `backend/app/Conversation/ResponsePolicy.php`
- `backend/app/OpenAI/OpenAIResponseParser.php`
- `backend/schemas/assistant-response.schema.json`
- `backend/tests/mocks/MockOpenAIClient.php`
- `backend/tests/run.php`

### Frontend

- `src/components/chatbot/IntegratedAIExperience.tsx`
- `src/components/chatbot/IntegratedChatInterface.tsx`
- `src/components/chatbot/ChatMessage.tsx`
- `src/components/chatbot/chatbot.types.ts`
- `src/components/chatbot/chatbot.utils.ts`

### Other verified integration areas

- `backend/app/Application.php`
- `backend/app/bootstrap.php`
- `backend/app/Config/Config.php`
- `backend/app/OpenAI/OpenAIClient.php`
- `backend/app/OpenAI/OpenAIRequestBuilder.php`
- `backend/tests/live-openai-smoke.php`
- local environment/private configuration files

## Tests Added Or Strengthened

Regression coverage now verifies:

- first analyser response returns one recommendation
- first response contains no timeline
- first response uses `priority_recommendation`
- one follow-up question is returned
- suggested replies do not exceed three
- lead capture is not shown prematurely
- an explicit full-plan request unlocks `implementation_options`
- normal responses over 180 words fail safely
- detailed responses may exceed the normal limit
- strict structured output continues to parse
- malformed or unsafe responses continue to fail
- unsupported pricing remains rejected
- prompt-injection detection remains active
- rate limiting remains enforced
- knowledge metadata and service verification remain valid
- one provider request is made per orchestration call

## Verification Results

The final checks completed with these results:

```text
PHP regression tests: 61 passed, 0 failed
PHP syntax checks: passed
TypeScript typecheck: passed
ESLint: passed
Prettier check for changed frontend/schema files: passed
Production build: passed
Secret scan: passed
```

The production build reports the existing advisory that the main JavaScript chunk is larger than 500 kB. This does not fail the build and was not part of today's chatbot scope.

No frontend unit-test framework is currently configured, so no frontend unit-test command was claimed. Frontend behavior was validated through TypeScript, ESLint, formatting, production compilation, contract inspection, and the existing backend integration tests.

## Local Development Notes

PowerShell script execution policy may block `npm.ps1` or `npx.ps1`. Use the Windows command shims when that occurs:

```powershell
npm.cmd ci
npm.cmd run dev
npm.cmd run lint
.\node_modules\.bin\tsc.cmd --noEmit
```

PHP is available locally through XAMPP:

```powershell
C:\xampp\php\php.exe backend/tests/run.php
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

Start the frontend in a second terminal:

```powershell
npm.cmd run dev
```

Vite proxies `/api` requests to the local PHP server.

## Generated Artifacts

`npm run build` regenerated the production `dist/` output. Generated bundle filenames changed because the chatbot frontend source changed. No manual business logic was added directly to generated files.

## Security And Privacy Confirmation

The following protections remain active:

- API keys remain server-side
- private-path validation
- input sanitization and UTF-8 validation
- origin enforcement
- rate limiting
- prompt-injection detection
- strict OpenAI structured-output validation
- service allowlisting
- prohibited pricing and claim checks
- safe public provider errors
- privacy-limited analytics
- secret scanning

No API key, raw provider credential, private lead data, or runtime secret is included in this report.

## Remaining Recommendations

1. Add a frontend test runner if automated interaction tests are required for reply buttons, loading, retry, mobile layout, and lead timing.
2. Add Playwright acceptance tests for the real-estate, restaurant, ecommerce, and explicit-full-plan scenarios.
3. Consider code splitting later to address the existing Vite chunk-size advisory.
4. Run the gated live OpenAI smoke test after any production model or API-key change.
5. Keep production private configuration outside `public_html` and never commit `.env` or runtime storage.

## Final Status

The chatbot remains a single PHP-orchestrated, OpenAI-backed implementation. It now responds progressively, recommends one starting automation first, asks one question at a time, delays timelines and lead capture appropriately, and preserves all existing knowledge, security, validation, and business-policy boundaries.
