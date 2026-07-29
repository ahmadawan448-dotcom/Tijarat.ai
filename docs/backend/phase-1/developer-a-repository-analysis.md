# Developer A Phase 1 Repository Analysis

## 1. Executive summary

This is a read-only implementation-readiness review of the executable outer repository at
`C:/Projects/Tijarat-AI-Website-Final-Developer-Baseline`. The active branch is the approved
Developer A branch `dev-a` at commit `298dd3929c7c0bd10f6e286a67024af56e6678a9`.
The available local `Backend` integration reference and its merge base are both
`2a4e8261ce43d3bee84d5d849fd45e3eac47e624`.

Developer A's Phase 0 commit is present and reproducible: the request/response schemas, API contract
documentation and extracted HTTP/controller test module exist, the architecture remains the custom
PHP composition, and the offline suite reports 66 passed and 0 failed.

The reported Developer B Phase 0 completion is **not present on this branch or the available
integration reference**. No lead-storage or analytics-storage interfaces exist, `LeadController`
still type-hints concrete storage and knowledge classes, `Application` still constructs those
concrete classes, and Developer B tests remain in `backend/tests/run.php`. This is an integration
blocker, not authorization for Developer A to edit protected files.

The most important verified Developer A gaps are:

1. HTTP tests do not exercise real endpoint/controller responses for malformed JSON, media type,
   payload size, controller validation, rate-limit mapping, internal failures or health behavior.
2. The bootstrap-level generic 503 envelope is not admitted by the chat response schema and is not
   documented as a pre-controller response variant.
3. Correlation IDs exist only for chat and are not included in safe logs; lead, health and
   bootstrap-level failures cannot be correlated.
4. Same-origin enforcement is implemented, but there is no CORS/preflight support. That is correct
   only if same-origin remains the approved policy.
5. Rate limiting uses `REMOTE_ADDR` exclusively. This is safe from untrusted forwarded-header
   spoofing, but Hostinger proxy behavior must be confirmed to avoid grouping users behind a proxy.
6. Health combines liveness and readiness, has no deterministic controller test, and has no frozen
   Developer B storage-health interface to call.
7. Deployment documentation has no concrete rollback procedure and contains minor response-shape
   wording drift.

No production code, Developer B-owned file, live provider, production storage or deployment target
was modified or accessed by this analysis.

## 2. Repository identity and Git evidence

| Item | Verified value | Evidence |
| --- | --- | --- |
| Repository root | `C:/Projects/Tijarat-AI-Website-Final-Developer-Baseline` | `git rev-parse --show-toplevel`, exit 0 |
| Active branch | `dev-a` | `git branch --show-current`, exit 0 |
| HEAD | `298dd3929c7c0bd10f6e286a67024af56e6678a9` | `git rev-parse HEAD`, exit 0 |
| HEAD subject | `docs(api): complete phase 0 developer a` | `git log --oneline --decorate -10`, exit 0 |
| Available base/integration branch | local `Backend` | `git branch --all --no-color`, exit 0 |
| Base SHA | `2a4e8261ce43d3bee84d5d849fd45e3eac47e624` | `git rev-parse Backend`, exit 0 |
| Merge base | `2a4e8261ce43d3bee84d5d849fd45e3eac47e624` | `git merge-base HEAD Backend`, exit 0 |
| Initial worktree state | `?? Tijarat.ai/` | `git status --short`, exit 0 |

`Tijarat.ai/` is a pre-existing untracked nested clone. Its ownership differs from the sandbox user,
and a per-command safe-directory inspection showed that its own branch is `main` at the initial
baseline commit. It was not used as executable source, included in findings, modified or deleted.
It did cause the repository-wide ESLint command to traverse that directory and fail on its CRLF
formatting. The outer repository remains the source of truth for this report.

The diff from `Backend...HEAD` contains only Developer A Phase 0 files:

- modified `backend/schemas/chat-request.schema.json`
- added four public response/lead schemas
- added `backend/tests/http-controller-tests.php`
- modified `backend/tests/run.php`
- added `deployment/API_CONTRACT.md`

No Developer B-owned implementation file differs from the available base.

## 3. Architecture-compliance result

**Result: Partially compliant; no redesign detected.**

Verified compliant behavior:

- Public entrypoints are thin and delegate through `public/api/bootstrap.php`.
- `backend/app/bootstrap.php` loads the autoloader, disables displayed errors and returns
  `Application`.
- `Application` is the single runtime composition root.
- Controllers receive dependencies through constructors.
- Provider construction occurs in `Application`, not controllers or public files.
- The OpenAI implementation is behind `OpenAIClientInterface`.
- Routine tests use `MockOpenAIClient` and do not require a live provider.
- JSONL remains the storage mechanism.
- Frontend calls remain relative `/api/chat.php` and `/api/lead.php`.
- Phase 0 added schemas, tests and documentation without replacing the architecture.

Verified deviations from the requested target:

- `LeadController` depends on concrete `KnowledgeRepository`, `LeadStorage` and
  `AnalyticsStorage`; the reported Developer B interfaces do not exist.
- `HealthController` depends on concrete `KnowledgeRepository` and `PrivatePathGuard`; no frozen
  storage-health contract exists.
- `ChatController` receives a closure documented to return concrete `ConversationOrchestrator`,
  not a domain interface.
- `Application` constructs Developer B concrete classes. Construction in the composition root is
  appropriate, but controller-facing interface bindings cannot be completed until Developer B
  interfaces land.
- Global `Config` exposes OpenAI-named settings outside the provider directory. This is current
  architecture, but it is not fully provider-independent.

No circular dependency was found by source inspection.

## 4. Developer A owned-file inventory

Status labels in this table are restricted to the approved vocabulary. Forty-two primary
Developer A-owned files were inspected. General frontend and governance files were inspected only
for compatibility context and are not counted.

| Path | Purpose and important symbols | Direct dependencies / consumers / tests | Status | Risks or incomplete behavior |
| --- | --- | --- | --- | --- |
| `public/.htaccess` | SPA fallback, API isolation, sensitive-extension denial | Apache; release artifact; thin-entrypoint test indirectly | Complete and verified | Apache behavior is not exercised automatically |
| `public/api/.htaccess` | Denies direct `bootstrap.php`; sets `nosniff` | Apache; deployment checks | Implemented but insufficiently tested | Denial response may be Apache HTML, not JSON |
| `public/api/bootstrap.php` | Public/private bootstrap selection and base headers | `backend/app/bootstrap.php`; all public endpoints | Partially implemented | Generic 503 lacks endpoint request ID/code and falls outside chat schema |
| `public/api/chat.php` | Thin chat entrypoint | `Application::chatController()` | Complete and verified | Only static thinness is tested |
| `public/api/lead.php` | Thin lead entrypoint | `Application::leadController()` | Complete and verified | Only static thinness is tested |
| `public/api/health.php` | Thin health entrypoint | `Application::healthController()` | Complete and verified | Only static thinness is tested |
| `backend/app/Autoloader.php` | Namespace-to-file autoloading | Backend bootstrap; all application classes | Complete and verified | No dedicated traversal/path-manipulation test |
| `backend/app/bootstrap.php` | Runtime setup, error-display policy, directory resolution | Public bootstrap, tests; `Application` | Complete and verified | Calls Developer B `KnowledgeDirectoryResolver`; startup exceptions before controllers are not normalized |
| `backend/app/Application.php` | Composition root and controller factories | All controllers; Developer B concrete classes | Partially implemented | Cannot bind missing storage/domain interfaces; creates concrete dependencies |
| `backend/app/Http/ApiException.php` | Safe HTTP status, headers and field errors | Request/security/controller classes | Complete and verified | No validation of header names/status range; callers are internal |
| `backend/app/Http/JsonRequest.php` | Method, media type, encoding, length and JSON-object parsing | Chat/lead controllers | Implemented but insufficiently tested | Only wrong method is tested; other branches lack direct tests |
| `backend/app/Http/JsonResponse.php` | JSON encoding and terminal response | All controllers | Implemented but insufficiently tested | Encoding-failure fallback not tested; headers rely on public bootstrap rather than `start()` |
| `backend/app/Http/ChatController.php` | Chat transport validation, policy gates, error mapping, correlation ID | Config/security; Developer B context/orchestrator/provider exception | Partially implemented | Concrete domain return annotation; no endpoint/controller tests; only chat has request IDs |
| `backend/app/Http/LeadController.php` | Lead transport validation, anti-spam, response mapping | Config/security; concrete Developer B knowledge/storage/analytics | Partially implemented | Violates interface boundary; assembles persistence record; cannot substitute fakes cleanly |
| `backend/app/Http/HealthController.php` | GET readiness checks and safe status | Config, path guard, concrete knowledge repository | Partially implemented | No separate liveness; no health interface; no deterministic controller test |
| `backend/app/Config/ConfigException.php` | Typed configuration failure | Config, path guard, controllers | Complete and verified | Marker exception only |
| `backend/app/Config/Config.php` | Buffered private PHP configuration loading and validation | Application, controllers, analytics, tests | Complete and verified | Provider-specific global keys; analytics false for malformed non-boolean rather than fail |
| `backend/app/Security/InputSanitizer.php` | UTF-8 checks, normalization, lengths and known fields | Controllers, Config, parser | Implemented but insufficiently tested | Control-character behavior lacks direct boundary tests |
| `backend/app/Security/OriginGuard.php` | Exact same-origin checks with CLI-server loopback allowance | Chat/lead controllers | Implemented but insufficiently tested | No preflight/CORS; absent Origin/Referer can pass; limited tests |
| `backend/app/Security/PrivatePathGuard.php` | Private writable JSONL path enforcement | Rate limiter, storage, health, config check | Implemented but insufficiently tested | Symlink/document-root cases are not comprehensively tested |
| `backend/app/Security/PromptInjectionGuard.php` | Obvious transport-level unsafe-instruction signals | ChatController | Complete and verified | Intentionally narrow; must not replace Developer B prompt security |
| `backend/app/Security/RateLimiter.php` | HMAC IP key, locked fixed-window files, cleanup and retry metadata | Chat/lead controller factories | Implemented but insufficiently tested | Only threshold covered; proxy, corruption, scope, cleanup and I/O failures untested |
| `backend/app/Security/SafeLogger.php` | Allowlisted structured error context | Config, security, controllers, provider/storage | Partially implemented | No request ID context; values are not content-redacted after key allowlisting |
| `backend/schemas/business-context.schema.json` | Public business-context request/response shape | Chat schemas; frontend parser; domain context builder | Implemented but insufficiently tested | Runtime parity depends on Developer B `ContextBuilder`; no JSON Schema validator |
| `backend/schemas/chat-request.schema.json` | Chat request contract and mode-specific limits | API docs, tests, frontend | Complete and verified | Tests inspect structure, not validate representative instances |
| `backend/schemas/chat-response.schema.json` | Chat success/error contract | API docs, frontend | Partially implemented | Does not admit pre-controller bootstrap 503 |
| `backend/schemas/lead-request.schema.json` | Lead request contract | API docs, frontend form | Implemented but insufficiently tested | Phone/email/time semantics are stricter in controller and not instance-validated |
| `backend/schemas/lead-response.schema.json` | Lead success/error contract | API docs, frontend | Complete and verified | Bootstrap 503 happens to match generic error variant but is not tested |
| `backend/schemas/health-response.schema.json` | Readiness and method/error envelopes | API docs | Complete and verified | No runtime schema validation |
| `backend/tests/http-controller-tests.php` | Extracted HTTP/schema contract tests | Included by `run.php` | Partially implemented | Structural tests only; no real controller/endpoint response tests |
| `backend/tests/check-config.php` | CLI environment/config readiness check | Operators/deployment docs | Implemented but insufficiently tested | No isolated fixture option documented; default consumed ignored local config |
| `backend/tests/run.php` | Dependency-free test runner and current combined suite | npm `test:php` | Partially implemented | Still contains Developer B domain/provider/storage tests; B separation absent |
| `scripts/run-php-tests.mjs` | Portable PHP binary discovery and suite launch | npm `test:php` | Complete and verified | No targeted HTTP-only mode |
| `scripts/secret-scan.mjs` | Secret/runtime-file scan | npm scan/release | Complete and verified | Signature-based, not proof that every secret form is absent |
| `scripts/build-release.mjs` | Hostinger release tree creation and validation | npm `release` | Implemented but insufficiently tested | Destructive only to generated `release/`; intentionally not run here |
| `deployment/API_CONTRACT.md` | Public fields, status codes and request-ID contract | Developers/frontend/operations | Partially implemented | Omits bootstrap-level schema exception; no authentication row; no preflight statement |
| `deployment/BACKEND_ARCHITECTURE.md` | Architecture and extension guidance | Developers/operations | Partially implemented | Says health returns only status while actual success includes `checks`; describes concrete storage extension |
| `deployment/HOSTINGER_BACKEND_DEPLOYMENT.md` | Layout, permissions, configuration and smoke checks | Operators | Partially implemented | No rollback procedure; uses `npm install` rather than reproducible `npm ci` |
| `deployment/HOSTINGER_CHATBOT_SETUP.md` | Short deployment pointer and public/private warning | Operators | Complete and verified | Relies entirely on backend deployment guide |
| `deployment/RELEASE_CHECKLIST.md` | Manual release safety checklist | Release artifact/operators | Partially implemented | Health example omits actual `checks`; no rollback checkpoint |
| `deployment/tijarat-config.example.php` | Placeholder configuration key shape | Config/operator setup | Complete and verified | Unix placeholder paths are examples only; Windows local values are not documented here |
| `backend/README.md` | Backend runtime, commands, contracts and privacy guidance | Developers/operators | Partially implemented | Future adapter wording predates the missing interface abstraction |

## 5. Public endpoint and API-contract inventory

No endpoint requires user authentication. Browser mutation endpoints rely on exact-origin policy,
JSON content type, anti-abuse controls and server-side validation. This is not an authorization
system.

| Path | Method / content type | Request schema | Success | Documented/observed errors | Response schema | Rate/origin | Controller / called boundary | Tests / docs |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `/api/chat.php` | `POST`; `application/json`; identity encoding | `chat-request.schema.json` | `200` | 400, 403, 405, 413, 415, 422, 429, 500, 502, 503, 504 | `chat-response.schema.json` after controller bootstrap | 20/300 seconds; exact configured origin when supplied | `ChatController`; closure returns `ConversationOrchestrator::respond()` | Structural schema/limit, method, origin, limiter and mock orchestrator tests; `API_CONTRACT.md` |
| `/api/lead.php` | `POST`; `application/json`; identity encoding | `lead-request.schema.json` | `201` | 400, 403, 405, 413, 415, 422, 429, 500, 503 | `lead-response.schema.json` | 5/3600 seconds; exact configured origin when supplied | `LeadController`; concrete `KnowledgeRepository`, `LeadStorage`, `AnalyticsStorage` | Storage and origin primitives only; no controller test; `API_CONTRACT.md` |
| `/api/health.php` | `GET`; no request media type | none | `200` | 405, 503 | `health-response.schema.json` | no rate limit; no OriginGuard | `HealthController`; Config, path guard, concrete knowledge repository | Method primitive only; no controller test; `API_CONTRACT.md` |

All three entrypoints exist. `public/api/bootstrap.php` exists but is denied by Apache and is not a
public application endpoint. Unknown `/api` paths are prevented from falling through to the React
SPA by `public/.htaccess`.

Authentication requirement: none. This matches current marketing-site behavior but must remain an
explicit Technical Lead decision for any future sensitive endpoint.

## 6. Runtime request-flow map

### Shared bootstrap transition

1. Apache serves `public/api/{chat,lead,health}.php`.
2. Each entrypoint requires `public/api/bootstrap.php`.
3. Public bootstrap sets safe JSON/no-cache headers and resolves either:
   - production `../tijarat-private/app/bootstrap.php`; or
   - local `backend/app/bootstrap.php`.
4. If neither is readable, it emits a generic JSON 503 and exits.
5. Private bootstrap registers `Autoloader`, disables displayed errors, resolves knowledge/schema
   directories and returns `new Application(...)`.
6. The entrypoint calls the appropriate `Application` controller factory and `handle()`.

Security at this transition: Apache bootstrap denial, public/private path separation, no displayed
PHP errors, fixed bootstrap locations and no public credential read. Existing coverage is limited to
local knowledge-directory resolution and static entrypoint thinness.

### Chat flow

`chat.php` → `Application::chatController()` → `ChatController::handle()` →
`JsonRequest::readPost(65536)` → `Config::chat()` → `OriginGuard::enforce()` →
`ChatController::validate()` → `RateLimiter::enforce("chat", 20, 300)` →
application factory closure → `ConversationOrchestrator::respond(...)` →
`JsonResponse::send(...)`.

- Input to domain boundary: mode string, normalized message string, list of role/content pairs,
  validated business context and nullable legacy category.
- Output contract observed from `ConversationOrchestrator`: array with `message` and `meta`.
- Failures: `ApiException` maps to its status and `INVALID_REQUEST`; `OpenAIException` maps to its
  public status/code; `ConfigException` maps to 503; all other `Throwable` maps to 500.
- Security: method/media type/encoding/byte bounds, JSON object shape, UTF-8 normalization, known
  fields, history bounds, prompt-signal screening, exact origin and HMAC rate limit.
- Coverage: deterministic orchestration and provider mappings are tested; controller-level mapping
  is not.

### Lead flow

`lead.php` → `Application::leadController()` → `LeadController::handle()` →
`JsonRequest::readPost(16384)` → `Config::lead()` → `OriginGuard::enforce()` →
anti-spam validation → `RateLimiter::enforce("lead", 5, 3600)` → field validation →
`KnowledgeRepository::services(false)` → `LeadStorage::save()` →
`AnalyticsStorage::record()` → `JsonResponse::send(...)`.

- Input to persistence: associative lead record containing generated ID/timestamp, normalized public
  fields and fixed source.
- Output: no storage return value; exceptions indicate failure.
- Failures: `ApiException` maps status and optional field errors; `ConfigException` maps to 503;
  unexpected `Throwable` maps to 500.
- Security: bounded JSON, origin, honeypot/time gate, service allowlist, phone/email/type/length
  checks, rate limit and private-path storage in the Developer B implementation.
- Coverage: primitive storage write and analytics privacy tests exist; controller flow/mapping does
  not.

### Health flow

`health.php` → `Application::healthController()` → `HealthController::handle()` →
`JsonRequest::requireMethod("GET")` → config validation → extension checks →
private-directory/path checks → `KnowledgeRepository::services(true)` →
`JsonResponse::send(200|405|503, ...)`.

- No live or paid provider call occurs.
- `ai_provider: configured` means config validated, not provider reachable.
- Any non-`ApiException` failure becomes the same safe 503 shape.
- No deterministic controller test exists.

## 7. Phase 0 verification

### Verified

- All documented application endpoints exist.
- Phase 0 schemas and `deployment/API_CONTRACT.md` exist.
- Chat mode limits match private controller constants; the suite tests this reflection-based parity.
- Current success envelopes match the three controllers after successful bootstrap.
- Chat known error envelopes match controller-mapped failures.
- Lead and health schemas admit their controller error shapes.
- Frontend relative paths and fields remain compatible.
- Phase 0 changed no Developer B implementation file relative to `Backend`.
- Phase 0 did not redesign composition or routing.
- Regression result reproduced: 66 passed, 0 failed.

### Discrepancies

1. **Bootstrap 503 versus chat schema.** `public/api/bootstrap.php` can return only `success` and
   `error`, while `chat-response.schema.json` requires `code` and `request_id` on every error.
2. **HTTP coverage claim is only partial.** `http-controller-tests.php` covers JSON syntax, selected
   schema constants, envelope structure, `JsonRequest::requireMethod()` and entrypoint line counts.
   It does not execute controllers/endpoints for malformed JSON, media types, oversized bodies,
   invalid payloads, rate-limit response mapping, unexpected failures or health.
3. **No JSON Schema instance validation.** Tests parse schema documents and inspect selected keys;
   they do not validate real request/response examples against Draft 2020-12.
4. **Documentation drift.** `BACKEND_ARCHITECTURE.md` and `RELEASE_CHECKLIST.md` describe health
   primarily as `success/status`, while `HealthController` returns an additional `checks` object on
   success.
5. **Developer B completion is not reproducible.** No storage interfaces or separated Developer B
   tests exist at HEAD or the available `Backend` reference.
6. **Lint is polluted by pre-existing worktree state.** `npm.cmd run lint -- --max-warnings=0`
   traverses the untracked nested clone and fails there; this is not a Phase 0 source regression.

## 8. Public entrypoint findings

All public PHP entrypoints are thin, contain no business knowledge, provider construction, storage
access, JSONL access or direct credential reads. They use the approved bootstrap and are compatible
with ordinary Hostinger Apache/PHP routing.

Method, content type, malformed JSON and payload-size enforcement are not located directly in the
entrypoint files; they are correctly delegated to controllers and `JsonRequest`. Health enforces
GET but has no request content type.

The principal entrypoint gap is pre-controller error normalization. Failures in public bootstrap or
private bootstrap occur before controller request IDs and exception mapping. Apache denial of
`bootstrap.php` may also return a non-JSON server response, which is acceptable for a denied
non-application resource but contradicts an overly broad reading of “all API files return JSON.”

## 9. Controller and transport-schema findings

- `ChatController` performs transport validation plus coordination. It does not construct providers,
  repositories or storage. Its closure boundary still names the concrete orchestrator.
- `LeadController` performs transport validation, but also builds the persistence record and depends
  directly on concrete Developer B classes. This prevents clean fake injection.
- `HealthController` is small but directly inspects concrete knowledge and path infrastructure.
- Unknown fields are rejected in chat, conversation history, business context and lead payloads.
- UTF-8 and control characters are normalized by `InputSanitizer`; direct tests are insufficient.
- Schemas preserve optional fields and current frontend behavior.
- Schemas duplicate selected constraints from controllers; only chat constants have automatic
  parity checks.
- Runtime does not load request/response schemas. This is not inherently wrong in a dependency-free
  backend, but contract drift must therefore be covered by representative tests.

## 10. Composition and dependency-injection findings

`Application.php` is the single composition root and providers are not constructed in controllers.
Test provider substitution is proven by `MockOpenAIClient` at orchestrator level, and automated tests
make no live call.

The composition is not yet interface-first at Developer A/Developer B boundaries:

- no `LeadStorageInterface`
- no `AnalyticsStorageInterface`
- no controller-facing conversation service interface
- no knowledge/service-catalog interface
- no storage-health interface

Test composition is manual inside `run.php`; lead and health controllers cannot receive simple
storage/knowledge fakes because their dependencies are concrete final classes.

## 11. Configuration and environment findings

Configuration loading is centralized in `Config`, uses a private PHP array, buffers unexpected
output, converts load warnings to safe failures and validates individual keys. Required key names
are documented without values:

- `OPENAI_API_KEY`
- `OPENAI_MODEL`
- `OPENAI_STRUCTURED_OUTPUTS`
- `ALLOWED_ORIGIN`
- `RATE_LIMIT_SECRET`
- `LEAD_STORAGE_PATH`
- `ANALYTICS_ENABLED`
- `ANALYTICS_STORAGE_PATH`

The example contains placeholders only. Secret scan passed. Controllers never return configuration
values or paths. Displayed errors are disabled in private bootstrap.

The configuration check used the ignored local private configuration because no explicit fixture
path was supplied. It printed check names and booleans only, made no provider call and wrote no lead
or analytics record. No value was exposed.

Gaps:

- OpenAI-specific settings are part of global `Config`, so provider independence is incomplete.
- `analyticsEnabled()` silently treats malformed values as false.
- No dedicated automated tests cover every key/type/path combination.
- Hostinger absolute Unix paths are documented, but trusted proxy behavior is not.

## 12. Security-boundary findings

### Request security

Implemented: exact method, `application/json`, rejected compressed bodies, declared and actual byte
limits, non-empty JSON object, UTF-8 validation, normalized control characters, allowed-field lists,
types, lengths and mode-specific rules.

Insufficiently tested: malformed JSON, missing/invalid content length, array/scalar roots, media type,
compressed body, actual-byte overflow, control characters and most controller validation branches.

### Origin and CORS

`OriginGuard` compares normalized origins exactly with `hash_equals`; it never reflects arbitrary
origins and trusts no forwarded origin header. Local loopback is allowed only under PHP's CLI server.

There are no `Access-Control-Allow-*` headers and OPTIONS is rejected. This is consistent with the
documented same-origin browser client, not with cross-origin CORS. If `Origin`, `Referer` and
`Sec-Fetch-Site` are all absent, the request proceeds; non-browser clients are therefore allowed.

### Rate limiting

- Client key: HMAC-SHA256 of validated `REMOTE_ADDR`.
- Scope is sanitized and included in the file name.
- State is private, file-locked and rewritten under an exclusive lock.
- 429 includes bounded `Retry-After`.
- Storage failure fails closed with 503.
- Raw IP and HMAC identifier are not logged or returned.
- Test storage is isolated under `backend/tests/tmp` and cleaned by the suite.

Gaps: no Hostinger proxy validation; no corrupted-state, unknown-IP, clock-skew, cleanup, I/O failure,
scope-isolation or concurrent-process tests. Limits are controller constants rather than config.

### Injection and AI boundary

Public contracts do not accept model names, provider payloads, prompts or system roles. Browser text
is normalized and obvious prompt-exfiltration strings are blocked before orchestration. This is a
transport defense only; Developer B remains responsible for prompt construction and authoritative
domain output. JSON input is decoded into bounded known fields, so nested unexpected structures are
rejected by controller/context validation.

## 13. Error, logging and redaction findings

Controllers expose safe public messages and never return stack traces, paths, credentials, raw
provider output, prompts or storage details. `SafeLogger` accepts only a small context-key allowlist.
Current call sites generally supply reason codes, class names, status numbers or scopes rather than
raw user content.

Gaps:

- Request IDs are not accepted by `SafeLogger`, so a client-visible chat ID cannot be correlated
  with an internal unexpected-error log.
- Lead and health do not generate request IDs.
- Bootstrap-level failures have no request ID.
- `SafeLogger` allowlists keys but does not sanitize arbitrary values supplied under allowed keys.
  Current call sites appear safe; the API should be hardened by contract and tests.
- No tests capture logs to prove email, phone, messages, prompts and credentials are excluded.

## 14. Health/readiness findings

Health is a combined readiness endpoint, not a distinct process liveness endpoint. It checks full
chat/lead config, cURL/JSON, private-directory/path writability and verified service knowledge. It
does not call a paid provider, read customer records or expose paths and secrets.

The success and failure status codes match `health-response.schema.json`. There is no frozen
Developer B storage-health interface, and the endpoint checks path capability rather than invoking
storage health. No deterministic health-controller test exists.

## 15. Deployment and Hostinger compatibility findings

Verified:

- PHP 8.2 syntax passes.
- Apache public/private layout is documented.
- API routes are kept out of SPA fallback.
- cURL, JSON and mbstring requirements are checked.
- displayed production errors are disabled.
- config and runtime files remain outside `public_html`.
- typical 750/640 permissions are documented.
- release packaging excludes config, JSONL, tests, dependencies and Git metadata.
- frontend uses relative `/api`, compatible with same-origin Hostinger deployment.
- health and wrong-method smoke commands are documented.

Gaps:

- no explicit rollback sequence, backup checkpoint or previous-release restoration procedure
- no automated Apache behavior test
- deployment guide recommends `npm install` rather than locked `npm ci`
- no Hostinger proxy/client-IP confirmation
- no automated release-script test was run; `npm run release` was intentionally skipped because it
  creates generated artifacts

## 16. Test commands, exit codes and results

All commands ran from `C:\Projects\Tijarat-AI-Website-Final-Developer-Baseline`.

| Command | Exit | Result | Important result / side effect |
| --- | ---: | --- | --- |
| `git rev-parse --show-toplevel` and Git safety commands | 0 | Passed | Verified root, branch, SHA, base and initial untracked nested clone; no writes |
| `php -v` | 1 | Blocked | PHP is not on PATH; no files created |
| `C:\xampp\php\php.exe -v` | 0 | Passed | PHP 8.2.12; no files created |
| PowerShell loop invoking `C:\xampp\php\php.exe -l` over backend/public/deployment PHP | 0 | Passed | 48 checked, 0 syntax failures; no files created |
| `npm.cmd run test:php` | 0 | Passed | 66 passed, 0 failed; used mock provider and isolated temporary JSONL/rate files, then cleaned them |
| `npm.cmd run scan:secrets` | 0 | Passed | Six configured paths passed; no files created |
| `C:\xampp\php\php.exe backend/tests/check-config.php` | 0 | Passed | Extensions/config/path checks passed; used ignored local config, printed no values, wrote no records |
| `npm.cmd run lint -- --max-warnings=0` | 1 | Failed, pre-existing | 4,169 formatting errors under untracked `Tijarat.ai/`; no tracked source finding established |
| Direct Developer A HTTP suite | n/a | Blocked | `http-controller-tests.php` is include-only and runs inside `run.php` |
| Real HTTP endpoint/contract suite | n/a | Blocked | No such automated suite exists |
| CORS/preflight suite | n/a | Blocked | No such suite exists; current API is same-origin only |
| Health-controller suite | n/a | Blocked | No such suite exists |
| Live OpenAI smoke | not run | Blocked by policy | Gated, paid test intentionally not invoked |
| Release build/deployment | not run | Blocked by policy | Would create generated release artifacts; no deployment authorized |

The backend assertion count is 66 passing, 0 failing. Four relevant dedicated offline suites are
unavailable: real HTTP endpoints, JSON Schema instance validation, CORS/preflight and health
controller behavior.

## 17. Verified completed functionality

- Thin public endpoint routing
- Private application bootstrap and safe production error-display settings
- Central composition root
- Bounded JSON object parsing
- POST/GET method enforcement
- JSON media-type and compression rejection
- UTF-8 normalization and unexpected-field rejection
- Exact same-origin browser policy
- File-backed atomic rate limiting with safe 429 metadata
- Safe controller error envelopes
- Chat request IDs
- Central private configuration validation
- Private path enforcement
- Allowlisted safe logging
- Readiness without a paid provider call
- Phase 0 public request/response schemas
- Phase 0 public API documentation
- Backward-compatible frontend paths and fields
- Offline mock-provider regression suite
- Secret-safe release packaging design

## 18. Verified implementation gaps

| Gap | Evidence | Owner/disposition |
| --- | --- | --- |
| Missing endpoint-level HTTP tests | `http-controller-tests.php` contains only six structural/primitive tests | Developer A ticket |
| Bootstrap 503 schema mismatch | `public/api/bootstrap.php` versus `chat-response.schema.json` | Developer A contract decision/ticket |
| Chat-only correlation IDs | request ID occurs only in `ChatController` | Developer A ticket |
| Request ID absent from logs | `SafeLogger` allowed keys omit request ID | Developer A ticket |
| No CORS/preflight | no OPTIONS or Access-Control code found | Technical Lead decision; Developer A test/docs ticket |
| Proxy assumption unresolved | `RateLimiter` uses only `REMOTE_ADDR` | Technical Lead/Hostinger decision; Developer A ticket if needed |
| Health not deterministically tested | no HealthController test | Developer A ticket |
| No rollback instructions | Hostinger docs/checklist | Developer A ticket |
| Missing storage/domain interfaces | no interface declarations; concrete type hints in controllers/Application | Developer B integration dependency |
| Developer B tests not separated | storage/domain/provider tests remain in `run.php` | Developer B integration dependency |
| Global provider-specific config | `Config::chat()` exposes OpenAI keys | Cross-developer architecture review |
| Lint traverses nested untracked clone | ESLint output under `Tijarat.ai/` | Pre-existing workspace hygiene blocker |

## 19. Cross-developer integration boundaries

| Contract/boundary | Developer A caller | Developer B implementation | Input/output and exceptions | Frozen? / change / test owner |
| --- | --- | --- | --- | --- |
| `ConversationOrchestrator::respond` effective contract | `ChatController` factory closure | `ConversationOrchestrator` | Inputs: mode, message, conversation, context, category. Output: `message/meta` array. May throw provider/domain/runtime exceptions. A maps HTTP. | Effective contract exists but no interface; change request required. B owns domain tests; A owns HTTP integration |
| `ContextBuilder::validate` | `ChatController::validate` | `ContextBuilder` | Nullable browser context to normalized context; `ApiException` on invalid data | Shared effective contract; B owns implementation, A owns transport mapping |
| service catalogue lookup | `LeadController::validateFields` | `KnowledgeRepository::services(false)` | No input; list of service arrays; runtime failure reaches safe 500 | Not interface-frozen; change request required. B owns repository tests; A owns lead integration |
| lead persistence | `LeadController::handle` | `LeadStorage::save` | Lead array + configured path; void; `ApiException`/`ConfigException`/runtime failures | Reported interface absent; B must land contract. A maps HTTP; B owns adapter tests |
| analytics recording | `LeadController` and orchestrator | `AnalyticsStorage::record` | Event and safe metadata; void; failures swallowed by implementation | Reported interface absent; B must land contract. B owns privacy/storage tests |
| knowledge readiness | `HealthController` | `KnowledgeRepository::services(true)` | No input; verified service list; runtime failure means 503 | No frozen health contract; B input required. A owns health HTTP tests |
| provider error contract | `ChatController` catches `OpenAIException` | Developer B OpenAI boundary | Typed public status/code/message | Existing typed exception; B owns provider tests, A owns HTTP mapping tests |

## 20. Contract-change requests

### CR-A/B-01 — Land reported storage interfaces

- Existing contract: controllers type-hint concrete `LeadStorage` and `AnalyticsStorage`; save/record
  return void and signal failures through current exceptions.
- Evidence: no `*StorageInterface` declaration found; concrete imports/type hints in
  `LeadController` and construction in `Application`.
- Minimum proposed change: Developer B supplies the already-planned frozen interfaces implemented
  by existing JSONL classes. Developer A then binds them in `Application` and type-hints interfaces
  in owned controllers.
- Impact: A changes composition/controller type hints; B adds interfaces and implements them.
- Compatibility: no public API change.
- Tests: B adapter contract tests; A controller fake-injection tests.
- Rollout: merge B interface/implementation first, then A composition.

### CR-A/B-02 — Define a controller-facing conversation application contract

- Existing contract: closure documented to return concrete `ConversationOrchestrator`.
- Evidence: `ChatController` and `Application::orchestrator`.
- Minimum proposed change: Developer B approves an interface exposing the current `respond`
  signature and result shape, without changing orchestration.
- Impact: A can inject a fake and test HTTP mappings; B makes orchestrator implement the interface.
- Compatibility: no public API change.
- Tests: B interface contract/domain tests; A controller response/error tests.
- Rollout: B contract first, A binding second.

### CR-A/B-03 — Define readiness capability

- Existing contract: HealthController directly calls concrete knowledge and filesystem guards.
- Evidence: `HealthController::handle`.
- Minimum proposed change: Technical Lead and Developer B decide whether readiness remains an
  A-owned local capability check or receives a narrow non-destructive health interface. No live
  provider call and no record read/write.
- Impact: A health composition/tests; possible B interface only.
- Compatibility: preserve current 200/405/503 envelopes.
- Tests: B capability test if interface exists; A deterministic HTTP test.

### CR-A/B-04 — Provider-neutral configuration review

- Existing contract: global Config returns `OPENAI_*` keys used by composition.
- Evidence: `Config::chat()` and `Application::orchestrator()`.
- Minimum proposed change: Technical Lead decides whether current primary-provider naming remains
  approved. No change is required for Phase 1 unless provider-neutral composition is a committed
  requirement.
- Compatibility: private configuration migration would be required if renamed; therefore defer
  without explicit approval.

## 21. Proposed Developer A Phase 1 tickets

### A-P1-01 — Build deterministic HTTP/controller contract tests

- Problem: current HTTP module does not execute controllers or cover required failure paths.
- Files expected: `backend/tests/http-controller-tests.php`, `backend/tests/run.php`, and only if
  needed a new A-owned test helper under `backend/tests/`.
- Protected files: all Conversation, Automation, Knowledge, OpenAI, Storage, assistant schema and B
  tests.
- Dependencies: CR-A/B-01 and CR-A/B-02 for clean fakes; independent JsonRequest tests can start.
- Requirements: test method, media type, encoding, empty/malformed/non-object JSON, declared/actual
  size, unknown fields, invalid types/lengths, origin, 429/Retry-After, safe known/unexpected errors,
  success envelopes and health.
- Acceptance: deterministic offline tests; no live provider; isolated temp paths; exact schema
  examples.
- Security: never log fixture PII or secrets.
- Hostinger: use PHP 8.2 behavior and no unavailable extensions/frameworks.
- Estimate: 2–3 days. Risk: medium. Order: 1. Merge dependency: B interfaces for full controller
  coverage.

### A-P1-02 — Normalize correlation IDs and pre-controller error envelopes

- Problem: request IDs are chat-only, absent from logs, and bootstrap 503 conflicts with chat schema.
- Files expected: `public/api/bootstrap.php`, `backend/app/Http/ChatController.php`,
  `LeadController.php`, `HealthController.php`, possibly a single existing A-owned HTTP helper,
  `SafeLogger.php`, public response schemas, API docs and HTTP tests.
- Protected files: all Developer B areas.
- Dependencies: Technical Lead chooses whether IDs are added to lead/health JSON bodies or header
  only; public compatibility must remain additive.
- Requirements: one request ID per request, header on controller responses, safe logging context,
  schema-consistent bootstrap errors.
- Acceptance: existing frontend unchanged; exact pattern; no ID used as auth/session; all error paths
  covered.
- Security: unguessability where available; fallback remains non-sensitive; never mix with user
  identity.
- Hostinger: PHP header behavior before output.
- Estimate: 1.5–2 days. Risk: medium. Order: 2. Merge dependency: A-P1-01 harness.

### A-P1-03 — Freeze same-origin/CORS behavior with tests and documentation

- Problem: no explicit preflight contract; absent browser-origin headers may pass.
- Files expected: `OriginGuard.php`, `deployment/API_CONTRACT.md`, HTTP tests; production change only
  if Technical Lead approves.
- Protected files: Developer B areas.
- Dependencies: Technical Lead confirms same-origin-only versus approved cross-origin clients.
- Requirements: no arbitrary reflection; explicit OPTIONS behavior; exact allowed origin; document
  non-browser behavior.
- Acceptance: same-origin frontend works; foreign origins fail; policy is deterministic.
- Security: credentials policy must remain safe; no wildcard with credentials.
- Hostinger: Apache/PHP OPTIONS routing verified in staging if enabled.
- Estimate: 1 day. Risk: medium. Order: 3. Merge dependency: policy decision and A-P1-01.

### A-P1-04 — Validate Hostinger client-IP and rate-limit behavior

- Problem: `REMOTE_ADDR` may be a shared proxy; failure and corruption paths lack coverage.
- Files expected: `RateLimiter.php`, `Config.php` and example/docs only if a trusted-proxy contract is
  approved; security tests.
- Protected files: storage implementations and B tests.
- Dependencies: Hostinger evidence for `REMOTE_ADDR` and trusted proxy headers.
- Requirements: preserve HMAC privacy, locking, 429 and fail-closed behavior; never trust forwarded
  headers without an explicit trusted-proxy allowlist.
- Acceptance: scope isolation, malformed state, unknown IP, clock bounds, I/O failure and
  Retry-After tested.
- Security: prevent spoofing and internal identifier leakage.
- Hostinger: filesystem locking and proxy topology must be confirmed.
- Estimate: 1.5–2 days. Risk: high if proxy changes; low if tests only. Order: 4. Merge dependency:
  Technical Lead/hosting decision.

### A-P1-05 — Add deterministic readiness tests and clarify semantics

- Problem: health combines readiness checks, depends on concrete B knowledge and has no controller
  test.
- Files expected: `HealthController.php`, `Application.php`, `health-response.schema.json`,
  deployment docs and HTTP tests.
- Protected files: B knowledge/storage implementations.
- Dependencies: CR-A/B-03 and any B health interface.
- Requirements: preserve `/api/health.php`, avoid live provider, expose no details, test 200/405/503.
- Acceptance: deterministic fakes/capabilities; schema and docs match exact responses.
- Security: no paths, secrets or customer data.
- Hostinger: check only cheap local readiness capabilities.
- Estimate: 1–1.5 days. Risk: medium. Order: 5. Merge dependency: B/Lead decision.

### A-P1-06 — Harden configuration validation tests

- Problem: environment validation coverage is incomplete and analytics flag handling is silent.
- Files expected: `Config.php`, `check-config.php`, `deployment/tijarat-config.example.php`,
  A-owned configuration tests.
- Protected files: provider and storage implementations.
- Dependencies: CR-A/B-04 decision for provider naming.
- Requirements: fixture-only tests for every required key/type/origin/path/placeholder; no value
  output; define malformed analytics behavior.
- Acceptance: no production/local private config required for automated tests.
- Security: fixtures contain obvious non-secret values; output remains boolean/status only.
- Hostinger: absolute Unix paths and extension checks retained.
- Estimate: 1 day. Risk: low. Order: 6. Merge dependency: configuration naming decision if changed.

### A-P1-07 — Complete Hostinger rollback and release validation documentation

- Problem: deployment docs have no rollback procedure and minor health wording drift.
- Files expected: `HOSTINGER_BACKEND_DEPLOYMENT.md`, `RELEASE_CHECKLIST.md`,
  `BACKEND_ARCHITECTURE.md`, possibly `API_CONTRACT.md`.
- Protected files: B knowledge/provider/storage code and documentation.
- Dependencies: final health/correlation decisions.
- Requirements: reproducible install command, backup/restore checkpoints, public/private atomicity,
  health verification, previous-release restore, no secret overwrite.
- Acceptance: steps are executable without repository-driven deployment.
- Security: never copy/print private config; preserve JSONL/runtime data during rollback.
- Hostinger: shared-hosting file layout and permissions.
- Estimate: 0.5–1 day. Risk: low. Order: 7. Merge dependency: A-P1-02/A-P1-05.

## 22. Risks and blockers

- Developer B Phase 0 artifacts are absent from the current branch and available integration branch.
- Full controller testability is blocked by concrete final Developer B dependencies.
- The untracked nested clone pollutes repository-wide lint and must be resolved by its owner; it
  cannot be deleted or reformatted by this task.
- Hostinger proxy behavior is unknown.
- CORS intent beyond current same-origin use is not approved.
- Correlation-ID compatibility policy for lead/health is not approved.
- No approved provider-neutral private config migration exists.
- No real Apache/Hostinger runtime was accessed, so rewrite and permission behavior remain staging
  acceptance items.

## 23. Recommended ticket order

1. Merge or otherwise make available Developer B Phase 0 interfaces and separated tests.
2. Approve CR-A/B-01, CR-A/B-02 and CR-A/B-03.
3. `A-P1-01` HTTP/controller test harness.
4. `A-P1-02` correlation and bootstrap error normalization.
5. `A-P1-03` same-origin/CORS policy freeze.
6. Confirm Hostinger proxy behavior, then `A-P1-04`.
7. `A-P1-05` readiness semantics and tests.
8. `A-P1-06` configuration test hardening.
9. `A-P1-07` deployment/rollback documentation.

Every production ticket requires Technical Lead approval before implementation.

## 24. Changed-files declaration

This analysis added only:

- `docs/backend/phase-1/developer-a-repository-analysis.md`

Pre-existing worktree item preserved unchanged:

- `Tijarat.ai/` (untracked nested repository)

No production code, request/response schema, test implementation, Developer B-owned file, protected
file, private config, JSONL record, runtime rate file or deployment artifact was modified. No live
provider, production storage or deployment target was accessed.
