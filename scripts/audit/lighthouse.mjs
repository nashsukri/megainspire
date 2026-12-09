// Lighthouse audit (performance, accessibility, best practices, SEO) for the public pages.
// Usage: npm run audit:lighthouse [-- /path ...]   Reports go to storage/app/lighthouse/ (git-ignored).
import { mkdirSync, writeFileSync } from 'node:fs';
import * as chromeLauncher from 'chrome-launcher';
import lighthouse from 'lighthouse';
import { auditUrls, BASE_URL, CHROME_PATH } from './pages.mjs';

const MIN = { performance: 0.8, accessibility: 0.95, 'best-practices': 0.95, seo: 0.95 };
const outDir = new URL('../../storage/app/lighthouse/', import.meta.url);
mkdirSync(outDir, { recursive: true });

const args = process.argv.slice(2);

// Outside production robots.txt disallows everything (by design), which fails Lighthouse's
// "is-crawlable" audit. Skip that audit there; on production it must pass.
const robots = await fetch(`${BASE_URL}/robots.txt`)
    .then((r) => r.text())
    .catch(() => '');
const skipAudits = /^Disallow:\s*\/\s*$/m.test(robots) ? ['is-crawlable'] : [];
if (skipAudits.length) console.log('Note: robots.txt blocks crawling (non-production) — skipping the is-crawlable audit.\n');
const chrome = await chromeLauncher.launch({ chromePath: CHROME_PATH, chromeFlags: ['--headless=new', '--no-sandbox', '--disable-gpu'] });
let failures = 0;

try {
    for (const url of auditUrls(args.length ? args : ['/', '/solutions', '/events', '/contact-us'])) {
        const { lhr, report } = await lighthouse(
            url,
            { port: chrome.port, output: 'html', logLevel: 'error' },
            { extends: 'lighthouse:default', settings: { formFactor: 'mobile', onlyCategories: Object.keys(MIN), skipAudits } },
        );
        const scores = Object.fromEntries(Object.keys(MIN).map((k) => [k, lhr.categories[k]?.score ?? 0]));
        const low = Object.entries(scores).filter(([k, s]) => s < MIN[k]);
        failures += low.length;
        const name = new URL(url).pathname.replace(/^\/|\/$/g, '').replace(/\//g, '_') || 'home';
        writeFileSync(new URL(`${name}.html`, outDir), report);
        console.log(
            `${low.length ? '✗' : '✓'} ${url}  ` +
                Object.entries(scores)
                    .map(([k, s]) => `${k} ${Math.round(s * 100)}`)
                    .join(' · '),
        );
        for (const audit of Object.values(lhr.audits)) {
            if (audit.score !== null && audit.score < 0.9 && audit.scoreDisplayMode !== 'informative' && audit.scoreDisplayMode !== 'manual') {
                console.log(`   - ${audit.id}: ${audit.title}${audit.displayValue ? ` (${audit.displayValue})` : ''}`);
            }
        }
    }
} finally {
    await chrome.kill();
}

console.log(
    failures ? `\n${failures} score(s) below target. Reports: storage/app/lighthouse/` : '\nAll scores on target. Reports: storage/app/lighthouse/',
);
process.exit(failures ? 1 : 0);
