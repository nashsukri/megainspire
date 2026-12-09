/* global window, document -- used inside page.evaluate(), which runs in the browser */
// Accessibility audit: runs axe-core (WCAG 2.1 A/AA) on the public pages in a headless browser.
// Usage: npm run audit:a11y [-- /path ...]   (server must be running; AUDIT_BASE_URL overrides the host)
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { auditUrls, loadPlaywright } from './pages.mjs';

const require = createRequire(import.meta.url);
const axeSource = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

const { chromium } = await loadPlaywright();
const browser = await chromium.launch();
let failures = 0;

for (const viewport of [
    { width: 1440, height: 900 },
    { width: 390, height: 844 },
]) {
    const page = await browser.newPage({
        viewport,
        bypassCSP: true, // the site CSP blocks the injected axe script
        reducedMotion: 'reduce', // v-reveal content is otherwise measured mid-fade
    });
    for (const url of auditUrls()) {
        const response = await page.goto(url, { waitUntil: 'networkidle' });
        if (!response || response.status() >= 400) {
            console.log(`✗ ${url} → HTTP ${response?.status()}`);
            failures++;
            continue;
        }
        await page.addScriptTag({ content: axeSource });
        const { violations } = await page.evaluate(() =>
            window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'] } }),
        );
        const label = `${url} @${viewport.width}px`;
        if (!violations.length) {
            console.log(`✓ ${label}`);
            continue;
        }
        failures += violations.length;
        console.log(`✗ ${label}`);
        for (const v of violations) {
            console.log(`   [${v.impact}] ${v.id}: ${v.help}`);
            for (const node of v.nodes.slice(0, 5)) console.log(`      ${node.target.join(' ')}`);
        }
    }
    await page.close();
}

await browser.close();
console.log(failures ? `\n${failures} issue(s) found.` : '\nNo accessibility issues found.');
process.exit(failures ? 1 : 0);
