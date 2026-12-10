# Leopardo Web

Frontend Next.js des vitrines publiques : portail unifié, pages commerciales et
surfaces publiques par métier. L'espace entreprise authentifié vit dans
[`front/dashboard`](../dashboard) et le back-office plateforme dans
[`front/admin-dashboard`](../admin-dashboard).

## Required build-time environment variables

The production build **fails fast** without these two variables — they are not
optional defaults (issues #7963, #3452/#4600):

- `NEXT_PUBLIC_API_URL` — public base URL of the API consumed by the browser
  (SDK, forms, checkout). There is no hard-coded remote fallback: a production
  build without it aborts instead of shipping a frontend pointed at the wrong
  backend.
- `NEXT_PUBLIC_SITE_URL` — brand domain used for canonicals, `sitemap.xml`,
  JSON-LD and hreflang alternates. `DEFAULT_SITE_URL` (`leopardo-rh.com`) is
  NXDOMAIN, so a production build without it aborts rather than emitting
  canonicals to a dead domain.

For local development, the API is expected at `http://localhost:8000/api/v1`
and the unified site at `http://localhost:3000`.

Create a local env file when you want an explicit override:

```bash
npm ci
cp .env.local.example .env.local
npm run dev
```

On Windows PowerShell, replace the copy command with:

```bash
Copy-Item .env.local.example .env.local
```

Open [http://localhost:3000](http://localhost:3000) for the unified experience.
The vertical surfaces are also available by path in the same local server:
`/restaurants`, `/boutiques`, `/stay`, `/entreprises`, `/billets`,
`/pharmacies`, `/operateurs` and `/emploi`.

To run one vertical as its own local app instance, first stop the unified dev
server, then use the PowerShell launcher from this directory:

```powershell
.\scripts\dev-surface.ps1 -Surface restaurant
```

The launcher binds that one identity to `localhost` on its dedicated port. The
available surfaces and ports are printed in the launcher. Run one Next.js dev
server at a time from this project directory.

Start the local API and database from the repository root by following
[`DEVELOPMENT.md`](../../DEVELOPMENT.md). The frontend can render public pages
without the API, but sign-in, data and write actions need the local API.

## Useful commands

```bash
npm run dev
npm run lint
npm run build
```
