# FlexZone Complete Overhaul — Architecture & Dribbble Gym UI Design

**Date:** 2026-12-19  
**Target Workspace:** `D:\FlexZone`  
**Status:** Approved (User opted for best long-term architectural decisions without further questions)

---

## 1. Intent & Why

FlexZone currently suffers from critical broken flows (`js/progress.js` syntax error, `js/workout.js` `ReferenceError` on save, ignored sets and `0s` duration on rep exercises, broken `upload_avatar.php` `try/finally`, reset onboarding sliders, fake static contact/help forms), severe security gaps (bypassed API/auth CSRF checks, unauthenticated `.php` upload RCE risk in `save_progress.php`, raw `innerHTML` XSS, public `flexzone.sql` exposure, HTML-encoding DB corruption), and a fragmented pastel-aurora UI with corrupted CSS (`onboarding.css:453-655`) and undefined light-mode tokens.

This overhaul rebuilds FlexZone end-to-end into a secure, cohesive, responsive, accessible web application with a **Dribbble-grade Gym & Performance Lab aesthetic**.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
- **Security-first PHP/MySQL core:** Unified bootstrap, `.env` configuration, hardened sessions + global CSRF verification across auth and all mutating APIs, strict typed input validation (no `htmlspecialchars` before DB storage), HTTP status codes (`400/401/403/404/405/429/500`), safe image upload pipeline, and authenticated proxy for private progress photos.
- **Reliable workout & tracking flows:** Fix every broken feature (`progress.js`, `workout.js`, `upload_avatar.php`, `onboarding.php` sliders, `home.php` Cardio filter, `users.garage` sync, unit conversions `kg`/`lbs`, timezone consistency, `privacy_settings` enforcement on leaderboard, real `support_messages` contact/help backend).
- **Dribbble Gym UI overhaul (Hybrid WellCore + Kinetic/Fireart):**
  - Public/Auth pages (`index.php`, `join.php`, unified static info pages): **WellCore Editorial** high-contrast monochrome/dark split layouts with generated high-contrast gym photography.
  - Logged-in App (`home`, `custom_workout`, `workout_preview`, `workout`, `dashboard`, `history`, `progress`, `leaderboard`, `profile`, `onboarding`): **Kinetic/Fireart Dark Bento** with **Obsidian Dark (`#0A0B0F` / `#12141A`) + Electric Lime (`#C8F135`)** default palette, plus working **Light** and **AMOLED Pure Black** modes via unified CSS tokens.
  - Desktop persistent left sidebar rail + mobile floating bottom pill dock with full labels/icons.
  - **Custom minimalist Dribbble-style anatomical SVG exercise illustrations** replacing all GIFs and the corrupt `placeholder.png`, with legacy GIFs preserved in `assets/exercises_legacy/`.
- **Database continuity:** Deliver both a clean fresh-install `flexzone.sql` and an idempotent `migrations/upgrade_v2.sql` preserving existing user data.

### Non-Goals
- Native mobile apps (iOS/Android) or third-party wearable SDK integrations (Apple Health/Garmin).
- Social feed, real-time WebSocket chat, or paid Stripe billing.
- Migrating off PHP/MySQL onto Node/React/Laravel.

### Anti-Goals (Failure Conditions)
- Requiring Node.js/npm build tools or Composer to run the app in XAMPP/Apache.
- Leaving any mutating endpoint without CSRF validation or leaving any `innerHTML` XSS vector.
- Breaking existing user accounts or historical logs during schema upgrades.
- Delivering a partial reskin that leaves `style.css` inline overrides, `.aurora-bg` blobs, or broken mobile/accessibility flows intact.

---

## 3. Constraints

- **Runtime:** PHP 8+ with `mysqli` + MySQL 8.x / MariaDB 10.4 dual compatibility (`mysql.exe` 8.4 present locally, XAMPP uses MariaDB 10.4) under Apache (`htdocs` / `.htaccess`), zero required build step.
- **SQL Compatibility Call:** `flexzone.sql` and `migrations/upgrade_v2.sql` must run cleanly on both MySQL 8.4 and MariaDB 10.4—avoiding MariaDB-only `ADD COLUMN IF NOT EXISTS` (using an `INFORMATION_SCHEMA` + `PREPARE/EXECUTE` stored procedure in `upgrade_v2.sql`) and avoiding MySQL-rejected generated `DATE(TIMESTAMP)` columns (using `log_day DATE NOT NULL` maintained by the API).
- **Hero Imagery Call:** `assets/hero/` (`hero_athlete.png`, `auth_gym.png`, `bento_strength.png`) will be generated via `image-generator` directly into `D:\FlexZone\assets\hero\`.
- **Browser JS:** Native ES Modules (`<script type="module">`), Chart.js 4 (CDN with SRI), Boxicons/Lucide-style icons or inline SVGs (consistent icon set), Intro.js pinned with SRI (or replaced with lightweight built-in tour).
- **Testing reality on current workstation:** `node.exe` and `mysql.exe` are available; `php.exe` and `ffmpeg` are not on `PATH` here, so JS syntax/unit checks and SQL migration checks can run locally while PHP runtime linting/smoke tests should be written clearly and verified where PHP is installed (or documented cleanly if PHP isn't available locally).

---

## 4. Approaches Considered

1. **Plan A — Modular PHP 8 + MySQL + Vanilla ES Modules ("Athletic Core Overhaul") *(Chosen)***
   - *How:* Introduce `php/core/` bootstrap + services, refactor `js/` into ES modules with safe DOM builders and centralized state, consolidate CSS into a clean token + component design system, convert static `.html` pages to shared PHP templates, and replace GIFs with anatomical SVGs.
   - *Tradeoffs:* Zero build step; drops straight into XAMPP/Apache; retains multi-page PHP navigation.
2. **Plan B — Hardened PHP REST API + React/Vite/Tailwind SPA**
   - *Tradeoffs:* Smoother client-side transitions, but requires Node build tooling and a full React rewrite.
3. **Plan C — Full-Stack Framework Rebuild (Laravel/Next.js)**
   - *Tradeoffs:* Eliminates procedural PHP, but changes hosting stack completely and delays delivery.

---

## 5. Architecture & Module Design

### 5.1 Directory Structure Changes
- `php/core/`:
  - `bootstrap.php`: Loads `.env` (via lightweight parser, optional fallback to `getenv()`), configures UTC timezone + error logging, defines `startSecureSession()`, `getDbConnection()`, `sendJsonResponse($data, $statusCode = 200)`, and global `Throwable` exception handler returning JSON `500` on API routes.
  - `auth.php`: `requireLogin()`, `requireApiAuth($allowedMethods = ['GET'])`, CSRF verification (`X-CSRF-Token` header or `_csrf` JSON/POST field on all `POST`/`PUT`/`PATCH`/`DELETE` requests, including auth forms), `getClientIp()` (safe `REMOTE_ADDR` + optional trusted proxy opt-in).
  - `validation.php`: Typed validators (`validateInt`, `validateFloat`, `validateDateYmd`, `validateEnum`, `validateEmail`, `validateUsername`, `sanitizeCsvCell`, `decodeJsonColumn`). **No** `htmlspecialchars()` on DB input; output escaping only in HTML/DOM/CSV contexts.
  - `uploads.php`: Secure image upload handler (`finfo_file` + `getimagesize` MIME verification, 5 MB limit, GD re-encoding stripping EXIF to `.webp`, server-generated filenames, old-avatar cleanup, private directory storage for progress photos).
  - `WorkoutGenerator.php`: Clean service class extracted from `generate_workout.php`, normalizing equipment taxonomy, supporting `users.garage`, accurate cardio vs strength time budgeting, non-repeating exercise selection, and difficulty scaling on both reps and duration.
- `storage/progress_photos/` (or `assets/progress_photos/` protected by `.htaccess` `Require all denied`) + `php/api/user/get_progress_photo.php?file=...` enforcing `$_SESSION['userid']` ownership (matching `<userid>_*` prefix and DB row).
- `migrations/upgrade_v2.sql` + updated `flexzone.sql`.
- `assets/exercises_svg/`: Minimalist Dribbble-style anatomical SVG sprite/component files (71 canonical exercise illustrations grouped/parameterized by movement & primary muscle highlight in `--accent`), while moving `assets/exercises/*.gif` to `assets/exercises_legacy/` and removing the broken 11-byte `placeholder.png` and unused `about.png`.
- `assets/hero/`: Generated high-contrast dark gym hero & split-auth imagery (`hero_athlete.png`, `auth_gym.png`, `bento_strength.png`).
- `css/`:
  - `tokens.css`: Semantic design tokens (`--bg`, `--surface`, `--surface-elevated`, `--border`, `--text`, `--text-muted`, `--accent: #C8F135`, `--accent-ink: #0A0B0F`, `--danger`, `--success`, `--warning`, typography scale, radii, shadows) for `html` (Dark default), `html.theme-light`, and `html.theme-oled`.
  - `base.css`: Reset, typography (`Barlow Condensed` / `Space Grotesk` + `Inter` + `JetBrains Mono`), reduced-motion rules (`@media (prefers-reduced-motion: reduce)`), accessibility utilities (`.sr-only`, `:focus-visible`).
  - `layout.css`: App shell (desktop left sidebar rail, mobile bottom pill dock, WellCore public header/footer), responsive Bento grid primitives, table wrappers (`overflow-x: auto`).
  - `components.css`: Buttons (`.btn-primary`, `.btn-secondary`, `.btn-danger-ghost`, `:disabled`), cards, forms, custom `<select>` chevrons, modals (with `inert`/visibility), toasts, unified heatmap grid, Chart.js containers.
  - `pages/*.css`: Lightweight page-specific styles (`landing.css`, `auth.css`, `onboarding.css`, `workout.css`, `analytics.css`).
- `js/core/`:
  - `api.js`: `apiFetch(url, options)` automatically attaching `X-CSRF-Token` from `<meta name="csrf-token">`, handling non-2xx JSON errors, and redirecting on `401`.
  - `dom.js`: Safe DOM helpers (`el()`, `escapeHtml()`, `setText()`) — zero raw API string interpolation in `innerHTML`.
  - `state.js`: User-scoped `localStorage` helpers (`fz:<userId>:<key>`), DB-hydrated `userSettings` (`units`, `theme`, `reminders`), `formatWeight()` / `toKg()`, `formatLocalDate()`, `calculateBmi()`, `calculateTdee()`, and unified heatmap renderer.
  - `theme.js`: Pre-paint theme/OLED sync (fixing FOUC), theme switcher listeners, toast notifications, sidebar/mobile dock active state.
- `js/exercises/svg_library.js`: Maps each exercise `id` / slug / muscle group to crisp minimalist anatomical vector SVG markup with dynamic `--accent` (`#C8F135`) target muscle highlighting.

### 5.2 Database Schema & Migration (`flexzone.sql` + `migrations/upgrade_v2.sql`)
- `progressive_overload`: Add directly to `flexzone.sql` (removing runtime `CREATE TABLE` from `save_overload.php`), storing canonical `weight_kg` (`DECIMAL(6,2)`), `reps`, `estimated_1rm`, and optional `exercise_id` FK. In `upgrade_v2.sql`, preserve legacy rows assuming `kg` and normalize the 6 legacy short names (`Bench Press` -> `Barbell Bench Press`, `Squat` -> `Barbell Squat`, `Deadlift` -> `Barbell Deadlift`, `Overhead Press` -> `Barbell Military Press`, `Barbell Row` -> `Bent Over Rows`, `Pull-up` -> `Pull-ups`) while keeping alias fallback in `get_overload.php`.
- `support_messages`: Add table (`id`, `user_id` nullable FK, `name`, `email`, `subject`, `message`, `source` enum `'contact'|'help'`, `created_at`).
- `user_badges`: Add `UNIQUE KEY uniq_user_badge (user_id, badge_type)` and FK to `badges(badge_type)`.
- `weight_log`: Add app-managed `log_day DATE NOT NULL` + `UNIQUE KEY uniq_user_day (user_id, log_day)` (backfilled via `DATE(log_date)` in `upgrade_v2.sql`, deduplicating same-day rows keeping the latest `id`) so daily updates upsert cleanly without MySQL 8.4 generated-column errors.
- `workout_exercises`: Add `duration_seconds INT NULL`.
- `users`: Maintain `total_workouts` accurately inside `save_workout.php` transactions; normalize `settings` JSON keys (`units`, `theme`, `reminder_days`, `timezone`), `privacy_settings` (`show_on_leaderboard`, `share_stats`), and `garage` equipment IDs (`kettlebell`, `bench`, `barbell`, `dumbbells`, `pullup_bar`, `treadmill`, `bike`, `resistance_band`).
- `exercises`: Merge the 8 exact/near-duplicate rows (`67->19`, `68->21`, `69->20`, `70->65`, `71->64`, `75->17`, `77->18`, `78->16`) while keeping unique entries (`72` Jump Squats, `73` Knee Push-ups, `74` Band-Assisted Pull-ups, `76` Bicycle Crunches, `79` Tricep Dips) for a canonical **71-exercise** catalog, remapping any `workout_exercises` references in `upgrade_v2.sql`, normalizing `equipment` to canonical names/slugs, and updating `image_url` to canonical vector keys (`svg:<slug>`).
- `login_attempts`: Add to `flexzone.sql` cleanly (remove DDL from `login.php`), track `ip_hash` + `identifier` (`username_or_email`) with periodic cleanup of expired rows.

### 5.3 Backend API & Auth Fixes
- **`php/auth/` (`login.php`, `signup.php`, `logout.php`):**
  - Require valid CSRF token on `POST` login, signup, and `POST` logout (convert all logout buttons/links to CSRF-protected `POST` forms/fetch calls).
  - `signup.php`: Strict `FILTER_VALIDATE_EMAIL`, username regex (`^[a-zA-Z0-9_.-]{3,30}$`), password length `8..72`, rate limiting, generic conflict/error messaging to reduce enumeration.
  - `login.php`: Rate limit by `(identifier, ip_address)` rather than raw IP alone; return proper `401`/`429` HTTP codes.
- **User & Workout APIs (`php/api/`):**
  - Call `requireApiAuth(['POST'])` (or `['GET']`) on every endpoint.
  - Consolidate profile/settings hydration into `get_profile_full.php` (always casting numeric/JSON types safely and checking user existence; keep `get_user.php` / `get_profile.php` lightweight or consistent aliases if still called, ensuring zero raw uncast strings).
  - `save_workout.php`: Wrap insert + `users.streak_current` / `streak_longest` / `total_workouts` + `user_badges` (`INSERT IGNORE`) in a DB transaction; accept optional `overload_entries[]` from the HUD quick-log; fix `streak_current = 0` same-day edge case and server-UTC vs user-date drift.
  - `get_leaderboard.php`: Filter out users whose `privacy_settings.show_on_leaderboard === false`, compute dense/tie-consistent rank (`DENSE_RANK` or `>=` logic matching displayed rank), validate `timeframe` allowlist, return `calories` without precision loss.
  - `export_history.php`: Query DB before sending CSV headers, stream rows, escape CSV formula prefixes (`=`, `+`, `-`, `@`, `\t`, `\r`).
  - `submit_contact.php`: New CSRF-protected endpoint persisting Contact & Help submissions into `support_messages` with rate limiting.

### 5.4 Dribbble Gym UI & Functional Overhaul by Page
- **Landing (`index.php`) & Static Info Pages (`contact.php`, `faq.php`, `help.php`, `credits.php`, `privacy.php`, `terms.php`):**
  - Convert `.html` pages to `.php` sharing `includes/head.php`, public WellCore top bar, and footer (adding 301/fallback redirects or clean links if `.html` is dropped; check `.htaccess` rewrite rules from old `.html` URLs to `.php` so no bookmarks break).
  - WellCore Editorial hero (`hero_athlete.png`, bold `Barlow Condensed` display type, interactive live Bento/HUD preview mockup, `prefers-reduced-motion` safe), unified FAQ + Help into clean searchable accordion (`<button>` elements) + real Support form, realistic contact copy, consistent brand/version metadata.
- **Auth (`pages/join.php`):**
  - Split-screen layout (`auth_gym.png` + high-contrast form panel), proper `<label for>` associations, `inert` management on inactive slide, `e.preventDefault()` on invalid submit, CSRF token included.
- **Onboarding (`pages/onboarding.php`):**
  - Ronas-inspired step cards styled in Obsidian + Electric Lime, keyboard-accessible custom controls (`role="slider"` + arrow keys + numeric fallback input on lens sliders, visible focusable radio cards), metric/imperial unit selector right in onboarding, initialize `#step2` ruler scroll positions on step transition (not on hidden `DOMContentLoaded`), aligned validation ranges (`age 14–100`, `height 120–250`, `weight 30–200`).
- **Home (`pages/home.php`) & Custom Builder (`pages/custom_workout.php`):**
  - Bento layout: Today's Personalized Session card, Weekly Goal Ring, Streak + Challenge card, Hydration bar (`0–8` or configurable target, consistent with `home.js`), Muscle-Target grid (fixing grid/flex collision + passing `data-category="Cardio"`), and Recent Activity card.
  - `custom_workout.php`: Pre-selects user's saved `users.garage` equipment automatically, includes all canonical equipment (`Treadmill`, `Bike`, `Resistance Band`, etc.), validates duration `5–120` as integer.
- **Workout Preview (`pages/workout_preview.php`) & Live HUD (`pages/workout.php`):**
  - Preview shows exact multi-set breakdown (sets, reps/duration, inter-set rest, inter-exercise rest, estimated total time matching `workout.js` 1:1), anatomical SVG previews, and active `#start-workout-btn`.
  - Live HUD: Full-viewport responsive layout (no `body.no-scroll` clipping), circular SVG timer ring, current exercise anatomical SVG with Electric Lime highlighted target muscles, `Set X of Y` indicator, **elapsed-time tracker for rep-based sets** (so duration & MET calories are always accurate), automatic inter-set rest timer (`Skip Rest` / `+15s`), optional **Quick-Log Weight/Reps** drawer saving to `progressive_overload` on completion, semantic buttons (`Secondary` vs `Danger Exit`), and keyboard shortcuts disabled once finished/errored.
- **Analytics, History, Progress, Leaderboard, Profile:**
  - `dashboard.php`: Responsive Bento KPI row (respecting selected time filter independently from chart range), dynamic theme-reactive Chart.js charts (Activity + Weight in user's DB-synced `kg`/`lbs`).
  - `history.php`: Unified calendar heatmap with local-date alignment, clickable filter cells, horizontal-scroll-safe table (`data-label` mobile cards), paginated Prev/Next bounds, share/clipboard error handling, CSV export.
  - `progress.php`: Fixed JS syntax, unified `kg`/`lbs` labels + conversion, `<fieldset>`/`<label for>`, 1RM chart matching theme tokens, private progress photos loaded via `get_progress_photo.php`.
  - `leaderboard.php`: Top-3 podium + full rank table with timeframe tabs (`Week`, `Month`, `All-Time`), privacy-respecting opt-out, proper `<h1>` hierarchy.
  - `profile.php`: Complete sidebar anchor nav (`Overview`, `Health & BMI/TDEE`, `Weight Log`, `My Garage`, `Badges`, `Preferences & Privacy`), fixed `light`/`extra_active` TDEE multipliers, UTC-safe DOB age calculation, canonical equipment IDs synced with `WorkoutGenerator`, privacy opt-out toggle for leaderboard, CSRF-protected `POST` logout.

---

## 6. Verification Plan

1. **JavaScript & Asset Checks:** Run `node --check` on every ES module in `js/`, write a Node verification script checking all 79 exercise SVG mappings, equipment ID parity across `flexzone.sql`, `WorkoutGenerator`, `custom_workout.php`, and `profile.js`, and verify zero broken asset paths.
2. **Database & Migration Verification:** Run `flexzone.sql` and `migrations/upgrade_v2.sql` against `mysql.exe` (MySQL 8.4) on a temporary test database to verify clean creation, idempotency on re-run, foreign keys, `UNIQUE` constraints, and zero duplicate/broken exercise rows.
3. **PHP & End-to-End Checklist:** Audit all PHP files for syntax/CSRF/SQL/auth coverage; document exact local Apache/XAMPP smoke-test steps (auth, onboarding, garage-aware custom workout, multi-set HUD completion, progress upload/proxy, leaderboard privacy, contact submission) if `php.exe` is not installed in the current shell.
