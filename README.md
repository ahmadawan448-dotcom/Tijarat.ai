# Tijarat AI Website

Developer-ready baseline for the Tijarat AI website and business automation analyser.

## Architecture

- React 19, TypeScript, Vite 8 and Tailwind CSS 4 frontend.
- npm with committed `package-lock.json`.
- Existing custom PHP backend under `backend/`.
- Public PHP endpoints under `public/api/`.
- Static frontend plus PHP deployment for Hostinger; no production Node.js server.

## Start locally

```powershell
npm ci
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

Then, in another terminal:

```powershell
npm run dev
```

If PHP is available on PATH, use `php` instead of the XAMPP path. Vite proxies relative `/api` requests to `127.0.0.1:8080`.

## Validate

```powershell
npx tsc --noEmit
npm run lint -- --max-warnings=0
npx prettier --check .
npm run test:php
npm run scan:secrets
npm audit --omit=dev
```

Use a temporary Vite output directory for validation when you do not want `dist/`:

```powershell
npx vite build --outDir .baseline-validation-build --emptyOutDir
```

## Read first

Start with [`docs/baseline-merge/DEVELOPER_START_HERE.md`](docs/baseline-merge/DEVELOPER_START_HERE.md). The same folder records source hashes, every merge decision, cleanup, protected backend boundaries, frontend migration choices and exact validation results.

Two pre-deployment approvals remain: final legal copy for the canonical legal routes and license/provenance confirmation for the migrated industry images. A routing/prerender ADR is also required before broader multi-page work.

Do not commit real configuration, private runtime data, `node_modules/`, `dist/`, `release/`, or credentials. Use `deployment/HOSTINGER_BACKEND_DEPLOYMENT.md` for the deployment model.
