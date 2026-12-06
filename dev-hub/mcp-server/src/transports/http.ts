import { createServer, type IncomingMessage, type ServerResponse } from "node:http";
import { StreamableHTTPServerTransport } from "@modelcontextprotocol/sdk/server/streamableHttp.js";
import type { ToolDefinition } from "../manifest.js";
import type { ApiClient } from "../api-client.js";
import { buildServer } from "../server.js";

/**
 * Transport Streamable HTTP (MCP-2, #9736) — clients MCP distants.
 *
 * Endpoints :
 *   POST /mcp     — requêtes JSON-RPC MCP (stateless : un serveur par requête)
 *   GET  /healthz — sonde de disponibilité (aucune donnée métier)
 *
 * Durcissement (issue #10355) :
 *   - limite de taille du corps (413 au-delà) : un POST géant ne doit pas être
 *     lu intégralement en mémoire ;
 *   - validation `Origin` (403) : sans elle, une page web malveillante peut
 *     parler au serveur local via DNS rebinding ;
 *   - 405 explicite sur les méthodes non gérées.
 */
export interface HttpOptions {
  port: number;
  host: string;
  /** Taille maximale du corps d'une requête, en octets (défaut 1 Mio). */
  maxBodyBytes?: number;
  /**
   * Origines autorisées. `undefined` = aucune restriction d'origine (défaut
   * historique, à réserver au développement). Une liste vide refuse toute
   * origine présente. L'absence d'en-tête `Origin` (clients non-navigateur)
   * est toujours acceptée.
   */
  allowedOrigins?: string[];
}

export interface HttpHandle {
  /** Port réellement lié — utile quand `options.port` vaut 0 (port éphémère). */
  port: number;
  url: string;
  close: () => Promise<void>;
}

const DEFAULT_MAX_BODY_BYTES = 1024 * 1024;

export async function startHttp(
  tools: ToolDefinition[],
  api: ApiClient,
  options: HttpOptions,
): Promise<HttpHandle> {
  const maxBodyBytes = options.maxBodyBytes ?? DEFAULT_MAX_BODY_BYTES;

  const httpServer = createServer((req: IncomingMessage, res: ServerResponse) => {
    void handle(req, res, tools, api, { maxBodyBytes, allowedOrigins: options.allowedOrigins });
  });

  await new Promise<void>((resolve) => {
    httpServer.listen(options.port, options.host, resolve);
  });

  const address = httpServer.address();
  const boundPort = typeof address === "object" && address !== null ? address.port : options.port;

  return {
    port: boundPort,
    url: `http://${options.host}:${boundPort}`,
    close: () =>
      new Promise<void>((resolve, reject) => {
        httpServer.close((err) => (err ? reject(err) : resolve()));
      }),
  };
}

interface GuardOptions {
  maxBodyBytes: number;
  allowedOrigins: string[] | undefined;
}

async function handle(
  req: IncomingMessage,
  res: ServerResponse,
  tools: ToolDefinition[],
  api: ApiClient,
  guard: GuardOptions,
): Promise<void> {
  const url = new URL(req.url ?? "/", `http://${req.headers.host ?? "localhost"}`);

  if (url.pathname === "/healthz") {
    res.writeHead(200, { "content-type": "application/json" });
    res.end(JSON.stringify({ status: "ok", tools: tools.length }));
    return;
  }

  if (url.pathname !== "/mcp") {
    res.writeHead(404, { "content-type": "application/json" });
    res.end(JSON.stringify({ error: "not_found" }));
    return;
  }

  // Validation d'origine (DNS rebinding). L'absence d'`Origin` est acceptée :
  // les clients MCP non-navigateur (IDE, CLI) n'en envoient pas.
  if (!isOriginAllowed(req.headers.origin, guard.allowedOrigins)) {
    res.writeHead(403, { "content-type": "application/json" });
    res.end(JSON.stringify({ error: "origin_not_allowed" }));
    return;
  }

  // Seul POST porte une requête JSON-RPC dans ce transport stateless.
  if (req.method !== "POST") {
    res.writeHead(405, { "content-type": "application/json", allow: "POST" });
    res.end(JSON.stringify({ error: "method_not_allowed" }));
    return;
  }

  // Limite de taille : on refuse AVANT de lire le corps en mémoire.
  const declaredLength = Number.parseInt(req.headers["content-length"] ?? "", 10);
  if (Number.isFinite(declaredLength) && declaredLength > guard.maxBodyBytes) {
    res.writeHead(413, { "content-type": "application/json" });
    res.end(JSON.stringify({ error: "payload_too_large" }));
    return;
  }

  // Stateless : un serveur + un transport par requête (pas de session à
  // maintenir côté serveur MCP — l'état métier vit dans Laravel).
  const server = buildServer(tools, api);
  const transport = new StreamableHTTPServerTransport({ sessionIdGenerator: undefined });

  res.on("close", () => {
    void transport.close();
    void server.close();
  });

  await server.connect(transport);
  await transport.handleRequest(req, res);
}

/**
 * `undefined` (pas d'allowlist) → tout est accepté (compatibilité).
 * Pas d'en-tête `Origin` → accepté (client non-navigateur).
 * Sinon, l'origine doit figurer dans l'allowlist.
 */
export function isOriginAllowed(origin: string | undefined, allowedOrigins: string[] | undefined): boolean {
  if (allowedOrigins === undefined) {
    return true;
  }
  if (origin === undefined) {
    return true;
  }
  return allowedOrigins.includes(origin);
}
