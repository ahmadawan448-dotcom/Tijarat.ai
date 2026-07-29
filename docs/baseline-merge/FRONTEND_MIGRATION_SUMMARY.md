# Frontend Migration Summary

## Accepted

- Five Lovable industry images and the useful responsive image-card hierarchy.
- Restrained analyser surface shadow/focus polish from the Lovable stylesheet.
- Denser industry presentation, rewritten with cautious scope language and reduced-motion behavior.

The supplied images were visually inspected and contain no embedded UI claims. Their source license/provenance was not included, so business ownership or replacement with licensed assets remains a pre-deployment blocker.

## Rejected

- Lovable package name, script removals, Bun lockfile and dependency drift.
- Vite configuration that removed the local PHP `/api` proxy.
- `FRONTEND_HANDOFF_ONLY` and all analyser/lead API disablement.
- Fake analyser models, upload controls and import controls that had no backend behavior.
- Horizontally scrolling mobile navigation and the variable-font hover component.
- Fixed/glass header behavior.
- Specific PKR prices, named packages and “most popular” positioning.
- Excess visual motion and animation-only additions.

## Rewritten

- Header/navigation: normal-flow desktop navigation plus accessible mobile Sheet.
- About and services: unsupported availability, multiplier, quantity and real-time claims removed.
- Product showcase: fake person, revenue, counts, percentages and trends removed; dashboard explicitly labelled `Illustrative Dashboard Preview`.
- Pricing: scope-based consultation shell only.
- Footer and application shell: canonical legal routes added without installing a router.
- Primary CTA colors: `#15803D`, hover `#166534`.
- Industries: Lovable images/layout retained, descriptions and examples rewritten.

## Known limitations

- No routing/prerender ADR was supplied. Only the approved legal path shells are handled with a small pathname switch and Apache SPA fallback. A full multi-page routing system remains blocked pending an approved ADR.
- Final counsel-approved privacy and terms copy was not supplied. The routes deliberately show a non-publishable approval notice rather than invented legal commitments.
- The frontend remains a static Vite build; PHP remains the only production backend.
