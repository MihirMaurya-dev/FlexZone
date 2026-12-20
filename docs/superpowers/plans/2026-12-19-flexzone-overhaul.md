# FlexZone Complete Overhaul Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Overhaul `D:\FlexZone` end-to-end into a secure, bug-free, dual-compatible PHP 8 + MySQL/MariaDB + Vanilla ES Module fitness platform with a WellCore Editorial + Kinetic/Fireart Obsidian Dark (`#C8F135`) Dribbble Gym UI and anatomical SVG exercise illustrations.

**Architecture:** Introduce a centralized `php/core/` layer (env loader, hardened session + CSRF middleware, typed validators, secure upload handler, `WorkoutGenerator` service), convert static `.html` pages to shared PHP templates, unify CSS under semantic design tokens (Dark default + Light + AMOLED), refactor `js/` into safe ES modules (`js/core/` + page modules + anatomical `svg_library.js`), and provide both `flexzone.sql` and idempotent `migrations/upgrade_v2.sql`.

**Tech Stack:** PHP 8+ (`mysqli`, GD, `finfo`), MySQL 8.4 / MariaDB 10.4, Apache `.htaccess`, HTML5, modular CSS3, Vanilla ES Modules, Chart.js 4 (SRI), Boxicons (SRI).

**Spec:** `D:\FlexZone\docs\superpowers\specs\2026-12-19-flexzone-overhaul-design.md`

## Global Constraints
- Zero Node.js/npm/Composer runtime dependencies in production (`htdocs`/XAMPP compatible).
- Dual SQL compatibility on MySQL 8.4 and MariaDB 10.4 (no MariaDB-only `ADD COLUMN IF NOT EXISTS`; no MySQL-rejected generated `DATE(TIMESTAMP)` columns).
- Every mutating PHP route (`POST`/`PUT`/`PATCH`/`DELETE`, including `login.php`, `signup.php`, `logout.php`) must validate `$_SESSION['csrf_token']`.
- Never run `htmlspecialchars()` before DB insertion; escape strictly at output boundaries (HTML/DOM/CSV).
- Every JS file must pass `node --check` as an ES module with zero raw API string interpolation in `innerHTML`.
- Preserve legacy GIFs in `assets/exercises_legacy/` as offline backup; remove broken 11-byte `placeholder.png` and unused `about.png`.

## Review Focus
1. **Array/non-scalar inputs on PHP auth/API endpoints** (`username[]=a`, scalar JSON `"123"`) — must return HTTP `400` JSON, never uncaught `TypeError`.
2. **Rep-based multi-set workouts** — `workout.js` must step through all `sets`, run inter-set rest, and track active elapsed seconds so `save_workout.php` never receives `0` duration/calories.
3. **Cross-account `localStorage` & unit sync** — `daily_challenge`, `hydration_tracker`, and `tour_completed` scoped by `userid`; `userSettings.units` (`kg`/`lbs`) hydrated from DB on every authenticated load.
4. **Private progress photos & leaderboard privacy** — `assets/progress_photos/` blocked from direct HTTP access and served via `get_progress_photo.php`; `get_leaderboard.php` excludes `show_on_leaderboard = false`.
5. **Local timezone vs UTC drift** — heatmap dates, weight history `end_date`, DOB age, and progressive overload charts must align without off-by-one-day shifts.

---

### Task 1: Database Schema Overhaul & Dual-Compatible Migration
**Files:**
- Modify: `D:\FlexZone\flexzone.sql`
- Create: `D:\FlexZone\migrations\upgrade_v2.sql`
- Test: `D:\FlexZone\tests\verify_schema.sql` (temporary verification or run via `mysql.exe`)

**Interfaces:**
- Produces canonical tables/columns: `users` (`garage`, `settings`, `privacy_settings`, `total_workouts`, `streak_current`, `streak_longest`), `exercises` (71 canonical rows, `image_url = 'svg:<slug>'`, normalized `equipment`), `progressive_overload` (`id`, `user_id`, `exercise_id`, `exercise_name`, `weight_kg`, `reps`, `estimated_1rm`, `log_date`), `support_messages`, `login_attempts`, `weight_log` (`log_day DATE`, `UNIQUE(user_id, log_day)`), `user_badges` (`UNIQUE(user_id, badge_type)` + FK), `workout_exercises` (`duration_seconds`).

- [ ] **Step 1:** Update `D:\FlexZone\flexzone.sql` for fresh installs on both MySQL 8.4 and MariaDB 10.4: add `progressive_overload`, `support_messages`, `login_attempts`, `weight_log.log_day` + `UNIQUE(user_id, log_day)`, `user_badges` FK + `UNIQUE(user_id, badge_type)`, `workout_exercises.duration_seconds`, deduplicate the 8 redundant exercises (`67->19`, `68->21`, `69->20`, `70->65`, `71->64`, `75->17`, `77->18`, `78->16`) keeping 71 canonical rows, standardize `equipment` strings, and set `image_url = 'svg:<slug>'`.
- [ ] **Step 2:** Create `D:\FlexZone\migrations\upgrade_v2.sql` using `INFORMATION_SCHEMA` + `PREPARE/EXECUTE` stored procedure patterns so re-running it is 100% idempotent on both MySQL 8.4 and MariaDB 10.4: adds new tables/columns, deduplicates `weight_log` & `user_badges` before adding unique indexes, remaps duplicate `workout_exercises.exercise_id`, maps legacy `progressive_overload` names (`Bench Press` -> `Barbell Bench Press`, etc.), and updates `exercises.image_url` to `svg:<slug>`.
- [ ] **Step 3:** Test both `flexzone.sql` (fresh DB) and `upgrade_v2.sql` (run twice for idempotency) against local `mysql.exe` (8.4), verifying 71 exercises, constraints, and indexes.

---

### Task 2: PHP Core Bootstrap, Security, Auth & `.htaccess`
**Files:**
- Create: `D:\FlexZone\php\core\bootstrap.php`
- Create: `D:\FlexZone\php\core\auth.php`
- Create: `D:\FlexZone\php\core\validation.php`
- Create: `D:\FlexZone\php\core\uploads.php`
- Modify: `D:\FlexZone\php\config\db_connection.php`
- Modify: `D:\FlexZone\php\auth\login.php`
- Modify: `D:\FlexZone\php\auth\signup.php`
- Modify: `D:\FlexZone\php\auth\logout.php`
- Modify: `D:\FlexZone\.htaccess`
- Create: `D:\FlexZone\assets\progress_photos\.htaccess`

**Interfaces:**
- `bootstrap.php`: `loadEnv()`, `getDbConnection(): mysqli`, `startSecureSession(): void`, `sendJsonResponse(array $payload, int $statusCode = 200): never`.
- `auth.php`: `getCsrfToken(): string`, `verifyCsrfToken(): void`, `requireLogin(string $redirectTo = '../pages/join.php'): int`, `requireApiAuth(array $allowedMethods = ['GET'], bool $requireAuth = true): ?int`.
- `validation.php`: `readJsonBody(): array`, `validateInt()`, `validateFloat()`, `validateString()`, `validateEmail()`, `validateUsername()`, `validateDateYmd()`, `validateEnum()`, `decodeJsonColumn()`, `escapeCsvCell()`.
- `uploads.php`: `saveProcessedImage(array $file, string $destDir, string $filenamePrefix, int $maxBytes = 5242880): string`.

- [ ] **Step 1:** Implement `php/core/bootstrap.php`, `auth.php`, `validation.php`, and `uploads.php`, and refactor `php/config/db_connection.php` to delegate to `php/core/`.
- [ ] **Step 2:** Harden `.htaccess` (block `flexzone.sql`, `.git`, `.env`, `README.md`, `migrations/`, `docs/`, `tests/`, `php/core/`; add `Options -Indexes` + `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`; remove the broken blanket `Content-Type: image/jpeg` rule; rewrite legacy `*.html` info paths to `*.php`). Add `assets/progress_photos/.htaccess` (`Require all denied` / `Deny from all`).
- [ ] **Step 3:** Update `php/auth/login.php`, `signup.php`, and `logout.php` to enforce CSRF on `POST`, validate email/username/password length (`8..72`), remove runtime `CREATE TABLE`, rate-limit by `(identifier, ip)`, handle `Throwable` with proper HTTP codes (`400`/`401`/`403`/`409`/`429`), and support `POST`-only logout.

---

### Task 3: Backend APIs & WorkoutGenerator Service Overhaul
**Files:**
- Create: `D:\FlexZone\php\core\WorkoutGenerator.php`
- Create: `D:\FlexZone\php\api\user\get_progress_photo.php`
- Create: `D:\FlexZone\php\api\submit_contact.php`
- Modify: All 22 files in `D:\FlexZone\php\api\` (`get_leaderboard.php`, `php/api/user/*`, `php/api/workouts/*`)

**Interfaces:**
- `WorkoutGenerator::generate(array $params): array` returning `{ title, meta: { total_sets, estimated_seconds, focus, category, equipment }, exercises: [...] }`.
- Standardized JSON responses with HTTP status codes (`200`, `400`, `401`, `403`, `404`, `405`, `429`, `500`).

- [ ] **Step 1:** Build `php/core/WorkoutGenerator.php` with canonical equipment normalization (`kettlebell`, `bench`, `barbell`, `dumbbells`, `pullup_bar`, `treadmill`, `bike`, `resistance_band`), `users.garage` support, accurate cardio vs strength duration calculation, difficulty scaling on both reps and duration, and no duplicate exercise padding. Update `generate_workout.php` to delegate to it.
- [ ] **Step 2:** Update all `php/api/workouts/*` endpoints (`save_workout.php` transactional streak/total_workouts/badge/optional overload persistence + `0` streak bug fix; `get_workout_history.php` LIKE escaping + float calories; `get_heatmap_data.php` validated months; `save_garage.php` strict array validation).
- [ ] **Step 3:** Update all `php/api/user/*` endpoints (`get_profile_full.php`, `get_profile.php`, `get_user.php`, `get_user_stats.php`, `get_weight_history.php`, `log_weight.php`, `update_profile.php`, `save_settings.php`, `sync_daily_data.php`, `get_overload.php`, `save_overload.php`, `get_progress.php`, `save_progress.php`, `upload_avatar.php`, `export_history.php`, `check_reminders.php`) plus `get_leaderboard.php` (enforcing `privacy_settings.show_on_leaderboard`), `get_progress_photo.php` (ownership-checked image streaming), and `submit_contact.php`.

---

### Task 4: Visual Assets, Hero Photography & 71 Anatomical SVG Library
**Files:**
- Move: `D:\FlexZone\assets\exercises\*.gif` -> `D:\FlexZone\assets\exercises_legacy\*.gif`
- Delete: `D:\FlexZone\assets\exercises\placeholder.png`, `D:\FlexZone\assets\about.png`
- Create: `D:\FlexZone\assets\hero\hero_athlete.png`, `D:\FlexZone\assets\hero\auth_gym.png`, `D:\FlexZone\assets\hero\bento_strength.png` (via `image-generator`)
- Create: `D:\FlexZone\js\exercises\svg_library.js`

**Interfaces:**
- `renderExerciseSvg(slugOrUrl: string, options?: { size?: number, className?: string }): SVGElement` (or clean sanitized SVG template builder) covering all 71 canonical exercises with anatomical silhouette + `--accent` (`#C8F135`) muscle highlight + movement cues.

- [ ] **Step 1:** Move the 46 GIFs to `assets/exercises_legacy/` (keeping offline backup), remove the corrupt 11-byte `placeholder.png` and unused `about.png`.
- [ ] **Step 2:** Generate `hero_athlete.png`, `auth_gym.png`, and `bento_strength.png` in `D:\FlexZone\assets\hero\` using `image-generator` in high-contrast dark WellCore + Electric Lime gym aesthetic.
- [ ] **Step 3:** Build `D:\FlexZone\js\exercises\svg_library.js` containing crisp Dribbble-style minimalist anatomical vector SVG illustrations mapped to all 71 canonical exercise `svg:<slug>` identifiers, with fallback to muscle-group illustration if an unknown slug appears.

---

### Task 5: Dribbble Gym Design System CSS & Shared Templates
**Files:**
- Create: `D:\FlexZone\css\tokens.css`, `css\base.css`, `css\layout.css`, `css\components.css`, `css\pages\landing.css`, `css\pages\auth.css`, `css\pages\onboarding.css`, `css\pages\workout.css`, `css\pages\analytics.css`
- Remove/Archive legacy monolithic CSS overrides once replaced (`css/style.css`, `css/index.css`, `css/join.css`, `css/onboarding.css` replaced cleanly)
- Modify: `D:\FlexZone\includes\head.php`, `includes\navbar.php`, `includes\footer.php`
- Delete: `D:\FlexZone\includes\header.php`

**Interfaces:**
- Shared layout helpers in `includes/head.php`, `includes/navbar.php` (desktop left rail + mobile floating pill dock), `includes/footer.php` (public/app footer + ES module loader).

- [ ] **Step 1:** Build `css/tokens.css`, `base.css`, `layout.css`, `components.css`, and `css/pages/*.css` implementing the WellCore Editorial + Kinetic/Fireart Obsidian (`#0A0B0F`, `#12141A`) + Electric Lime (`#C8F135`) system, Light + AMOLED modes, `Barlow Condensed` + `Inter` + `JetBrains Mono` typography, accessible focus rings, `@media (prefers-reduced-motion: reduce)`, and responsive grids/tables.
- [ ] **Step 2:** Rewrite `includes/head.php` (initialize `startSecureSession()` BEFORE HTML `<meta name="csrf-token">`, pre-paint `.theme-light`/`.theme-oled` FOUC prevention, escaped template vars, pinned SRI CDNs, no double-loaded CSS), `includes/navbar.php` (desktop left sidebar rail + mobile floating dock with `aria-label` & `aria-current`), and `includes/footer.php` (clean JS module hook, user-scoped tour key). Delete dead `includes/header.php`.

---

### Task 6: Public WellCore Editorial Pages & Support/Legal Templates
**Files:**
- Modify: `D:\FlexZone\index.php`, `D:\FlexZone\pages\join.php`
- Create: `D:\FlexZone\contact.php`, `D:\FlexZone\faq.php`, `D:\FlexZone\help.php`, `D:\FlexZone\credits.php`, `D:\FlexZone\privacy.php`, `D:\FlexZone\terms.php`
- Delete: `contact.html`, `faq.html`, `help.html`, `credits.html`, `privacy.html`, `terms.html` (redirected seamlessly via `.htaccess`)
- Create: `D:\FlexZone\js\pages\landing.js`, `D:\FlexZone\js\pages\join.js`, `D:\FlexZone\js\pages\support.js`

**Interfaces:**
- `contact.php` & `help.php` submit via `apiFetch('/php/api/submit_contact.php', ...)` with CSRF token and real form validation.

- [ ] **Step 1:** Redesign `index.php` in WellCore Editorial style (`hero_athlete.png`, bold typography, live Kinetic/Fireart Bento preview mockup, feature grid, complete footer links to `faq.php`, `help.php`, `contact.php`, `credits.php`, `privacy.php`, `terms.php`).
- [ ] **Step 2:** Redesign `pages/join.php` as a split-screen athletic auth experience (`auth_gym.png` + login/register card, accessible labels, `inert` on inactive slide, `js/pages/join.js` with `preventDefault()` on invalid inputs and CSRF headers).
- [ ] **Step 3:** Convert the 6 `.html` pages to unified PHP templates (`contact.php`, `faq.php`, `help.php`, `credits.php`, `privacy.php`, `terms.php`) sharing `includes/head.php`, public navbar, and footer, wiring `contact.php` & `help.php` to `submit_contact.php` and converting FAQ toggles to accessible `<button>` accordions.

---

### Task 7: Core JS Modules, Onboarding, Home Hub & Custom Builder
**Files:**
- Create: `D:\FlexZone\js\core\api.js`, `js\core\dom.js`, `js\core\state.js`, `js\core\theme.js`
- Modify/Replace: `pages/onboarding.php`, `pages/home.php`, `pages/custom_workout.php`, `js/onboarding.js`, `js/home.js`, `js/custom_workout.js` (remove legacy `js/theme.js` or keep clean module entry)

**Interfaces:**
- `api.js`: `apiFetch(url, options)`
- `dom.js`: `el(tag, attrs, ...children)`, `clearEl(node)`
- `state.js`: `initUserContext()`, `getUserUnits()`, `formatWeight(kg)`, `toKg(val, unit)`, `formatLocalDate(d)`, `calculateBmi(kg, cm)`, `calculateTdee(...)`, `renderHeatmap(container, data, options)`

- [ ] **Step 1:** Create `js/core/api.js`, `dom.js`, `state.js`, `theme.js` with safe DOM creation, DB-synced `userSettings`, user-scoped `localStorage` (`fz:<uid>:*`), and unified theme switcher.
- [ ] **Step 2:** Rebuild `pages/onboarding.php` + `js/onboarding.js` (Ronas-inspired cards in Obsidian + Electric Lime, keyboard-accessible `role="slider"` + numeric input fallback, visible focusable radio cards, Metric/Imperial unit switch, initialize `#step2` rulers on step reveal, aligned bounds).
- [ ] **Step 3:** Rebuild `pages/home.php` + `js/home.js` (Kinetic/Fireart Bento hub: Today's Recommended Session, Weekly Ring, Streak + Daily Challenge, Hydration bar matching target `8`, Muscle-Target grid fixing flex/grid bug & passing `data-category="Cardio"`, deduplicated recent activity fetch, user-scoped state).
- [ ] **Step 4:** Rebuild `pages/custom_workout.php` + `js/custom_workout.js` (auto-sync `users.garage` equipment pre-selection, all canonical equipment including Treadmill/Bike, integer duration validation `5..120`, `<fieldset><legend>`).

---

### Task 8: Workout Preview & Multi-Set Live Workout HUD
**Files:**
- Modify: `D:\FlexZone\pages\workout_preview.php`, `D:\FlexZone\pages\workout.php`
- Modify: `D:\FlexZone\js\workout_preview.js`, `D:\FlexZone\js\workout.js`

**Interfaces:**
- Preview writes canonical session plan to `sessionStorage` and clears stale `workout_plan_*` keys; HUD reads plan, tracks every set + inter-set rest + elapsed active seconds on rep sets, renders anatomical SVGs, optional Quick-Log weight/reps to `progressive_overload`, and saves via `save_workout.php`.

- [ ] **Step 1:** Rebuild `pages/workout_preview.php` + `js/workout_preview.js` showing full multi-set breakdown (sets, reps/duration, inter-set rest, inter-exercise rest, accurate total duration), anatomical SVG thumbnails, and clean navigation.
- [ ] **Step 2:** Rebuild `pages/workout.php` + `js/workout.js` into a distraction-free Dribbble Workout HUD: SVG progress ring, `Set X of Y` tracker, active elapsed-time stopwatch on rep exercises (accurate MET calories), inter-set rest countdown (`Skip` / `+15s`), anatomical SVG visual with Electric Lime highlight, optional Quick-Log weight/reps drawer, semantic button hierarchy, `aria-live` announcements, and guarded keyboard shortcuts.

---

### Task 9: Analytics Dashboard, History, Progress, Leaderboard & Profile
**Files:**
- Modify: `pages/dashboard.php`, `pages/history.php`, `pages/progress.php`, `pages/leaderboard.php`, `pages/profile.php`
- Modify: `js/dashboard.js`, `js/history.js`, `js/progress.js`, `js/leaderboard.js`, `js/profile.js`

**Interfaces:**
- All charts listen to theme-change events to re-skin Chart.js colors; all weights convert/display via `state.js`; all private progress photos load from `get_progress_photo.php`; logout uses CSRF `POST`.

- [ ] **Step 1:** Overhaul `pages/dashboard.php` + `js/dashboard.js` (Bento KPI strip respecting `#dashboard-time-filter` independently from `#activity-chart-toggles`, theme-reactive Activity & Weight charts in user's `kg`/`lbs`).
- [ ] **Step 2:** Overhaul `pages/history.php` + `js/history.js` (unified local-date calendar heatmap, clickable filter cells, horizontal-scroll-safe table with `data-label` mobile cards, bounded pagination, share/clipboard error handling, CSV export).
- [ ] **Step 3:** Overhaul `pages/progress.php` + `js/progress.js` (fix syntax error, remove inline `<style>` & inline styles, canonical exercises + `kg`/`lbs` unit conversion, theme-reactive 1RM chart, private photo gallery via `get_progress_photo.php`).
- [ ] **Step 4:** Overhaul `pages/leaderboard.php` + `js/leaderboard.js` (Top-3 podium + full rank table, timeframe tabs `Week` / `Month` / `All-Time`, proper `<h1>`, privacy-respecting display).
- [ ] **Step 5:** Overhaul `pages/profile.php` + `js/profile.js` (complete sidebar anchor nav, fixed TDEE `light`/`extra_active` & UTC-safe DOB age, canonical `My Garage` equipment synced with `WorkoutGenerator`, `privacy_settings` opt-out toggle, unified heatmap, CSRF `POST` logout, avatar upload preview).

---

### Task 10: Verification Suite & Workspace Context Persistence
**Files:**
- Create: `D:\FlexZone\tests\verify_overhaul.mjs`
- Create: `D:\FlexZone\GEMINI.md`

- [ ] **Step 1:** Write and run `tests/verify_overhaul.mjs` via `node` checking: ES module syntax across every `js/**/*.js`, all 71 exercise SVG keys matching `flexzone.sql`, canonical equipment parity across SQL/`WorkoutGenerator`/`profile.js`/`custom_workout.php`, zero raw `innerHTML` API interpolation patterns, zero `.html` dead links, and zero missing asset references.
- [ ] **Step 2:** Run `flexzone.sql` and `migrations/upgrade_v2.sql` (including re-run idempotency check) against local `mysql.exe` 8.4 on a scratch database `flexzone_test` and verify row counts, constraints, and cleanup.
- [ ] **Step 3:** Persist final architecture, design system, DB schema, and local setup/verification notes in `D:\FlexZone\GEMINI.md` and run final `git status` / verification pass.
