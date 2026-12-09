// Public pages checked by the audit scripts, in English and Bahasa Melayu.
export const BASE_URL = (process.env.AUDIT_BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

const PATHS = [
    '/',
    '/about-us',
    '/solutions',
    '/event-consultancy',
    '/portfolio',
    '/events',
    '/events/past',
    '/media-centre',
    '/partner-network',
    '/get-a-proposal',
    '/contact-us',
    '/become-a-partner',
    '/privacy-policy',
    '/terms-and-conditions',
];

export function auditUrls(argv = process.argv.slice(2)) {
    const paths = argv.length ? argv : PATHS;
    return paths.flatMap((path) => [BASE_URL + path, BASE_URL + '/ms' + (path === '/' ? '' : path)]);
}

// Playwright and Chromium come preinstalled in some environments (outside node_modules).
export async function loadPlaywright() {
    try {
        return await import('playwright');
    } catch {
        const { createRequire } = await import('node:module');
        const require = createRequire(import.meta.url);
        for (const dir of [process.env.PLAYWRIGHT_PATH, '/opt/node-tools/node_modules/playwright'].filter(Boolean)) {
            try {
                return require(dir);
            } catch {
                /* try next */
            }
        }
        throw new Error('Playwright not found: install it (npm i -D playwright) or set PLAYWRIGHT_PATH.');
    }
}

export const CHROME_PATH = process.env.CHROME_PATH || '/opt/pw-browsers/chromium';
