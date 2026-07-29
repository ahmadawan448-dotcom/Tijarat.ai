# Final Validation Report

Validation date: 2026-07-28 (Asia/Karachi)

| Command/check                                                                                 | Exit | Result          | Notes                                                                                                                                            |
| --------------------------------------------------------------------------------------------- | ---: | --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| `node --version`                                                                              |    0 | Pass            | `v24.16.0`                                                                                                                                       |
| `npm --version`                                                                               |    0 | Pass            | `11.13.0`                                                                                                                                        |
| `php --version`                                                                               |    1 | Blocked on PATH | `php` is not on PATH                                                                                                                             |
| `C:\xampp\php\php.exe --version`                                                              |    0 | Pass (fallback) | PHP `8.2.12` CLI                                                                                                                                 |
| `npm ci`                                                                                      |    0 | Pass            | 235 packages installed from the regenerated lockfile                                                                                             |
| `npx tsc --noEmit`                                                                            |    0 | Pass            | No diagnostics                                                                                                                                   |
| `npm run lint -- --max-warnings=0`                                                            |    0 | Pass            | Re-run after formatting                                                                                                                          |
| `npx prettier --check .`                                                                      |    0 | Pass            | Re-run after documentation and formatting                                                                                                        |
| Native PHP syntax check for every `backend/**/*.php` and `public/api/**/*.php` with XAMPP PHP |    0 | Pass            | 44 PHP files, no syntax errors                                                                                                                   |
| `npm run test:php`                                                                            |    0 | Pass            | 49 passed, 0 failed; script discovered XAMPP PHP automatically                                                                                   |
| `npm run scan:secrets`                                                                        |    0 | Pass            | 6 configured path groups scanned                                                                                                                 |
| `npm audit --omit=dev`                                                                        |    0 | Pass            | 0 production vulnerabilities                                                                                                                     |
| `npm audit`                                                                                   |    1 | Fail (dev-only) | 5 high-severity `brace-expansion`/`minimatch` findings in ESLint dependency paths; suggested fix requires breaking ESLint 10 and was not applied |
| `npx vite build --outDir .baseline-validation-build --emptyOutDir`                            |    0 | Pass            | Temporary output only; no `dist` or `release` created                                                                                            |
| Frontend startup on `127.0.0.1:4177`                                                          |    0 | Pass            | `/` and `/privacy-policy` returned HTTP 200                                                                                                      |
| PHP startup on `127.0.0.1:8091`                                                               |    0 | Pass            | Server started; `/api/health.php` returned expected HTTP 503 `configuration_incomplete` without credentials                                      |
| Analyser request-path inspection                                                              |    0 | Pass            | Relative `/api/chat.php` and `/api/lead.php`; no disable flag                                                                                    |
| Backend/API hash comparison                                                                   |    0 | Pass            | 0 differences across 62 protected files                                                                                                          |
| Import/dead-file verification                                                                 |    0 | Pass            | Only reachable Sheet UI retained; TypeScript/build prove no broken imports                                                                       |
| Prohibited-content scan                                                                       |    0 | Pass            | No prohibited metrics, PKR packages, unsupported availability, fake revenue, fake person, bright CTA colors or handoff flag                      |

## Temporary production bundle

- JavaScript: 606.55 kB raw, 185.29 kB gzip.
- CSS: 52.16 kB raw, 10.21 kB gzip.
- Migrated images: 77.02 kB to 122.47 kB each.
- Vite warning: `vite-tsconfig-paths` is now redundant in Vite 8, but it remains because the approved baseline explicitly requires the TypeScript path plugin and no unrelated toolchain migration was approved.

## Important findings

- Production dependencies audit cleanly.
- The full audit is not clean because of development-only lint tooling. `npm audit fix --force` was intentionally not used because it would perform an unapproved breaking major-version change.
- No external OpenAI, Postmark, Google Calendar, n8n, or production call was made.
- The local PHP health response confirms execution while correctly refusing to report healthy without local configuration.
