/**
 * FlexZone Dribbble-Style Minimalist Anatomical SVG Exercise Library
 * Covers all 100 canonical exercises in flexzone.sql (`svg:<slug>`).
 */

const SVG_NS = 'http://www.w3.org/2000/svg';

// Canonical catalog of all 100 exercise slugs -> { pose, muscle, equip, label }
export const EXERCISE_SVG_MAP = {
    jumping_jacks: { pose: 'jumping_jacks', muscle: 'full_body', equip: 'none', label: 'Full Body' },
    arm_circles: { pose: 'standing_arms', muscle: 'shoulders', equip: 'none', label: 'Shoulders' },
    high_knees: { pose: 'high_knees', muscle: 'legs', equip: 'none', label: 'Legs & Core' },
    butt_kicks: { pose: 'high_knees', muscle: 'legs', equip: 'none', label: 'Hamstrings' },
    torso_twists: { pose: 'twist', muscle: 'core', equip: 'none', label: 'Obliques' },
    inchworms: { pose: 'plank', muscle: 'full_body', equip: 'none', label: 'Full Body' },
    leg_swings: { pose: 'lunge', muscle: 'legs', equip: 'none', label: 'Hips & Legs' },
    band_pull_aparts: { pose: 'band_pull', muscle: 'shoulders', equip: 'band', label: 'Rear Delts' },
    shoulder_dislocations: { pose: 'band_pull', muscle: 'shoulders', equip: 'band', label: 'Shoulders' },
    pushups: { pose: 'pushup', muscle: 'chest', equip: 'none', label: 'Chest & Triceps' },
    squats: { pose: 'squat', muscle: 'legs', equip: 'none', label: 'Quads & Glutes' },
    plank: { pose: 'plank', muscle: 'core', equip: 'none', label: 'Core' },
    lunges: { pose: 'lunge', muscle: 'legs', equip: 'none', label: 'Legs & Glutes' },
    dumbbell_rows: { pose: 'row', muscle: 'back', equip: 'dumbbells', label: 'Lats & Back' },
    overhead_press: { pose: 'overhead', muscle: 'shoulders', equip: 'dumbbells', label: 'Shoulders' },
    bicep_curls: { pose: 'curl', muscle: 'arms', equip: 'dumbbells', label: 'Biceps' },
    goblet_squats: { pose: 'squat', muscle: 'legs', equip: 'dumbbells', label: 'Quads & Glutes' },
    lateral_raises: { pose: 'lateral', muscle: 'shoulders', equip: 'dumbbells', label: 'Lateral Delts' },
    bb_deadlift: { pose: 'deadlift', muscle: 'back', equip: 'barbell', label: 'Posterior Chain' },
    bb_bench_press: { pose: 'bench_press', muscle: 'chest', equip: 'barbell_bench', label: 'Chest' },
    bb_squat: { pose: 'squat', muscle: 'legs', equip: 'barbell', label: 'Legs & Core' },
    bb_rows: { pose: 'row', muscle: 'back', equip: 'barbell', label: 'Upper Back' },
    kb_swing: { pose: 'kb_swing', muscle: 'full_body', equip: 'kettlebell', label: 'Hinge & Power' },
    turkish_getup: { pose: 'getup', muscle: 'full_body', equip: 'kettlebell', label: 'Full Body' },
    kb_squat: { pose: 'squat', muscle: 'legs', equip: 'kettlebell', label: 'Legs & Glutes' },
    pullups: { pose: 'pullup', muscle: 'back', equip: 'pullup_bar', label: 'Lats & Upper Back' },
    chinups: { pose: 'pullup', muscle: 'arms', equip: 'pullup_bar', label: 'Biceps & Lats' },
    hanging_leg_raise: { pose: 'hanging_raise', muscle: 'core', equip: 'pullup_bar', label: 'Lower Abs' },
    db_bench_press: { pose: 'bench_press', muscle: 'chest', equip: 'db_bench', label: 'Chest' },
    bench_dips: { pose: 'dip', muscle: 'arms', equip: 'bench', label: 'Triceps' },
    step_ups: { pose: 'step_up', muscle: 'legs', equip: 'bench', label: 'Quads & Glutes' },
    face_pulls: { pose: 'band_pull', muscle: 'shoulders', equip: 'band', label: 'Rear Delts' },
    banded_squats: { pose: 'squat', muscle: 'legs', equip: 'band', label: 'Legs & Glutes' },
    treadmill_run: { pose: 'treadmill', muscle: 'legs', equip: 'treadmill', label: 'Cardio Run' },
    treadmill_incline: { pose: 'treadmill', muscle: 'legs', equip: 'treadmill', label: 'Incline Walk' },
    bike_ride: { pose: 'bike', muscle: 'legs', equip: 'bike', label: 'Cycling' },
    bike_sprints: { pose: 'bike', muscle: 'legs', equip: 'bike', label: 'HIIT Sprints' },
    cobra: { pose: 'cobra', muscle: 'core', equip: 'none', label: 'Abs & Spine' },
    child_pose: { pose: 'child_pose', muscle: 'back', equip: 'none', label: 'Back & Hips' },
    hamstring_stretch: { pose: 'stretch_hinge', muscle: 'legs', equip: 'none', label: 'Hamstrings' },
    quad_stretch: { pose: 'stretch_quad', muscle: 'legs', equip: 'none', label: 'Quads' },
    butterfly: { pose: 'seated_stretch', muscle: 'legs', equip: 'none', label: 'Hips & Groin' },
    cat_cow: { pose: 'cat_cow', muscle: 'back', equip: 'none', label: 'Spine Mobility' },
    pigeon_pose: { pose: 'child_pose', muscle: 'legs', equip: 'none', label: 'Glutes & Hips' },
    tricep_stretch: { pose: 'standing_arms', muscle: 'arms', equip: 'none', label: 'Triceps' },
    doorway_stretch: { pose: 'band_pull', muscle: 'chest', equip: 'none', label: 'Chest Opener' },
    db_rdl: { pose: 'deadlift', muscle: 'legs', equip: 'dumbbells', label: 'Hamstrings' },
    db_tricep_ext: { pose: 'overhead', muscle: 'arms', equip: 'dumbbells', label: 'Triceps' },
    db_hammer_curls: { pose: 'curl', muscle: 'arms', equip: 'dumbbells', label: 'Biceps & Forearms' },
    weighted_lunges: { pose: 'lunge', muscle: 'legs', equip: 'dumbbells', label: 'Legs & Glutes' },
    bb_skull_crushers: { pose: 'bench_press', muscle: 'arms', equip: 'barbell_bench', label: 'Triceps' },
    pendlay_rows: { pose: 'row', muscle: 'back', equip: 'barbell', label: 'Explosive Back' },
    bb_military_press: { pose: 'overhead', muscle: 'shoulders', equip: 'barbell', label: 'Shoulders' },
    bb_front_squat: { pose: 'squat', muscle: 'legs', equip: 'barbell', label: 'Quads & Core' },
    kb_snatch: { pose: 'overhead', muscle: 'full_body', equip: 'kettlebell', label: 'Full Body Power' },
    kb_windmill: { pose: 'twist', muscle: 'core', equip: 'kettlebell', label: 'Core & Shoulders' },
    kb_clean: { pose: 'kb_swing', muscle: 'full_body', equip: 'kettlebell', label: 'Full Body' },
    kb_sumo_deadlift: { pose: 'deadlift', muscle: 'legs', equip: 'kettlebell', label: 'Glutes & Adductors' },
    banded_clamshells: { pose: 'glute_bridge', muscle: 'legs', equip: 'band', label: 'Glute Medius' },
    banded_lateral_walk: { pose: 'squat', muscle: 'legs', equip: 'band', label: 'Hips & Glutes' },
    banded_glute_bridge: { pose: 'glute_bridge', muscle: 'legs', equip: 'band', label: 'Glutes' },
    banded_rows: { pose: 'row', muscle: 'back', equip: 'band', label: 'Upper Back' },
    diamond_pushups: { pose: 'pushup', muscle: 'arms', equip: 'none', label: 'Triceps & Chest' },
    mountain_climbers: { pose: 'plank', muscle: 'core', equip: 'none', label: 'Core & Cardio' },
    burpees: { pose: 'burpee', muscle: 'full_body', equip: 'none', label: 'Full Body HIIT' },
    hollow_body_hold: { pose: 'crunch', muscle: 'core', equip: 'none', label: 'Deep Core' },
    jump_squats: { pose: 'squat', muscle: 'legs', equip: 'none', label: 'Explosive Legs' },
    knee_pushups: { pose: 'pushup', muscle: 'chest', equip: 'none', label: 'Chest' },
    band_assisted_pullups: { pose: 'pullup', muscle: 'back', equip: 'pullup_bar', label: 'Lats & Back' },
    bicycle_crunches: { pose: 'crunch', muscle: 'core', equip: 'none', label: 'Abs & Obliques' },
    tricep_dips: { pose: 'dip', muscle: 'arms', equip: 'bench', label: 'Triceps' },
    db_thrusters: { pose: 'overhead', muscle: 'full_body', equip: 'dumbbells', label: 'Full Body Power' },
    db_shadow_boxing: { pose: 'standing_arms', muscle: 'shoulders', equip: 'dumbbells', label: 'Boxing Conditioning' },
    db_farmer_walk: { pose: 'high_knees', muscle: 'core', equip: 'dumbbells', label: 'Grip & Core' },
    banded_jacks: { pose: 'jumping_jacks', muscle: 'full_body', equip: 'band', label: 'Full Body Cardio' },
    banded_climbers: { pose: 'plank', muscle: 'core', equip: 'band', label: 'Core & HIIT' },
    bench_toe_taps: { pose: 'step_up', muscle: 'legs', equip: 'bench', label: 'Agility & Legs' },
    explosive_stepups: { pose: 'step_up', muscle: 'legs', equip: 'bench', label: 'Explosive Legs' },
    skater_hops: { pose: 'lunge', muscle: 'legs', equip: 'none', label: 'Lateral Agility' },
    plank_jacks: { pose: 'plank', muscle: 'core', equip: 'none', label: 'Core Conditioning' },
    db_incline_press: { pose: 'bench_press', muscle: 'chest', equip: 'db_bench', label: 'Upper Chest' },
    db_chest_flyes: { pose: 'bench_press', muscle: 'chest', equip: 'db_bench', label: 'Chest Isolation' },
    db_floor_press: { pose: 'bench_press', muscle: 'chest', equip: 'dumbbells', label: 'Chest & Triceps' },
    banded_chest_press: { pose: 'band_pull', muscle: 'chest', equip: 'band', label: 'Chest Push' },
    decline_pushups: { pose: 'pushup', muscle: 'chest', equip: 'bench', label: 'Upper Chest' },
    db_pullover: { pose: 'bench_press', muscle: 'back', equip: 'db_bench', label: 'Lats & Serratus' },
    renegade_rows: { pose: 'plank', muscle: 'back', equip: 'dumbbells', label: 'Back & Anti-Rotation' },
    kb_row: { pose: 'row', muscle: 'back', equip: 'kettlebell', label: 'Mid Back & Lats' },
    superman_hold: { pose: 'cobra', muscle: 'back', equip: 'none', label: 'Posterior Chain' },
    arnold_press: { pose: 'overhead', muscle: 'shoulders', equip: 'dumbbells', label: 'All Delts' },
    db_rear_delt_fly: { pose: 'row', muscle: 'shoulders', equip: 'dumbbells', label: 'Rear Deltoids' },
    db_conc_curl: { pose: 'curl', muscle: 'arms', equip: 'dumbbells', label: 'Bicep Peak' },
    banded_curls: { pose: 'curl', muscle: 'arms', equip: 'band', label: 'Biceps' },
    banded_tricep_ext: { pose: 'overhead', muscle: 'arms', equip: 'band', label: 'Triceps' },
    pike_pushups: { pose: 'pushup', muscle: 'shoulders', equip: 'none', label: 'Shoulders & Triceps' },
    bulgarian_split_squat: { pose: 'lunge', muscle: 'legs', equip: 'db_bench', label: 'Quads & Glutes' },
    db_calf_raises: { pose: 'standing_arms', muscle: 'legs', equip: 'dumbbells', label: 'Calves' },
    russian_twists: { pose: 'crunch', muscle: 'core', equip: 'none', label: 'Obliques & Core' },
    worlds_greatest_stretch: { pose: 'lunge', muscle: 'full_body', equip: 'none', label: 'Hip & Thoracic' },
    seated_forward_fold: { pose: 'seated_stretch', muscle: 'legs', equip: 'none', label: 'Hamstrings & Back' },
};

const POSE_SHAPES = {
    squat: `
        <circle cx="120" cy="46" r="10" class="fz-svg-joint"/>
        <path d="M120 58 L114 96 L90 124 L98 164" class="fz-svg-limb"/>
        <path d="M114 96 L142 124 L138 164" class="fz-svg-limb"/>
        <path d="M118 66 L146 84" class="fz-svg-limb-muted"/>
        <ellipse cx="102" cy="112" rx="10" ry="18" transform="rotate(-24 102 112)" class="fz-svg-muscle"/>
        <ellipse cx="132" cy="112" rx="10" ry="18" transform="rotate(22 132 112)" class="fz-svg-muscle"/>
        <path d="M72 132 Q62 118 72 104" class="fz-svg-motion" marker-end="url(#fz-arrow)"/>
    `,
    deadlift: `
        <circle cx="144" cy="64" r="10" class="fz-svg-joint"/>
        <path d="M138 72 L100 104 L94 162" class="fz-svg-limb"/>
        <path d="M100 104 L112 162" class="fz-svg-limb"/>
        <path d="M132 78 L128 134" class="fz-svg-limb-muted"/>
        <ellipse cx="118" cy="88" rx="16" ry="7" transform="rotate(-38 118 88)" class="fz-svg-muscle"/>
        <ellipse cx="97" cy="130" rx="7" ry="16" class="fz-svg-muscle"/>
        <path d="M164 114 L164 78" class="fz-svg-motion"/>
    `,
    bench_press: `
        <rect x="64" y="124" width="112" height="10" rx="4" class="fz-svg-equip"/>
        <path d="M80 134 L80 164 M160 134 L160 164" class="fz-svg-equip-stroke"/>
        <circle cx="72" cy="110" r="9" class="fz-svg-joint"/>
        <path d="M82 114 L142 114 L162 146 L162 164" class="fz-svg-limb"/>
        <g class="fz-anim-arms"><path d="M100 114 L100 66" class="fz-svg-limb-muted"/></g>
        <ellipse cx="102" cy="108" rx="15" ry="6" class="fz-svg-muscle"/>
        <path d="M122 86 L122 56" class="fz-svg-motion"/>
    `,
    pushup: `
        <g class="fz-anim-actor">
            <circle cx="172" cy="118" r="9" class="fz-svg-joint"/>
            <path d="M164 124 L68 156" class="fz-svg-limb"/>
            <path d="M156 128 L156 164" class="fz-svg-limb-muted"/>
            <ellipse cx="144" cy="130" rx="14" ry="6" transform="rotate(-18 144 130)" class="fz-svg-muscle"/>
        </g>
        <path d="M188 136 L188 106" class="fz-svg-motion"/>
    `,
    plank: `
        <g class="fz-anim-actor">
            <circle cx="174" cy="122" r="9" class="fz-svg-joint"/>
            <path d="M164 128 L66 154" class="fz-svg-limb"/>
            <path d="M156 130 L150 158 L168 158" class="fz-svg-limb-muted"/>
            <ellipse cx="120" cy="138" rx="22" ry="6" transform="rotate(-14 120 138)" class="fz-svg-muscle"/>
        </g>
    `,
    pullup: `
        <path d="M62 30 L178 30" class="fz-svg-equip-stroke"/>
        <g class="fz-anim-actor">
            <circle cx="120" cy="64" r="9" class="fz-svg-joint"/>
            <path d="M96 30 L104 68 L120 74 L136 68 L144 30" class="fz-svg-limb-muted"/>
            <path d="M120 74 L120 124 L112 164 M120 124 L128 164" class="fz-svg-limb"/>
            <polygon points="104,74 136,74 128,104 112,104" class="fz-svg-muscle"/>
        </g>
        <path d="M168 92 L168 58" class="fz-svg-motion"/>
    `,
    hanging_raise: `
        <path d="M62 30 L178 30" class="fz-svg-equip-stroke"/>
        <circle cx="112" cy="62" r="9" class="fz-svg-joint"/>
        <path d="M96 30 L112 70 L112 114" class="fz-svg-limb"/>
        <g class="fz-anim-actor"><path d="M112 114 L156 106" class="fz-svg-limb"/></g>
        <ellipse cx="116" cy="96" rx="7" ry="16" class="fz-svg-muscle"/>
        <path d="M160 136 Q172 118 164 98" class="fz-svg-motion"/>
    `,
    row: `
        <circle cx="152" cy="64" r="9" class="fz-svg-joint"/>
        <path d="M144 72 L100 100 L94 164 M100 100 L116 164" class="fz-svg-limb"/>
        <path d="M134 78 L134 128" class="fz-svg-limb-muted"/>
        <ellipse cx="122" cy="84" rx="16" ry="7" transform="rotate(-32 122 84)" class="fz-svg-muscle"/>
        <path d="M150 122 L150 92" class="fz-svg-motion"/>
    `,
    overhead: `
        <circle cx="120" cy="64" r="9" class="fz-svg-joint"/>
        <path d="M120 74 L120 120 L108 164 M120 120 L132 164" class="fz-svg-limb"/>
        <g class="fz-anim-arms"><path d="M96 80 L92 42 M144 80 L148 42" class="fz-svg-limb-muted"/></g>
        <circle cx="102" cy="76" r="8" class="fz-svg-muscle"/>
        <circle cx="138" cy="76" r="8" class="fz-svg-muscle"/>
        <path d="M74 72 L74 42" class="fz-svg-motion"/>
    `,
    curl: `
        <circle cx="118" cy="50" r="9" class="fz-svg-joint"/>
        <path d="M118 60 L118 116 L110 164 M118 116 L128 164" class="fz-svg-limb"/>
        <path d="M118 68 L124 98" class="fz-svg-limb-muted"/>
        <g class="fz-anim-arms"><path d="M124 98 L148 82" class="fz-svg-limb-muted"/></g>
        <ellipse cx="132" cy="86" rx="10" ry="6" transform="rotate(-20 132 86)" class="fz-svg-muscle"/>
        <path d="M158 106 Q166 90 156 74" class="fz-svg-motion"/>
    `,
    lateral: `
        <circle cx="120" cy="50" r="9" class="fz-svg-joint"/>
        <path d="M120 60 L120 116 L110 164 M120 116 L130 164" class="fz-svg-limb"/>
        <g class="fz-anim-arms"><path d="M120 68 L74 72 M120 68 L166 72" class="fz-svg-limb-muted"/></g>
        <circle cx="106" cy="68" r="8" class="fz-svg-muscle"/>
        <circle cx="134" cy="68" r="8" class="fz-svg-muscle"/>
        <path d="M66 98 Q62 82 70 68" class="fz-svg-motion"/>
        <path d="M174 98 Q178 82 170 68" class="fz-svg-motion"/>
    `,
    lunge: `
        <circle cx="116" cy="48" r="9" class="fz-svg-joint"/>
        <path d="M116 58 L116 104 L148 122 L148 164" class="fz-svg-limb"/>
        <path d="M116 104 L88 134 L76 164" class="fz-svg-limb"/>
        <ellipse cx="134" cy="114" rx="15" ry="7" transform="rotate(24 134 114)" class="fz-svg-muscle"/>
        <ellipse cx="100" cy="120" rx="7" ry="15" transform="rotate(35 100 120)" class="fz-svg-muscle"/>
    `,
    kb_swing: `
        <circle cx="144" cy="62" r="9" class="fz-svg-joint"/>
        <path d="M138 70 L102 104 L96 164 M102 104 L118 164" class="fz-svg-limb"/>
        <path d="M134 76 L160 112" class="fz-svg-limb-muted"/>
        <ellipse cx="108" cy="108" rx="12" ry="8" class="fz-svg-muscle"/>
        <path d="M148 134 Q174 114 176 84" class="fz-svg-motion"/>
    `,
    getup: `
        <circle cx="96" cy="120" r="9" class="fz-svg-joint"/>
        <path d="M104 126 L142 142 L176 160 M142 142 L154 112 L168 160" class="fz-svg-limb"/>
        <path d="M104 122 L104 64" class="fz-svg-limb-muted"/>
        <ellipse cx="122" cy="134" rx="16" ry="6" transform="rotate(20 122 134)" class="fz-svg-muscle"/>
    `,
    dip: `
        <rect x="64" y="118" width="50" height="10" rx="3" class="fz-svg-equip"/>
        <path d="M72 128 L72 164 M106 128 L106 164" class="fz-svg-equip-stroke"/>
        <g class="fz-anim-actor">
            <circle cx="126" cy="78" r="9" class="fz-svg-joint"/>
            <path d="M126 88 L126 128 L168 160" class="fz-svg-limb"/>
            <path d="M120 94 L106 118" class="fz-svg-limb-muted"/>
            <ellipse cx="114" cy="104" rx="8" ry="5" transform="rotate(-55 114 104)" class="fz-svg-muscle"/>
        </g>
        <path d="M148 118 L148 94" class="fz-svg-motion"/>
    `,
    step_up: `
        <rect x="128" y="128" width="56" height="36" rx="4" class="fz-svg-equip"/>
        <g class="fz-anim-actor">
            <circle cx="104" cy="46" r="9" class="fz-svg-joint"/>
            <path d="M104 56 L104 106 L94 164 M104 106 L146 98 L150 128" class="fz-svg-limb"/>
            <ellipse cx="126" cy="102" rx="16" ry="7" class="fz-svg-muscle"/>
        </g>
        <path d="M168 106 L168 74" class="fz-svg-motion"/>
    `,
    treadmill: `
        <path d="M62 158 L178 158 L166 146 L70 146 Z" class="fz-svg-equip"/>
        <path d="M166 146 L176 78 L158 78" class="fz-svg-equip-stroke"/>
        <g class="fz-anim-actor">
            <circle cx="122" cy="46" r="9" class="fz-svg-joint"/>
            <path d="M122 56 L116 98 L94 142 M116 98 L142 126 L132 146" class="fz-svg-limb"/>
            <ellipse cx="104" cy="118" rx="7" ry="15" transform="rotate(26 104 118)" class="fz-svg-muscle"/>
            <ellipse cx="132" cy="118" rx="7" ry="15" transform="rotate(-32 132 118)" class="fz-svg-muscle"/>
        </g>
    `,
    bike: `
        <circle cx="84" cy="140" r="22" stroke-dasharray="10 6" class="fz-svg-equip-stroke fz-anim-wheel-l"/>
        <circle cx="158" cy="140" r="22" stroke-dasharray="10 6" class="fz-svg-equip-stroke fz-anim-wheel-r"/>
        <path d="M84 140 L118 110 L158 140 M118 110 L110 86 M146 84 L158 140" class="fz-svg-equip-stroke"/>
        <g class="fz-anim-actor">
            <circle cx="116" cy="46" r="9" class="fz-svg-joint"/>
            <path d="M116 56 L110 92 L126 122 L116 144" class="fz-svg-limb"/>
            <path d="M114 66 L146 84" class="fz-svg-limb-muted"/>
            <ellipse cx="118" cy="110" rx="8" ry="14" transform="rotate(-24 118 110)" class="fz-svg-muscle"/>
        </g>
    `,
    jumping_jacks: `
        <circle cx="120" cy="42" r="9" class="fz-svg-joint"/>
        <path d="M120 52 L120 106 L94 164 M120 106 L146 164" class="fz-svg-limb"/>
        <path d="M120 62 L78 36 M120 62 L162 36" class="fz-svg-limb-muted"/>
        <ellipse cx="120" cy="80" rx="14" ry="22" class="fz-svg-muscle"/>
        <path d="M74 66 Q66 48 76 34" class="fz-svg-motion"/>
        <path d="M166 66 Q174 48 164 34" class="fz-svg-motion"/>
    `,
    high_knees: `
        <circle cx="118" cy="44" r="9" class="fz-svg-joint"/>
        <path d="M118 54 L118 106 L110 164 M118 106 L154 102 L152 138" class="fz-svg-limb"/>
        <ellipse cx="136" cy="102" rx="15" ry="7" class="fz-svg-muscle"/>
        <path d="M168 128 L168 96" class="fz-svg-motion"/>
    `,
    twist: `
        <circle cx="120" cy="44" r="9" class="fz-svg-joint"/>
        <path d="M120 54 L120 112 L106 164 M120 112 L134 164" class="fz-svg-limb"/>
        <path d="M84 78 L156 78" class="fz-svg-limb-muted"/>
        <ellipse cx="120" cy="88" rx="12" ry="18" class="fz-svg-muscle"/>
        <path d="M86 62 Q120 52 154 62" class="fz-svg-motion"/>
    `,
    standing_arms: `
        <circle cx="120" cy="46" r="9" class="fz-svg-joint"/>
        <path d="M120 56 L120 114 L110 164 M120 114 L130 164" class="fz-svg-limb"/>
        <path d="M120 66 L72 66 M120 66 L168 66" class="fz-svg-limb-muted"/>
        <circle cx="102" cy="66" r="8" class="fz-svg-muscle"/>
        <circle cx="138" cy="66" r="8" class="fz-svg-muscle"/>
        <circle cx="72" cy="66" r="14" class="fz-svg-motion"/>
        <circle cx="168" cy="66" r="14" class="fz-svg-motion"/>
    `,
    band_pull: `
        <circle cx="120" cy="46" r="9" class="fz-svg-joint"/>
        <path d="M120 56 L120 114 L110 164 M120 114 L130 164" class="fz-svg-limb"/>
        <path d="M120 66 L76 66 M120 66 L164 66" class="fz-svg-limb-muted"/>
        <line x1="76" y1="66" x2="164" y2="66" class="fz-svg-accent-line"/>
        <ellipse cx="120" cy="70" rx="18" ry="8" class="fz-svg-muscle"/>
    `,
    burpee: `
        <circle cx="120" cy="42" r="9" class="fz-svg-joint"/>
        <path d="M120 52 L120 100 L108 136 M120 100 L132 136" class="fz-svg-limb"/>
        <path d="M120 60 L98 32 M120 60 L142 32" class="fz-svg-limb-muted"/>
        <ellipse cx="120" cy="82" rx="14" ry="20" class="fz-svg-muscle"/>
        <path d="M72 126 L72 64" class="fz-svg-motion"/>
    `,
    crunch: `
        <circle cx="80" cy="116" r="9" class="fz-svg-joint"/>
        <path d="M88 124 L124 150 L152 124 L178 148" class="fz-svg-limb"/>
        <ellipse cx="116" cy="142" rx="18" ry="7" transform="rotate(24 116 142)" class="fz-svg-muscle"/>
    `,
    glute_bridge: `
        <circle cx="72" cy="146" r="9" class="fz-svg-joint"/>
        <path d="M80 152 L134 114 L164 162" class="fz-svg-limb"/>
        <ellipse cx="132" cy="122" rx="15" ry="9" transform="rotate(-14 132 122)" class="fz-svg-muscle"/>
        <path d="M132 98 L132 76" class="fz-svg-motion"/>
    `,
    cobra: `
        <circle cx="164" cy="94" r="9" class="fz-svg-joint"/>
        <path d="M158 104 Q142 152 72 156" class="fz-svg-limb"/>
        <path d="M158 112 L158 158" class="fz-svg-limb-muted"/>
        <ellipse cx="144" cy="134" rx="14" ry="7" transform="rotate(-48 144 134)" class="fz-svg-muscle"/>
    `,
    child_pose: `
        <circle cx="164" cy="142" r="8" class="fz-svg-joint"/>
        <path d="M156 144 Q120 124 88 150 L118 158" class="fz-svg-limb"/>
        <path d="M158 148 L186 156" class="fz-svg-limb-muted"/>
        <ellipse cx="122" cy="134" rx="20" ry="8" class="fz-svg-muscle"/>
    `,
    cat_cow: `
        <circle cx="164" cy="112" r="8" class="fz-svg-joint"/>
        <path d="M156 116 Q120 90 88 116 L88 158 M152 118 L152 158" class="fz-svg-limb"/>
        <ellipse cx="122" cy="106" rx="22" ry="7" class="fz-svg-muscle"/>
    `,
    stretch_hinge: `
        <circle cx="148" cy="94" r="9" class="fz-svg-joint"/>
        <path d="M140 96 L98 96 L98 164 M98 96 L114 164" class="fz-svg-limb"/>
        <path d="M138 100 L126 146" class="fz-svg-limb-muted"/>
        <ellipse cx="98" cy="128" rx="8" ry="18" class="fz-svg-muscle"/>
    `,
    stretch_quad: `
        <circle cx="120" cy="46" r="9" class="fz-svg-joint"/>
        <path d="M120 56 L120 112 L114 164 M120 112 L138 134 L128 104" class="fz-svg-limb"/>
        <ellipse cx="132" cy="122" rx="7" ry="14" class="fz-svg-muscle"/>
    `,
    seated_stretch: `
        <circle cx="120" cy="76" r="9" class="fz-svg-joint"/>
        <path d="M120 86 L120 138 L92 154 L120 158 L148 154 L120 138" class="fz-svg-limb"/>
        <ellipse cx="104" cy="148" rx="14" ry="7" class="fz-svg-muscle"/>
        <ellipse cx="136" cy="148" rx="14" ry="7" class="fz-svg-muscle"/>
    `,
};

const EQUIP_OVERLAYS = {
    barbell: `<line x1="66" y1="158" x2="174" y2="158" class="fz-svg-equip-stroke"/><rect x="60" y="144" width="10" height="28" rx="2" class="fz-svg-equip"/><rect x="170" y="144" width="10" height="28" rx="2" class="fz-svg-equip"/>`,
    barbell_bench: `<line x1="64" y1="62" x2="136" y2="62" class="fz-svg-equip-stroke"/><rect x="58" y="48" width="8" height="28" rx="2" class="fz-svg-equip"/><rect x="134" y="48" width="8" height="28" rx="2" class="fz-svg-equip"/>`,
    dumbbells: `<rect x="142" y="122" width="14" height="8" rx="2" class="fz-svg-equip"/><rect x="84" y="122" width="14" height="8" rx="2" class="fz-svg-equip"/>`,
    db_bench: `<rect x="92" y="58" width="16" height="8" rx="2" class="fz-svg-equip"/>`,
    kettlebell: `<circle cx="164" cy="128" r="9" class="fz-svg-equip"/><path d="M159 120 Q164 112 169 120" class="fz-svg-equip-stroke"/>`,
    band: `<path d="M74 128 Q120 142 166 128" class="fz-svg-accent-line"/>`,
    none: '',
    bench: '',
    pullup_bar: '',
    treadmill: '',
    bike: '',
};

export function extractSlug(imageUrlOrSlug) {
    if (!imageUrlOrSlug || typeof imageUrlOrSlug !== 'string') return 'squats';
    let s = imageUrlOrSlug.trim();
    if (s.startsWith('svg:')) {
        s = s.slice(4);
    } else if (s.includes('/')) {
        s = s.split('/').pop() || 'squats';
        s = s.replace(/\.(gif|png|jpg|jpeg|webp|svg)$/i, '');
    }
    return EXERCISE_SVG_MAP[s] ? s : 'squats';
}

export function getExerciseMuscleMeta(imageUrlOrSlug) {
    const slug = extractSlug(imageUrlOrSlug);
    return EXERCISE_SVG_MAP[slug] || EXERCISE_SVG_MAP.squats;
}

let svgSeq = 0;

export function renderExerciseSvg(imageUrlOrSlug, options = {}) {
    const uid = ++svgSeq;
    const spotId = `fz-spot-${uid}`;
    const arrowId = `fz-arrow-${uid}`;
    const slug = extractSlug(imageUrlOrSlug);
    const meta = EXERCISE_SVG_MAP[slug] || EXERCISE_SVG_MAP.squats;
    const safePose = POSE_SHAPES[meta.pose] ? meta.pose : 'squat';
    const rawPoseMarkup = POSE_SHAPES[safePose].replaceAll('url(#fz-arrow)', `url(#${arrowId})`);
    const hasActorWrapper = rawPoseMarkup.includes('fz-anim-actor') || rawPoseMarkup.includes('fz-anim-arms');
    const poseMarkup = hasActorWrapper ? rawPoseMarkup : `<g class="fz-anim-actor">${rawPoseMarkup}</g>`;
    const equipMarkup = EQUIP_OVERLAYS[meta.equip] ? `<g class="fz-anim-equip">${EQUIP_OVERLAYS[meta.equip]}</g>` : '';

    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 240 190');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', options.alt || `${meta.label} anatomical movement diagram`);
    svg.setAttribute('data-pose', safePose);
    svg.classList.add('fz-exercise-svg', `fz-pose-${safePose}`);
    if (options.className) {
        options.className.split(/\s+/).filter(Boolean).forEach((c) => svg.classList.add(c));
    }

    // Static internal SVG shapes only (no user-supplied strings interpolated)
    svg.innerHTML = `
        <defs>
            <marker id="${arrowId}" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="5" markerHeight="5" orient="auto-start-reverse">
                <path d="M 0 1 L 8 5 L 0 9 z" fill="var(--accent, #C8F135)"/>
            </marker>
            <radialGradient id="${spotId}" cx="50%" cy="48%" r="50%">
                <stop offset="0%" stop-color="var(--accent, #C8F135)" stop-opacity="0.14"/>
                <stop offset="100%" stop-color="var(--accent, #C8F135)" stop-opacity="0"/>
            </radialGradient>
        </defs>
        <circle cx="120" cy="96" r="76" fill="url(#${spotId})"/>
        <line x1="36" y1="166" x2="204" y2="166" class="fz-svg-floor"/>
        <line x1="56" y1="30" x2="56" y2="166" class="fz-svg-grid"/>
        <line x1="184" y1="30" x2="184" y2="166" class="fz-svg-grid"/>
        ${poseMarkup}
        ${equipMarkup}
    `;

    return svg;
}
