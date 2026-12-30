import http from 'node:http';

const port = Number(process.argv[2]);
if (![3001, 3002].includes(port)) {
  throw new Error('Le proxy E2E accepte uniquement les ports locaux 3001 et 3002.');
}

const server = http.createServer((request, response) => {
  if (!['GET', 'HEAD'].includes(request.method ?? '') ||
      !request.url?.startsWith('/') || request.url.startsWith('//')) {
    response.writeHead(405, { 'content-type': 'text/plain; charset=utf-8' });
    response.end('Local E2E proxy accepts GET/HEAD paths only.');
    return;
  }

  const upstream = http.request({
    hostname: '127.0.0.1',
    port: 3000,
    method: request.method,
    path: request.url,
    headers: {
      ...request.headers,
      host: '127.0.0.1:3000',
      'x-forwarded-host': '127.0.0.1:' + port,
      'x-forwarded-proto': 'http',
    },
  }, (upstreamResponse) => {
    response.writeHead(upstreamResponse.statusCode ?? 502, upstreamResponse.headers);
    upstreamResponse.pipe(response);
  });

  upstream.on('error', () => {
    if (!response.headersSent) {
      response.writeHead(502, { 'content-type': 'text/plain; charset=utf-8' });
    }
    response.end('Local E2E frontend is unavailable.');
  });
  request.pipe(upstream);
});

server.on('upgrade', (request, socket, head) => {
  const pathname = new URL(request.url ?? '/', 'http://127.0.0.1').pathname;
  if (pathname !== '/_next/webpack-hmr') {
    socket.destroy();
    return;
  }

  // The portal is a second same-origin view of the local Next dev server.
  // Forward only Next's local HMR channel so client components hydrate there;
  // every other websocket path remains closed.
  const upstream = http.request({
    hostname: '127.0.0.1',
    port: 3000,
    method: 'GET',
    path: request.url,
    headers: {
      ...request.headers,
      host: '127.0.0.1:3000',
      'x-forwarded-host': `127.0.0.1:${port}`,
      'x-forwarded-proto': 'http',
    },
  });

  upstream.on('upgrade', (upstreamResponse, upstreamSocket, upstreamHead) => {
    const headers = Object.entries(upstreamResponse.headers).flatMap(([name, value]) => {
      if (value === undefined) return [];
      const values = Array.isArray(value) ? value : [value];
      return values.map((entry) => `${name}: ${entry}`);
    });
    socket.write(
      `HTTP/1.1 ${upstreamResponse.statusCode ?? 101} ${upstreamResponse.statusMessage ?? 'Switching Protocols'}\r\n` +
        `${headers.join('\r\n')}\r\n\r\n`,
    );
    if (upstreamHead.length > 0) socket.write(upstreamHead);
    if (head.length > 0) upstreamSocket.write(head);
    socket.pipe(upstreamSocket);
    upstreamSocket.pipe(socket);
    socket.on('close', () => upstreamSocket.destroy());
    upstreamSocket.on('close', () => socket.destroy());
  });
  upstream.on('response', () => socket.destroy());
  upstream.on('error', () => socket.destroy());
  upstream.end();
});
server.listen(port, '127.0.0.1', () => {
  console.log('Read-only E2E origin 127.0.0.1:' + port + ' proxies to local frontend port 3000.');
});
