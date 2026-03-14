<?php
$pageTitle = 'Exercises';
require_once __DIR__ . '/../dbconfig.php';
require_once __DIR__ . '/../includes/header.php';

if (!$profileId) {
    echo '<div class="alert alert-info">Please <a href="/morse/" style="color: var(--accent-cyan); font-weight: 600;">select a profile</a> first.</div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Load settings
$settings = ['dot_threshold_ms' => 200, 'sound_enabled' => 1, 'volume' => 80, 'tone_frequency' => 600, 'show_hints' => 1];
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM user_settings WHERE profile_id = ?");
    $stmt->execute([$profileId]);
    $row = $stmt->fetch();
    if ($row) $settings = array_merge($settings, $row);
} catch (Exception $e) {}

// Are we practising a specific exercise?
$exerciseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($exerciseId > 0):
    // Load the exercise
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM exercises WHERE id = ?");
        $stmt->execute([$exerciseId]);
        $exercise = $stmt->fetch();

        if (!$exercise) {
            echo '<div class="alert alert-error">Exercise not found.</div>';
            require_once __DIR__ . '/../includes/footer.php';
            exit;
        }

        // Load progress
        $stmt = $db->prepare("SELECT * FROM progress WHERE profile_id = ? AND exercise_id = ?");
        $stmt->execute([$profileId, $exerciseId]);
        $progress = $stmt->fetch();
    } catch (Exception $e) {
        echo '<div class="alert alert-error">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }

    $levelColors = ['#6C63FF', '#FF6B9D', '#00D4FF', '#00E676', '#FF9100', '#FFD600', '#E040FB'];
    $color = $levelColors[($exercise['level'] - 1) % count($levelColors)];
?>

<div class="fade-in">
    <div style="margin-bottom: 1rem;">
        <a href="/morse/exercises/" class="btn btn-secondary" style="font-size: 0.85rem;">&larr; Back to Exercises</a>
    </div>

    <div class="practice-layout">
        <div class="practice-main">
            <div class="practice-prompt">
                <div style="font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 2px; margin-bottom: 0.5rem;">
                    <?= htmlspecialchars($exercise['title']) ?>
                </div>
                <div class="target-char" id="targetChar"><?= htmlspecialchars($exercise['content']) ?></div>
                <div class="target-morse" id="targetMorse" <?= $settings['show_hints'] ? '' : 'style="display:none"' ?>></div>
                <div class="hint" id="exerciseHint"><?= htmlspecialchars($exercise['description']) ?></div>
            </div>

            <div class="input-display" id="inputDisplay">
                <div class="morse-input" id="morseInput"></div>
            </div>

            <div class="tap-area" id="tapArea">
                <div class="tap-label">Tap here or press SPACE</div>
                <div class="tap-hint">Short press = dot &bull; Long press = dash</div>
            </div>

            <div class="feedback" id="feedback"></div>

            <div class="btn-row" style="justify-content: center; margin-top: 1.5rem;">
                <button class="btn btn-secondary" id="btnReset" onclick="resetExercise()">Reset</button>
                <button class="btn btn-primary" id="btnSubmit" onclick="submitExercise()" style="display:none;">Check Answer</button>
            </div>
        </div>

        <div class="practice-sidebar">
            <div class="sidebar-card">
                <div class="sidebar-title">Your Results</div>
                <div class="sidebar-stat">
                    <span class="sidebar-stat-label">Accuracy</span>
                    <span class="sidebar-stat-value" id="statAccuracy">-</span>
                </div>
                <div class="sidebar-stat">
                    <span class="sidebar-stat-label">Speed</span>
                    <span class="sidebar-stat-value" id="statWpm">-</span>
                    <span class="sidebar-stat-unit">WPM</span>
                </div>
                <div class="sidebar-stat">
                    <span class="sidebar-stat-label">Score</span>
                    <span class="sidebar-stat-value" id="statScore">-</span>
                </div>
                <div class="sidebar-divider"></div>
                <div class="sidebar-stat">
                    <span class="sidebar-stat-label">Best Score</span>
                    <span class="sidebar-stat-value best" id="statBest"><?= $progress ? $progress['best_score'] : 0 ?></span>
                </div>
                <div class="sidebar-stat">
                    <span class="sidebar-stat-label">Attempts</span>
                    <span class="sidebar-stat-value" id="statAttempts"><?= $progress ? $progress['attempts'] : 0 ?></span>
                </div>
            </div>

            <div class="sidebar-card">
                <div class="sidebar-title">Reference</div>
                <div class="sidebar-morse-ref" id="morseReference"></div>
            </div>
        </div>
    </div>
</div>

<script>
    window.EXERCISE = {
        id: <?= $exercise['id'] ?>,
        content: <?= json_encode($exercise['content']) ?>,
        type: <?= json_encode($exercise['type']) ?>,
        points: <?= $exercise['points'] ?>,
    };
    window.USER_SETTINGS = <?= json_encode($settings) ?>;
</script>

<?php else: ?>
<?php
    // List all exercises by level
    $exercises = [];
    $progressMap = [];
    try {
        $db = getDB();
        $stmt = $db->query("SELECT * FROM exercises ORDER BY level, exercise_order");
        $exercises = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT exercise_id, best_score, completed, attempts FROM progress WHERE profile_id = ?");
        $stmt->execute([$profileId]);
        foreach ($stmt->fetchAll() as $p) {
            $progressMap[$p['exercise_id']] = $p;
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-error">Database error. Have you <a href="/morse/db/" style="color: var(--accent-red);">set up the database</a>?</div>';
    }

    $levelNames = [
        1 => 'First Steps',
        2 => 'Building Blocks',
        3 => 'Full Alphabet',
        4 => 'Numbers',
        5 => 'Short Words',
        6 => 'Common Words',
        7 => 'Sentences',
    ];
    $levelColors = ['#6C63FF', '#FF6B9D', '#00D4FF', '#00E676', '#FF9100', '#FFD600', '#E040FB'];

    $byLevel = [];
    foreach ($exercises as $ex) {
        $byLevel[$ex['level']][] = $ex;
    }
?>

<div class="fade-in">
    <div class="exercises-header">
        <h1>Exercises</h1>
        <p class="subtitle">Master Morse code step by step — from single letters to full sentences</p>
    </div>

    <?php foreach ($byLevel as $level => $items): ?>
        <?php
            $color = $levelColors[($level - 1) % count($levelColors)];
            $completedCount = 0;
            foreach ($items as $ex) {
                if (!empty($progressMap[$ex['id']]['completed'])) $completedCount++;
            }
        ?>
        <div class="level-section">
            <div class="level-header">
                <div class="level-badge" style="background: <?= $color ?>">
                    <?= $level ?>
                </div>
                <span class="level-title"><?= htmlspecialchars($levelNames[$level] ?? "Level $level") ?></span>
                <span class="level-progress"><?= $completedCount ?>/<?= count($items) ?> completed</span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?= count($items) > 0 ? round($completedCount / count($items) * 100) : 0 ?>%; background: <?= $color ?>"></div>
            </div>
            <div class="exercises-grid" style="margin-top: 1rem;">
                <?php foreach ($items as $ex):
                    $prog = $progressMap[$ex['id']] ?? null;
                    $isCompleted = $prog && $prog['completed'];
                    $cardClass = $isCompleted ? 'completed' : '';
                ?>
                    <a href="/morse/exercises/?id=<?= $ex['id'] ?>" class="exercise-card <?= $cardClass ?>" style="--card-color: <?= $color ?>">
                        <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: <?= $color ?>; opacity: <?= $isCompleted ? '1' : '0' ?>;"></div>
                        <div class="exercise-title"><?= htmlspecialchars($ex['title']) ?></div>
                        <div class="exercise-content"><?= htmlspecialchars($ex['content']) ?></div>
                        <div class="exercise-meta">
                            <span><?= $ex['points'] ?> pts</span>
                            <?php if ($prog): ?>
                                <span class="score-badge"><?= $prog['best_score'] ?> best</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
