<div align="center">

# FLEXZONE — Personal Fitness & Workout OS

[![Live Demo](https://img.shields.io/badge/Live%20Demo-b18g119.online-C8F135?style=for-the-badge&logo=googlechrome&logoColor=0A0B0F)](https://b18g119.online)
[![PHP 8+](https://img.shields.io/badge/PHP-8.x%20mysqli-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL / MariaDB](https://img.shields.io/badge/MySQL-8.x%20%2F%20MariaDB%2010.4+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Vanilla ES Modules](https://img.shields.io/badge/Frontend-Vanilla%20ES%20Modules-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Modules)

**Zero-build modular PHP 8 + MySQL + Vanilla ES Module fitness workspace featuring an Obsidian Lime / AMOLED / Daylight Bento UI, duration-accurate equipment-aware workout generation, and 100 pause-aware animated SVG exercises.**

[Live Site](https://b18g119.online) · [Portfolio](https://mihirmaurya-dev.github.io/) · [GitHub](https://github.com/MihirMaurya-dev) · [LinkedIn](https://linkedin.com/in/mihirmauryaa1)

<img src="assets/hero/hero_athlete.jpg" alt="FlexZone Athletic Hero" width="100%" />

</div>

---

## Key Features

### Dual-Surface Gym UI & Theme Engine
- **Public Editorial Pages:** Sticky header/footer marketing, FAQ, help center, contact form, legal, and split-screen auth flow (`index.php`, `pages/join.php`, `contact.php`, `faq.php`, `help.php`, `credits.php`, `privacy.php`, `terms.php`).
- **3 Live Themes:** Switch seamlessly between **Obsidian Dark** (`#0A0B0F` / `#141720` + Electric Lime `#C8F135`), **AMOLED Pure Black** (`html.theme-oled`), and **Clean Daylight** (`html.theme-light`), with Chart.js palettes updating live via `fz:themechange`.
- **Collapsible Sidebar & Bento Grid:** Desktop persistent navigation rail toggles smoothly between `244px` and `76px` without reload flicker, paired with a mobile bottom dock and 12-column Bento layout.
- **Custom Accessible Controls:** Custom `.fz-select` dropdown menus (`js/core/dom.js`) and interactive onboarding ruler sliders (`pages/onboarding.php`) for metric/imperial units and live BMI preview.

### Live Workout HUD & 100 Animated SVG Exercises
- **100 Custom Anatomical SVGs:** `js/exercises/svg_library.js` renders 100 deduplicated `svg:<slug>` exercises with smooth CSS keyframe motion, muscle-focus pulses, and directional arrows synchronized with pause and rest states.
- **Large HUD Stage:** Expanded exercise illustration stage paired with vertically stacked Exercise Details and Clock cards (`pages/workout.php`), supporting multi-set navigation, inter-set rest countdowns, elapsed-time MET calorie estimation, and atomic `progressive_overload` weight logging.
- **Smart Equipment & Duration Generator:** `php/core/WorkoutGenerator.php` matches warmups, main lifts, and cooldowns strictly against the user's **My Garage** 8-equipment catalog (`dumbbells`, `barbell`, `kettlebell`, `bench`, `pullup_bar`, `resistance_band`, `treadmill`, `bike`) with progressive set scaling and multi-round circuit fill so workouts accurately hit target durations (including 120-minute sessions).

### Analytics, Tracking & Gamification
- **Performance Lab:** 180-day consistency heatmap, Mifflin-St Jeor TDEE & BMI metrics, Epley 1RM tracking, progressive overload history, and weight trends (`weight_log`).
- **Private Progress Photos & Badges:** Progress photos stored outside direct HTTP reach (`assets/progress_photos/.htaccess`) and streamed only through authenticated `php/api/user/get_progress_photo.php`, alongside achievement badges (`user_badges`) and community rankings (`pages/leaderboard.php`).

### Hardened Security Architecture
- **Session & CSRF Protection:** `HttpOnly` + `SameSite=Lax` session cookies, per-session `X-CSRF-Token` verification via `apiFetch()`, and DB-backed auth throttling (`login_attempts`).
- **Input & Upload Hygiene:** Typed validation helpers (`php/core/validation.php`) and GD image verification/re-encoding (`php/core/uploads.php`) to allow-list MIME types and strip EXIF metadata.
- **Apache `.htaccess` Rules:** Blocks direct access to `.sql`, `.env`, `.log`, `.md`, `.bak`, `.ini`, internal PHP directories (`php/core/`, `php/config/`), migrations, docs, and tests.

---

## Modular Low-Level Architecture (LLD)

> Generated with **draw.io** (with embedded editable XML — open [`docs/diagrams/flexzone-modular-lld.drawio.png`](docs/diagrams/flexzone-modular-lld.drawio.png) directly in draw.io Desktop to edit shapes and flows).

<img src="docs/diagrams/flexzone-modular-lld.drawio.png" alt="FlexZone v2.1 Modular Low-Level Architecture Diagram" width="100%" />

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP 8.x (`mysqli` prepared statements) |
| **Database** | MySQL 8.x / MariaDB 10.4+ (UTF-8MB4) |
| **Frontend** | Vanilla JavaScript ES Modules (`type="module"`), CSS3 Design Tokens |
| **Visuals & Charts** | Inline Animated SVG Engine, Chart.js, Boxicons |
| **Fonts** | Barlow Condensed, Inter, JetBrains Mono |
| **Verification** | Node.js static & schema parity suite (`tests/verify_overhaul.mjs`) |

---

## Local & Hosting Setup

### 1. Clone the Repository
```bash
git clone https://github.com/MihirMaurya-dev/FlexZone.git
cd FlexZone
```

### 2. Configure Database Credentials
Choose **one** configuration method (both local secret files are gitignored):

- **Option A — Environment file (recommended for local XAMPP / WAMP / Docker):**
  ```bash
  cp .env.example .env
  ```
  Edit `.env` with your `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, and `DB_PORT`.

- **Option B — PHP local config file (recommended for shared hosting):**
  ```bash
  cp php/config/local_config.example.php php/config/local_config.php
  ```
  Edit `php/config/local_config.php` with your host credentials.

### 3. Import the Database Schema
- **Fresh Installation:** Import [`flexzone.sql`](flexzone.sql) into your MySQL/MariaDB database (creates all 12 tables and seeds 100 `svg:<slug>` exercises).
- **Upgrading from v1:** Run [`migrations/upgrade_v2.sql`](migrations/upgrade_v2.sql) (idempotent stored-procedure migration compatible with MySQL 8.4 and MariaDB 10.4).
- **Upgrading from v2.0 (71 exercises → 100 exercises):** Run [`migrations/add_exercises_100.sql`](migrations/add_exercises_100.sql).

### 4. Run & Verify
Serve the project root under Apache/XAMPP (e.g. `http://localhost/FlexZone/`) or upload to your PHP/MySQL host.

Run the automated parity and code-hygiene suite (requires Node.js):
```bash
node tests/verify_overhaul.mjs
```
The suite validates ES module syntax across `js/**/*.js`, 1:1 parity of all 100 `svg:<slug>` slugs across SQL and `svg_library.js`, canonical equipment alignment, absence of legacy `.html` links or unsafe inline handlers, and required assets/security files.

---

## Project Structure

```text
FlexZone/
├── assets/
│   ├── hero/                     # Editorial hero & card photography
│   └── progress_photos/          # Protected user uploads (.htaccess deny all)
├── css/
│   ├── tokens.css                # Dark, AMOLED, and Daylight CSS custom properties
│   ├── base.css                  # Reset, typography & animated SVG keyframes
│   ├── layout.css                # Collapsible sidebar rail, bottom dock & Bento grid
│   ├── components.css            # Cards, custom .fz-select, heatmap, modals & pills
│   └── pages/                    # Scoped page styles (landing, auth, onboarding, workout, analytics)
├── docs/
│   └── diagrams/                 # Embedded-XML draw.io Modular LLD diagram (.drawio.png)
├── includes/                     # Shared PHP layout partials (head, navbar, public header/footer)
├── js/
│   ├── core/                     # api.js (CSRF), dom.js, state.js, theme.js
│   ├── exercises/svg_library.js  # 100 anatomical SVG builders
│   └── *.js                      # Page ES modules (workout HUD, builder, dashboard, profile, etc.)
├── migrations/                   # Idempotent v1->v2 & 100-exercise SQL migrations
├── pages/                        # Authenticated app views & onboarding flow
├── php/
│   ├── api/                      # Auth, workouts, analytics, user & support JSON endpoints
│   ├── config/                   # db_connection.php + local_config.example.php
│   └── core/                     # bootstrap.php, auth.php, validation.php, uploads.php, WorkoutGenerator.php
├── tests/
│   └── verify_overhaul.mjs       # Automated syntax, parity & hygiene verification
├── .htaccess                     # Security headers, hidden file blocks & *.html redirects
├── .env.example                  # Sample environment variables
└── flexzone.sql                  # Full v2.1 MySQL schema + 100 exercise seed
```

---

## Author & Links

- **Mihir Maurya** — [@MihirMaurya-dev](https://github.com/MihirMaurya-dev)
- **Live App:** [b18g119.online](https://b18g119.online)
- **Portfolio:** [mihirmaurya-dev.github.io](https://mihirmaurya-dev.github.io/)
- **LinkedIn:** [linkedin.com/in/mihirmauryaa1](https://linkedin.com/in/mihirmauryaa1)
