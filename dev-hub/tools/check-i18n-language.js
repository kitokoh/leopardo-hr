#!/usr/bin/env node
/**
 * check-i18n-language.js — Garde de LANGUE des catalogues admin (issue #10100).
 *
 * #10071 a complété les catalogues admin en recopiant le texte FRANÇAIS dans
 * `en.json`, `ar.json` et `tr.json`. Toutes les gardes existantes sont restées
 * vertes : `validate.js` vérifie la parité des clés, les placeholders et les
 * checksums — jamais la langue d'une valeur. `check-i18n-catalog-parity.sh`
 * compare les jeux de clés, et `check-i18n-dart-placeholders.sh` la validité des
 * placeholders Dart. Une clé présente avec le texte français passe donc tout.
 *
 * Cette garde échoue quand une valeur de `en`/`ar`/`tr` est IDENTIQUE au
 * français sur une chaîne de plus de 3 caractères qui porte un marqueur français
 * (accent ou mot grammatical), et quand une valeur contient un antislash
 * (échappement cassé : `L\`, `l\u2019agence` littéral).
 *
 * Les exceptions légitimes (noms de pays, sigles, marques, `Café`) vivent dans
 * `dev-hub/tools/i18n-language-allowlist.txt` : une ligne = un préfixe de clé.
 *
 * Usage :
 *   node dev-hub/tools/check-i18n-language.js
 *   node dev-hub/tools/check-i18n-language.js --root <dir> [--allowlist <file>]
 * Sortie : 0 = aucune fuite de français, 1 = fuites détectées.
 */

'use strict';

const fs = require('fs');
const path = require('path');

const repoRoot = path.resolve(__dirname, '..', '..');
const args = process.argv.slice(2);
const flag = (name, fallback) => {
  const index = args.indexOf(name);
  return index !== -1 && args[index + 1] ? args[index + 1] : fallback;
};
const root = path.resolve(flag('--root', repoRoot));
const allowlistPath = path.resolve(flag('--allowlist', path.join(root, 'dev-hub/tools/i18n-language-allowlist.txt')));
const localesDir = path.join(root, 'front/web-surfaces/web-admin-dashboard/src/i18n/locales');
const LOCALES = ['fr', 'en', 'ar', 'tr'];
const TARGETS = ['en', 'ar', 'tr'];

// Mots grammaticaux français : une valeur identique au français qui en contient
// un ne peut pas être une traduction anglaise/arabe/turque légitime.
const frenchWords = new Set([
  'de', 'du', 'des', 'la', 'le', 'les', 'un', 'une', 'pour', 'avec', 'sur', 'et',
  'au', 'aux', 'en', 'est', 'dans', 'par', 'que', 'qui', 'ne', 'pas', 'plus',
  'votre', 'vos', 'notre', 'nos', 'mon', 'ma', 'ce', 'cette', 'ces', 'il', 'elle',
  'on', 'se', 'son', 'sa', 'ses', 'etre', 'avoir', 'tout', 'tous', 'toute',
  'toutes', 'ou', 'lorsque', 'quel', 'quelle', 'aucun', 'aucune', 'ete', 'd', 'l',
  'vous', 'nous', 'je', 'tu', 'afin', 'lors', 'dont', 'ainsi', 'alors', 'comme',
  'sans', 'sous', 'entre', 'vers', 'chez', 'depuis', 'pendant', 'apres', 'avant',
  'aussi', 'tres', 'bien', 'peut', 'doit', 'sera', 'sont', 'ont', 'cet',
]);
const accentRegex = /[àâäçéèêëîïôöùûüÿœæÀÂÄÇÉÈÊËÎÏÔÖÙÛÜŸŒÆ]/;
const minLength = 4;

function readJson(filePath) {
  return JSON.parse(fs.readFileSync(filePath, 'utf8'));
}

function flatten(node, current = [], result = new Map()) {
  for (const [key, value] of Object.entries(node)) {
    if (key.startsWith('_') && current.length === 0) {
      continue;
    }
    const next = [...current, key];
    if (typeof value === 'string') {
      result.set(next.join('.'), value);
      continue;
    }
    if (value && typeof value === 'object') {
      flatten(value, next, result);
    }
  }
  return result;
}

function looksFrench(value) {
  if (value.length < minLength) {
    return false;
  }
  if (accentRegex.test(value)) {
    return true;
  }
  const words = value.toLowerCase().split(/[^a-zà-ÿœæ']+/).filter(Boolean);
  return words.some((word) => frenchWords.has(word));
}

function readAllowlist() {
  if (!fs.existsSync(allowlistPath)) {
    return [];
  }
  return fs
    .readFileSync(allowlistPath, 'utf8')
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter((line) => line && !line.startsWith('#'));
}

function main() {
  const allowlist = readAllowlist();
  const isAllowed = (key) => allowlist.some((prefix) => key.startsWith(prefix));
  const catalogs = {};
  for (const locale of LOCALES) {
    const file = path.join(localesDir, `${locale}.json`);
    if (!fs.existsSync(file)) {
      console.error(`I18N_LANGUAGE_FAILED\n- catalogue introuvable : ${file}`);
      return 1;
    }
    catalogs[locale] = flatten(readJson(file));
  }

  const errors = [];
  for (const locale of LOCALES) {
    for (const [key, value] of catalogs[locale]) {
      if (value.includes('\\')) {
        errors.push(`[${locale}] ${key} contient un antislash (echappement casse) : ${JSON.stringify(value)}`);
      }
    }
  }

  const french = catalogs.fr;
  for (const locale of TARGETS) {
    for (const [key, value] of french) {
      const translated = catalogs[locale].get(key);
      if (translated !== value || !looksFrench(value) || isAllowed(key)) {
        continue;
      }
      errors.push(`[${locale}] ${key} est reste en francais : ${JSON.stringify(value)}`);
    }
  }

  if (errors.length > 0) {
    console.error('I18N_LANGUAGE_FAILED');
    for (const error of errors) {
      console.error(`- ${error}`);
    }
    return 1;
  }
  console.log(`I18N_LANGUAGE_OK (${LOCALES.length} locales, ${allowlist.length} exceptions)`);
  return 0;
}

process.exit(main());
