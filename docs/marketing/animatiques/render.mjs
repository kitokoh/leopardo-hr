import assert from 'node:assert/strict';
import { spawn, execFile } from 'node:child_process';
import { access, mkdir, mkdtemp, readFile, rename, rm, stat, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { setTimeout } from 'node:timers/promises';
import { promisify } from 'node:util';

const exec = promisify(execFile);
const args = process.argv.slice(2);
const output = args[0];
assert(output, 'Usage: node docs/marketing/animatiques/render.mjs <dossier MP4> [identifiant]');
const selected = args[1];
const edge = process.env.LEOPARDO_EDGE_EXECUTABLE
  || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
await access(edge);
await exec('ffmpeg', ['-version'], { windowsHide: true });
await mkdir(output, { recursive: true });
const target = resolve(output);
const temporary = await mkdtemp(join(tmpdir(), 'leopardo-video-'));
const catalogs = [
  'docs/DISTRIBUTION/ANIMATIQUES_VITRINES_GRAND_PUBLIC.html',
  'docs/marketing/ANIMATIQUES_VIDEOS.html',
  'docs/GOTO_MARKET/ASSETS_PRODUCTION/VIDEOS/ANIMATIQUES_VIDEOS.html',
  'docs/DISTRIBUTION/VIDEOS/ANIMATIQUES_VIDEOS.html',
];
const sizes = { '16:9': [1280, 720], '9:16': [720, 1280], '1:1': [720, 720] };
const browser = spawn(edge, ['--headless=new', '--disable-gpu', '--no-first-run',
  '--disable-background-timer-throttling', '--disable-renderer-backgrounding',
  '--remote-debugging-port=0', '--user-data-dir=' + temporary, pathToFileURL(resolve(catalogs[0])).href],
{ windowsHide: true, stdio: ['ignore', 'ignore', 'pipe'] });
let browserLog = '';
browser.stderr.on('data', (data) => { browserLog = (browserLog + data).slice(-2000); });
let socket;
let nextMessage = 0;
const pending = new Map();
const encoders = new Set();
const results = [];
const manifest = [];
let failure;
let viewportRatio;

async function waitFor(probe, message, attempts = 120) {
  for (let attempt = 0; attempt < attempts; attempt++) {
    const result = await probe().catch(() => null);
    if (result) return result;
    await setTimeout(100);
  }
  throw new Error(message);
}

function call(method, params = {}) {
  const id = ++nextMessage;
  return new Promise((resolveResult, reject) => {
    const timeout = globalThis.setTimeout(() => {
      if (pending.delete(id)) reject(new Error('Délai dépassé · ' + method));
    }, 55000);
    pending.set(id, (result) => {
      clearTimeout(timeout);
      if (result.error) reject(new Error(JSON.stringify(result.error)));
      else resolveResult(result.result);
    });
    socket.send(JSON.stringify({ id, method, params }));
  });
}

async function evaluate(expression) {
  const reply = await call('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
  if (reply.exceptionDetails) throw new Error(JSON.stringify(reply.exceptionDetails));
  return reply.result.value;
}

async function probe(file, film) {
  const bytes = await readFile(file);
  function children(start = 0, end = bytes.length) {
    const boxes = [];
    for (let offset = start; offset + 8 <= end;) {
      const size = bytes.readUInt32BE(offset);
      assert(size >= 8 && offset + size <= end, film.id + ' · boîte MP4');
      boxes.push({ type: bytes.toString('ascii', offset + 4, offset + 8), start: offset + 8, end: offset + size });
      offset += size;
    }
    return boxes;
  }
  const top = children();
  assert(top.some(({ type }) => type === 'mdat'), film.id + ' · images absentes');
  const child = (parent, type) => {
    const box = (parent ? children(parent.start, parent.end) : top).find((box) => box.type === type);
    assert(box, film.id + ' · ' + type);
    return box;
  };
  const moov = child(null, 'moov');
  const mvhd = child(moov, 'mvhd');
  const version = bytes[mvhd.start];
  const scale = bytes.readUInt32BE(mvhd.start + (version ? 20 : 12));
  const ticks = version ? Number(bytes.readBigUInt64BE(mvhd.start + 24)) : bytes.readUInt32BE(mvhd.start + 16);
  const tkhd = child(child(moov, 'trak'), 'tkhd');
  const dimensions = [tkhd.end - 8, tkhd.end - 4].map((offset) => bytes.readUInt32BE(offset) / 65536);
  const media = child(child(moov, 'trak'), 'mdia');
  const stsd = child(child(child(media, 'minf'), 'stbl'), 'stsd');
  assert.equal(bytes.toString('ascii', stsd.start + 12, stsd.start + 16), 'avc1', film.id + ' · H.264');
  assert.deepEqual(dimensions, sizes[film.ratio], film.id);
  assert(Math.abs(ticks / scale - film.duration) < 0.05, film.id + ' · durée');
}

async function encode(job) {
  const { film, folder, file } = job;
  const final = join(target, file);
  const partial = join(target, file + '.partial.mp4');
  const concat = film.starts.flatMap((start, index) => [
    "file 'scene-" + index + ".png'",
    'duration ' + ((film.starts[index + 1] ?? (film.duration - .04)) - start),
  ]);
  concat.push("file 'scene-" + (film.starts.length - 1) + ".png'");
  await writeFile(join(folder, 'scenes.ffconcat'), 'ffconcat version 1.0\n' + concat.join('\n') + '\n');
  await exec('ffmpeg', [
    '-hide_banner', '-loglevel', 'error', '-nostdin', '-y', '-f', 'concat', '-safe', '1',
    '-i', 'scenes.ffconcat', '-an', '-fps_mode', 'vfr', '-enc_time_base', '1:25',
    '-c:v', 'libx264', '-preset', 'veryfast', '-tune', 'stillimage',
    '-threads', '2', '-crf', '20', '-bf', '0', '-g', '1',
    '-pix_fmt', 'yuv420p', '-movflags', '+faststart', '-metadata', 'title=' + film.title,
    '-metadata', 'comment=Animatique de production Leopardo, sans narration.', partial,
  ], { cwd: folder, windowsHide: true });
  await probe(partial, film);
  await rename(partial, final);
  const { size } = await stat(final);
  results.push({ id: film.id, title: film.title, ratio: film.ratio, duration: film.duration, file, size });
  console.log('MP4 · ' + film.id + ' · ' + film.duration + ' s · ' + Math.round(size / 1024) + ' Kio');
}

try {
  const port = await waitFor(async () => (await readFile(join(temporary, 'DevToolsActivePort'), 'utf8')).split('\n')[0],
    'Edge ne répond pas.', 550);
  const page = await waitFor(async () => {
    const response = await fetch('http://127.0.0.1:' + port + '/json/list');
    return (await response.json()).find((item) => item.type === 'page');
  }, 'Onglet Edge introuvable.');
  socket = new WebSocket(page.webSocketDebuggerUrl);
  await new Promise((opened, reject) => {
    socket.addEventListener('open', opened, { once: true });
    socket.addEventListener('error', reject, { once: true });
  });
  socket.addEventListener('message', ({ data }) => {
    const message = JSON.parse(data);
    const done = pending.get(message.id);
    pending.delete(message.id);
    done?.(message);
  });
  for (const file of catalogs) {
    const url = pathToFileURL(resolve(file)).href;
    await call('Page.navigate', { url });
    await waitFor(() => evaluate('location.href === ' + JSON.stringify(url)
      + ' && document.readyState === "complete" && typeof films !== "undefined"'), 'Catalogue introuvable · ' + file);
    const entries = await evaluate(`films.map(film => ({
      id: film.id, title: film.title || film.brand, ratio: film.ratio || '9:16', duration: film.duration,
      starts: film.scenes.map(scene => scene.start)
    }))`);
    for (const film of entries) {
      if (selected && film.id !== selected) continue;
      if (failure) throw failure;
      assert(/^[\w-]+$/.test(film.id));
      const filename = film.id.toLowerCase().replaceAll('__', '-') + '.mp4';
      assert(!manifest.some((item) => item === filename), 'Nom en double · ' + filename);
      manifest.push(filename);
      const existing = join(target, filename);
      const ready = await stat(existing).then(() => true, () => false);
      if (ready) {
        await probe(existing, film);
        const { size } = await stat(existing);
        results.push({ id: film.id, title: film.title, ratio: film.ratio, duration: film.duration, file: filename, size });
        continue;
      }
      if (viewportRatio !== film.ratio) {
        const [width, height] = sizes[film.ratio];
        await call('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: false });
        viewportRatio = film.ratio;
      }
      await evaluate(`select.value = ${JSON.stringify(film.id)}; loadFilm(); document.body.classList.add('capture');`);
      const folder = join(temporary, film.id);
      await mkdir(folder);
      for (const [index, second] of film.starts.entries()) {
        await evaluate(`seek(${second}); new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))`);
        const capture = await call('Page.captureScreenshot', {
          format: 'png', optimizeForSpeed: true, captureBeyondViewport: false,
        });
        await writeFile(join(folder, 'scene-' + index + '.png'), Buffer.from(capture.data, 'base64'));
      }
      const task = encode({ film, folder, file: filename }).catch((error) => { failure ||= error; });
      encoders.add(task);
      void task.finally(() => encoders.delete(task));
      if (encoders.size >= 3) await Promise.race(encoders);
    }
  }
  await Promise.all(encoders);
  if (failure) throw failure;
  assert.equal(results.length, manifest.length);
  assert(manifest.length, 'Film introuvable · ' + selected);
  const ordered = manifest.map((file) => results.find((item) => item.file === file));
  const manifestFile = join(target, selected ? selected + '.json' : 'catalogue-mp4.json');
  const pendingManifest = manifestFile + '.tmp';
  await writeFile(pendingManifest, JSON.stringify(ordered, null, 2) + '\n');
  await rename(pendingManifest, manifestFile);
  console.log(results.length + ' MP4 vérifiés.');
} catch (error) {
  if (browserLog) process.stderr.write(browserLog);
  throw error;
} finally {
  socket?.close();
  browser.kill();
  await Promise.all(encoders);
  await rm(temporary, { recursive: true, force: true, maxRetries: 3, retryDelay: 250 }).catch(() => {});
}
