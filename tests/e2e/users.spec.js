import { expect, test } from '@playwright/test';
import { seedUsers } from './env.js';

const password = 'correct-horse-battery';

async function logIn(page, email) {
    await page.goto('/login');
    await page.locator('#email').fill(email);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

test('the admin list has pages and a search over all users (#7618)', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (err) => errors.push(err.message));
    await logIn(page, seedUsers(60, password));

    await page.goto('/admin');
    await expect(page.locator('tbody tr')).toHaveCount(50);
    await expect(page.getByText('Listed User 60')).toHaveCount(0);
    await page.getByRole('link', { name: 'Next' }).click();
    await expect(page.getByText('Listed User 60')).toBeVisible();
    await expect(page.getByText(/^Page 2 of 2$/)).toBeVisible();

    // From page 2, the search finds someone who is on page 1.
    await page.getByPlaceholder('Search name, email or page').fill('listed-1@');
    await expect(page.locator('tbody tr')).toHaveCount(1);
    await expect(page.getByText('Listed User 1', { exact: true })).toBeVisible();
    await expect(page).toHaveURL(/\/admin\?search=listed-1/);

    await page.getByPlaceholder('Search name, email or page').fill('nobody like this');
    await expect(page.getByText('No users found.')).toBeVisible();
    await page.getByPlaceholder('Search name, email or page').fill('');
    await expect(page.locator('tbody tr')).toHaveCount(50);
    expect(errors).toEqual([]);
});

// Card 7674. Both ways the browser can keep a page: a full load and a visit by Inertia.
test('the Back button shows nothing of the account after logging out', async ({ page }) => {
    await logIn(page, seedUsers(1, password));
    await page.goto('/admin');
    await expect(page.getByText('E2E Admin').first()).toBeVisible();
    await page.goto('/profile');
    await expect(page.locator('#email')).not.toHaveValue('');
    await page.getByRole('link', { name: 'Dashboard' }).first().click();
    await expect(page).toHaveURL(/\/dashboard$/);

    // Nothing readable in the browser's history while signed in, either.
    expect(await page.evaluate(() => JSON.stringify(window.history.state))).not.toContain('E2E Admin');

    await page.getByRole('button', { name: 'E2E Admin' }).first().click();
    await page.getByRole('button', { name: 'Log Out' }).first().click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.getByRole('link', { name: 'Get Started' }).first()).toBeVisible();
    expect(await page.content()).not.toContain('E2E Admin');

    for (let step = 0; step < 4; step++) {
        await page.goBack({ waitUntil: 'commit' });
        // Not for a moment either: look several times while the page settles.
        for (let look = 0; look < 10; look++) {
            expect(await page.content().catch(() => '')).not.toContain('E2E Admin');
            await page.waitForTimeout(150);
        }
    }
});
