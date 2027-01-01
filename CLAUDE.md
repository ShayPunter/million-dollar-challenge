# My Million Dollar Grid

Laravel 13 + Inertia/Vue 3 app for tracking revenue towards $1M as a 1,000-square grid.
Repo: `ShayPunter/million-dollar-challenge` (stays on Shay's personal account, not PunterDigital).
Live: https://mymilliondollargrid.com/ (Laravel Forge, MariaDB).

## Commands

| What | Command |
|---|---|
| Install | `composer install && npm ci` |
| Run (dev) | `composer run dev` (needs `.env` + a database) |
| Lint | `./vendor/bin/pint --test` (fix: `./vendor/bin/pint`) |
| Unit/feature tests | `php artisan test` |
| Build | `npm run build` |
| E2E | `npm run build && npm run test:e2e` |

## Packages

- A new version must be 7 days old: `.npmrc` (npm 11.10 and newer), `cooldown` in `dependabot.yml` and
  `policy.cooldown` in `composer.json` (Composer 2.11 and newer; older ones ignore it, so check the
  dates in the `composer.lock` diff by hand). Only a version that fixes a known security problem may skip
  the wait, for that one package, and the PR names the problem.
- Every production package must install on PHP 8.3, the oldest version the server may run. CI uses it.

## Layout

- `routes/web.php`: all routes (no separate API routes file).
- `app/Http/Controllers`: Dashboard, Project, Revenue, UserPage (public grid), Google (OAuth), Admin.
- `resources/js/Pages`: Inertia pages. `PublicPage.vue` is the shareable grid at `/grid/{slug}`.
- Grid maths lives in controllers: `completed_cubes = floor(total / 1000)`.

## Testing notes

- Feature tests render the Blade layout and need `public/build/manifest.json`: run `npm run build`
  before `php artisan test` on a fresh checkout.
- `phpunit.xml` forces in-memory SQLite. Never run tests against the `.env` database: the Pest
  suite uses `RefreshDatabase` and would wipe it.
- `pint` is not always idempotent (a trailing comment after a method signature took two passes);
  run `pint --test` after `pint`.
- Playwright (`playwright.config.js`) starts `php artisan serve` with env-var overrides pointing at
  `storage/e2e/e2e.sqlite`. Environment variables beat `.env` in Laravel, so the real database is
  never touched. The DB is reset by the webServer command, not by the config file (workers reload
  the config after the server has migrated).
- E2E env lives in `tests/e2e/env.js` (shared by the config and the specs). Mail uses the array
  driver, so specs get a verification link from `verificationUrl(email)`, which runs
  `tests/e2e/verification-url.php` against the same throwaway DB. After verifying, Laravel goes back
  to the page the prompt interrupted (`/dashboard`, not always `?verified=1`).
- A stale `public/hot` file (left by `npm run dev`) makes Laravel load assets from the Vite dev
  server and the E2E pages render blank. Delete it before running E2E against a build.

## Deployment / release

- Forge appears to auto-deploy `main` on push (the admin panel went live when PR #1 merged).
  Treat every merge to `main` as a production deploy: CI must be green and E2E run first.
- Web-only app: no desktop builds. A release is a `vX.Y.Z` tag + GitHub Release; the deploy is Forge.

## Quirks

- Tailwind CSS 4 via `@tailwindcss/vite` (no `tailwind.config.js` or PostCSS config): theme, the
  forms plugin and extra sources live in `resources/css/app.css`. v4 drops the `*-opacity-*`
  utilities (use `bg-black/50`), and its colours are oklch, slightly more saturated than v3's.
- `Modal.vue`'s panel needs `relative`: without it the positioned backdrop paints over the panel
  once the open transition ends and swallows every click (v4 `transform` no longer creates a
  stacking context). E2E clicks during the transition hid this; `settle()` in `smoke.spec.js`
  waits for the transition to end first (#2881).

- Inertia 3 (card 3821, from 1.x): `config/inertia.php` is the published v3 file with SSR off by
  default (`INERTIA_SSR_ENABLED`, there's no SSR bundle) and the pages path back to `js/Pages`
  (v3's default `js/pages` breaks `assertInertia()->component()` on case-sensitive Linux CI).
  The root view uses `<title data-inertia>`. `useForm` keeps `processing` true until `onFinish`.
- The old `/v1/challenges` API (ChallengeController, a namespace-less `Challenge` model) was removed
  in #2416. The `challenges` table and its migration are kept on purpose so no data is touched.
- `/admin` needs an email in `config/app.php` `admin_emails` AND a linked Google account AND a verified
  email (`User::isAdmin`). Google sign-in links to an existing account only if both Google and the
  account have verified the email, and it never overwrites a password (`GoogleController`).
- Email verification (#2501): `User` implements `MustVerifyEmail`; the dashboard, projects, revenues
  and grid-page routes need `verified`, the profile doesn't. `MAIL_VERIFICATION_REQUIRED=false`
  (config `auth.verification_required`) makes `hasVerifiedEmail()` true for everyone and stops the
  emails, without touching `email_verified_at`, which `isAdmin()` still checks. Registration sends
  the email synchronously. If that fails, the visitor lands signed in on `/verify-email` with a message (#7676),
  and the "resend" buttons show one too. The error is in the log.
- Scripts and fonts come from this site only (#7652): `SecurityHeaders` sends that rule, except while `npm run dev` runs.
  An inline script needs `Vite::cspNonce()`. Figtree's files are in `resources/fonts`, its CSS in `fonts.css`.
- Signed-in pages (#7674): `NoStoreForSignedIn` sends `no-store`, their Inertia history is encrypted and logging
  out clears it. `auth.user` holds four fields only: add a field in `HandleInertiaRequests` when a page needs it.
- The visitor's address comes from Cloudflare's own header (`VisitorAddressFromCloudflare`, #8379). A limit per
  visitor uses `ClientNetwork::of($request->ip())`, so an IPv6 /64 network counts once.
- Limits: sign-in, sign-up and password limits are in `config/auth.php` (`account_limits`), how much one
  account can add and how fast in `config/limits.php`. A new password needs 10 characters and is checked
  against known leaks (`AUTH_LEAKED_PASSWORD_CHECK`, off in PHPUnit and E2E). `throttle` runs before
  `HandleInertiaRequests`, so a limiter's redirect after a PUT or DELETE must be a 303 itself.
- The site only answers on the names in `config/app.php` `hosts` and the one in `APP_URL`; any other gets a 400.
  A new domain goes there first. The check is off in `local` and `testing`.
- The "forgot password" mail is sent after the answer (`defer`), so a broken mailer is only in the log.
