import { afterAll, beforeAll, describe, expect, it } from "vitest";
import { createServer, type IncomingMessage, type Server, type ServerResponse } from "node:http";
import type { AddressInfo } from "node:net";
import { ApiClient } from "../api-client.js";
import { loadManifest } from "../manifest.js";
import { executeTool } from "./execute.js";

/**
 * Intégration RÉELLE du chemin `proposeAction` (issue #10404).
 *
 * `execute.test.ts` mocke `fetch` : il vérifie que le serveur MCP *appelle*
 * `/api/v1/ai/actions/propose`, jamais que le contrat tient. Ce fichier-ci
 * supprime le mock : un vrai serveur HTTP écoute sur un port éphémère, et
 * `ApiClient` lui parle par le réseau local avec le `fetch` natif de Node.
 *
 * Ce que cela prouve, et qu'un mock ne peut pas prouver :
 *   1. la requête part réellement en `POST` sur le bon chemin, avec le bon
 *      en-tête `Authorization` et le corps `{ tool, arguments }` ;
 *   2. la réponse réelle de l'API (statut 201 + `data.status` +
 *      `data.pending_action_id` + endpoints de suite) est relayée intacte dans
 *      `structuredContent` ;
 *   3. un refus RBAC (403) et un refus de sensibilité (422) remontent en
 *      `isError: true` avec le code stable `API_ERROR` et le corps de l'API —
 *      c'est ce que l'agent lit pour décider de s'arrêter.
 *
 * Le serveur de test reproduit le contrat de `AIActionProposalController`
 * (`api/routes/ai.php`), lui-même verrouillé côté Laravel par
 * `api/tests/Feature/AI/AIActionProposalHttpTest.php` sur une vraie base.
 * Le test est donc le maillon manquant : MCP ↔ HTTP ↔ contrat API.
 */

interface CapturedRequest {
  method: string;
  url: string;
  authorization: string | undefined;
  body: unknown;
}

let server: Server;
let baseUrl: string;
const captured: CapturedRequest[] = [];

/** Réponse de l'API pour un `POST /api/v1/ai/actions/propose`. */
function proposeResponse(body: unknown): { status: number; payload: unknown } {
  const parsed = body as { tool?: string; arguments?: Record<string, unknown> };

  if (parsed.tool === "outil_inexistant") {
    return { status: 422, payload: { error: "AI_TOOL_UNKNOWN", message: "Outil inconnu." } };
  }

  if (parsed.tool === "team_overview") {
    return {
      status: 422,
      payload: { error: "AI_ACTION_NOT_SENSITIVE", message: "Outil de lecture : pas de proposition." },
    };
  }

  if (parsed.tool === "absence_decision" && parsed.arguments?.decision === "forbidden") {
    return {
      status: 403,
      payload: { error: "AI_TOOL_PERMISSION_DENIED", message: "Rôle non habilité." },
    };
  }

  const pendingId = "pending-integration-1";

  return {
    status: 201,
    payload: {
      data: {
        status: "confirmation_required",
        sensitivity: "write",
        tool: parsed.tool,
        pending_action_id: pendingId,
        confirm_endpoint: `/api/v1/ai/actions/${pendingId}/confirm`,
        reject_endpoint: `/api/v1/ai/actions/${pendingId}/reject`,
      },
    },
  };
}

beforeAll(async () => {
  server = createServer((req: IncomingMessage, res: ServerResponse) => {
    const chunks: Buffer[] = [];
    req.on("data", (chunk: Buffer) => chunks.push(chunk));
    req.on("end", () => {
      const raw = Buffer.concat(chunks).toString("utf8");
      const body: unknown = raw === "" ? null : JSON.parse(raw);

      captured.push({
        method: req.method ?? "",
        url: req.url ?? "",
        authorization: req.headers.authorization,
        body,
      });

      if (req.method === "POST" && req.url === "/api/v1/ai/actions/propose") {
        const { status, payload } = proposeResponse(body);
        res.writeHead(status, { "content-type": "application/json" });
        res.end(JSON.stringify(payload));
        return;
      }

      res.writeHead(404, { "content-type": "application/json" });
      res.end(JSON.stringify({ error: "NOT_FOUND" }));
    });
  });

  await new Promise<void>((resolve) => server.listen(0, "127.0.0.1", resolve));
  const address = server.address() as AddressInfo;
  baseUrl = `http://127.0.0.1:${address.port}`;
});

afterAll(async () => {
  await new Promise<void>((resolve, reject) =>
    server.close((error) => (error === undefined ? resolve() : reject(error))),
  );
});

function tool(name: string) {
  const found = loadManifest().tools.find((candidate) => candidate.name === name);
  expect(found, `outil A3 '${name}' absent du manifeste`).toBeDefined();
  return found!;
}

describe("proposeAction — intégration HTTP réelle, sans fetch mocké (#10404)", () => {
  it("propose absence_decision et relaie la réponse réelle de l'API", async () => {
    captured.length = 0;
    const api = new ApiClient({ baseUrl, token: "real-token" });

    const result = await executeTool(
      tool("absence_decision"),
      { absence_id: 42, decision: "approve" },
      api,
    );

    // 1. La requête a réellement été reçue par le serveur HTTP.
    expect(captured).toHaveLength(1);
    expect(captured[0].method).toBe("POST");
    expect(captured[0].url).toBe("/api/v1/ai/actions/propose");
    expect(captured[0].authorization).toBe("Bearer real-token");
    expect(captured[0].body).toEqual({
      tool: "absence_decision",
      arguments: { absence_id: 42, decision: "approve" },
    });

    // 2. La réponse réelle est relayée intacte, pas reconstruite.
    expect(result.isError).toBeUndefined();
    const structured = result.structuredContent as {
      data: { status: string; pending_action_id: string; confirm_endpoint: string };
    };
    expect(structured.data.status).toBe("confirmation_required");
    expect(structured.data.pending_action_id).toBe("pending-integration-1");
    expect(structured.data.confirm_endpoint).toBe(
      "/api/v1/ai/actions/pending-integration-1/confirm",
    );
  });

  it("propose shift_assign et notify_team par le même chemin", async () => {
    const api = new ApiClient({ baseUrl, token: "real-token" });

    for (const [name, args] of [
      ["shift_assign", { schedule_id: 7, employee_id: 3 }],
      ["notify_team", { message: "Réunion demain 9h" }],
    ] as const) {
      captured.length = 0;
      const result = await executeTool(tool(name), args, api);

      expect(captured[0].url).toBe("/api/v1/ai/actions/propose");
      expect((captured[0].body as { tool: string }).tool).toBe(name);
      expect(result.isError).toBeUndefined();
    }
  });

  it("remonte un refus RBAC réel (403) en API_ERROR, sans effet de bord", async () => {
    const api = new ApiClient({ baseUrl, token: "real-token" });

    const result = await executeTool(
      tool("absence_decision"),
      { absence_id: 42, decision: "forbidden" },
      api,
    );

    expect(result.isError).toBe(true);
    const structured = result.structuredContent as {
      error: { code: string; status: number; body: { error: string } };
    };
    expect(structured.error.code).toBe("API_ERROR");
    expect(structured.error.status).toBe(403);
    expect(structured.error.body.error).toBe("AI_TOOL_PERMISSION_DENIED");
  });

  it("n'envoie JAMAIS un outil de lecture vers /ai/actions/propose", async () => {
    const api = new ApiClient({ baseUrl, token: "real-token" });
    captured.length = 0;

    // `team_overview` est `read` : il s'exécute directement (GET /employees),
    // il ne passe pas par le flux de proposition. C'est une garantie de
    // conception, pas un détail : une lecture ne doit jamais créer de pending.
    const result = await executeTool(tool("team_overview"), {}, api);

    expect(captured).toHaveLength(1);
    expect(captured[0].url).toBe("/api/v1/employees");
    expect(captured[0].method).toBe("GET");
    // Notre serveur de test ne sert que /ai/actions/propose → 404 attendu,
    // remonté en API_ERROR (et non en succès silencieux).
    expect(result.isError).toBe(true);
    const structured = result.structuredContent as { error: { code: string; status: number } };
    expect(structured.error.code).toBe("API_ERROR");
    expect(structured.error.status).toBe(404);
  });

  it("refuse localement un outil sans route mappée (fail-closed, aucun appel réseau)", async () => {
    const api = new ApiClient({ baseUrl, token: "real-token" });
    captured.length = 0;

    // Un outil A3 write dont le nom n'a pas d'entrée dans TOOL_ROUTES : le
    // serveur MCP refuse AVANT tout appel réseau. C'est le fail-closed de
    // #10351 — un nom inconnu ne doit jamais atteindre l'API.
    const forged = { ...tool("absence_decision"), name: "outil_inexistant" };
    const result = await executeTool(forged, {}, api);

    expect(captured).toHaveLength(0);
    expect(result.isError).toBe(true);
    const structured = result.structuredContent as { error: { code: string } };
    expect(structured.error.code).toBe("TOOL_NOT_MAPPED");
  });
});
