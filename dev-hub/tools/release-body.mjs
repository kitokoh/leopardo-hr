/** Prepare release notes within the GitHub Releases API body limit. */
export const MAX_RELEASE_BODY_BYTES = 100_000;

const TRUNCATION_MARKER = '\n\n---\n> Release notes truncated to fit GitHub’s API limit. Full changelog: ';

export function prepareReleaseBody(body, repository, limit = MAX_RELEASE_BODY_BYTES) {
  if (Buffer.byteLength(body, 'utf8') <= limit) {
    return body;
  }

  const suffix = `${TRUNCATION_MARKER}https://github.com/${repository}/blob/main/CHANGELOG.md\n`;
  const prefixBudget = limit - Buffer.byteLength(suffix, 'utf8');
  if (prefixBudget < 0) {
    throw new RangeError('Release body limit is too small for the truncation notice.');
  }

  let prefix = '';
  let usedBytes = 0;
  for (const codePoint of body) {
    const codePointBytes = Buffer.byteLength(codePoint, 'utf8');
    if (usedBytes + codePointBytes > prefixBudget) {
      break;
    }
    prefix += codePoint;
    usedBytes += codePointBytes;
  }

  const result = `${prefix}${suffix}`;
  if (Buffer.byteLength(result, 'utf8') > limit) {
    throw new Error('Prepared release body exceeds the configured byte limit.');
  }
  return result;
}

if (process.argv[1]?.endsWith('release-body.mjs')) {
  const chunks = [];
  for await (const chunk of process.stdin) {
    chunks.push(Buffer.isBuffer(chunk) ? chunk : Buffer.from(chunk));
  }
  const body = Buffer.concat(chunks).toString('utf8');
  const repository = process.argv[2] ?? process.env.GITHUB_REPOSITORY ?? '';
  process.stdout.write(prepareReleaseBody(body, repository));
}
