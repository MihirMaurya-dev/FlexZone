<?php
declare(strict_types=1);

if (!defined('FLEXZONE_APP')) {
    exit('Direct access forbidden');
}

final class WorkoutGenerator {
    private mysqli $db;

    private const REST_SECONDS = [
        'beginner' => 30,
        'intermediate' => 25,
        'advanced' => 20,
    ];

    private const FALLBACK_REPS = [
        'beginner' => 10,
        'intermediate' => 12,
        'advanced' => 15,
    ];

    private const FALLBACK_DURATION = [
        'beginner' => 30,
        'intermediate' => 45,
        'advanced' => 60,
    ];

    private const EQUIPMENT_MAP = [
        'none' => 'None',
        'bodyweight' => 'None',
        'dumbbell' => 'Dumbbells',
        'dumbbells' => 'Dumbbells',
        'barbell' => 'Barbell',
        'kettlebell' => 'Kettlebell',
        'bench' => 'Bench',
        'pullup_bar' => 'Pull-up Bar',
        'pull-up bar' => 'Pull-up Bar',
        'pullup bar' => 'Pull-up Bar',
        'bands' => 'Resistance Band',
        'band' => 'Resistance Band',
        'resistance_band' => 'Resistance Band',
        'resistance band' => 'Resistance Band',
        'treadmill' => 'Treadmill',
        'bike' => 'Bike',
    ];

    private const BASE_SELECT = "SELECT id, exercise_name, type, description, image_url, met_value, muscle_group, equipment, difficulty, default_reps, default_duration FROM exercises";

    public function __construct(mysqli $db) {
        $this->db = $db;
    }

    public static function normalizeEquipmentList(array $items): array {
        $normalized = ['None'];
        foreach ($items as $item) {
            if (!is_string($item)) {
                continue;
            }
            $key = strtolower(trim($item));
            if ($key === '') {
                continue;
            }
            $canonical = self::EQUIPMENT_MAP[$key] ?? trim($item);
            if (!in_array($canonical, $normalized, true)) {
                $normalized[] = $canonical;
            }
        }
        return $normalized;
    }

    public function generatePreset(string $difficulty, array $userProfile): array {
        $difficulty = validateEnum($difficulty, ['beginner', 'intermediate', 'advanced']) ?? 'beginner';
        $config = $this->getPresetConfig($difficulty);
        $mainTarget = $config['main'];

        $activity = strtolower(trim((string)($userProfile['activity_level'] ?? 'moderate')));
        if (in_array($activity, ['active', 'very active', 'extra_active'], true)) {
            $mainTarget += 2;
        }
        if (($userProfile['fitness_goal'] ?? '') === 'build_muscle' && $difficulty === 'advanced') {
            $mainTarget = max($mainTarget, 10);
        }

        $garage = decodeJsonColumn($userProfile['garage'] ?? null, []);
        $equipment = is_array($garage) && !empty($garage) ? self::normalizeEquipmentList($garage) : ['None'];

        $warmup = $this->fetchRandom(['type' => 'Warm-up', 'equipment' => $equipment], $config['warmup']);
        $cooldown = $this->fetchRandom(['type' => 'Cool-down', 'equipment' => $equipment], $config['cooldown']);
        $main = $this->fetchRandom([
            'type' => ['Strength', 'Cardio'],
            'difficulty' => $config['difficulties'],
            'equipment' => $equipment,
        ], $mainTarget);

        // Fallback to bodyweight if garage filter yielded too few exercises
        if (count($main) < 3 && count($equipment) > 1) {
            $main = $this->fetchRandom([
                'type' => ['Strength', 'Cardio'],
                'difficulty' => $config['difficulties'],
                'equipment' => ['None'],
            ], $mainTarget);
        }

        $setsOverride = ($difficulty === 'advanced') ? 3 : (($difficulty === 'intermediate') ? 2 : 1);
        return $this->assignExecutionDetails(array_merge($warmup, $main, $cooldown), $difficulty, $setsOverride);
    }

    public function generateCustom(
        array $equipment,
        ?string $muscleGroup,
        int $durationMinutes,
        ?string $category = null,
        string $difficulty = 'intermediate'
    ): array {
        $normalizedEquip = self::normalizeEquipmentList($equipment);
        $difficulty = validateEnum($difficulty, ['beginner', 'intermediate', 'advanced']) ?? 'intermediate';

        $warmupCount = $durationMinutes >= 25 ? 2 : 1;
        $cooldownCount = $durationMinutes >= 30 ? 2 : 1;

        $warmup = $this->fetchRandom(['type' => 'Warm-up', 'equipment' => $normalizedEquip], $warmupCount);
        $cooldown = $this->fetchRandom(['type' => 'Cool-down', 'equipment' => $normalizedEquip], $cooldownCount);

        $targetTypes = ($category !== null && in_array($category, ['Strength', 'Cardio'], true))
            ? [$category]
            : ['Strength', 'Cardio'];

        $filters = [
            'type' => $targetTypes,
            'equipment' => $normalizedEquip,
        ];
        if ($muscleGroup !== null && $muscleGroup !== '' && strcasecmp($muscleGroup, 'Full Body') !== 0) {
            $filters['muscle_group'] = $muscleGroup;
        }

        $pool = $this->fetchRandom($filters, 25);
        if (empty($pool) && isset($filters['muscle_group'])) {
            unset($filters['muscle_group']);
            $pool = $this->fetchRandom($filters, 25);
        }
        if (empty($pool) && $targetTypes !== ['Strength', 'Cardio']) {
            $filters['type'] = ['Strength', 'Cardio'];
            $pool = $this->fetchRandom($filters, 25);
        }

        // Budget exercises by realistic estimated duration across short (10m) to long (120m+) sessions
        $targetTotalSeconds = $durationMinutes * 60;
        $warmupDetailed = $this->assignExecutionDetails($warmup, $difficulty, 1, 1);
        $cooldownDetailed = $this->assignExecutionDetails($cooldown, $difficulty, 1, 1);
        $warmupSec = $this->estimateBlockSeconds($warmupDetailed);
        $cooldownSec = $this->estimateBlockSeconds($cooldownDetailed);
        $budgetSeconds = max(180, $targetTotalSeconds - $warmupSec - $cooldownSec);

        $selectedMain = [];
        $accumulated = 0;
        $baseStrengthSets = ($durationMinutes >= 45) ? 4 : (($durationMinutes >= 20) ? 3 : 2);
        $baseCardioSets = ($durationMinutes >= 45) ? 3 : (($durationMinutes >= 25) ? 2 : 1);

        // Phase 1: Pick varied exercises up to target budget (max 12 unique slots)
        foreach ($pool as $candidate) {
            $isLongSteady = (int)($candidate['default_duration'] ?? 0) >= 300;
            $initStrength = $baseStrengthSets;
            $initCardio = $isLongSteady ? 1 : $baseCardioSets;

            $detailed = $this->assignExecutionDetails([$candidate], $difficulty, $initStrength, $initCardio)[0];
            $itemSec = $this->estimateExerciseSeconds($detailed);

            if (!empty($selectedMain) && ($accumulated + $itemSec) > ($budgetSeconds + 150)) {
                $singleSet = $this->assignExecutionDetails([$candidate], $difficulty, 1, 1)[0];
                $singleSec = $this->estimateExerciseSeconds($singleSet);
                if (($accumulated + $singleSec) > ($budgetSeconds + 150)) {
                    continue;
                }
                $detailed = $singleSet;
                $itemSec = $singleSec;
            }

            $selectedMain[] = $detailed;
            $accumulated += $itemSec;
            if ($accumulated >= ($budgetSeconds - 60) || count($selectedMain) >= 12) {
                break;
            }
        }

        if (empty($selectedMain) && !empty($pool)) {
            $fallback = $this->assignExecutionDetails([$pool[0]], $difficulty, 1, 1)[0];
            if (!empty($fallback['duration_seconds']) && $fallback['duration_seconds'] > ($budgetSeconds + 120)) {
                $capped = max(120, (int)(floor(max(120, $budgetSeconds - (int)($fallback['rest_seconds'] ?? 20)) / 30) * 30));
                $fallback['duration_seconds'] = $capped;
            }
            $selectedMain[] = $fallback;
            $accumulated += $this->estimateExerciseSeconds($fallback);
        }

        // Phase 2: Scale working sets in round-robin order until session approaches budget
        while ($accumulated < ($budgetSeconds - 90) && !empty($selectedMain)) {
            $bestIdx = null;
            $lowestSets = PHP_INT_MAX;

            foreach ($selectedMain as $idx => $item) {
                $isLongSteady = (int)($item['duration_seconds'] ?? 0) >= 300;
                $maxSets = ($item['type'] === 'Strength') ? 6 : ($isLongSteady ? 4 : 6);
                if ((int)$item['sets'] >= $maxSets) {
                    continue;
                }
                $perSetSec = $this->estimatePerSetSeconds($item);
                if (($accumulated + $perSetSec) > ($budgetSeconds + 150)) {
                    continue;
                }
                if ((int)$item['sets'] < $lowestSets) {
                    $lowestSets = (int)$item['sets'];
                    $bestIdx = $idx;
                }
            }

            if ($bestIdx === null) {
                break;
            }

            $selectedMain[$bestIdx]['sets'] = (int)$selectedMain[$bestIdx]['sets'] + 1;
            $accumulated += $this->estimatePerSetSeconds($selectedMain[$bestIdx]);
        }

        // Phase 3: Append additional circuit rounds if a narrow pool at max sets still falls short (e.g. 120m Bodyweight Cardio)
        $safetyRounds = 0;
        while ($accumulated < ($budgetSeconds - 120) && !empty($pool) && count($selectedMain) < 40 && $safetyRounds < 10) {
            $safetyRounds++;
            $addedInRound = false;

            foreach ($pool as $candidate) {
                if ($accumulated >= ($budgetSeconds - 90) || count($selectedMain) >= 40) {
                    break;
                }
                $isLongSteady = (int)($candidate['default_duration'] ?? 0) >= 300;
                $roundStrength = min(4, $baseStrengthSets);
                $roundCardio = $isLongSteady ? 1 : min(4, $baseCardioSets);
                $detailed = $this->assignExecutionDetails([$candidate], $difficulty, $roundStrength, $roundCardio)[0];

                while ((int)$detailed['sets'] > 1 && ($accumulated + $this->estimateExerciseSeconds($detailed)) > ($budgetSeconds + 150)) {
                    $detailed['sets'] = (int)$detailed['sets'] - 1;
                }

                $itemSec = $this->estimateExerciseSeconds($detailed);
                if (($accumulated + $itemSec) > ($budgetSeconds + 150)) {
                    continue;
                }

                $selectedMain[] = $detailed;
                $accumulated += $itemSec;
                $addedInRound = true;
            }

            if (!$addedInRound) {
                break;
            }
        }

        return array_merge($warmupDetailed, $selectedMain, $cooldownDetailed);
    }

    public function estimateBlockSeconds(array $exercises): int {
        $total = 0;
        foreach ($exercises as $ex) {
            $total += $this->estimateExerciseSeconds($ex);
        }
        return $total;
    }

    private function estimatePerSetSeconds(array $ex): int {
        $rest = max(0, (int)($ex['rest_seconds'] ?? 20));
        $activePerSet = !empty($ex['duration_seconds'])
            ? (int)$ex['duration_seconds']
            : max(25, (int)round(((int)($ex['reps'] ?? 12)) * 3.0));
        return $activePerSet + $rest;
    }

    private function estimateExerciseSeconds(array $ex): int {
        $sets = max(1, (int)($ex['sets'] ?? 1));
        return $sets * $this->estimatePerSetSeconds($ex);
    }

    private function fetchRandom(array $criteria, int $limit): array {
        $params = [];
        $types = '';
        $clauses = [];
        $equipmentFilter = null;

        $allowedColumns = ['type', 'difficulty', 'muscle_group', 'equipment'];
        foreach ($criteria as $field => $value) {
            if (!in_array($field, $allowedColumns, true)) {
                continue;
            }
            if ($field === 'equipment') {
                $equipmentFilter = $value;
                continue;
            }
            if (is_array($value)) {
                $placeholders = implode(',', array_fill(0, count($value), '?'));
                $clauses[] = "$field IN ($placeholders)";
                foreach ($value as $v) {
                    $params[] = $v;
                    $types .= is_int($v) ? 'i' : 's';
                }
            } else {
                $clauses[] = "$field = ?";
                $params[] = $value;
                $types .= is_int($value) ? 'i' : 's';
            }
        }

        $idCols = $equipmentFilter !== null ? 'id, equipment' : 'id';
        $idSql = "SELECT $idCols FROM exercises" . ($clauses ? ' WHERE ' . implode(' AND ', $clauses) : '');
        $rows = $this->executeFetch($idSql, $params, $types);
        if (empty($rows)) {
            return [];
        }

        if ($equipmentFilter !== null) {
            $available = array_map('strtolower', self::normalizeEquipmentList($equipmentFilter));
            $rows = array_values(array_filter($rows, static function (array $row) use ($available): bool {
                $req = array_filter(array_map('trim', explode(',', (string)($row['equipment'] ?? 'None'))));
                if (empty($req)) {
                    return true;
                }
                foreach ($req as $r) {
                    $lower = strtolower($r);
                    $mapped = strtolower(self::EQUIPMENT_MAP[$lower] ?? $r);
                    if (!in_array($mapped, $available, true) && !in_array($lower, $available, true)) {
                        return false;
                    }
                }
                return true;
            }));
        }

        if (empty($rows)) {
            return [];
        }

        $validIds = array_map(static fn(array $r): int => (int)$r['id'], $rows);
        shuffle($validIds);
        $selectedIds = array_slice($validIds, 0, max(1, $limit));

        $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
        $finalSql = self::BASE_SELECT . " WHERE id IN ($placeholders)";
        $fetched = $this->executeFetch($finalSql, $selectedIds, str_repeat('i', count($selectedIds)));
        shuffle($fetched);
        return $fetched;
    }

    private function assignExecutionDetails(array $exercises, string $difficulty, int $strengthSets = 1, int $cardioSets = 1): array {
        $durScale = match ($difficulty) {
            'advanced' => 1.2,
            'beginner' => 0.85,
            default => 1.0,
        };
        $repScale = match ($difficulty) {
            'advanced' => 1.35,
            'beginner' => 0.85,
            default => 1.0,
        };

        return array_map(function (array $ex) use ($difficulty, $strengthSets, $cardioSets, $durScale, $repScale): array {
            $type = $ex['type'] ?? '';
            $isStrength = $type === 'Strength';
            $isCardio = $type === 'Cardio';
            $ex['id'] = (int)$ex['id'];
            $ex['met_value'] = (float)($ex['met_value'] ?? 4.0);
            if ($isStrength) {
                $ex['sets'] = max(1, $strengthSets);
            } elseif ($isCardio) {
                $ex['sets'] = max(1, $cardioSets);
            } else {
                $ex['sets'] = 1;
            }
            $ex['rest_seconds'] = self::REST_SECONDS[$difficulty] ?? 25;

            if (!empty($ex['default_duration'])) {
                $baseDur = (int)$ex['default_duration'];
                // Keep long steady-state cardio (>= 180s) unscaled; scale short interval drills cleanly
                if ($baseDur < 180) {
                    $scaled = (int)(round(($baseDur * $durScale) / 5) * 5);
                    $ex['duration_seconds'] = max(20, $scaled);
                } else {
                    $ex['duration_seconds'] = $baseDur;
                }
                $ex['reps'] = null;
                return $ex;
            }

            if (!empty($ex['default_reps'])) {
                $ex['reps'] = max(4, (int)ceil(((int)$ex['default_reps']) * $repScale));
                $ex['duration_seconds'] = null;
                return $ex;
            }

            if ($isStrength) {
                $ex['reps'] = self::FALLBACK_REPS[$difficulty] ?? 12;
                $ex['duration_seconds'] = null;
            } else {
                $ex['duration_seconds'] = self::FALLBACK_DURATION[$difficulty] ?? 45;
                $ex['reps'] = null;
            }
            return $ex;
        }, $exercises);
    }

    private function getPresetConfig(string $type): array {
        return match ($type) {
            'advanced' => ['main' => 9, 'warmup' => 3, 'cooldown' => 2, 'difficulties' => ['Beginner', 'Intermediate', 'Advanced']],
            'intermediate' => ['main' => 7, 'warmup' => 2, 'cooldown' => 2, 'difficulties' => ['Beginner', 'Intermediate']],
            default => ['main' => 5, 'warmup' => 2, 'cooldown' => 2, 'difficulties' => ['Beginner']],
        };
    }

    private function executeFetch(string $sql, array $params, string $types): array {
        $stmt = $this->db->prepare($sql);
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
