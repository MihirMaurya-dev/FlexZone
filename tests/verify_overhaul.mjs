import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const ROOT = path.resolve('D:/FlexZone');
const failures = [];
const passes = [];

async function check(name, fn) {
    try {
        await fn();
        passes.push(name);
        console.log(`PASS: ${name}`);
    } catch (err) {
        failures.push({ name, error: err.message });
        console.error(`FAIL: ${name} -> ${err.message}`);
    }
}

function walkFiles(dir, extFilter = null) {
    const out = [];
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        const full = path.join(dir, entry.name);
        if (entry.isDirectory()) {
            out.push(...walkFiles(full, extFilter));
        } else if (!extFilter || entry.name.endsWith(extFilter)) {
            out.push(full);
        }
    }
    return out;
}

// 1. Node syntax check on every JS ES module
await check('ES module syntax check (node --check on js/**/*.js)', () => {
    const jsFiles = walkFiles(path.join(ROOT, 'js'), '.js');
    if (jsFiles.length < 15) {
        throw new Error(`Expected >= 15 JS files, found ${jsFiles.length}`);
    }
    for (const file of jsFiles) {
        execFileSync(process.execPath, ['--check', file], { stdio: 'pipe' });
    }
    execFileSync(process.execPath, ['--check', path.join(ROOT, 'sw.js')], { stdio: 'pipe' });
    const manifest = JSON.parse(fs.readFileSync(path.join(ROOT, 'manifest.webmanifest'), 'utf8'));
    if (!manifest.start_url || !Array.isArray(manifest.icons) || manifest.icons.length < 2) {
        throw new Error('manifest.webmanifest missing required start_url or icons');
    }
});

// 2. Canonical 100 exercises match between flexzone.sql, upgrade_v2.sql, and svg_library.js
await check('100 canonical svg:<slug> exercises match 1:1 across SQL schema, migration, and SVG library', async () => {
    const sqlText = fs.readFileSync(path.join(ROOT, 'flexzone.sql'), 'utf8');
    const migText = fs.readFileSync(path.join(ROOT, 'migrations', 'upgrade_v2.sql'), 'utf8');
    const svgLib = await import('../js/exercises/svg_library.js');
    const svgKeys = new Set(Object.keys(svgLib.EXERCISE_SVG_MAP || {}));

    const extractSlugs = (text) => {
        const set = new Set();
        const re = /'svg:([a-z0-9_]+)'/g;
        let m;
        while ((m = re.exec(text)) !== null) {
            set.add(m[1]);
        }
        return set;
    };

    const sqlSlugs = extractSlugs(sqlText);
    const migSlugs = extractSlugs(migText);

    if (sqlSlugs.size !== 100) {
        throw new Error(`flexzone.sql has ${sqlSlugs.size} unique svg:<slug> entries (expected 100)`);
    }
    if (svgKeys.size !== 100) {
        throw new Error(`EXERCISE_SVG_MAP has ${svgKeys.size} keys (expected 100)`);
    }

    for (const s of sqlSlugs) {
        if (!svgKeys.has(s)) throw new Error(`Missing in svg_library.js: svg:${s}`);
        if (!migSlugs.has(s)) throw new Error(`Missing in upgrade_v2.sql: svg:${s}`);
    }
    for (const k of svgKeys) {
        if (!sqlSlugs.has(k)) throw new Error(`Extra key in svg_library.js not in flexzone.sql: ${k}`);
    }
    if (typeof svgLib.renderExerciseSvg !== 'function') {
        throw new Error('renderExerciseSvg export missing');
    }
});

// 3. Canonical EQUIPMENT_CATALOG matches WorkoutGenerator.php and save_garage.php
await check('Canonical EQUIPMENT_CATALOG IDs match WorkoutGenerator.php & save_garage.php', async () => {
    const stateMod = await import('../js/core/state.js');
    const jsIds = stateMod.EQUIPMENT_CATALOG.map((e) => e.id).sort();
    const genPhp = fs.readFileSync(path.join(ROOT, 'php', 'core', 'WorkoutGenerator.php'), 'utf8');
    const garagePhp = fs.readFileSync(path.join(ROOT, 'php', 'api', 'workouts', 'save_garage.php'), 'utf8');

    for (const id of jsIds) {
        if (!genPhp.includes(`'${id}'`)) {
            throw new Error(`WorkoutGenerator.php missing equipment slug '${id}'`);
        }
        if (!garagePhp.includes(`'${id}'`)) {
            throw new Error(`save_garage.php missing equipment slug '${id}'`);
        }
    }
});

// 4. Zero legacy .html files (offline.html is the PWA fallback), zero inline .html links, zero raw innerHTML outside svg_library.js
await check('No legacy .html links, inline onclick/onsubmit, or unsafe innerHTML in pages/ or js/', () => {
    const htmlLeftovers = fs.readdirSync(ROOT).filter((f) => f.endsWith('.html') && f !== 'offline.html');
    if (htmlLeftovers.length > 0) {
        throw new Error(`Legacy .html files remain at root: ${htmlLeftovers.join(', ')}`);
    }

    const phpAndJs = [
        ...walkFiles(ROOT, '.php'),
        ...walkFiles(path.join(ROOT, 'js'), '.js'),
    ].filter((f) => !f.includes(`${path.sep}vendor${path.sep}`));

    for (const file of phpAndJs) {
        const rel = path.relative(ROOT, file).replace(/\\/g, '/');
        if (rel === 'tests/verify_overhaul.mjs') continue;

        const content = fs.readFileSync(file, 'utf8');
        if (/href=["'][^"']*\.html\b/i.test(content)) {
            throw new Error(`Legacy .html href in ${rel}`);
        }
        if (rel !== 'js/exercises/svg_library.js' && /\.innerHTML\s*[+=]?=/.test(content)) {
            throw new Error(`Direct .innerHTML assignment in ${rel}`);
        }
        if (rel.endsWith('.php') && /\bon(?:click|submit|change)=["']/i.test(content)) {
            throw new Error(`Inline event handler attribute in ${rel}`);
        }
    }
});

// 5. All local assets referenced by templates and pages exist on disk
await check('All expected CSS, JS, Hero images, and security .htaccess files exist on disk', () => {
    const required = [
        '.htaccess',
        'assets/progress_photos/.htaccess',
        'assets/default_avatar.png',
        'assets/hero/hero_athlete.jpg',
        'assets/hero/auth_gym.jpg',
        'assets/hero/bento_strength.jpg',
        'css/tokens.css',
        'css/base.css',
        'css/layout.css',
        'css/components.css',
        'css/pages/landing.css',
        'css/pages/auth.css',
        'css/pages/onboarding.css',
        'css/pages/workout.css',
        'css/pages/analytics.css',
        'includes/head.php',
        'includes/navbar.php',
        'includes/footer.php',
        'includes/public_header.php',
        'includes/public_footer.php',
        'php/core/bootstrap.php',
        'php/core/auth.php',
        'php/core/validation.php',
        'php/core/uploads.php',
        'php/core/WorkoutGenerator.php',
        'flexzone.sql',
        'migrations/upgrade_v2.sql',
        'manifest.webmanifest',
        'sw.js',
        'offline.html',
        'icon.png',
        'assets/icons/icon-192.png',
        'assets/icons/icon-512.png',
        'assets/icons/icon-512-maskable.png',
        'assets/icons/apple-touch-icon.png',
    ];
    for (const rel of required) {
        if (!fs.existsSync(path.join(ROOT, rel))) {
            throw new Error(`Missing required file: ${rel}`);
        }
    }
});

console.log(`\nSummary: ${passes.length} passed, ${failures.length} failed.`);
if (failures.length > 0) {
    process.exitCode = 1;
}
