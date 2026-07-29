# Developer Start Here

## Purpose

This is the clean developer baseline for the Tijarat AI marketing website and business automation analyser. The frontend is React, TypeScript, Vite and Tailwind CSS. The production backend is the existing custom PHP application; there is no production Node.js server.

## First setup

```powershell
npm ci
```

Start PHP first so the Vite `/api` proxy has a target. If `php` is on PATH:

```powershell
php -S 127.0.0.1:8080 -t public
```

On the validated Windows/XAMPP environment:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

In a second terminal:

```powershell
npm run dev
```

The frontend uses relative `/api` URLs. Do not replace them with production origins for local work.

## Commands

| Command                            | Purpose                                            |
| ---------------------------------- | -------------------------------------------------- |
| `npm run dev`                      | Vite development server with local PHP proxy       |
| `npm run build`                    | TypeScript check and normal `dist` build           |
| `npm run build:dev`                | Development-mode build                             |
| `npm run test:php`                 | Canonical PHP backend suite                        |
| `npm run scan:secrets`             | Scan release-relevant source paths                 |
| `npm run release`                  | Test, build and create Hostinger release structure |
| `npm run preview`                  | Preview a normal Vite build                        |
| `npm run lint -- --max-warnings=0` | Strict lint                                        |
| `npm run format`                   | Format source and docs                             |

Do not run `npm run release` casually; it intentionally creates generated `dist/` and `release/` output. Never add a real `tijarat-config.php`, `.env`, private storage, JSONL lead data, or rate-limit records to source control.

## Branch workflow

1. Create a short-lived branch from the approved baseline (for Codex-authored work, use `codex/<topic>`).
2. Keep frontend work separate from protected backend changes.
3. Run TypeScript, lint, formatting, PHP tests, secret scan and a temporary production build.
4. Explain any intended backend/security change and obtain explicit review before merging it.
5. Merge through a reviewed pull request; do not commit generated dependency, build or release folders.

## Protected areas

Treat `backend/`, `public/api/`, `public/.htaccess`, backend knowledge/schemas, security classes and release scripts as protected. Read `PROTECTED_BACKEND_BOUNDARIES.md` before changing them.

## Next development steps

1. Obtain counsel-approved copy for `/privacy-policy` and `/terms-of-service`; the current route shells must not be deployed as final legal content.
2. Confirm ownership/licensing for the five migrated industry images or replace them with approved assets.
3. Approve a routing/prerender ADR before adding broader multi-page navigation or a routing framework.
4. Schedule a deliberate ESLint 10/toolchain compatibility task to resolve the development-only npm audit findings; do not use `npm audit fix --force` on this baseline.
5. Run visual QA in supported browsers and with keyboard/reduced-motion settings before production release.
