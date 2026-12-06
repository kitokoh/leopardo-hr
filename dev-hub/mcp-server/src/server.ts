import { Server } from "@modelcontextprotocol/sdk/server/index.js";
import {
  CallToolRequestSchema,
  ListResourcesRequestSchema,
  ListToolsRequestSchema,
  ReadResourceRequestSchema,
} from "@modelcontextprotocol/sdk/types.js";
import type { CallToolResult, ReadResourceResult, Tool } from "@modelcontextprotocol/sdk/types.js";
import type { ToolDefinition } from "./manifest.js";
import { executeTool } from "./tools/execute.js";
import { readResource, listResources } from "./resources.js";
import type { ApiClient } from "./api-client.js";

/**
 * Construit le serveur MCP à partir du manifeste d'outils (MCP-2, #9736).
 *
 * On utilise l'API BAS NIVEAU (`Server` + handlers JSON-RPC) et non
 * `McpServer.registerTool` : le manifeste porte des schémas **JSON Schema**
 * (produits par `AIToolDefinition`, contrat A3) et non des schémas Zod — les
 * passer tels quels préserve le contrat déclaré par les BC sans le réécrire.
 *
 * `tools/list` renvoie EXACTEMENT les outils du manifeste : le serveur ne
 * connaît aucun nom d'outil en dur, il ne fait que relayer le contrat déclaré
 * par les BC propriétaires (AIToolDefinition, #6850).
 */

/** Taille de page par défaut de `tools/list` (issue #10354). */
export const DEFAULT_PAGE_SIZE = 50;

/**
 * Instructions serveur (issue #10354) : ce que l'agent doit savoir AVANT de
 * choisir un outil. Elles sont renvoyées à l'initialisation.
 */
export const SERVER_INSTRUCTIONS = [
  "Serveur MCP Leopardo — accès à l'API métier /api/v1 (RH, paie, pointage, absences, CRM, verticales).",
  "Chaque outil est scopé au tenant de l'utilisateur : l'autorisation (RBAC + Policy) est appliquée par l'API, jamais par ce serveur.",
  "Règle de sensibilité : les outils `read` s'exécutent directement ; les outils `write`/`send` ne s'exécutent JAMAIS directement — ils créent une proposition (`pending_action_id`) qu'un humain doit confirmer.",
  "`tools/list` est paginé : suivez `nextCursor` jusqu'à épuisement pour découvrir tous les outils.",
  "En cas d'erreur, lisez le code stable en tête du message ([TOOL_UNKNOWN], [API_ERROR], [NETWORK_ERROR]…) pour décider de réessayer ou d'alerter.",
].join("\n");

export function buildServer(tools: ToolDefinition[], api: ApiClient): Server {
  const server = new Server(
    { name: "leopardo-mcp", version: "0.1.0" },
    { capabilities: { tools: {}, resources: {} }, instructions: SERVER_INSTRUCTIONS },
  );

  server.setRequestHandler(ListToolsRequestSchema, async (request) => {
    const page = paginate(tools, request.params?.cursor, DEFAULT_PAGE_SIZE);
    return {
      tools: page.items.map(toMcpTool),
      ...(page.nextCursor === undefined ? {} : { nextCursor: page.nextCursor }),
    };
  });

  server.setRequestHandler(CallToolRequestSchema, async (request): Promise<CallToolResult> => {
    const tool = tools.find((candidate) => candidate.name === request.params.name);
    if (tool === undefined) {
      return {
        isError: true,
        content: [
          { type: "text", text: `[TOOL_UNKNOWN] Outil inconnu : '${request.params.name}' (fail-closed).` },
        ],
        structuredContent: {
          error: { code: "TOOL_UNKNOWN", message: `Outil inconnu : '${request.params.name}'` },
        },
      };
    }

    return executeTool(tool, (request.params.arguments ?? {}) as Record<string, unknown>, api);
  });

  server.setRequestHandler(ListResourcesRequestSchema, async () => ({ resources: listResources(tools) }));

  server.setRequestHandler(
    ReadResourceRequestSchema,
    async (request): Promise<ReadResourceResult> => readResource(request.params.uri, tools),
  );

  return server;
}

/**
 * Traduit une définition du manifeste en `Tool` MCP complet (issue #10352).
 *
 * On publie `title`, `outputSchema` et `annotations` — sans quoi un agent ne
 * peut ni lire le résultat typé, ni savoir qu'un outil est destructif sans
 * interpréter son nom.
 */
export function toMcpTool(tool: ToolDefinition): Tool {
  const annotations = annotationsFor(tool);
  const outputSchema = tool.outputSchema as { type: "object"; [key: string]: unknown } | undefined;
  const hasOutputSchema =
    outputSchema !== undefined &&
    typeof outputSchema === "object" &&
    Object.keys(outputSchema).length > 0;

  return {
    name: tool.name,
    title: titleFor(tool.name),
    description: tool.description,
    inputSchema: tool.inputSchema as { type: "object"; [key: string]: unknown },
    ...(hasOutputSchema ? { outputSchema } : {}),
    annotations,
  };
}

/**
 * Annotations dérivées de la sensibilité et du verbe HTTP (issue #10352).
 *
 * - `readOnlyHint` : vrai ssi l'outil est une lecture ;
 * - `destructiveHint` : vrai pour un `DELETE` (suppression irréversible) ;
 * - `idempotentHint` : vrai pour `GET`/`PUT`/`DELETE` (rejouer ne change rien) ;
 * - `openWorldHint` : faux — la surface est fermée et tenant-scopée.
 */
export function annotationsFor(tool: ToolDefinition): NonNullable<Tool["annotations"]> {
  const method = tool.route?.method;
  const readOnly = tool.sensitivity === "read";

  return {
    title: titleFor(tool.name),
    readOnlyHint: readOnly,
    destructiveHint: method === "DELETE",
    idempotentHint: method === "GET" || method === "PUT" || method === "DELETE",
    openWorldHint: false,
  };
}

/** Nom lisible dérivé du nom d'outil (`team_overview` → `Team overview`). */
export function titleFor(name: string): string {
  const words = name.replace(/^api_/, "").split("_").filter((word) => word.length > 0);
  if (words.length === 0) {
    return name;
  }
  const [first, ...rest] = words;
  return [first!.charAt(0).toUpperCase() + first!.slice(1), ...rest].join(" ");
}

interface Page<T> {
  items: T[];
  nextCursor?: string;
}

/**
 * Pagination par curseur opaque (issue #10354).
 *
 * Le curseur est l'index de départ encodé en base64 — opaque pour le client,
 * stable et sans état serveur. Un curseur invalide retombe sur la première
 * page plutôt que d'échouer : un client ne doit pas rester bloqué.
 */
export function paginate<T>(items: T[], cursor: string | undefined, pageSize: number): Page<T> {
  const start = decodeCursor(cursor);
  const end = start + pageSize;
  const slice = items.slice(start, end);

  return {
    items: slice,
    ...(end < items.length ? { nextCursor: encodeCursor(end) } : {}),
  };
}

function encodeCursor(offset: number): string {
  return Buffer.from(String(offset), "utf8").toString("base64url");
}

function decodeCursor(cursor: string | undefined): number {
  if (cursor === undefined || cursor === "") {
    return 0;
  }
  const decoded = Number.parseInt(Buffer.from(cursor, "base64url").toString("utf8"), 10);
  return Number.isInteger(decoded) && decoded >= 0 ? decoded : 0;
}
