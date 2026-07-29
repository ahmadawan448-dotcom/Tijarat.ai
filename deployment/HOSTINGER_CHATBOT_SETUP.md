# Hostinger Chatbot Setup

The chatbot now uses the private backend architecture. Follow [HOSTINGER_BACKEND_DEPLOYMENT.md](./HOSTINGER_BACKEND_DEPLOYMENT.md) for the current release process, private directory layout, configuration, health checks and troubleshooting.

Do not upload `backend`, `deployment`, source files, tests, a real config, runtime JSONL data or rate-limit files directly into `public_html`. Use `npm run release` and upload only the mapped release directories described in the current deployment guide.
