# Cleanup Manifest

| Deleted or excluded category                           | Reason                                                | Verification                                                                  |
| ------------------------------------------------------ | ----------------------------------------------------- | ----------------------------------------------------------------------------- |
| Canonical `node_modules/`                              | Generated, platform-specific dependency tree          | `npm ci` rebuilt dependencies; TypeScript/build passed; excluded from ZIP     |
| Canonical `dist/`                                      | Stale generated frontend                              | Production build was generated in a temporary validation directory instead    |
| Canonical `release/` and `release.zip`                 | Frozen deployment output                              | Source release script retained; no release command run                        |
| Canonical `lovable-handoff/` and `lovable-handoff.zip` | Nested duplicate frontend                             | Relevant changes inspected in the separate Lovable source; ZIP has one root   |
| Archive-level `hero-reference/`                        | Reference project with a different architecture       | Canonical project root used explicitly                                        |
| `tijarat-private/` and rate-limit/runtime records      | Private mutable runtime data                          | `.gitignore` retained; deployment docs explain server-side creation           |
| Lovable `bun.lock`                                     | npm is authoritative                                  | `package-lock.json` regenerated and `npm ci` passed                           |
| Lovable `LOVABLE_UI_BRIEF.md`                          | Handoff-only document                                 | Decisions recorded in the baseline merge documentation                        |
| Lovable `variable-font-hover.tsx`                      | Only used by rejected mobile navigation               | Import search and build passed without it                                     |
| 45 unused `src/components/ui` files                    | No application imports; only `sheet.tsx` is reachable | Pre-deletion import search, dependency prune, TypeScript, ESLint and build    |
| `src/hooks/use-mobile.tsx`                             | Only referenced by deleted sidebar component          | Import search and TypeScript passed                                           |
| `src/components/tijarat/ParticleHero.tsx`              | No imports or dynamic references                      | `rg`, TypeScript and production build passed                                  |
| Unused UI dependencies                                 | Matched deleted unreachable components                | Lockfile regenerated; `npm ci`; production audit reports zero vulnerabilities |
| Validation build directory                             | Temporary test output                                 | Inspected for sizes, then removed before ZIP creation                         |
| Validation `node_modules/`                             | Temporary dependency installation                     | Removed before ZIP creation; reproducible through `npm ci`                    |
| Editor/OS junk, caches, real `.env`, credentials       | Not developer source                                  | Secret scan and final ZIP inventory                                           |

No canonical backend or `public/api` file was deleted or changed.
