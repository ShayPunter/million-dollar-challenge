import { execSync } from 'node:child_process';
import { resolve } from 'node:path';

// Shared by playwright.config.js (the server) and the specs (artisan calls),
// so both sides use the same throwaway SQLite database and APP_URL.
const dbPath = resolve('storage/e2e/e2e.sqlite');

export const port = Number(process.env.E2E_PORT ?? 8123);

export const env = {
    ...process.env,
    APP_ENV: 'testing',
    APP_DEBUG: 'true',
    AUTH_LEAKED_PASSWORD_CHECK: 'false',
    BCRYPT_ROUNDS: '4',
    APP_URL: `http://127.0.0.1:${port}`,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: dbPath,
    SESSION_DRIVER: 'file',
    CACHE_STORE: 'array',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array',
    // One server process. From Laravel 13 on, several (.env.example asks for 4) run in a
    // group of their own that Playwright can't stop, and the run never ends.
    PHP_CLI_SERVER_WORKERS: '1',
};

/**
 * The link from the verification email. The array mailer keeps mail in the
 * server's memory, so build the same signed URL the email would contain.
 * Runs through the shell so a `php` shim (.bat on Windows) works too.
 */
export function verificationUrl(email) {
    if (!/^[\w.+-]+@[\w.-]+$/.test(email)) {
        throw new Error(`Unexpected email: ${email}`);
    }

    return execSync(`php tests/e2e/verification-url.php ${email}`, { env, encoding: 'utf8' }).trim();
}

/** A verified owner with a public grid at /grid/<slug> and `total` dollars of revenue. */
export function seedGrid(slug, total) {
    if (!/^[\w-]+$/.test(slug) || !Number.isFinite(total)) {
        throw new Error(`Unexpected grid seed: ${slug} ${total}`);
    }

    return execSync(`php tests/e2e/seed-grid.php ${slug} ${total}`, { env, encoding: 'utf8' }).trim();
}

/** The admin (who can log in with `password`) and `count` older users. Returns the admin's email. */
export function seedUsers(count, password) {
    if (!Number.isInteger(count) || !/^[\w-]+$/.test(password)) {
        throw new Error(`Unexpected users seed: ${count}`);
    }

    return execSync(`php tests/e2e/seed-users.php ${count} ${password}`, { env, encoding: 'utf8' }).trim();
}
