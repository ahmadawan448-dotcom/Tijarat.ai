# Source Manifest

Merge date: 2026-07-28 (Asia/Karachi)

| Archive                                | Verified SHA-256                                                   | Extracted project root                         | Files in project root | Role                                                                                              |
| -------------------------------------- | ------------------------------------------------------------------ | ---------------------------------------------- | --------------------: | ------------------------------------------------------------------------------------------------- |
| `Tijarat-AI-Website (3).zip`           | `9415ef3202f9ba783d424b662e1397ac11984230ad6ae5128eb82a8b57c6d2c7` | `Tijarat-AI-Website/tijarat-ai-showcase-main/` |                25,008 | Canonical architecture, PHP backend/API, security, analyser behavior, build and release authority |
| `tijarat-ai-front-polish-main (2).zip` | `15303ac5f947bb738e299b4a82d00a34906953968ea7b1c33331619a587eb331` | `tijarat-ai-front-polish-main/`                |                    90 | Candidate frontend design source only                                                             |

The canonical root is a React 19, TypeScript, Vite 8, Tailwind CSS 4 frontend with a custom PHP 8 backend under `backend/` and public entry points under `public/api/`. It also contained generated dependencies, build output, release packages, a Lovable handoff copy, a separate hero reference project, and private runtime directories. Those non-source categories were excluded from the baseline.

The Lovable root is a frontend-only React/Vite project. It has no PHP backend, changes API and Vite behavior in unsafe ways, renames the npm package, and includes a Bun lockfile. It was never used as the base.

The clean canonical copy contained 158 files before selective migration. The final source retains 57 canonical backend files and 5 canonical `public/api` files byte-for-byte.
