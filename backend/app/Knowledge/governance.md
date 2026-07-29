# Knowledge governance

## Ownership
- Knowledge content remains owned by the Developer B domain layer.
- Public controllers and application composition remain unchanged.

## Rules
- Knowledge documents must keep metadata with title, status, last_reviewed, owner, permitted_claims, and prohibited_claims.
- Draft and needs_review content may support conditional guidance only.
- Verified claims must not be introduced without business-owner approval.

## Change boundaries
- Service definitions live in the knowledge repository inputs and must not be duplicated in controllers or providers.
- Schema changes must be reconciled through the assistant schema reconciler before use by the OpenAI layer.
