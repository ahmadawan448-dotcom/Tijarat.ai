# Tijarat AI Public API Contract

This document records the existing browser-facing PHP API contract. The JSON schemas under
`backend/schemas` are the machine-readable authority for payload shape. Controller behavior remains
authoritative for normalization, UTF-8 checks, anti-spam timing, service allowlisting, origin checks,
rate limiting and safe error messages.

All endpoints return JSON with `Content-Type: application/json; charset=utf-8` and disable response
caching. Browser calls are same-origin and use relative `/api` URLs.

## Chat

`POST /api/chat.php`

The request is defined by `chat-request.schema.json`.

- When `mode` is omitted, it defaults to `chat`.
- `chat` messages contain 1 to 1,000 normalized characters.
- `business_analysis` messages contain 20 to 1,500 normalized characters.
- Conversation history contains at most 10 user or assistant messages, each containing 1 to 1,000
  normalized characters.
- `business_category` is a legacy compatibility field. A non-null value is accepted only with
  `business_analysis`; an explicit `null` remains accepted for backward compatibility.
- Unknown fields are rejected.

The response is defined by `chat-response.schema.json`. A successful response contains `success`,
`message`, `meta` and `request_id`. An error contains `success`, `error`, `code` and `request_id`.

### Chat status codes

| Status | Meaning |
| --- | --- |
| `200` | Valid assistant response |
| `400` | Missing, unreadable or malformed JSON body |
| `403` | Request origin is not allowed |
| `405` | Method other than `POST`; includes `Allow: POST` |
| `413` | Request body exceeds 65,536 bytes |
| `415` | Unsupported content type or compressed request |
| `422` | Payload, history, context or prompt-safety validation failed |
| `429` | Chat rate limit exceeded; includes `Retry-After` |
| `500` | Unexpected internal failure |
| `502` | Provider request or response could not be safely processed |
| `503` | Configuration incomplete, provider busy, or provider unavailable |
| `504` | Provider request timed out |

## Lead

`POST /api/lead.php`

The request is defined by `lead-request.schema.json`. `full_name`, `phone`, `business_type`,
`interested_service` and `form_started_at` are required. The `website` honeypot is optional but must
be empty when supplied. `form_started_at` is a browser timestamp in milliseconds and is also subject
to the controller's existing anti-spam time window. The selected service must match the governed
service catalogue.

The response is defined by `lead-response.schema.json`. Success preserves the existing `201`
response with `success`, `message` and `lead_id`. Validation failures may include a `fields` object.

### Lead status codes

| Status | Meaning |
| --- | --- |
| `201` | Lead accepted and durably appended to configured storage |
| `400` | Missing, unreadable or malformed JSON body |
| `403` | Request origin is not allowed |
| `405` | Method other than `POST`; includes `Allow: POST` |
| `413` | Request body exceeds 16,384 bytes |
| `415` | Unsupported content type or compressed request |
| `422` | Anti-spam, payload or field validation failed |
| `429` | Lead rate limit exceeded; includes `Retry-After` |
| `500` | Lead identifier generation or unexpected processing failed |
| `503` | Configuration or private storage is unavailable |

## Health

`GET /api/health.php`

The response is defined by `health-response.schema.json`.

- `200 ready` confirms configuration shape, required local extensions, private storage access and
  governed knowledge loading.
- `ai_provider: configured` confirms configuration only. It does not make a live provider request.
- `503 configuration_incomplete` intentionally does not disclose which private check failed.

### Health status codes

| Status | Meaning |
| --- | --- |
| `200` | Local readiness checks passed |
| `405` | Method other than `GET`; includes `Allow: GET` |
| `503` | Configuration, extension, private storage or knowledge check failed |

## Request IDs

Chat generates a correlation identifier at the start of every request:

```text
req_<24 lowercase hexadecimal characters>
```

If secure random generation is unavailable, the compatibility fallback is `req_` followed by 64
lowercase hexadecimal characters. The identifier is returned in both the `X-Request-ID` response
header and the chat JSON body, including safe chat error responses.

Clients may report this identifier when requesting support, but must not treat it as authentication,
authorization or a stable session identifier.

Lead and health responses do not currently include request IDs. Adding them is a future,
backward-compatible operational change and is outside the Phase 0 contract freeze.

## Compatibility

This contract codifies current endpoint behavior. It does not introduce versioned routes, require new
request fields, change existing status codes, add provider access to health checks, or alter the
frontend's relative `/api` integration.
