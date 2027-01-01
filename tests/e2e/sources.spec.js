import { expect, test } from '@playwright/test';
import { seedGrid, seedUsers } from './env.js';

// Card 7652: scripts and fonts come from this site only. Whatever
// the browser blocks is an event in the page: these tests listen for it.

const password = 'correct-horse-battery';

async function listen(page) {
    const violations = [];
    await page.exposeFunction('reportViolation', (text) => violations.push(text));
    await page.addInitScript(() => {
        document.addEventListener('securitypolicyviolation', (event) =>
            window.reportViolation(`${event.effectiveDirective} ${event.blockedURI} on ${location.pathname}`),
        );
    });

    return violations;
}

test('no page needs a script or font from elsewhere', async ({ page }) => {
    const violations = await listen(page);
    const requests = [];
    page.on('request', (request) => requests.push(request.url()));
    const slug = seedGrid(`own-${Date.now()}`, 5000);

    for (const path of ['/login', '/register', '/forgot-password', '/tos', `/grid/${slug}`]) {
        await page.goto(path, { waitUntil: 'networkidle' });
    }
    expect(requests.filter((url) => !url.startsWith('http://127.0.0.1') && !url.startsWith('data:'))).toEqual([]);

    await page.goto('/login');
    await page.locator('#email').fill(seedUsers(1, password));
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.getByRole('link', { name: 'Admin' }).first().click();
    await expect(page.getByPlaceholder('Search name, email or page')).toBeVisible();
    await page.goto('/profile', { waitUntil: 'networkidle' });

    // The home page shows a grid in a frame.
    await page.goto('/tos');
    await page.evaluate((src) => {
        const frame = document.createElement('iframe');
        frame.id = 'grid';
        frame.src = src;
        document.body.append(frame);
    }, `/grid/${slug}`);
    await expect(page.frameLocator('#grid').getByText('Seeded grid').first()).toBeVisible();
    expect(violations).toEqual([]);

    // The control: a script without the nonce is blocked.
    await page.evaluate(() => {
        const script = document.createElement('script');
        script.textContent = 'window.notOurs = true';
        document.body.append(script);
    });
    await expect.poll(() => violations).toEqual(['script-src-elem inline on /tos']);
    expect(await page.evaluate(() => window.notOurs)).toBeUndefined();
});

test('the text is drawn in Figtree from this site', async ({ page }) => {
    const fonts = [];
    page.on('request', (request) => request.resourceType() === 'font' && fonts.push(new URL(request.url()).pathname));
    await page.goto('/login', { waitUntil: 'networkidle' });
    await page.evaluate(() => document.fonts.ready);

    expect(fonts.length).toBeGreaterThan(0);
    for (const path of fonts) expect(path).toMatch(/^\/build\/assets\/figtree-latin-\d00-normal-.+\.woff2$/);
    const loaded = await page.evaluate(() => [...document.fonts].filter((font) => font.status === 'loaded').map((font) => font.family));
    expect(loaded).toContain('Figtree');
});
