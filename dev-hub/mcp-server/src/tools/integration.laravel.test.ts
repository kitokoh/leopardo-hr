import { describe, expect, it, beforeAll } from "vitest";
import { ApiClient } from "../api-client.js";
import { executeTool } from "./execute.js";
import { loadAllTools } from "../manifest.js";

/**
 * Test d'intégration BOUT-EN-BOUT du serveur MCP contre une VRAIE instance
 * Laravel (issue #10404).
 *
 * Pourquoi ce fichier existe : `execute.test.ts` et `actions.test.ts` mockent
 * `fetch`. Un mock prouve que le code appelle l'URL attendue, jamais que le
 * contrat tient : ni la forme réelle de la réponse (`data.status`,
 * `data.pending_action_id`, `data.confirm_endpoint`), ni les codes d'erreur
 * (`AI_ACTION_NOT_SENSITIVE`, `AI_TOOL_PERMISSION_DENIED`, `AI_TOOL_UNKNOWN`),
 * ni le fait que la proposition ne produit AUCUN effet métier.
 *
 * Ce test ne mocke RIEN : il parle HTTP à l'instance décrite par
 * `MCP_IT_BASE_URL` avec le token Sanctum `MCP_IT_TOKEN`. Il est donc
 * volontairement ignoré quand ces variables sont absentes — `npm test` reste
 * vert hors ligne, et la CI l'exécute via `npm run test:integration`
 * (voir dev-hub/mcp-server/scripts/it-up.sh).
 *
 * Variables :
 *   MCP_IT_BASE_URL          ex. http://127.0.0.1:8001  (défaut: http://127.0.0.1:8001)
 *   MCP_IT_TOKEN             token Sanctum d'un manager du tenant de test
 *   MCP_IT_ABSENCE_ID        identifiant d'une absence `pending` du tenant
 *   MCP_IT_UNPRIVILEGED_TOKEN  (optionnel) token d'un rôle non habilité
 */

const BASE_URL = process.env.MCP_IT_BASE_URL ?? "http://127.0.0.1:8001";
const TOKEN = process.env.MCP_IT_TOKEN ?? "";
const ABSENCE_ID = process.env.MCP_IT_ABSENCE_ID ?? "";
const UNPRIVILEGED_TOKEN = process.env.MCP_IT_UNPRIVILEGED_TOKEN ?? "";

const RUN = TOKEN !== "" && ABSENCE_ID !== "";
const maybe = RUN ? describe : describe.skip;

/** Outil A3 réellement déclaré (route portée par TOOL_ROUTES, pas le manifeste). */
function a3Tool(name: string) {
  const tool = loadAllTools().find((candidate) => candidate.name === name);
  expect(tool, `outil ${name} absent du manifeste`).toBeDefined();
  return tool!;
}

maybe("intégration MCP ↔ Laravel réelle — /ai/actions/propose (#10404)", () => {
  let api: ApiClient;

  beforeAll(async () => {
    api = new ApiClient({ baseUrl: BASE_URL, token: TOKEN, timeoutMs: 15_000 });

    // Garde-fou : on parle bien à une instance HTTP, pas à un stub. Un /health
    // injoignable doit faire échouer le test explicitement plutôt que de le
    // laisser passer sur un mock oublié.
    const health = await fetch(`${BASE_URL}/api/v1/health/live`);
    expect(health.ok, `instance Laravel injoignable sur ${BASE_URL}`).toBe(true);
  });

  it("absence_decision crée une proposition sans effet métier", async () => {
    const before = await executeTool(a3Tool("team_absences_recent"), { status: "pending" }, api);
    expect(before.isError).toBeUndefined();

    const result = await executeTool(
      a3Tool("absence_decision"),
      { absence_id: Number(ABSENCE_ID), decision: "approve", reason: "intégration MCP" },
      api,
    );

    expect(result.isError, JSON.stringify(result)).toBeUndefined();

    // Le contrat RÉEL de POST /api/v1/ai/actions/propose : 201 + data.*.
    const payload = JSON.parse(
      (result.content[0] as { text: string }).text,
    ) as { data: { status: string; pending_action_id: string; confirm_endpoint: string; reject_endpoint: string } };

    expect(payload.data.status).toBe("confirmation_required");
    expect(payload.data.pending_action_id).toBeTruthy();
    expect(payload.data.confirm_endpoint).toBe(
      `/api/v1/ai/actions/${payload.data.pending_action_id}/confirm`,
    );
    expect(payload.data.reject_endpoint).toBe(
      `/api/v1/ai/actions/${payload.data.pending_action_id}/reject`,
    );

    // Aucun effet métier : l'absence reste `pending` tant qu'un humain n'a pas
    // confirmé. C'est la raison d'être du flux PendingAction.
    const after = await executeTool(a3Tool("team_absences_recent"), { status: "pending" }, api);
    expect(after.isError).toBeUndefined();
    const afterPayload = JSON.parse((after.content[0] as { text: string }).text) as unknown;
    expect(JSON.stringify(afterPayload)).toContain(String(ABSENCE_ID));
  });

  it("proposer une lecture est refusé par l'API (AI_ACTION_NOT_SENSITIVE)", async () => {
    const result = await executeTool(a3Tool("team_overview"), { department_id: 1 }, api);

    expect(result.isError).toBeTruthy();
    expect(JSON.stringify(result)).toContain("AI_ACTION_NOT_SENSITIVE");
  });

  it("un outil inconnu est refusé (AI_TOOL_UNKNOWN)", async () => {
    const tool = {
      ...a3Tool("absence_decision"),
      name: "outil_qui_n_existe_pas",
    };

    const result = await executeTool(tool, { absence_id: 1 }, api);

    expect(result.isError).toBeTruthy();
    expect(JSON.stringify(result)).toContain("AI_TOOL_UNKNOWN");
  });

  it.runIf(UNPRIVILEGED_TOKEN !== "")(
    "un rôle non habilité est refusé (AI_TOOL_PERMISSION_DENIED)",
    async () => {
      const unprivileged = new ApiClient({ baseUrl: BASE_URL, token: UNPRIVILEGED_TOKEN });
      const result = await executeTool(
        a3Tool("absence_decision"),
        { absence_id: Number(ABSENCE_ID), decision: "approve" },
        unprivileged,
      );

      expect(result.isError).toBeTruthy();
      expect(JSON.stringify(result)).toContain("AI_TOOL_PERMISSION_DENIED");
    },
  );
});
