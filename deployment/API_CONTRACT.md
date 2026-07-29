# Tijarat AI Public API Contract

This document records the existing browser-facing PHP API contract. The JSON schemas under
`backend/schemas` are the machine-readable authority for payload shape. Controller behavior remains
authoritative for normalization, UTF-8 checks, anti-spam timing, service allowlisting, origin checks,
rate limiting and safe error messages.

All endpoints return JSON with `Content-Type: application/json; charset=utf-8` and disable response
caching. Browser calls are same-origin and use relative `/api` URLs. Successful responses always
contain `success: true` and `request_id`. Error responses always contain `success: false`, `error`,
`code` and `request_id`. Existing endpoint-specific fields remain unchanged.

API responses also set `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, a restrictive
API content-security policy, a restrictive permissions policy, `Cross-Origin-Resource-Policy:
same-origin` and the matching `X-Request-ID`.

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

| Status | Meaning                                                          |
| ------ | ---------------------------------------------------------------- |
| `200`  | Valid assistant response                                         |
| `400`  | Missing, unreadable or malformed JSON body                       |
| `403`  | Request origin is not allowed                                    |
| `405`  | Method other than `POST`; includes `Allow: POST`                 |
| `413`  | Request body exceeds 65,536 bytes                                |
| `415`  | Unsupported content type or compressed request                   |
| `422`  | Payload, history, context or prompt-safety validation failed     |
| `429`  | Chat rate limit exceeded; includes `Retry-After`                 |
| `500`  | Unexpected internal failure                                      |
| `502`  | Provider request or response could not be safely processed       |
| `503`  | Configuration incomplete, provider busy, or provider unavailable |
| `504`  | Provider request timed out                                       |

## Lead

`POST /api/lead.php`

The request is defined by `lead-request.schema.json`. `full_name`, `phone`, `business_type`,
`interested_service` and `form_started_at` are required. The `website` honeypot is optional but must
be empty when supplied. `form_started_at` is a browser timestamp in milliseconds and is also subject
to the controller's existing anti-spam time window. The selected service must match the governed
service catalogue.

The response is defined by `lead-response.schema.json`. Success preserves the existing `201`
response with `success`, `message` and `lead_id`, with the common `request_id` added. Validation
failures may include a `fields` object.

### Lead status codes

| Status | Meaning                                                    |
| ------ | ---------------------------------------------------------- |
| `201`  | Lead accepted and durably appended to configured storage   |
| `400`  | Missing, unreadable or malformed JSON body                 |
| `403`  | Request origin is not allowed                              |
| `405`  | Method other than `POST`; includes `Allow: POST`           |
| `413`  | Request body exceeds 16,384 bytes                          |
| `415`  | Unsupported content type or compressed request             |
| `422`  | Anti-spam, payload or field validation failed              |
| `429`  | Lead rate limit exceeded; includes `Retry-After`           |
| `500`  | Lead identifier generation or unexpected processing failed |
| `503`  | Configuration or private storage is unavailable            |

## Health

`GET /api/health.php`

The response is defined by `health-response.schema.json`.

- `200 ready` confirms configuration shape, required local extensions, private storage access and
  governed knowledge loading.
- `ai_provider: configured` confirms configuration only. It does not make a live provider request.
- `503 configuration_incomplete` intentionally does not disclose which private check failed.

### Health status codes

| Status | Meaning                                                             |
| ------ | ------------------------------------------------------------------- |
| `200`  | Local readiness checks passed                                       |
| `405`  | Method other than `GET`; includes `Allow: GET`                      |
| `503`  | Configuration, extension, private storage or knowledge check failed |

## Standard HTTP errors

The common error envelope applies to currently reachable 400, 403, 404, 405, 413, 415, 422, 429 and
500 responses. Status 401 is reserved for a future authenticated boundary; no current public
endpoint requires authentication and the backend does not emit 401 today. Unknown paths under
`/api/` return a JSON 404 with code `NOT_FOUND`.

Application validation errors retain the compatible `INVALID_REQUEST` code. Provider error codes
remain unchanged. The numeric HTTP status remains the protocol authority.

## Request IDs

Every API request generates a correlation identifier at the public bootstrap or, for direct
controller tests, at response creation:

```text
req_<24 lowercase hexadecimal characters>
```

If secure random generation is unavailable, the compatibility fallback is `req_` followed by 64
lowercase hexadecimal characters. The identifier is returned in both the `X-Request-ID` response
header and every JSON body, including safe error responses.

Clients may report this identifier when requesting support, but must not treat it as authentication,
authorization or a stable session identifier.

Request IDs are safe correlation values only. They are not logged with messages or contact fields.

## Origin policy

The browser API is same-origin only. It does not reflect origins, issue
`Access-Control-Allow-Origin`, or support cross-origin credentialed preflight. Requests carrying a
foreign `Origin`, `Referer`, or incompatible `Sec-Fetch-Site` value are rejected. Non-browser
server-to-server requests without browser origin headers remain subject to validation and rate
limits.

## Compatibility

This contract does not introduce versioned routes, require new request fields, change existing
status codes, add provider access to health checks, or alter the frontend's relative `/api`
integration. Request IDs and normalized error fields on lead and health are additive.

## Offline HTTP verification

Run the Developer A HTTP suite separately from the canonical regression suite:

```sh
php backend/tests/http/run.php
```

The suite starts a loopback PHP server with fake provider configuration and temporary private JSONL
paths. It exercises only validation, response and readiness paths; it never calls the AI provider
and removes its temporary files when complete.
