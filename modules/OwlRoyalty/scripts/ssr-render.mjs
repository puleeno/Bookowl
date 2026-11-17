import { readFileSync, unlinkSync } from 'node:fs';

/**
 * Node runner spawned by RoyaltyPublicController (hybrid render):
 *
 *   node scripts/ssr-render.mjs /tmp/owlssr-xxxx.json
 *
 * The payload file holds {location, state} — state being the same JSON the
 * shell injects as window.__OWLROYALTY_PUBLIC__. Prints the rendered HTML to
 * stdout; any failure goes to stderr and stdout stays empty, which makes the
 * PHP side fall back to an empty root (pure CSR).
 */
const target = process.argv[2];

try {
  if (!target) throw new Error('missing payload path');
  const payload = JSON.parse(readFileSync(target, 'utf8'));
  const { render } = await import('../dist-ssr/render.mjs');
  process.stdout.write(render(String(payload.location ?? '/'), payload.state ?? null));
} catch (err) {
  process.stderr.write(String((err as Error)?.stack || err) + '\n');
  process.exitCode = 1;
} finally {
  if (target) {
    try {
      unlinkSync(target);
    } catch {
      /* already gone */
    }
  }
}
