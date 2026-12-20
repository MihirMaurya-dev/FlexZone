# FlexZone v2.0 — Architecture & Workspace Context

## Overview
**FlexZone** is a zero-build modular **PHP 8 + MySQL (`mysqli`) + Vanilla ES Modules (`type="module"`)** personal fitness and gym web application designed to run directly under Apache/XAMPP (`http://localhost/FlexZone/`).

The v2.0 overhaul implements a **Dribbble Gym UI redesign** combining:
- **WellCore Editorial** public marketing/auth/info pages (`index.php`, `pages/join.php`, `contact.php`, `faq.php`, `help.php`, `credits.php`, `privacy.php`, `terms.php`).
- **Kinetic / Fireart Studio Dark Bento** authenticated workspace (`pages/home.php`, `custom_workout.php`, `workout_preview.php`, `workout.php`, `dashboard.php`, `history.php`, `progress.php`, `leaderboard.php`, `profile.php`).

## Design Tokens & Themes (`css/`)
- `css/tokens.css`: Obsidian Dark default (`#0A0B0F` / `#141720` + Electric Lime `#C8F135`), plus **AMOLED Pure Black** (`html.theme-oled`) and **Clean Daylight** (`html.theme-light`), paired with Barlow Condensed, Inter, and JetBrains Mono.
- `css/base.css`: Reset, typography helpers, `[hidden]` normalization, anatomical `.fz-exercise-svg` styling.
- `css/layout.css`: Desktop collapsible `244px <-> 76px` left sidebar rail, mobile bottom pill dock, 12-column Bento grid, public sticky header/footer.
- `css/components.css`: Cards, buttons, pills, KPI typography, segmented controls, custom `.fz-select` dropdowns, `.equip-grid`, `responsive-cards` tables, 180-day heatmap grid, toast stack, modals.
- `css/pages/`: Scoped page modules (`landing.css`, `auth.css`, `onboarding.css`, `workout.css`, `analytics.css`).

## Security & PHP Core (`php/core/`)
- `php/core/bootstrap.php`: `FLEXZONE_APP` include guard helper, hardened session cookie params (`HttpOnly`, `SameSite=Lax`, conditional `Secure`), CSRF token generation (`getCsrfToken()`) & verification (`verifyCsrfToken()`), JSON response helpers (`sendJsonResponse()`, `readJsonBody()`), and timezone UTC alignment.
- `php/core/auth.php`: `requireLogin()`, `getRequiredUserId()`, `checkAuthRateLimit()` / `recordFailedAuthAttempt()` / `clearAuthRateLimit()` backed by `login_attempts` table (`attempt_key`).
- `php/core/validation.php`: Typed validators (`validateString`, `validateInt`, `validateFloat`, `validateEnum`, `validateDateYmd`, `decodeJsonColumn`).
- `php/core/uploads.php`: GD image validation, EXIF/re-encode pipeline (`saveProcessedImage()`), MIME allow-listing (`image/jpeg`, `image/png`, `image/webp`), and secure filename generation.
- `php/core/WorkoutGenerator.php`: Canonical 8-slug `My Garage` equipment matcher (`dumbbells`, `barbell`, `kettlebell`, `bench`, `pullup_bar`, `resistance_band`, `treadmill`, `bike`) filtering warmups, main lifts, and cooldowns.
- `php/config/db_connection.php`: `.env` loader + `mysqli` UTF-8MB4 connection (`fz_get_connection()` / `getVerifiedConnection()`) delegating cleanly to `php/core/*`.
- `.htaccess` & `assets/progress_photos/.htaccess`: Blocks `.sql|.env|.log|.md|.bak|.ini`, restricts internal `php/core`, `php/config`, `docs`, `tests`, and `migrations`, denies direct HTTP access to private progress photos (`assets/progress_photos/` is served only via authenticated `php/api/user/get_progress_photo.php`), and adds security headers + `*.html` -> `*.php` 301 redirects.

## Database Schema & Migrations
- `flexzone.sql`: Clean v2.1 schema with **100 canonical deduplicated exercises** referencing `svg:<slug>`, `progressive_overload`, `support_messages`, `login_attempts`, `weight_log` (`UNIQUE(user_id, log_day)`), `user_badges` (FK + `UNIQUE(user_id, badge_type)`), and `workout_exercises.duration_seconds`.
- `migrations/upgrade_v2.sql`: Idempotent stored-procedure migration (`fz_upgrade_v2`) compatible with both **MySQL 8.4** and **MariaDB 10.4**.
- `migrations/add_exercises_100.sql`: Expands v2.0 `71`-exercise databases to all **100** `svg:<slug>` exercises.

## Frontend Architecture (`js/`)
- `js/core/api.js`: `apiFetch()` automatically attaches `X-CSRF-Token`, handles JSON/FormData bodies, and redirects on HTTP 401.
- `js/core/dom.js`: `el()`, `clearEl()`, `showToast()` for XSS-safe DOM construction without `.innerHTML` API interpolation.
- `js/core/state.js`: User context hydration (`initUserContext()`), `kg`/`lbs` conversion (`convertWeightValue`, `formatWeight`, `toKg`), UTC-safe `parseDateSafe`, `calculateBmi`, `calculateTdee`, `renderHeatmap`, and canonical `EQUIPMENT_CATALOG`.
- `js/core/theme.js`: Theme switching (`dark`, `oled`, `light`) via `applyTheme()` + `fz:themechange` event for live Chart.js palette updates.
- `js/exercises/svg_library.js`: Custom minimalist anatomical SVG illustration engine (`EXERCISE_SVG_MAP` + `renderExerciseSvg()`) covering all 100 `svg:<slug>` exercises with pause-aware CSS keyframe animations and unique per-instance `<defs>` IDs. Legacy GIFs remain backed up offline in `assets/exercises_legacy/` (gitignored).

## Live Workout HUD & Flows
- `pages/onboarding.php` + `js/onboarding.js`: Interactive horizontal ruler sliders for height/weight (`kg`/`lbs`), live BMI preview, and initial onboarding completion.
- `pages/workout_preview.php` + `js/workout_preview.js`: Preview generated exercises with anatomical SVGs and swap/reorder before launching.
- `pages/workout.php` + `js/workout.js`: Multi-set HUD stepping through every set and inter-set rest countdown, tracking elapsed seconds on rep sets for accurate MET calorie output, and saving `progressive_overload` quick-log weights atomically inside `php/api/workouts/save_workout.php`.

## Verification
Run the Node verification suite from `D:\FlexZone`:
```powershell
node tests/verify_overhaul.mjs
```
Checks performed automatically:
1. `node --check` syntax validation across all `js/**/*.js` ES modules.
2. 1:1 parity across all 100 `svg:<slug>` exercises in `flexzone.sql`, `migrations/upgrade_v2.sql`, and `js/exercises/svg_library.js`.
3. Canonical 8-item `EQUIPMENT_CATALOG` alignment across `js/core/state.js`, `php/core/WorkoutGenerator.php`, and `php/api/workouts/save_garage.php`.
4. Zero leftover `.html` links, inline `onclick`/`onsubmit` handlers, or `.innerHTML` assignments outside `svg_library.js`.
5. Presence of all CSS, PHP includes, hero imagery, and security `.htaccess` assets.
