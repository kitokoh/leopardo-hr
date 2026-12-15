export class JsonBodyError extends Error {
  constructor(public readonly status: 400 | 413) { super(status === 413 ? 'Request body too large.' : 'Invalid request body.'); }
}

export async function readJsonBody(request: Request, maxBytes: number): Promise<unknown> {
  const declared = request.headers.get('content-length');
  if (declared !== null) {
    if (!/^\d+$/.test(declared)) throw new JsonBodyError(400);
    if (Number(declared) > maxBytes) throw new JsonBodyError(413);
  }
  const reader = request.body?.getReader();
  if (!reader) throw new JsonBodyError(400);
  const chunks: Uint8Array[] = [];
  let size = 0;
  try {
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > maxBytes) { await reader.cancel(); throw new JsonBodyError(413); }
      chunks.push(value);
    }
  } catch (error) {
    if (error instanceof JsonBodyError) throw error;
    throw new JsonBodyError(400);
  }
  const bytes = new Uint8Array(size);
  let offset = 0;
  for (const chunk of chunks) { bytes.set(chunk, offset); offset += chunk.byteLength; }
  try { return JSON.parse(new TextDecoder('utf-8', { fatal: true }).decode(bytes)) as unknown; }
  catch { throw new JsonBodyError(400); }
}
