import { afterAll, beforeAll, describe, expect, it, vi } from "vitest";
import { startHttp, isOriginAllowed, type HttpHandle } from "./http.js";
import { ApiClient } from "../api-client.js";
import { loadAllTools } from "../manifest.js";

/**
 * Durcissement du transport Streamable HTTP (issue #10355).
 *
 * Trois modes de panne réels, invisibles en test unitaire :
 *   - un corps géant lu intégralement en mémoire (DoS) ;
 *   - une origine non autorisée (DNS rebinding) ;
 *   - une méthode non gérée qui tombe dans le handler MCP.
 */

const realFetch = globalThis.fetch;

let handle: HttpHandle;
let baseUrl: string;

beforeAll(async () => {
  vi.stubGlobal("fetch", (input: RequestInfo | URL, init?: RequestInit) => {
    const url = typeof input === "string" ? input : input instanceof URL ? input.href : input.url;
    if (url.startsWith("http://127.0.0.1") || url.startsWith("http://localhost")) {
      return realFetch(input, init);
    }
    return Promise.resolve(new Response(JSON.stringify({ data: [] }), { status: 200 }));
  });

  const api = new ApiClient({ baseUrl: "https://api.test", token: "tok" });
  handle = await startHttp(loadAllTools(), api, {
    port: 0,
    host: "127.0.0.1",
    maxBodyBytes: 1024,
    allowedOrigins: ["https://app.leopardo.test"],
  });
  baseUrl = handle.url;
});

afterAll(async () => {
  await handle.close();
  vi.unstubAllGlobals();
});

describe("durcissement HTTP (#10355)", () => {
  it("refuse un corps au-delà de la limite (413)", async () => {
    const response = await fetch(`${baseUrl}/mcp`, {
      method: "POST",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({ jsonrpc: "2.0", id: 1, method: "ping", params: {}, padding: "x".repeat(4096) }),
    });

    expect(response.status).toBe(413);
  });

  it("refuse une origine non autorisée (403)", async () => {
    const response = await fetch(`${baseUrl}/mcp`, {
      method: "POST",
      headers: { "content-type": "application/json", origin: "https://evil.example" },
      body: JSON.stringify({ jsonrpc: "2.0", id: 1, method: "ping", params: {} }),
    });

    expect(response.status).toBe(403);
  });

  it("accepte une origine autorisée", async () => {
    const response = await fetch(`${baseUrl}/mcp`, {
      method: "POST",
      headers: {
        "content-type": "application/json",
        accept: "application/json, text/event-stream",
        origin: "https://app.leopardo.test",
      },
      body: JSON.stringify({
        jsonrpc: "2.0",
        id: 1,
        method: "initialize",
        params: {
          protocolVersion: "2025-06-18",
          capabilities: {},
          clientInfo: { name: "vitest", version: "1.0.0" },
        },
      }),
    });

    expect(response.status).toBe(200);
  });

  it("accepte l'absence d'origine (client non-navigateur)", async () => {
    const response = await fetch(`${baseUrl}/mcp`, {
      method: "POST",
      headers: { "content-type": "application/json", accept: "application/json, text/event-stream" },
      body: JSON.stringify({
        jsonrpc: "2.0",
        id: 1,
        method: "initialize",
        params: {
          protocolVersion: "2025-06-18",
          capabilities: {},
          clientInfo: { name: "vitest", version: "1.0.0" },
        },
      }),
    });

    expect(response.status).toBe(200);
  });

  it("répond 405 à une méthode non gérée sur /mcp", async () => {
    const response = await fetch(`${baseUrl}/mcp`, { method: "GET" });
    expect(response.status).toBe(405);
    expect(response.headers.get("allow")).toBe("POST");
  });

  it("répond 404 hors /mcp et /healthz", async () => {
    const response = await fetch(`${baseUrl}/inconnu`);
    expect(response.status).toBe(404);
  });
});

describe("isOriginAllowed", () => {
  it("sans allowlist, tout passe (compatibilité)", () => {
    expect(isOriginAllowed("https://evil.example", undefined)).toBe(true);
  });

  it("avec allowlist, seule une origine listée passe", () => {
    expect(isOriginAllowed("https://app.leopardo.test", ["https://app.leopardo.test"])).toBe(true);
    expect(isOriginAllowed("https://evil.example", ["https://app.leopardo.test"])).toBe(false);
  });

  it("l'absence d'origine est toujours acceptée", () => {
    expect(isOriginAllowed(undefined, [])).toBe(true);
  });
});
