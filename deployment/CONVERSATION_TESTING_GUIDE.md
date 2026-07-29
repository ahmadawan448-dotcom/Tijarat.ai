# Conversation Testing Guide

Run the dependency-free suite:

```sh
php backend/tests/run.php
```

It performs no network requests. `MockOpenAIClient` verifies one-call orchestration, `store: false`, structured parsing and error handling. `fixtures/conversations.json` contains 100 explicit cases covering industries, services, pricing, timeline, integrations, security, objections, English, Urdu, Roman Urdu, prompt injection, off-topic requests and buying intent.

Evaluation checks include:

- Correct language and deterministic intent.
- Only verified service recommendations.
- Conditional timeline wording and draft disclaimer.
- No invented prices, integrations, results or guarantees.
- No repeated discovery prompts when context is known.
- Appropriate lead-form and handoff timing.
- Strict rejection of malformed model output.
- Analytics records without messages or PII.

Before release, also run:

```sh
npm run format
npm run lint
npm run build
npm run release
```

For manual browser QA, test analyser submission, continuing chat, refresh persistence, retry, clear conversation, metadata-driven suggested questions, lead form prefilling, successful lead submission and endpoint-unavailable messages. Record browser QA only when it was actually performed.
