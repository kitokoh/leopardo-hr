import assert from 'node:assert/strict';
import test from 'node:test';
import { MAX_RELEASE_BODY_BYTES, prepareReleaseBody } from '../release-body.mjs';

test('keeps a short release body unchanged', () => {
  const body = 'Notes de version : café';
  assert.equal(prepareReleaseBody(body, 'kitokoh/leopardo-hr'), body);
});

test('caps an oversized ASCII release body and links the full changelog', () => {
  const result = prepareReleaseBody('a'.repeat(MAX_RELEASE_BODY_BYTES + 50_000), 'kitokoh/leopardo-hr');

  assert.ok(Buffer.byteLength(result, 'utf8') <= MAX_RELEASE_BODY_BYTES);
  assert.ok(result.endsWith('https://github.com/kitokoh/leopardo-hr/blob/main/CHANGELOG.md\n'));
  assert.ok(result.includes('Release notes truncated'));
});

test('caps multi-byte and supplementary Unicode without splitting a code point', () => {
  const result = prepareReleaseBody('é😀'.repeat(40_000), 'kitokoh/leopardo-hr');

  assert.ok(Buffer.byteLength(result, 'utf8') <= MAX_RELEASE_BODY_BYTES);
  assert.ok(!result.includes('\uFFFD'));
  assert.ok(result.includes('😀'));
});

test('preserves literal backslash sequences instead of interpreting them', () => {
  const body = String.raw`Literal \n sequence`;
  assert.equal(prepareReleaseBody(body, 'kitokoh/leopardo-hr'), body);
});
