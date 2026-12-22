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
workspace. The brand apps still have a small, registered transitional set of
imports from the root umbrella app; `dev-hub/governance/frontend-workspace-registry.json`
defines that set and CI rejects additions outside it. Put new shared behavior
behind an explicit package and contract. The public Verinox site, customer
console, and operator console keep separate origins and cookies. Consult the
[frontend boundary map](../../ARCHITECTURE.md#frontend-boundaries-in-the-monorepo)
for audience, deployment, API ownership, and local commands.
