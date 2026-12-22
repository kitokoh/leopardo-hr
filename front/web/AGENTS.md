<!-- BEGIN:nextjs-agent-rules -->
# This is NOT the Next.js you know

This version has breaking changes — APIs, conventions, and file structure may all differ from your training data. Read the relevant guide in `node_modules/next/dist/docs/` before writing any code. Heed deprecation notices.
<!-- END:nextjs-agent-rules -->

## Workspace ownership and imports

`front/web/src/` is the root umbrella application. The named brand and Verinox
directories are independent workspaces with their own routes and runtime:
`restaurant-app`, `retail-app`, `hospitality-app`, `trade-app`, `travel-app`,
`pharmacy-app`, `vtc-app`, `careers-app`, `verinox-app`,
`verinox-console-app`, and `verinox-admin-app`.

Choose a workspace explicitly for development and verification. Do not import
private source, route handlers, session helpers, or components from another
workspace. Shared behavior must have an explicit shared package and contract.
The public Verinox site, customer console, and operator console must keep
separate origins and cookies. Follow the repository's
[`frontend boundary map`](../../docs/architecture/FRONTEND_BOUNDARIES.md) for
audience, deployment, API ownership, and local commands.
