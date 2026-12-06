import { describe, expect, it } from "vitest";
import {
  DEFAULT_PAGE_SIZE,
  SERVER_INSTRUCTIONS,
  annotationsFor,
  paginate,
  titleFor,
  toMcpTool,
} from "./server.js";
import { loadAllTools, loadManifest } from "./manifest.js";

/**
 * Métadonnées d'outil et pagination (issues #10352 et #10354).
 *
 * Ces tests verrouillent ce qu'un AGENT lit pour choisir un outil : sans
 * `annotations`, il ne peut pas savoir qu'un outil est destructif ; sans
 * pagination, `tools/list` sature son contexte.
 */

describe("annotations (#10352)", () => {
  it("readOnlyHint est vrai ssi la sensibilité est read", () => {
    for (const tool of loadAllTools()) {
      const annotations = annotationsFor(tool);
      expect(annotations.readOnlyHint, `${tool.name}`).toBe(tool.sensitivity === "read");
    }
  });

  it("destructiveHint est vrai pour un DELETE", () => {
    const deletes = loadAllTools().filter((tool) => tool.route?.method === "DELETE");
    expect(deletes.length).toBeGreaterThan(0);
    for (const tool of deletes) {
      expect(annotationsFor(tool).destructiveHint, `${tool.name}`).toBe(true);
    }
  });

  it("idempotentHint suit le verbe HTTP", () => {
    for (const tool of loadAllTools()) {
      const method = tool.route?.method;
      const expected = method === "GET" || method === "PUT" || method === "DELETE";
      expect(annotationsFor(tool).idempotentHint, `${tool.name}`).toBe(expected);
    }
  });

  it("openWorldHint est toujours faux (surface fermée)", () => {
    for (const tool of loadAllTools()) {
      expect(annotationsFor(tool).openWorldHint).toBe(false);
    }
  });

  it("publie outputSchema pour les outils A3 qui en portent un", () => {
    const a3 = loadManifest().tools;
    const withSchema = a3.filter((tool) => Object.keys(tool.outputSchema).length > 0);
    expect(withSchema.length).toBeGreaterThan(0);

    for (const tool of withSchema) {
      const mcpTool = toMcpTool(tool);
      expect(mcpTool.outputSchema, `${tool.name}`).toBeDefined();
    }
  });

  it("publie un title lisible sur chaque outil", () => {
    for (const tool of loadAllTools()) {
      const mcpTool = toMcpTool(tool);
      expect(mcpTool.title, `${tool.name}`).toBeTruthy();
      expect(mcpTool.title).not.toBe(tool.name);
    }
  });

  it("titleFor met la première lettre en majuscule", () => {
    expect(titleFor("team_overview")).toBe("Team overview");
    expect(titleFor("api_get_employees")).toBe("Get employees");
  });
});

describe("pagination de tools/list (#10354)", () => {
  const tools = loadAllTools();

  it("la première page est bornée et porte un curseur", () => {
    const page = paginate(tools, undefined, DEFAULT_PAGE_SIZE);
    expect(page.items.length).toBe(DEFAULT_PAGE_SIZE);
    expect(page.nextCursor).toBeDefined();
  });

  it("le parcours complet renvoie tous les outils, sans doublon ni oubli", () => {
    const seen: string[] = [];
    let cursor: string | undefined;
    let guard = 0;

    do {
      const page = paginate(tools, cursor, DEFAULT_PAGE_SIZE);
      seen.push(...page.items.map((tool) => tool.name));
      cursor = page.nextCursor;
      guard += 1;
      expect(guard).toBeLessThan(1000);
    } while (cursor !== undefined);

    expect(seen.length).toBe(tools.length);
    expect(new Set(seen).size).toBe(tools.length);
  });

  it("un curseur invalide retombe sur la première page", () => {
    const page = paginate(tools, "pas-un-curseur", DEFAULT_PAGE_SIZE);
    expect(page.items[0]!.name).toBe(tools[0]!.name);
  });

  it("la dernière page n'a pas de curseur", () => {
    const page = paginate(tools, undefined, tools.length);
    expect(page.items.length).toBe(tools.length);
    expect(page.nextCursor).toBeUndefined();
  });
});

describe("instructions serveur (#10354)", () => {
  it("documente la règle de sensibilité et la pagination", () => {
    expect(SERVER_INSTRUCTIONS).toContain("write");
    expect(SERVER_INSTRUCTIONS).toContain("nextCursor");
  });
});
