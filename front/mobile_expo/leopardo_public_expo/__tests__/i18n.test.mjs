import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const appRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const i18nPath = path.join(appRoot, 'src', 'i18n', 'index.ts');
const i18nSource = fs.readFileSync(i18nPath, 'utf8');

test('leopardo_public_expo i18n catalog declares all 4 locales and detects OS locale cleanly', () => {
  for (const marker of [
    "export const EXPO_LOCALES: readonly ExpoLocale[] = ['fr', 'en', 'tr', 'ar']",
    'const FR_COPY: PublicExpoCopy =',
    'const EN_COPY: PublicExpoCopy =',
    'const TR_COPY: PublicExpoCopy =',
    'const AR_COPY: PublicExpoCopy =',
    'export function normalizeExpoLocale',
    'export function detectDeviceLocale',
    'export function intlTagForLocale',
    'export function usePublicI18n',
  ]) {
    assert.ok(i18nSource.includes(marker), `Missing i18n marker: ${marker}`);
  }
  // Arabic catalog must contain Arabic script characters.
  const arSection = i18nSource.split('const AR_COPY: PublicExpoCopy =')[1] ?? '';
  assert.match(arSection, /[\u0600-\u06FF]/);
});

test('leopardo_public_expo screens and models contain zero hardcoded fr-FR or JSX literals outside src/i18n', () => {
  const srcRoot = path.join(appRoot, 'src');
  const violations = [];
  const jsxTextRe = /<Text\b[^>]*>\s*([A-Za-zÀ-ÿ][^<{]{2,}?)\s*<\/Text>/g;
  const jsxPropRe =
    /\b(?:label|title|subtitle|emptyTitle|emptyMessage|accessibilityLabel)\s*=\s*"([^"]*[A-Za-zÀ-ÿ]{3,}[^"]*)"/g;

  function walk(dir) {
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
      const full = path.join(dir, entry.name);
      if (entry.isDirectory()) {
        if (entry.name === 'i18n' || entry.name === '__tests__') continue;
        walk(full);
      } else if (/\.(ts|tsx)$/.test(entry.name)) {
        const content = fs.readFileSync(full, 'utf8');
        const rel = path.relative(appRoot, full).replace(/\\/g, '/');
        if (content.includes("'fr-FR'") || content.includes('"fr-FR"')) {
          violations.push(`${rel}: hardcoded fr-FR locale`);
        }
        if (entry.name.endsWith('.tsx')) {
          for (const m of content.matchAll(jsxTextRe)) {
            violations.push(`${rel}: JSX literal "${m[1].trim()}"`);
          }
          for (const m of content.matchAll(jsxPropRe)) {
            if (/^(?:YYYY-MM-DD|AAAA-MM-JJ|[0-9.:/+-]+)$/.test(m[1].trim())) continue;
            violations.push(`${rel}: JSX prop literal "${m[1].trim()}"`);
          }
        }
      }
    }
  }

  walk(srcRoot);
  assert.deepEqual(violations, []);
});
